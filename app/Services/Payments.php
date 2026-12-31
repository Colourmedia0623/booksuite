<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Restaurant;
use Stripe\StripeClient;

/**
 * Card payments through Stripe Connect. Each venue uses its own Stripe account: one it already had (connected
 * with Stripe's "connect your account" screen) or a new one made through BookSuite. Payments are the venue's
 * own ("direct charges"): the money, the Stripe fees, refunds and disputes are all on the venue's account.
 * Venues connected the older way (an Express account paid on through BookSuite) keep working as before.
 *
 * Demo businesses use the platform's test keys when they're saved, so sales staff can pay with test cards.
 */
class Payments
{
    /** The Stripe client for BookSuite itself, or for a venue (its own account, and test keys for a demo). */
    public function stripe(?Restaurant $r = null): ?StripeClient
    {
        $key = $this->secret($r);
        if (! $key) {
            return null;
        }
        $cfg = ['api_key' => $key];
        if ($r && $this->direct($r)) {
            $cfg['stripe_account'] = $r->connect_id;
        }
        return new StripeClient($cfg);
    }

    /** BookSuite's own client, in the same mode (test or live) as the venue. For making and linking accounts. */
    public function platform(?Restaurant $r = null): ?StripeClient
    {
        $key = $this->secret($r);
        return $key ? new StripeClient($key) : null;
    }

    public function enabled(?Restaurant $r = null): bool
    {
        return (bool) $this->secret($r);
    }

    /** Demo businesses, and venues marked as test properties, run on the test keys when they're saved. */
    public function testFor(?Restaurant $r): bool
    {
        return $r && \App\Support\Platform::get('stripe_test_secret') && ($r->setting('stripe_test') || \App\Support\DemoReset::has($r));
    }

    public function secret(?Restaurant $r = null): ?string
    {
        return $this->testFor($r) ? \App\Support\Platform::get('stripe_test_secret') : (config('cashier.secret') ?: null);
    }

    /** The publishable key for Stripe.js on a venue's pages. */
    public function publishable(?Restaurant $r = null): ?string
    {
        return $this->testFor($r) ? \App\Support\Platform::get('stripe_test_key') : (config('cashier.key') ?: null);
    }

    /** Payments go straight to the venue's own account (anything connected from now on). */
    public function direct(Restaurant $r): bool
    {
        return (bool) $r->connect_id && (bool) $r->setting('stripe_direct');
    }

    /** For the older Express accounts: BookSuite takes the payment and pays it on. Nothing for direct payments. */
    public function route(Restaurant $r): array
    {
        return $this->direct($r) ? [] : ['transfer_data' => ['destination' => $r->connect_id], 'on_behalf_of' => $r->connect_id];
    }

    /** Refund settings: money back from the venue's own account, or reversing the payment on for older ones. */
    private function refundExtra(Restaurant $r): array
    {
        return $this->direct($r) ? [] : ['reverse_transfer' => true];
    }

    /** Stripe's connect screen for venues that already have a Stripe account: they sign in and approve BookSuite. */
    public function oauthLink(Restaurant $r, string $state): ?string
    {
        $client = $this->testFor($r) ? \App\Support\Platform::get('stripe_test_client_id') : \App\Support\Platform::get('stripe_client_id');
        if (! $client) {
            return null;
        }
        return 'https://connect.stripe.com/oauth/authorize?' . http_build_query([
            'response_type' => 'code', 'client_id' => $client, 'scope' => 'read_write', 'state' => $state,
            'redirect_uri' => route('stripe.oauth'),
            'stripe_user' => ['email' => $r->stripeEmail(), 'business_name' => $r->name, 'country' => \App\Support\Region::of($r)['code'], 'url' => $r->website ?: $r->publicUrl()],
        ]);
    }

    /** Back from Stripe's connect screen: keep the venue's account and take payments on it directly. */
    public function oauthFinish(Restaurant $r, string $code): void
    {
        $t = $this->platform($r)->oauth->token(['grant_type' => 'authorization_code', 'code' => $code]);
        $this->useAccount($r, (string) $t->stripe_user_id);
    }

    /**
     * A new Stripe account for a venue that hasn't got one (Accounts v2): the venue's own, with the full Stripe
     * dashboard. Stripe collects its fees from the venue and covers losses; the venue takes card payments directly.
     */
    public function connectLink(Restaurant $r, string $returnUrl): string
    {
        $s = $this->platform($r);
        if (! $r->connect_id || ! $this->direct($r)) {
            $acct = $s->v2->core->accounts->create([
                'contact_email' => $r->stripeEmail(),
                'display_name' => mb_substr($r->name, 0, 100),
                'dashboard' => 'full',
                'identity' => ['country' => strtolower(\App\Support\Region::of($r)['code']), 'entity_type' => 'company',
                    'business_details' => ['registered_name' => mb_substr($r->name, 0, 100)]],
                'configuration' => ['merchant' => [
                    'capabilities' => ['card_payments' => ['requested' => true]],
                    'mcc' => '5812',
                ]],
                'defaults' => [
                    'currency' => \App\Support\Region::stripeCurrency($r),
                    'responsibilities' => ['fees_collector' => 'stripe', 'losses_collector' => 'stripe'],
                    'profile' => array_filter(['business_url' => $r->website ?: $r->publicUrl(), 'product_description' => 'Bookings, deposits, food orders, gift vouchers and shop sales for ' . $r->name]),
                ],
                'metadata' => ['restaurant_id' => (string) $r->id],
            ]);
            $this->useAccount($r, $acct->id, false);
        }
        return $s->v2->core->accountLinks->create([
            'account' => $r->connect_id,
            'use_case' => ['type' => 'account_onboarding', 'account_onboarding' => [
                'configurations' => ['merchant'],
                'refresh_url' => $returnUrl . '?connect=again',
                'return_url' => $returnUrl . '?connect=back',
            ]],
        ])->url;
    }

    /** Switch the venue to this account, with direct payments. */
    public function useAccount(Restaurant $r, string $acct, bool $check = true): void
    {
        $r->connect_id = $acct;
        $r->connect_ready = false;
        $r->settings = array_merge($r->settings ?? [], ['stripe_direct' => true, 'wallet_domain' => null, 'card_stripe_location' => null]);
        $r->save();
        if ($check) {
            $this->refreshConnect($r);
        }
    }

