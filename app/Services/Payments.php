<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Restaurant;
use Stripe\StripeClient;

/**
 * Deposits through Stripe Connect: each restaurant connects its own Stripe account and deposits
 * go straight to it.
 */
class Payments
{
    public function stripe(): ?StripeClient
    {
        $key = config('cashier.secret');
        return $key ? new StripeClient($key) : null;
    }

    public function enabled(): bool
    {
        return (bool) config('cashier.secret');
    }

    /** Link to Stripe's onboarding for the restaurant's own account. */
    public function connectLink(Restaurant $r, string $returnUrl): string
    {
        $s = $this->stripe();
        if (! $r->connect_id) {
            $acct = $s->accounts->create([
                'type' => 'express',
                'country' => \App\Support\Region::of($r)['code'],
                'email' => $r->stripeEmail(),
                'capabilities' => ['card_payments' => ['requested' => true], 'transfers' => ['requested' => true]],
                'business_profile' => ['name' => $r->name, 'mcc' => '5812', 'url' => $r->website ?: $r->publicUrl()],
                'metadata' => ['restaurant_id' => $r->id],
            ]);
            $r->connect_id = $acct->id;
            $r->save();
        }
        return $s->accountLinks->create([
            'account' => $r->connect_id,
            'refresh_url' => $returnUrl . '?connect=again',
            'return_url' => $returnUrl . '?connect=back',
            'type' => 'account_onboarding',
        ])->url;
    }

    public function refreshConnect(Restaurant $r): bool
    {
        if (! $r->connect_id || ! $this->enabled()) {
            return false;
        }
        try {
            $a = $this->stripe()->accounts->retrieve($r->connect_id);
            $r->connect_ready = (bool) $a->charges_enabled;
            $r->save();
        } catch (\Throwable) {
        }
        return $r->connect_ready;
    }

    public function dashboardLink(Restaurant $r): string
    {
        return $this->stripe()->accounts->createLoginLink($r->connect_id)->url;
    }

