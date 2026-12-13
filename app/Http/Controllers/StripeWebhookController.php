<?php

namespace App\Http\Controllers;

use App\Services\Payments;
use Laravel\Cashier\Http\Controllers\WebhookController;

/** Cashier handles subscriptions; deposits are picked out here. */
class StripeWebhookController extends WebhookController
{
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
        }
        return $this->successMethod();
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