    /** Stop taking card payments through this account (the account itself is the venue's and stays as it is). */
    public function disconnect(Restaurant $r): void
    {
        try {
            $client = $this->testFor($r) ? \App\Support\Platform::get('stripe_test_client_id') : \App\Support\Platform::get('stripe_client_id');
            if ($client && $this->direct($r)) {
                $this->platform($r)->oauth->deauthorize(['client_id' => $client, 'stripe_user_id' => $r->connect_id]);
            }
        } catch (\Throwable) {
            // Made through BookSuite, or already disconnected: nothing to undo at Stripe.
        }
        $r->connect_id = null;
        $r->connect_ready = false;
        $r->settings = array_merge($r->settings ?? [], ['stripe_direct' => null, 'wallet_domain' => null, 'card_stripe_location' => null]);
        $r->save();
    }

    public function refreshConnect(Restaurant $r): bool
    {
        if (! $r->connect_id || ! $this->enabled($r)) {
            return false;
        }
        try {
            // Accounts v2: ready when card payments are active.
            $a = $this->platform($r)->v2->core->accounts->retrieve($r->connect_id, ['include' => ['configuration.merchant']]);
            $r->connect_ready = ($a->configuration->merchant->capabilities->card_payments->status ?? null) === 'active';
            $r->save();
        } catch (\Throwable) {
            try {
                $a = $this->platform($r)->accounts->retrieve($r->connect_id);
                $r->connect_ready = (bool) $a->charges_enabled;
                $r->save();
            } catch (\Throwable) {
            }
        }
        return $r->connect_ready;
    }

    /** The venue's Stripe dashboard: the full dashboard for their own account, a login link for older Express ones. */
    public function dashboardLink(Restaurant $r): string
    {
        if ($this->direct($r)) {
            return 'https://dashboard.stripe.com/' . ($this->testFor($r) ? 'test/' : '') . 'dashboard';
        }
        return $this->platform($r)->accounts->createLoginLink($r->connect_id)->url;
    }

    /** Stripe Checkout for a booking's deposit. */
    public function checkout(Booking $b): string
    {
        $r = $b->restaurant;
        $session = $this->stripe($r)->checkout->sessions->create([
            'mode' => 'payment',
            'customer_email' => $b->email,
            'line_items' => [[
                'quantity' => $b->party,
                'price_data' => [
                    'currency' => \App\Support\Region::stripeCurrency($r),
                    'unit_amount' => (int) round($b->deposit_pence / max(1, $b->party)),
                    'product_data' => ['name' => $b->event_id ? 'Ticket: ' . $b->event->title . ', ' . $r->name . ', ' . $b->when() : 'Table deposit: ' . $r->name . ', ' . $b->when()],
                ],
            ]],
            'payment_intent_data' => [
                ...$this->route($r),
                'description' => 'Table deposit, ' . $r->name,
                'metadata' => ['booking_id' => $b->id],
            ],
            'metadata' => ['booking_id' => $b->id, 'kind' => 'deposit'],
            'expires_at' => time() + 31 * 60,
            'success_url' => $b->manageUrl() . '?paid=1&session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => $b->manageUrl() . '?unpaid=1',
        ]);
        $b->update(['stripe_session' => $session->id]);
        return $session->url;
    }

    /** A completed deposit Checkout: mark paid and confirm. Safe to call twice. */
    public function markPaid(array|object $session): ?Booking
    {
        $session = (array) (is_object($session) && method_exists($session, 'toArray') ? $session->toArray() : $session);
        $b = Booking::find((int) ($session['metadata']['booking_id'] ?? 0));
        if (! $b || $b->paid === 'paid' || ($session['payment_status'] ?? '') !== 'paid' || $b->stripe_session !== ($session['id'] ?? null)) {
            return null;
        }
        $r = $b->restaurant;
        $pi = $session['payment_intent'] ?? null;
        $b->paid = 'paid';
        $b->stripe_pi = is_array($pi) ? $pi['id'] : $pi;
        $b->hold_until = null;
        if ($b->status === 'expired') {
            $b->status = 'pending';
            $b->staff_notes = trim($b->staff_notes . "\nDeposit paid after the table hold ran out: check the table is still free.");
        } elseif ($b->status === 'awaiting_payment') {
            $b->status = $b->event_id || $r->setting('auto_confirm') ? 'confirmed' : 'pending';
        }
        $b->save();
        app(Notifier::class)->newBooking($b);
        return $b;
    }

    /** Stripe Checkout for a gift voucher, paid straight to the restaurant. */
    public function voucherCheckout(\App\Models\Voucher $v): string
    {
        $r = $v->restaurant;
        $session = $this->stripe($r)->checkout->sessions->create([
            'mode' => 'payment',
            'customer_email' => $v->buyer_email,
            'line_items' => [[
                'quantity' => 1,
                'price_data' => ['currency' => \App\Support\Region::stripeCurrency($r), 'unit_amount' => $v->value_pence, 'product_data' => ['name' => 'Gift voucher: ' . $v->label() . ', ' . $r->name]],
            ]],
            'payment_intent_data' => [
                ...$this->route($r),
                'description' => 'Gift voucher ' . $v->code . ', ' . $r->name,
                'metadata' => ['voucher_id' => $v->id],
            ],
            'metadata' => ['voucher_id' => $v->id, 'kind' => 'voucher'],
            'expires_at' => time() + 31 * 60,
            'success_url' => $v->url() . '?paid=1&session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('public.vouchers', $r) . '?cancelled=1',
        ]);
        $v->update(['stripe_session' => $session->id]);
        return $session->url;
    }

    /** A completed voucher Checkout: activate and send. Safe to call twice. */
    public function markVoucherPaid(array|object $session): ?\App\Models\Voucher
    {
        $session = (array) (is_object($session) && method_exists($session, 'toArray') ? $session->toArray() : $session);
        $v = \App\Models\Voucher::find((int) ($session['metadata']['voucher_id'] ?? 0));
        if (! $v || $v->status !== 'pending_payment' || ($session['payment_status'] ?? '') !== 'paid' || $v->stripe_session !== ($session['id'] ?? null)) {
            return null;
        }
        $pi = $session['payment_intent'] ?? null;
        $v->forceFill(['status' => 'active', 'paid_at' => now(), 'stripe_pi' => is_array($pi) ? $pi['id'] : $pi])->save();
        app(Notifier::class)->voucherIssued($v);
        return $v;
    }

