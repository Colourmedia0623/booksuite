<?php

namespace App\Http\Controllers;

use App\Services\Payments;
use Laravel\Cashier\Http\Controllers\WebhookController;

/** Cashier handles subscriptions; deposits are picked out here. */
class StripeWebhookController extends WebhookController
{
    /**
     * Never trust what was posted: fetch the event from Stripe by its id and act only on Stripe's own copy.
     * A forged "paid" message has no real event behind it, so it's ignored. (The webhook signing secret,
     * when set, is checked by Cashier as well.)
     */
    public function handleWebhook(\Illuminate\Http\Request $request)
    {
        $id = (string) (json_decode($request->getContent(), true)['id'] ?? '');
        $stripe = app(Payments::class)->stripe();
        if (! preg_match('/^evt_[A-Za-z0-9]+$/', $id) || ! $stripe) {
            return new \Symfony\Component\HttpFoundation\Response('Unknown event', 400);
        }
        try {
            $event = $stripe->events->retrieve($id);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Stripe webhook: event not found at Stripe, ignored', ['id' => $id]);
            return new \Symfony\Component\HttpFoundation\Response('Unknown event', 400);
        }
        $verified = \Illuminate\Http\Request::create($request->getRequestUri(), 'POST', [], [], [], $request->server->all(), json_encode($event->toArray()));
        $verified->headers->replace($request->headers->all());
        return parent::handleWebhook($verified);
    }

    protected function handleCheckoutSessionCompleted(array $payload)
    {
        $session = $payload['data']['object'] ?? [];
        if (($session['metadata']['kind'] ?? '') === 'deposit') {
            app(Payments::class)->markPaid($session);
        } elseif (($session['metadata']['kind'] ?? '') === 'order') {
            app(Payments::class)->markOrderPaid($session);
        } elseif (($session['metadata']['kind'] ?? '') === 'tip') {
            app(Payments::class)->markTipPaid($session);
        } elseif (($session['metadata']['kind'] ?? '') === 'bill') {
            app(Payments::class)->markBillPaid($session);
        } elseif (($session['metadata']['kind'] ?? '') === 'voucher') {
            app(Payments::class)->markVoucherPaid($session);
        } elseif (($session['metadata']['kind'] ?? '') === 'stay') {
            app(Payments::class)->markStayPaid($session);
        } elseif (($session['metadata']['kind'] ?? '') === 'stay_setup') {
            app(Payments::class)->markStaySaved($session);
        } elseif (($session['metadata']['kind'] ?? '') === 'member') {
            app(\App\Services\Memberships::class)->markPaid($session);
        } elseif (($session['metadata']['kind'] ?? '') === 'function_payment') {
            app(\App\Services\Functions::class)->markPaid($session);
        }
        return $this->successMethod();
    }

    /** Membership renewals taken from a saved card, and ones that failed. BookSuite's own billing is Cashier's. */
    protected function handleInvoicePaid(array $payload)
    {
        app(\App\Services\Memberships::class)->invoicePaid($payload['data']['object'] ?? []);
        return $this->successMethod();
    }

    protected function handleInvoicePaymentFailed(array $payload)
    {
        app(\App\Services\Memberships::class)->invoiceFailed($payload['data']['object'] ?? []);
        return $this->successMethod();
    }

    protected function handleCustomerSubscriptionDeleted(array $payload)
    {
        app(\App\Services\Memberships::class)->subscriptionEnded($payload['data']['object'] ?? []);
        return parent::handleCustomerSubscriptionDeleted($payload);
    }

    /** Apple Pay / Google Pay payments made on BookSuite's own checkout page. */
    protected function handlePaymentIntentSucceeded(array $payload)
    {
        $pi = $payload['data']['object'] ?? [];
        if (($pi['metadata']['kind'] ?? '') === 'stay_intent') {
            app(Payments::class)->markIntentPaid($pi);
        }
        return $this->successMethod();
    }
}
