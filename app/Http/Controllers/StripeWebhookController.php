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
    /** Signatures are checked here, against each of BookSuite's endpoints (live, test, and their Connect ones). */
    public function __construct()
    {
    }

    /** The signing secrets of BookSuite's webhook endpoints. */
    public static function secrets(): array
    {
        return array_values(array_filter([config('cashier.webhook.secret'), ...array_map(fn ($k) => \App\Support\Platform::get($k), ['stripe_webhook_connect_secret', 'stripe_test_webhook_secret', 'stripe_test_webhook_connect_secret'])]));
    }

    public function handleWebhook(\Illuminate\Http\Request $request)
    {
        $body = $request->getContent();
        if ($secrets = self::secrets()) {
            $ok = false;
            foreach ($secrets as $secret) {
                try {
                    \Stripe\WebhookSignature::verifyHeader($body, (string) $request->header('Stripe-Signature'), $secret, 300);
                    $ok = true;
                    break;
                } catch (\Throwable) {
                }
            }
            if (! $ok) {
                return new \Symfony\Component\HttpFoundation\Response('Bad signature', 400);
            }
        }
        $posted = json_decode($body, true) ?: [];
        $id = (string) ($posted['id'] ?? '');
        // Test events use the test keys (when saved). Events from a venue's own account are fetched from that account.
        $key = empty($posted['livemode']) && \App\Support\Platform::get('stripe_test_secret') ? \App\Support\Platform::get('stripe_test_secret') : config('cashier.secret');
        $acct = (string) ($posted['account'] ?? '');
        if (! preg_match('/^evt_[A-Za-z0-9]+$/', $id) || ! $key || ($acct !== '' && ! preg_match('/^acct_[A-Za-z0-9]+$/', $acct))) {
            return new \Symfony\Component\HttpFoundation\Response('Unknown event', 400);
        }
        try {
            $stripe = new \Stripe\StripeClient(array_filter(['api_key' => $key, 'stripe_account' => $acct ?: null]));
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
        } elseif (($session['metadata']['kind'] ?? '') === 'basket') {
            app(Payments::class)->markBasketPaid($session);
        } elseif (($session['metadata']['kind'] ?? '') === 'leisure') {
            app(Payments::class)->markLeisurePaid($session);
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

    /** A venue's Stripe account changed: can it take payments now? */
    protected function handleAccountUpdated(array $payload)
    {
        $a = $payload['data']['object'] ?? [];
        foreach (\App\Models\Restaurant::where('connect_id', $a['id'] ?? '-')->get() as $r) {
            $r->connect_ready = (bool) ($a['charges_enabled'] ?? false);
            $r->save();
        }
        return $this->successMethod();
    }

    /** A venue disconnected BookSuite from its Stripe account. */
    protected function handleAccountApplicationDeauthorized(array $payload)
    {
        $acct = (string) ($payload['account'] ?? '');
        foreach (\App\Models\Restaurant::where('connect_id', $acct ?: '-')->get() as $r) {
            $r->connect_ready = false;
            $r->save();
        }
        return $this->successMethod();
    }

    /** Apple Pay / Google Pay payments made on BookSuite's own checkout page. */
    protected function handlePaymentIntentSucceeded(array $payload)
    {
        $pi = $payload['data']['object'] ?? [];
        if (($pi['metadata']['kind'] ?? '') === 'stay_intent') {
            app(Payments::class)->markIntentPaid($pi, \App\Models\Stay::find((int) ($pi['metadata']['stay_id'] ?? 0))?->restaurant);
        }
        return $this->successMethod();
    }
}