    /**
     * Payment fields on our own page (Stripe Elements with the Checkout Sessions API), so it looks like the shop.
     * Returns what the page needs, or null if Stripe won't make one (then the order goes to Stripe's own page).
     */
    public function orderElements(\App\Models\Order $o): ?array
    {
        $r = $o->restaurant;
        try {
            $s = $this->orderSession($o, $o->url(), true);
        } catch (\Throwable $e) {
            report($e);
            return null;
        }
        return ['secret' => $s->client_secret, 'pk' => $this->publishable($r), 'account' => $this->direct($r) ? $r->connect_id : null];
    }

    /** Stripe Checkout for a food order. */
    public function orderCheckout(\App\Models\Order $o, ?string $back = null): string
    {
        return $this->orderSession($o, $back ?? $o->url(), false)->url;
    }

    private function orderSession(\App\Models\Order $o, string $back, bool $elements)
    {
        $r = $o->restaurant;
        // With money off, postage or part paid by voucher: one line for what's left to pay.
        $summary = $o->discount_pence || $o->member_pence || $o->points_pence || $o->voucher_pence || $o->post_pence;
        $session = $this->stripe($r)->checkout->sessions->create([
            'mode' => 'payment',
            'customer_email' => $o->email ?: null,
            'line_items' => $summary ? [['quantity' => 1, 'price_data' => ['currency' => \App\Support\Region::stripeCurrency($r), 'unit_amount' => $o->dueOnline(),
                'product_data' => ['name' => 'Order ' . $o->label() . ', ' . $r->name, 'description' => mb_substr($o->items->map(fn ($i) => $i->qty . ' × ' . $i->name)->implode(', ') . ' · ' . collect($o->adjustments())->map(fn ($a) => $a[0] . ' ' . Booking::money($a[1]))->implode(', '), 0, 480)]]]] : $o->items->map(fn ($i) => [
                'quantity' => $i->qty,
                'price_data' => ['currency' => \App\Support\Region::stripeCurrency($r), 'unit_amount' => $i->unit_pence, 'product_data' => ['name' => $i->name . ($i->options ? ' (' . implode(', ', $i->options) . ')' : '')]],
            ])->values()->when($o->delivery_fee_pence > 0, fn ($c) => $c->push(['quantity' => 1, 'price_data' => ['currency' => \App\Support\Region::stripeCurrency($r), 'unit_amount' => (int) $o->delivery_fee_pence, 'product_data' => ['name' => 'Delivery']]]))
                ->when($o->tip_pence > 0, fn ($c) => $c->push(['quantity' => 1, 'price_data' => ['currency' => \App\Support\Region::stripeCurrency($r), 'unit_amount' => (int) $o->tip_pence, 'product_data' => ['name' => 'Tip for the team']]]))->all(),
            'payment_intent_data' => [
                ...$this->route($r),
                'description' => 'Order ' . $o->label() . ', ' . $r->name,
                'metadata' => ['order_id' => $o->id],
            ],
            'metadata' => ['order_id' => $o->id, 'kind' => 'order'],
            'expires_at' => time() + 31 * 60,
            ...($elements
                ? ['ui_mode' => 'elements', 'return_url' => $back . '?session_id={CHECKOUT_SESSION_ID}']
                : ['success_url' => $back . '?session_id={CHECKOUT_SESSION_ID}', 'cancel_url' => $back . '?cancelled=1']),
        ]);
        $o->update(['stripe_session' => $session->id]);
        return $session;
    }

    /**
     * Payment fields on the leisure page itself (spa, golf, courts…): a Checkout Session for an appointment,
     * shown with Stripe Elements. Null if Stripe won't make one.
     */
    public function leisureElements(\App\Models\SpaAppointment|\Illuminate\Support\Collection $appts, string $back): ?array
    {
        // One appointment, or several booked together (the website's spa basket): one payment for them all.
        $list = $appts instanceof \App\Models\SpaAppointment ? collect([$appts]) : $appts->values();
        $a = $list->first();
        $r = $a->restaurant;
        $ids = $list->pluck('id')->implode(',');
        try {
            $s = $this->stripe($r)->checkout->sessions->create([
                'mode' => 'payment',
                'customer_email' => $a->email ?: null,
                'line_items' => $list->map(fn ($x) => ['quantity' => 1, 'price_data' => ['currency' => \App\Support\Region::stripeCurrency($r), 'unit_amount' => (int) $x->price_pence,
                    'product_data' => ['name' => $x->service->name . ($x->people > 1 ? ' for ' . $x->people : '') . ', ' . $r->name, 'description' => $x->starts_at->format(\App\Support\Region::fmt('D j M')) . ' at ' . $x->starts_at->format('H:i')]]])->all(),
                'payment_intent_data' => [...$this->route($r), 'description' => ($list->count() > 1 ? $list->count() . ' bookings' : $a->service->name) . ', ' . $r->name, 'metadata' => ['spa_appointment_id' => $a->id, 'spa_appointment_ids' => $ids]],
                'metadata' => ['spa_appointment_id' => $a->id, 'spa_appointment_ids' => $ids, 'kind' => 'leisure'],
                'expires_at' => time() + 31 * 60,
                'ui_mode' => 'elements',
                'return_url' => $back . (str_contains($back, '?') ? '&' : '?') . 'paid=' . $a->token . '&session_id={CHECKOUT_SESSION_ID}',
            ]);
        } catch (\Throwable $e) {
            report($e);
            return null;
        }
        $list->each(fn ($x) => $x->update(['stripe_session' => $s->id]));
        return ['secret' => $s->client_secret, 'pk' => $this->publishable($r), 'account' => $this->direct($r) ? $r->connect_id : null];
    }

