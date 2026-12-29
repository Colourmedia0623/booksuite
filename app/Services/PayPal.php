<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Restaurant;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * Payments into the venue's own PayPal account (PayPal Checkout, Orders v2). The venue pastes the Client ID and
 * Secret of a PayPal REST app from its PayPal Business account; the Secret is kept encrypted. The guest approves the
 * payment on PayPal, comes back, and the payment is captured here, straight into the venue's PayPal.
 */
class PayPal
{
    public static function ready(Restaurant $r): bool
    {
        return (string) $r->setting('paypal_client_id') !== '' && (string) $r->setting('paypal_secret') !== '';
    }

    private function base(Restaurant $r): string
    {
        return $r->setting('paypal_live') ? 'https://api-m.paypal.com' : 'https://api-m.sandbox.paypal.com';
    }

    private function token(Restaurant $r): string
    {
        $secret = Crypt::decryptString((string) $r->setting('paypal_secret'));
        $res = Http::timeout(15)->asForm()->withBasicAuth((string) $r->setting('paypal_client_id'), $secret)
            ->post($this->base($r) . '/v1/oauth2/token', ['grant_type' => 'client_credentials']);
        if (! $res->ok() || ! $res->json('access_token')) {
            throw new \RuntimeException('PayPal sign-in failed: ' . $res->status());
        }
        return (string) $res->json('access_token');
    }

    /** Checks the Client ID and Secret work (before they're saved). */
    public function check(string $clientId, string $secret, bool $live): bool
    {
        $res = Http::timeout(15)->asForm()->withBasicAuth($clientId, $secret)
            ->post(($live ? 'https://api-m.paypal.com' : 'https://api-m.sandbox.paypal.com') . '/v1/oauth2/token', ['grant_type' => 'client_credentials']);
        return $res->ok() && (bool) $res->json('access_token');
    }

    private static function value(int $pence): string
    {
        return number_format($pence / 100, 2, '.', '');
    }

    /** Starts paying for an order on PayPal: the address to send the guest to. */
    public function orderCheckout(Order $o, string $back): string
    {
        $r = $o->restaurant;
        $res = Http::timeout(20)->withToken($this->token($r))->withHeaders(['PayPal-Request-Id' => 'bs-order-' . $o->id . '-' . substr(md5((string) $o->updated_at), 0, 8)])
            ->post($this->base($r) . '/v2/checkout/orders', [
                'intent' => 'CAPTURE',
                'purchase_units' => [[
                    'reference_id' => (string) $o->id,
                    'custom_id' => 'order:' . $o->id,
                    'description' => mb_substr('Order ' . $o->label() . ', ' . $r->name, 0, 120),
                    'amount' => ['currency_code' => strtoupper(\App\Support\Region::stripeCurrency($r)), 'value' => self::value($o->dueOnline())],
                ]],
                'payment_source' => ['paypal' => ['experience_context' => [
                    'brand_name' => mb_substr($r->name, 0, 120),
                    'shipping_preference' => 'NO_SHIPPING',
                    'user_action' => 'PAY_NOW',
                    'return_url' => route('public.order.paypal', $o->token) . '?back=' . rawurlencode($back),
                    'cancel_url' => $back . (str_contains($back, '?') ? '&' : '?') . 'cancelled=1',
                ]]],
            ]);
        $id = (string) $res->json('id');
        $go = collect($res->json('links') ?? [])->firstWhere('rel', 'payer-action')['href'] ?? null;
        if (! $res->successful() || $id === '' || ! $go) {
            throw new \RuntimeException('PayPal order failed: ' . $res->status() . ' ' . mb_substr($res->body(), 0, 300));
        }
        $o->update(['stripe_session' => 'pp_' . $id]);
        return $go;
    }

    /** Back from PayPal: takes the payment and marks the order paid. Null if it didn't go through. */
    public function captureOrder(Order $o, string $paypalId): ?Order
    {
        if ($o->status !== 'pending_payment' || $o->stripe_session !== 'pp_' . $paypalId) {
            return $o->paid === 'paid' ? $o : null;
        }
        $r = $o->restaurant;
        $res = Http::timeout(20)->withToken($this->token($r))->withHeaders(['PayPal-Request-Id' => 'bs-cap-' . $o->id])
            ->withBody('{}', 'application/json')->post($this->base($r) . '/v2/checkout/orders/' . rawurlencode($paypalId) . '/capture');
        $cap = $res->json('purchase_units.0.payments.captures.0') ?? [];
        $paid = $res->successful() && $res->json('status') === 'COMPLETED' && ($cap['status'] ?? '') === 'COMPLETED'
            && ($cap['amount']['value'] ?? null) === self::value($o->dueOnline());
        if (! $paid) {
            report(new \RuntimeException('PayPal capture not completed for order ' . $o->id . ': ' . mb_substr($res->body(), 0, 300)));
            return null;
        }
        $o->forceFill(['status' => 'new', 'paid' => 'paid', 'placed_at' => now(), 'stripe_pi' => 'pp_' . ($cap['id'] ?? $paypalId)])->save();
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
}
