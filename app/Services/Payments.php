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
                'country' => 'GB',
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
                    'currency' => 'gbp',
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
                'price_data' => ['currency' => 'gbp', 'unit_amount' => $v->value_pence, 'product_data' => ['name' => 'Gift voucher: ' . $v->label() . ', ' . $r->name]],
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
                'price_data' => ['currency' => 'gbp', 'unit_amount' => $i->unit_pence, 'product_data' => ['name' => $i->name . ($i->options ? ' (' . implode(', ', $i->options) . ')' : '')]],
            ])->values()->when($o->delivery_fee_pence > 0, fn ($c) => $c->push(['quantity' => 1, 'price_data' => ['currency' => 'gbp', 'unit_amount' => (int) $o->delivery_fee_pence, 'product_data' => ['name' => 'Delivery']]]))
                ->when($o->tip_pence > 0, fn ($c) => $c->push(['quantity' => 1, 'price_data' => ['currency' => 'gbp', 'unit_amount' => (int) $o->tip_pence, 'product_data' => ['name' => 'Tip for the team']]]))->all(),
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
            'line_items' => [['quantity' => 1, 'price_data' => ['currency' => 'gbp', 'unit_amount' => $t->amount_pence, 'product_data' => ['name' => 'Tip for ' . ($t->staff_name ?: 'the team') . ' at ' . $r->name]]]],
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
        $lines = [['quantity' => 1, 'price_data' => ['currency' => 'gbp', 'unit_amount' => $due, 'product_data' => ['name' => 'Your bill at ' . $r->name . ' (' . $c->label() . ')']]]];
        if ($tip > 0) {
            $lines[] = ['quantity' => 1, 'price_data' => ['currency' => 'gbp', 'unit_amount' => $tip, 'product_data' => ['name' => 'Tip for the team']]];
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
        return $o;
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