    /** A paid leisure Checkout: mark the appointment paid and send the confirmations. Safe to call twice. */
    public function markLeisurePaid(array|object $session): ?\App\Models\SpaAppointment
    {
        $session = (array) (is_object($session) && method_exists($session, 'toArray') ? $session->toArray() : $session);
        // Several appointments paid together: each is marked paid in turn.
        $ids = array_filter(array_map('intval', explode(',', (string) ($session['metadata']['spa_appointment_ids'] ?? ''))));
        if (count($ids) > 1) {
            $first = null;
            foreach ($ids as $id) {
                $one = $session;
                $one['metadata']['spa_appointment_ids'] = '';
                $one['metadata']['spa_appointment_id'] = $id;
                $m = $this->markLeisurePaid($one);
                $first ??= $m;
            }
            return $first;
        }
        $a = \App\Models\SpaAppointment::find((int) ($session['metadata']['spa_appointment_id'] ?? 0));
        if (! $a || $a->paid || ($session['payment_status'] ?? '') !== 'paid' || $a->stripe_session !== ($session['id'] ?? null)) {
            return null;
        }
        $pi = $session['payment_intent'] ?? null;
        // Paid after the hold ran out: book it back in if the time is still free, and tell the team either way.
        $note = null;
        if ($a->status === 'cancelled') {
            $a->status = 'booked';
            $note = 'Paid online after the hold ran out: check the time is still free.';
        }
        $a->forceFill(['paid' => true, 'stripe_pi' => is_array($pi) ? $pi['id'] : $pi, 'notes' => trim(($a->notes ?? '') . ($note ? "\n" . $note : '')) ?: null])->save();
        \App\Support\LeisureMail::booked($a);
        return $a;
    }

    /** Holds for leisure bookings that were never paid for: let the time go after 35 minutes. */
    public function releaseLeisureHolds(): int
    {
        return \App\Models\SpaAppointment::where('status', 'booked')->where('paid', false)->whereNotNull('stripe_session')
            ->where('source', 'online')->where('created_at', '<', now()->subMinutes(35))->update(['status' => 'cancelled']);
    }

    /** A tip on its own, from the Tip the team page. */
    public function tipCheckout(\App\Models\Tip $t, string $back): string
    {
        $r = $t->restaurant;
        $session = $this->stripe($r)->checkout->sessions->create([
            'mode' => 'payment',
            'line_items' => [['quantity' => 1, 'price_data' => ['currency' => \App\Support\Region::stripeCurrency($r), 'unit_amount' => $t->amount_pence, 'product_data' => ['name' => 'Tip for ' . ($t->staff_name ?: 'the team') . ' at ' . $r->name]]]],
            'payment_intent_data' => [...$this->route($r), 'description' => 'Tip, ' . $r->name, 'metadata' => ['tip_id' => $t->id]],
            'metadata' => ['tip_id' => $t->id, 'kind' => 'tip'],
            'expires_at' => time() + 31 * 60,
            'success_url' => $back . '?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => $back . '?cancelled=1',
        ]);
        $t->update(['stripe_session' => $session->id]);
        return $session->url;
    }

    public function markTipPaid(array|object $session): ?\App\Models\Tip
    {
        $session = (array) (is_object($session) && method_exists($session, 'toArray') ? $session->toArray() : $session);
        $t = \App\Models\Tip::find((int) ($session['metadata']['tip_id'] ?? 0));
        if (! $t || $t->status !== 'pending_payment' || ($session['payment_status'] ?? '') !== 'paid' || $t->stripe_session !== ($session['id'] ?? null)) {
            return null;
        }
        $pi = $session['payment_intent'] ?? null;
        $t->forceFill(['status' => 'paid', 'paid_at' => now(), 'stripe_pi' => is_array($pi) ? $pi['id'] : $pi])->save();
        return $t;
    }

    /** A guest paying a till bill from their phone, with an optional tip. */
    public function billCheckout(\App\Models\Check $c, int $tip, string $back): string
    {
        $r = $c->restaurant;
        $due = $c->due();
        $lines = [['quantity' => 1, 'price_data' => ['currency' => \App\Support\Region::stripeCurrency($r), 'unit_amount' => $due, 'product_data' => ['name' => 'Your bill at ' . $r->name . ' (' . $c->label() . ')']]]];
        if ($tip > 0) {
            $lines[] = ['quantity' => 1, 'price_data' => ['currency' => \App\Support\Region::stripeCurrency($r), 'unit_amount' => $tip, 'product_data' => ['name' => 'Tip for the team']]];
        }
        $session = $this->stripe($r)->checkout->sessions->create([
            'mode' => 'payment',
            'line_items' => $lines,
            'payment_intent_data' => [...$this->route($r), 'description' => 'Bill #' . $c->number . ', ' . $r->name, 'metadata' => ['check_id' => $c->id]],
            'metadata' => ['check_id' => $c->id, 'kind' => 'bill', 'amount' => $due, 'tip' => $tip],
            'expires_at' => time() + 31 * 60,
            'success_url' => $back . '?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => $back . '?cancelled=1',
        ]);
        return $session->url;
    }

    /** Safe to call twice: one payment per Stripe payment. */
    public function markBillPaid(array|object $session): ?\App\Models\Check
    {
        $session = (array) (is_object($session) && method_exists($session, 'toArray') ? $session->toArray() : $session);
        $c = \App\Models\Check::find((int) ($session['metadata']['check_id'] ?? 0));
        if (! $c || ($session['payment_status'] ?? '') !== 'paid') {
            return null;
        }
        $pi = $session['payment_intent'] ?? null;
        $pi = is_array($pi) ? $pi['id'] : $pi;
        if ($pi && $c->payments()->where('stripe_pi', $pi)->exists()) {
            return $c;
        }
        app(\App\Services\Till::class)->pay($c, null, 'stripe', (int) ($session['metadata']['amount'] ?? 0), (int) ($session['metadata']['tip'] ?? 0), null, $pi);
        return $c->fresh();
    }

    /** A paid order goes to the kitchen. Safe to call twice. */
    public function markOrderPaid(array|object $session): ?\App\Models\Order
    {
        $session = (array) (is_object($session) && method_exists($session, 'toArray') ? $session->toArray() : $session);
        $o = \App\Models\Order::find((int) ($session['metadata']['order_id'] ?? 0));
        if (! $o || $o->status !== 'pending_payment' || ($session['payment_status'] ?? '') !== 'paid' || $o->stripe_session !== ($session['id'] ?? null)) {
            return null;
        }
        $pi = $session['payment_intent'] ?? null;
        $o->forceFill(['status' => 'new', 'paid' => 'paid', 'placed_at' => now(), 'stripe_pi' => is_array($pi) ? $pi['id'] : $pi])->save();
        app(Checkout::class)->settle($o);
        app(Notifier::class)->orderPlaced($o);
        app(Inventory::class)->orderPlaced($o->load('items'));
        try {
            app(Loyalty::class)->orderPaid($o);
        } catch (\Throwable $e) {
            report($e);
        }
        return $o;
    }

    // ---- Rooms & stays ------------------------------------------------------