    /** Stripe Checkout for a booking's deposit. */
    public function checkout(Booking $b): string
    {
        $r = $b->restaurant;
        $session = $this->stripe()->checkout->sessions->create([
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
                'transfer_data' => ['destination' => $r->connect_id],
                'on_behalf_of' => $r->connect_id,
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
        $session = $this->stripe()->checkout->sessions->create([
            'mode' => 'payment',
            'customer_email' => $v->buyer_email,
            'line_items' => [[
                'quantity' => 1,
                'price_data' => ['currency' => \App\Support\Region::stripeCurrency($r), 'unit_amount' => $v->value_pence, 'product_data' => ['name' => 'Gift voucher: ' . $v->label() . ', ' . $r->name]],
            ]],
            'payment_intent_data' => [
                'transfer_data' => ['destination' => $r->connect_id],
                'on_behalf_of' => $r->connect_id,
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

    /** Stripe Checkout for a food order. */
    public function orderCheckout(\App\Models\Order $o, ?string $back = null): string
    {
        $r = $o->restaurant;
        $back ??= $o->url();
        $session = $this->stripe()->checkout->sessions->create([
            'mode' => 'payment',
            'customer_email' => $o->email ?: null,
            'line_items' => $o->items->map(fn ($i) => [
                'quantity' => $i->qty,
                'price_data' => ['currency' => \App\Support\Region::stripeCurrency($r), 'unit_amount' => $i->unit_pence, 'product_data' => ['name' => $i->name . ($i->options ? ' (' . implode(', ', $i->options) . ')' : '')]],
            ])->values()->when($o->delivery_fee_pence > 0, fn ($c) => $c->push(['quantity' => 1, 'price_data' => ['currency' => \App\Support\Region::stripeCurrency($r), 'unit_amount' => (int) $o->delivery_fee_pence, 'product_data' => ['name' => 'Delivery']]]))
                ->when($o->tip_pence > 0, fn ($c) => $c->push(['quantity' => 1, 'price_data' => ['currency' => \App\Support\Region::stripeCurrency($r), 'unit_amount' => (int) $o->tip_pence, 'product_data' => ['name' => 'Tip for the team']]]))->all(),
            'payment_intent_data' => [
                'transfer_data' => ['destination' => $r->connect_id],
                'on_behalf_of' => $r->connect_id,
                'description' => 'Order ' . $o->label() . ', ' . $r->name,
                'metadata' => ['order_id' => $o->id],
            ],
            'metadata' => ['order_id' => $o->id, 'kind' => 'order'],
            'expires_at' => time() + 31 * 60,
            'success_url' => $back . '?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => $back . '?cancelled=1',
        ]);
        $o->update(['stripe_session' => $session->id]);
        return $session->url;
    }

    /** A tip on its own, from the Tip the team page. */
    public function tipCheckout(\App\Models\Tip $t, string $back): string
    {
        $r = $t->restaurant;
        $session = $this->stripe()->checkout->sessions->create([
            'mode' => 'payment',
            'line_items' => [['quantity' => 1, 'price_data' => ['currency' => \App\Support\Region::stripeCurrency($r), 'unit_amount' => $t->amount_pence, 'product_data' => ['name' => 'Tip for ' . ($t->staff_name ?: 'the team') . ' at ' . $r->name]]]],
            'payment_intent_data' => ['transfer_data' => ['destination' => $r->connect_id], 'on_behalf_of' => $r->connect_id, 'description' => 'Tip, ' . $r->name, 'metadata' => ['tip_id' => $t->id]],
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
        $session = $this->stripe()->checkout->sessions->create([
            'mode' => 'payment',
            'line_items' => $lines,
            'payment_intent_data' => ['transfer_data' => ['destination' => $r->connect_id], 'on_behalf_of' => $r->connect_id, 'description' => 'Bill #' . $c->number . ', ' . $r->name, 'metadata' => ['check_id' => $c->id]],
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
        $session = $this->stripe()->checkout->sessions->create([
            'mode' => 'payment',
            'customer_email' => $s->email ?: null,
            'line_items' => $lines,
            'payment_intent_data' => [
                'transfer_data' => ['destination' => $r->connect_id], 'on_behalf_of' => $r->connect_id,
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
     * Saves the guest's card to guarantee the stay (nothing charged now). The card is kept on BookSuite's
     * Stripe account and any later charge is paid on to the restaurant, as with every other payment.
     */
    public function stayGuarantee(\App\Models\Stay $s): string
    {
        $s->stripe_customer ??= $this->stripe()->customers->create(['email' => $s->email ?: null, 'name' => $s->name, 'metadata' => ['stay_id' => $s->id]])->id;
        $s->save();
        $session = $this->stripe()->checkout->sessions->create([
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
    public function basketCheckout(array $stays, array $due, bool $saveCard = false): string
    {
        $first = $stays[0];
        $r = $first->restaurant;
        $total = array_sum($due);
        $customer = $saveCard ? $this->stayCustomer($stays) : null;
        $session = $this->stripe()->checkout->sessions->create(array_filter([
            'mode' => 'payment',
            'customer' => $customer, 'customer_email' => $customer ? null : ($first->email ?: null),
            'line_items' => collect($stays)->filter(fn ($s) => ($due[$s->id] ?? 0) > 0)->map(fn ($s) => ['quantity' => 1, 'price_data' => ['currency' => \App\Support\Region::stripeCurrency($r), 'unit_amount' => $due[$s->id],
                'product_data' => ['name' => ($s->pay_mode === 'full' ? 'Paid in full' : 'Deposit') . ': ' . $s->type->name . ', ' . $s->dates()]]])->values()->all(),
            'payment_intent_data' => array_filter([
                'transfer_data' => ['destination' => $r->connect_id], 'on_behalf_of' => $r->connect_id,
                'description' => 'Stay at ' . $r->name . ' (' . collect($stays)->pluck('ref')->implode(', ') . ')',
                'metadata' => $this->basketMeta($stays, $due),
                'setup_future_usage' => $saveCard ? 'off_session' : null,
            ]),
            'metadata' => ['kind' => 'stay', 'what' => 'Deposit'] + $this->basketMeta($stays, $due),
            'expires_at' => time() + 31 * 60,
            'success_url' => $first->manageUrl() . '?paid=1',
            'cancel_url' => $first->manageUrl() . '?unpaid=1',
        ]));
        foreach ($stays as $s) {
            $s->update(['stripe_session' => $session->id] + ($customer ? ['stripe_customer' => $customer] : []));
        }
        return $session->url;
    }

    /** Saves a card to guarantee several rooms at once (nothing charged now). */
    public function basketGuarantee(array $stays): string
    {
        $first = $stays[0];
        $customer = $this->stayCustomer($stays);
        $session = $this->stripe()->checkout->sessions->create([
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
        foreach ([[], ['stripe_account' => $r->connect_id]] as $opts) {
            try {
                $this->stripe()->paymentMethodDomains->create(['domain_name' => $host], $opts ?: null);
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
    public function basketIntent(array $stays, array $due, bool $saveCard = false): array
    {
        $first = $stays[0];
        $r = $first->restaurant;
        $customer = $saveCard ? $this->stayCustomer($stays) : null;
        $pi = $this->stripe()->paymentIntents->create(array_filter([
            'amount' => array_sum($due), 'currency' => \App\Support\Region::stripeCurrency($r),
            'automatic_payment_methods' => ['enabled' => true],
            'transfer_data' => ['destination' => $r->connect_id], 'on_behalf_of' => $r->connect_id,
            'customer' => $customer, 'setup_future_usage' => $saveCard ? 'off_session' : null,
            'receipt_email' => $first->email ?: null,
            'description' => 'Stay at ' . $r->name . ' (' . collect($stays)->pluck('ref')->implode(', ') . ')',
            'metadata' => ['kind' => 'stay_intent'] + $this->basketMeta($stays, $due),
        ]));
        foreach ($stays as $s) {
            $s->update(['stripe_session' => $pi->id] + ($customer ? ['stripe_customer' => $customer] : []));
        }
        return ['secret' => $pi->client_secret, 'id' => $pi->id];
    }

    /** Records an Apple Pay / Google Pay payment once Stripe says it went through (from the webhook, the return page, or the clock). */
    public function markIntentPaid(string|array|object $pi): array
    {
        if (is_string($pi)) {
            $pi = $this->stripe()->paymentIntents->retrieve($pi);
        }
        $pi = (array) (is_object($pi) && method_exists($pi, 'toArray') ? $pi->toArray() : $pi);
        if (($pi['status'] ?? '') !== 'succeeded' || ($pi['metadata']['kind'] ?? '') !== 'stay_intent') {
            return [];
        }
        return $this->payStays($pi['metadata'], $pi['id'], (int) $pi['amount_received'], $pi['payment_method'] ?? null, 'Apple Pay / Google Pay');
    }

    /** stay_ids "1,2", amounts "5000,3000" (pence due now for each). */
    private function basketMeta(array $stays, array $due): array
    {
        return ['stay_id' => (string) $stays[0]->id, 'stay_ids' => collect($stays)->pluck('id')->implode(','),
            'amounts' => collect($stays)->map(fn ($s) => (int) ($due[$s->id] ?? 0))->implode(',')];
    }

    private function stayCustomer(array $stays): string
    {
        $first = $stays[0];
        $id = $first->stripe_customer ?: $this->stripe()->customers->create(['email' => $first->email ?: null, 'name' => $first->name, 'metadata' => ['stay_id' => $first->id]])->id;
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
            $amt = count($ids) === 1 ? $received : ($amounts[$i] ?? 0);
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
                $pm = $this->stripe()->paymentIntents->retrieve($pid)->payment_method;
            } catch (\Throwable) {
            }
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
        $si = $this->stripe()->setupIntents->retrieve(is_string($session['setup_intent']) ? $session['setup_intent'] : $session['setup_intent']['id']);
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
            $pi = $this->stripe()->paymentIntents->create([
                'amount' => $amount, 'currency' => \App\Support\Region::stripeCurrency($r), 'customer' => $s->stripe_customer, 'payment_method' => $s->stripe_pm,
                'off_session' => true, 'confirm' => true,
                'transfer_data' => ['destination' => $r->connect_id], 'on_behalf_of' => $r->connect_id,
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
        if (! $c->stripe_pi || ! $this->enabled()) {
            return false;
        }
        try {
            $this->stripe()->refunds->create(['payment_intent' => $c->stripe_pi, 'amount' => $amount, 'reverse_transfer' => true, 'metadata' => ['stay_id' => $c->stay_id]]);
            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    public function refund(Booking $b): bool
    {
        if (! $b->stripe_pi || ! $this->enabled()) {
            return false;
        }
        try {
            $this->stripe()->refunds->create(['payment_intent' => $b->stripe_pi, 'reverse_transfer' => true, 'metadata' => ['booking_id' => $b->id]]);
            return true;
        } catch (\Throwable) {
            return false;
        }
    }
}