    /** Pays for a stay (deposit, in full, or the balance) by Stripe Checkout, into the restaurant's account. */
    public function stayCheckout(\App\Models\Stay $s, int $amount, string $what, int $damage = 0): string
    {
        $r = $s->restaurant;
        $cur = \App\Support\Region::stripeCurrency($r);
        $lines = [];
        if ($amount > 0) {
            $lines[] = ['quantity' => 1, 'price_data' => ['currency' => $cur, 'unit_amount' => $amount, 'product_data' => ['name' => $what . ': ' . $s->type->name . ', ' . $r->name . ', ' . $s->dates()]]];
        }
        // A holiday let's refundable damage deposit: held, and returned after the stay.
        if ($damage > 0) {
            $lines[] = ['quantity' => 1, 'price_data' => ['currency' => $cur, 'unit_amount' => $damage, 'product_data' => ['name' => 'Refundable damage deposit: ' . $s->type->name]]];
        }
        $session = $this->stripe($r)->checkout->sessions->create([
            'mode' => 'payment',
            'customer_email' => $s->email ?: null,
            'line_items' => $lines,
            'payment_intent_data' => [
                ...$this->route($r),
                'description' => $what . ', ' . $r->name . ' (' . $s->ref . ')', 'metadata' => ['stay_id' => $s->id],
            ],
            'metadata' => ['stay_id' => $s->id, 'kind' => 'stay', 'what' => $what, 'damage' => $damage],
            'expires_at' => time() + 31 * 60,
            'success_url' => $s->manageUrl() . '?paid=1',
            'cancel_url' => $s->manageUrl() . '?unpaid=1',
        ]);
        $s->update(['stripe_session' => $session->id]);
        return $session->url;
    }

    /**
     * Saves the guest's card to guarantee the stay (nothing charged now). The card is kept on the venue's own
     * Stripe account (or BookSuite's, for older Express accounts), ready for a later charge.
     */
    public function stayGuarantee(\App\Models\Stay $s): string
    {
        $s->stripe_customer ??= $this->stripe($s->restaurant)->customers->create(['email' => $s->email ?: null, 'name' => $s->name, 'metadata' => ['stay_id' => $s->id]])->id;
        $s->save();
        $session = $this->stripe($s->restaurant)->checkout->sessions->create([
            'mode' => 'setup', 'customer' => $s->stripe_customer, 'currency' => \App\Support\Region::stripeCurrency($s->restaurant),
            'setup_intent_data' => ['metadata' => ['stay_id' => $s->id]],
            'metadata' => ['stay_id' => $s->id, 'kind' => 'stay_setup'],
            'expires_at' => time() + 31 * 60,
            'success_url' => $s->manageUrl() . '?saved=1',
            'cancel_url' => $s->manageUrl() . '?unpaid=1',
        ]);
        $s->update(['stripe_session' => $session->id]);
        return $session->url;
    }

    /**
     * One card payment for several rooms booked together (or one). $due: [stay id => pence due now].
     * With $saveCard the card is also kept, to guarantee rooms that take nothing now.
     */
    /** One payment for the rooms, and for any treatments booked with them ($spa: appointments paid online). */
    public function basketCheckout(array $stays, array $due, bool $saveCard = false, array $spa = []): string
    {
        $first = $stays[0];
        $r = $first->restaurant;
        $total = array_sum($due);
        $customer = $saveCard ? $this->stayCustomer($stays) : null;
        $session = $this->stripe($r)->checkout->sessions->create(array_filter([
            'mode' => 'payment',
            'customer' => $customer, 'customer_email' => $customer ? null : ($first->email ?: null),
            'line_items' => collect($stays)->filter(fn ($s) => ($due[$s->id] ?? 0) > 0)->map(fn ($s) => ['quantity' => 1, 'price_data' => ['currency' => \App\Support\Region::stripeCurrency($r), 'unit_amount' => $due[$s->id],
                'product_data' => ['name' => ($s->pay_mode === 'full' ? 'Paid in full' : 'Deposit') . ': ' . $s->type->name . ', ' . $s->dates()]]])->values()
                ->merge($this->spaLines($r, $spa))->all(),
            'payment_intent_data' => array_filter([
                ...$this->route($r),
                'description' => 'Stay at ' . $r->name . ' (' . collect($stays)->pluck('ref')->implode(', ') . ')' . ($spa ? ' with ' . count($spa) . ' treatment' . (count($spa) > 1 ? 's' : '') : ''),
                'metadata' => $this->basketMeta($stays, $due, $spa),
                'setup_future_usage' => $saveCard ? 'off_session' : null,
            ]),
            'metadata' => ['kind' => 'stay', 'what' => 'Deposit'] + $this->basketMeta($stays, $due, $spa),
            'expires_at' => time() + 31 * 60,
            'success_url' => $first->manageUrl() . '?paid=1',
            'cancel_url' => $first->manageUrl() . '?unpaid=1',
        ]));
        foreach ($stays as $s) {
            $s->update(['stripe_session' => $session->id] + ($customer ? ['stripe_customer' => $customer] : []));
        }
        foreach ($spa as $a) {
            $a->update(['stripe_session' => $session->id]);
        }
        return $session->url;
    }

    /**
     * The website's one checkout: a single payment for everything in the basket. $p holds what was booked and is waiting:
     * stays + due (pence per stay), spa (appointments), order (with what's due on it), vouchers, bookings (table deposits).
     * Each is confirmed by markBasketPaid once the payment has gone through.
     */
    public function basketAll(Restaurant $r, string $email, array $p, string $back): string
    {
        $cur = \App\Support\Region::stripeCurrency($r);
        $line = fn (int $pence, string $name, ?string $desc = null) => ['quantity' => 1, 'price_data' => ['currency' => $cur, 'unit_amount' => $pence, 'product_data' => array_filter(['name' => $name, 'description' => $desc])]];
        $lines = [];
        foreach ($p['stays'] ?? [] as $st) {
            if (($p['due'][$st->id] ?? 0) > 0) { $lines[] = $line($p['due'][$st->id], ($st->pay_mode === 'full' ? 'Paid in full' : 'Deposit') . ': ' . $st->type->name, $st->dates()); }
        }
        $lines = array_merge($lines, $this->spaLines($r, $p['spa'] ?? []));
        if (! empty($p['order'])) {
            $o = $p['order'];
            $lines[] = $line($o->dueOnline(), 'Order ' . $o->label(), mb_substr($o->items->map(fn ($i) => $i->qty . ' × ' . $i->name)->implode(', '), 0, 300) ?: null);
        }
        foreach ($p['vouchers'] ?? [] as $v) { $lines[] = $line((int) $v->value_pence, 'Gift voucher: ' . $v->label()); }
        foreach ($p['bookings'] ?? [] as $b) { $lines[] = $line((int) $b->deposit_pence, ($b->event_id ? 'Tickets: ' . $b->event->title : 'Table deposit') , $b->when()); }
        $meta = ['kind' => 'basket', 'restaurant_id' => (string) $r->id]
            + (! empty($p['stays']) ? $this->basketMeta($p['stays'], $p['due'] ?? [], $p['spa'] ?? []) : ['spa_appointment_ids' => implode(',', array_map(fn ($a) => $a->id, $p['spa'] ?? []))])
            + array_filter(['order_id' => ! empty($p['order']) ? (string) $p['order']->id : null,
                'voucher_ids' => implode(',', array_map(fn ($v) => $v->id, $p['vouchers'] ?? [])),
                'booking_ids' => implode(',', array_map(fn ($b) => $b->id, $p['bookings'] ?? []))]);
        $meta = array_filter($meta, fn ($v) => $v !== '' && $v !== null);
        $session = $this->stripe($r)->checkout->sessions->create([
            'mode' => 'payment',
            'customer_email' => $email ?: null,
            'line_items' => array_values($lines),
            'payment_intent_data' => [...$this->route($r), 'description' => 'Booking at ' . $r->name, 'metadata' => $meta],
            'metadata' => $meta,
            'expires_at' => time() + 31 * 60,
            'success_url' => $back . (str_contains($back, '?') ? '&' : '?') . 'paid=1&session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => $back . (str_contains($back, '?') ? '&' : '?') . 'cancelled=1',
        ]);
        foreach (array_merge($p['stays'] ?? [], $p['spa'] ?? [], $p['vouchers'] ?? [], $p['bookings'] ?? [], array_filter([$p['order'] ?? null])) as $x) {
            $x->update(['stripe_session' => $session->id]);
        }
        return $session->url;
    }

    /** The one checkout's payment has gone through: confirm each thing it paid for, as its own payment would. Safe to call twice. */
    public function markBasketPaid(array|object $session): void
    {
        $session = (array) (is_object($session) && method_exists($session, 'toArray') ? $session->toArray() : $session);
        if (($session['payment_status'] ?? '') !== 'paid') {
            return;
        }
        $m = (array) ($session['metadata'] ?? []);
        $one = fn (array $meta) => array_merge($session, ['metadata' => $meta]);
        if (! empty($m['stay_ids'])) {
            $this->markStayPaid($one(array_intersect_key($m, array_flip(['stay_id', 'stay_ids', 'amounts', 'spa_appointment_ids'])) + ['kind' => 'stay', 'what' => 'Deposit']));
        } elseif (! empty($m['spa_appointment_ids'])) {
            $pi = $session['payment_intent'] ?? null;
            $this->paySpa($m, (string) ($session['id'] ?? ''), is_array($pi) ? ($pi['id'] ?? null) : $pi);
        }
        if (! empty($m['order_id'])) {
            $this->markOrderPaid($one(['order_id' => $m['order_id'], 'kind' => 'order']));
        }
        foreach (array_filter(explode(',', (string) ($m['voucher_ids'] ?? ''))) as $id) {
            $this->markVoucherPaid($one(['voucher_id' => $id, 'kind' => 'voucher']));
        }
        foreach (array_filter(explode(',', (string) ($m['booking_ids'] ?? ''))) as $id) {
            $this->markPaid($one(['booking_id' => $id, 'kind' => 'deposit']));
        }
    }

    /** Checkout lines for treatments paid along with a stay. */
    private function spaLines(Restaurant $r, array $spa): array
    {
        return array_map(fn ($a) => ['quantity' => 1, 'price_data' => ['currency' => \App\Support\Region::stripeCurrency($r), 'unit_amount' => (int) $a->price_pence,
            'product_data' => ['name' => $a->service->name . ($a->people > 1 ? ' for ' . $a->people : ''), 'description' => $a->starts_at->format(\App\Support\Region::fmt('D j M')) . ' at ' . $a->starts_at->format('H:i')]]], $spa);
    }

    /** Treatments paid with a stay: marked paid once the payment ($ref: the Checkout or the payment) has gone through, and confirmed. */
    private function paySpa(array $meta, string $ref, ?string $pi): void
    {
        $ids = array_filter(array_map('intval', explode(',', (string) ($meta['spa_appointment_ids'] ?? ''))));
        foreach ($ids as $id) {
            $a = \App\Models\SpaAppointment::find($id);
            if (! $a || $a->paid || $a->stripe_session !== $ref) {
                continue;
            }
            $note = $a->status === 'cancelled' ? 'Paid online after the hold ran out: check the time is still free.' : null;
            $a->forceFill(['paid' => true, 'status' => $a->status === 'cancelled' ? 'booked' : $a->status, 'stripe_pi' => $pi,
                'notes' => trim(($a->notes ?? '') . ($note ? "\n" . $note : '')) ?: null])->save();
            \App\Support\LeisureMail::booked($a);
        }
    }

    /** Saves a card to guarantee several rooms at once (nothing charged now). */
    public function basketGuarantee(array $stays): string
    {
        $first = $stays[0];
        $customer = $this->stayCustomer($stays);
        $session = $this->stripe($first->restaurant)->checkout->sessions->create([
            'mode' => 'setup', 'customer' => $customer, 'currency' => \App\Support\Region::stripeCurrency($first->restaurant),
            'setup_intent_data' => ['metadata' => $this->basketMeta($stays, [])],
            'metadata' => ['kind' => 'stay_setup'] + $this->basketMeta($stays, []),
            'expires_at' => time() + 31 * 60,
            'success_url' => $first->manageUrl() . '?saved=1',
            'cancel_url' => $first->manageUrl() . '?unpaid=1',
        ]);
        foreach ($stays as $s) {
            $s->update(['stripe_session' => $session->id, 'stripe_customer' => $customer]);
        }
        return $session->url;
    }

    /**
     * Apple Pay and Google Pay only show on web addresses registered with Stripe: BookSuite's own, for the platform
     * and for the restaurant's account (payments are made on its behalf). Done once per restaurant; true when it's done.
     */
    public function walletDomain(\App\Models\Restaurant $r): bool
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST);
        if (! $host || ! $r->connect_id) {
            return false;
        }
        if ($r->setting('wallet_domain') === $host) {
            return true;
        }
        $ok = true;
        // Direct payments: the venue's own account. Older Express accounts: BookSuite's account and theirs.
        $clients = $this->direct($r) ? [$this->stripe($r)] : [$this->platform($r), new StripeClient(['api_key' => $this->secret($r), 'stripe_account' => $r->connect_id])];
        foreach ($clients as $client) {
            try {
                $client->paymentMethodDomains->create(['domain_name' => $host]);
            } catch (\Stripe\Exception\InvalidRequestException $e) {
                // Already registered is fine.
                if (! str_contains(strtolower($e->getMessage()), 'already')) {
                    $ok = false;
                    report($e);
                }
            } catch (\Throwable $e) {
                $ok = false;
                report($e);
            }
        }
        if ($ok) {
            $r->settings = array_merge($r->settings ?? [], ['wallet_domain' => $host]);
            $r->saveQuietly();
        }
        return $ok;
    }

    /** Apple Pay or Google Pay on the checkout page: a payment for the browser to confirm. */
    public function basketIntent(array $stays, array $due, bool $saveCard = false, array $spa = []): array
    {
        $first = $stays[0];
        $r = $first->restaurant;
        $customer = $saveCard ? $this->stayCustomer($stays) : null;
        $pi = $this->stripe($r)->paymentIntents->create(array_filter([
            'amount' => array_sum($due) + array_sum(array_map(fn ($a) => (int) $a->price_pence, $spa)), 'currency' => \App\Support\Region::stripeCurrency($r),
            'automatic_payment_methods' => ['enabled' => true],
            ...$this->route($r),
            'customer' => $customer, 'setup_future_usage' => $saveCard ? 'off_session' : null,
            'receipt_email' => $first->email ?: null,
            'description' => 'Stay at ' . $r->name . ' (' . collect($stays)->pluck('ref')->implode(', ') . ')',
            'metadata' => ['kind' => 'stay_intent'] + $this->basketMeta($stays, $due, $spa),
        ]));
        foreach ($stays as $s) {
            $s->update(['stripe_session' => $pi->id] + ($customer ? ['stripe_customer' => $customer] : []));
        }
        foreach ($spa as $a) {
            $a->update(['stripe_session' => $pi->id]);
        }
        return ['secret' => $pi->client_secret, 'id' => $pi->id];
    }

    /** Records an Apple Pay / Google Pay payment once Stripe says it went through (from the webhook, the return page, or the clock). */
    public function markIntentPaid(string|array|object $pi, ?Restaurant $r = null): array
    {
        if (is_string($pi)) {
            $pi = $this->stripe($r)->paymentIntents->retrieve($pi);
        }
        $pi = (array) (is_object($pi) && method_exists($pi, 'toArray') ? $pi->toArray() : $pi);
        if (($pi['status'] ?? '') !== 'succeeded' || ($pi['metadata']['kind'] ?? '') !== 'stay_intent') {
            return [];
        }
        $this->paySpa($pi['metadata'], $pi['id'], $pi['id']);
        return $this->payStays($pi['metadata'], $pi['id'], (int) $pi['amount_received'], $pi['payment_method'] ?? null, 'Apple Pay / Google Pay');
    }

    /** stay_ids "1,2", amounts "5000,3000" (pence due now for each). */
    private function basketMeta(array $stays, array $due, array $spa = []): array
    {
        return ['stay_id' => (string) $stays[0]->id, 'stay_ids' => collect($stays)->pluck('id')->implode(','),
            'amounts' => collect($stays)->map(fn ($s) => (int) ($due[$s->id] ?? 0))->implode(',')]
            + ($spa ? ['spa_appointment_ids' => implode(',', array_map(fn ($a) => $a->id, $spa))] : []);
    }

    private function stayCustomer(array $stays): string
    {
        $first = $stays[0];
        $id = $first->stripe_customer ?: $this->stripe($first->restaurant)->customers->create(['email' => $first->email ?: null, 'name' => $first->name, 'metadata' => ['stay_id' => $first->id]])->id;
        return $id;
    }

    /** Shares one payment out to the stays it was for, confirms them and keeps the card where it was saved. */
    private function payStays(array $meta, string $pi, int $received, ?string $pm, string $how): array
    {
        $ids = array_values(array_filter(array_map('intval', explode(',', (string) ($meta['stay_ids'] ?? $meta['stay_id'] ?? '')))));
        $amounts = array_map('intval', explode(',', (string) ($meta['amounts'] ?? '')));
        $out = [];
        foreach ($ids as $i => $id) {
            $s = \App\Models\Stay::find($id);
            if (! $s) {
                continue;
            }
            // One room on its own takes the whole payment; with treatments paid too, each takes its own share.
            $amt = count($ids) === 1 && empty($meta['spa_appointment_ids']) ? $received : ($amounts[$i] ?? 0);
            if ($amt > 0 && ! $s->charges()->where('stripe_pi', $pi)->exists()) {
                $s->charges()->create(['kind' => 'payment', 'description' => ($meta['what'] ?? 'Deposit') . ' by ' . $how, 'amount_pence' => $amt, 'method' => 'stripe', 'stripe_pi' => $pi]);
            }
            $was = $s->status;
            if (in_array($s->status, ['awaiting_payment', 'expired'], true)) {
                $s->update(['status' => 'confirmed', 'hold_until' => null]);
            }
            $s->update(array_filter(['paid_pence' => $s->fresh()->load('charges')->paid(), 'stripe_pm' => $pm ?: null]));
            if (in_array($was, ['awaiting_payment', 'expired'], true)) {
                app(StayMail::class)->confirmed($s->fresh());
            }
            $out[] = $s;
        }
        return $out;
    }

    public function markStayPaid(array|object $session): ?\App\Models\Stay
    {
        $session = (array) (is_object($session) && method_exists($session, 'toArray') ? $session->toArray() : $session);
        $pi = $session['payment_intent'] ?? null;
        // Several rooms paid together.
        if (! empty($session['metadata']['stay_ids']) && ($session['payment_status'] ?? '') === 'paid') {
            $pid = is_string($pi) ? $pi : ($pi['id'] ?? '');
            $pm = null;
            try {
                $pm = $this->stripe(\App\Models\Stay::find((int) ($session['metadata']['stay_id'] ?? 0))?->restaurant)->paymentIntents->retrieve($pid)->payment_method;
            } catch (\Throwable) {
            }
            $this->paySpa($session['metadata'], (string) ($session['id'] ?? ''), $pid ?: null);
            return $this->payStays($session['metadata'], $pid, (int) ($session['amount_total'] ?? 0), is_string($pm) ? $pm : null, 'card online')[0] ?? null;
        }
        $s = \App\Models\Stay::find($session['metadata']['stay_id'] ?? 0);
        $piId = is_string($pi) ? $pi : ($pi['id'] ?? null);
        if (! $s || ($session['payment_status'] ?? '') !== 'paid' || ($piId && ($s->charges()->where('stripe_pi', $piId)->exists() || $s->damage_pi === $piId))) {
            return $s;
        }
        // The damage deposit is held apart from the stay's bill.
        $damage = max(0, min((int) ($session['metadata']['damage'] ?? 0), (int) ($session['amount_total'] ?? 0)));
        if ($damage > 0) {
            $s->forceFill(['damage_held_pence' => $s->damage_held_pence + $damage, 'damage_status' => 'held', 'damage_pi' => is_string($pi) ? $pi : ($pi['id'] ?? null)])->save();
        }
        if ((int) ($session['amount_total'] ?? 0) - $damage > 0) {
        $s->charges()->create(['kind' => 'payment', 'description' => ($session['metadata']['what'] ?? 'Payment') . ' by card online', 'amount_pence' => (int) ($session['amount_total'] ?? 0) - $damage, 'method' => 'stripe', 'stripe_pi' => $pi]);
        }
        $was = $s->status;
        if (in_array($s->status, ['awaiting_payment', 'expired'], true)) {
            $s->update(['status' => 'confirmed', 'hold_until' => null]);
        }
        $s->update(['paid_pence' => $s->fresh()->load('charges')->paid()]);
        if (in_array($was, ['awaiting_payment', 'expired'], true)) {
            app(StayMail::class)->confirmed($s->fresh());
        }
        return $s;
    }

    public function markStaySaved(array|object $session): ?\App\Models\Stay
    {
        $session = (array) (is_object($session) && method_exists($session, 'toArray') ? $session->toArray() : $session);
        $s = \App\Models\Stay::find($session['metadata']['stay_id'] ?? 0);
        if (! $s || ($session['status'] ?? '') !== 'complete' || empty($session['setup_intent'])) {
            return $s;
        }
        $si = $this->stripe($s->restaurant)->setupIntents->retrieve(is_string($session['setup_intent']) ? $session['setup_intent'] : $session['setup_intent']['id']);
        // Several rooms guaranteed with one card.
        foreach (array_filter(array_map('intval', explode(',', (string) ($session['metadata']['stay_ids'] ?? '')))) as $id) {
            $o = \App\Models\Stay::find($id);
            if ($o && $o->id !== $s->id) {
                $wasO = $o->status;
                $o->update(['stripe_pm' => $si->payment_method, 'stripe_customer' => $session['customer'] ?? $o->stripe_customer, 'status' => in_array($o->status, ['awaiting_payment', 'expired'], true) ? 'confirmed' : $o->status, 'hold_until' => null]);
                if (in_array($wasO, ['awaiting_payment', 'expired'], true)) {
                    app(StayMail::class)->confirmed($o->fresh());
                }
            }
        }
        $was = $s->status;
        $s->update(['stripe_pm' => $si->payment_method, 'status' => $s->status === 'awaiting_payment' || $s->status === 'expired' ? 'confirmed' : $s->status, 'hold_until' => null]);
        if (in_array($was, ['awaiting_payment', 'expired'], true)) {
            app(StayMail::class)->confirmed($s->fresh());
        }
        return $s;
    }

    /** Charges the card a guest saved (no-show, late cancellation, or the bill at check-out). */
    public function chargeSavedCard(\App\Models\Stay $s, int $amount, string $what): void
    {
        if (! $s->stripe_customer || ! $s->stripe_pm) {
            throw new \RuntimeException('There’s no card saved for this stay.');
        }
        $r = $s->restaurant;
        try {
            $pi = $this->stripe($r)->paymentIntents->create([
                'amount' => $amount, 'currency' => \App\Support\Region::stripeCurrency($r), 'customer' => $s->stripe_customer, 'payment_method' => $s->stripe_pm,
                'off_session' => true, 'confirm' => true,
                ...$this->route($r),
                'description' => $what . ', ' . $r->name . ' (' . $s->ref . ')', 'metadata' => ['stay_id' => $s->id],
            ]);
        } catch (\Stripe\Exception\CardException $e) {
            throw new \RuntimeException('The card was declined: ' . $e->getMessage());
        }
        $s->charges()->create(['kind' => 'payment', 'description' => $what . ' (saved card)', 'amount_pence' => $amount, 'method' => 'stripe', 'stripe_pi' => $pi->id]);
        $s->update(['paid_pence' => $s->fresh()->load('charges')->paid()]);
    }

    /** Refunds a card payment taken online for a stay. */
    public function refundStay(\App\Models\StayCharge $c, int $amount): bool
    {
        if (! $c->stripe_pi || ! $this->enabled($c->stay->restaurant)) {
            return false;
        }
        try {
            $r = $c->stay->restaurant;
            $this->stripe($r)->refunds->create([...$this->refundExtra($r), 'payment_intent' => $c->stripe_pi, 'amount' => $amount, 'metadata' => ['stay_id' => $c->stay_id]]);
            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /** Refunds a card-paid order, in full or part (pence). False when there's no card payment to refund. */
    public function refundOrder(\App\Models\Order $o, int $amount): bool
    {
        $r = $o->restaurant;
        if (! $o->stripe_pi || ! $this->enabled($r) || $amount <= 0) {
            return false;
        }
        $this->stripe($r)->refunds->create([...$this->refundExtra($r), 'payment_intent' => $o->stripe_pi, 'amount' => $amount, 'metadata' => ['order_id' => $o->id]]);
        return true;
    }

    public function refund(Booking $b): bool
    {
        if (! $b->stripe_pi || ! $this->enabled($b->restaurant)) {
            return false;
        }
        try {
            $this->stripe($b->restaurant)->refunds->create([...$this->refundExtra($b->restaurant), 'payment_intent' => $b->stripe_pi, 'metadata' => ['booking_id' => $b->id]]);
            return true;
        } catch (\Throwable) {
            return false;
        }
    }
}
