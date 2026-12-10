<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Platform;
use Illuminate\Http\Request;
use Stripe\StripeClient;

/** Super-admin page for connecting BookSuite to Stripe. */
class StripeController extends Controller
{
    /** Events BookSuite's webhook handles: Cashier's subscription events plus deposit checkouts. */
    public const EVENTS = [
        'checkout.session.completed',
        'customer.subscription.created',
        'customer.subscription.updated',
        'customer.subscription.deleted',
        'customer.updated',
        'customer.deleted',
        'invoice.payment_action_required',
        'invoice.payment_succeeded',
        'payment_method.automatically_updated',
    ];

    public function show()
    {
        $s = Platform::all();
        $prices = [];
        foreach (config('booksuite.plans') as $key => $plan) {
            foreach (['month', 'year'] as $int) {
                $prices[] = ['plan' => $plan['name'], 'interval' => $int, 'amount' => $plan[$int], 'id' => config("booksuite.plans.$key.prices.$int")];
            }
        }
        $secret = config('cashier.secret');
        return view('admin.stripe', [
            'pk' => config('cashier.key'),
            'skHint' => Platform::hint($secret),
            'mode' => $secret ? (str_contains($secret, '_live_') ? 'live' : 'test') : null,
            'webhookSet' => (bool) config('cashier.webhook.secret'),
            'webhookUrl' => rtrim(config('booksuite.app_url'), '/') . '/stripe/webhook',
            'prices' => $prices,
            'account' => session('stripe_account'),
        ]);
    }

    public function saveKeys(Request $request)
    {
        $d = $request->validate([
            'stripe_key' => ['nullable', 'regex:/^pk_(test|live)_[A-Za-z0-9]{10,}$/'],
            'stripe_secret' => ['nullable', 'regex:/^(sk|rk)_(test|live)_[A-Za-z0-9]{10,}$/'],
        ], [
            'stripe_key.regex' => 'The publishable key starts pk_test_ or pk_live_.',
            'stripe_secret.regex' => 'The secret key starts sk_test_, sk_live_, rk_test_ or rk_live_.',
        ]);
        if (! empty($d['stripe_key']) && ! empty($d['stripe_secret'])) {
            $pkLive = str_contains($d['stripe_key'], '_live_');
            $skLive = str_contains($d['stripe_secret'], '_live_');
            if ($pkLive !== $skLive) {
                return back()->withErrors(['stripe_key' => 'One key is a test key and the other is live. Use a matching pair.']);
            }
        }
        if (! empty($d['stripe_secret'])) {
            try {
                $acct = (new StripeClient($d['stripe_secret']))->accounts->retrieve();
            } catch (\Throwable $e) {
                return back()->withErrors(['stripe_secret' => 'Stripe didn’t accept that secret key: ' . $e->getMessage()]);
            }
            Platform::put('stripe_secret', $d['stripe_secret']);
            session()->flash('stripe_account', $acct->settings->dashboard->display_name ?? $acct->business_profile->name ?? $acct->id);
        }
        if (! empty($d['stripe_key'])) {
            Platform::put('stripe_key', $d['stripe_key']);
        }
        return back()->with('ok', 'Stripe keys saved.');
    }

    /** Creates the three plans in Stripe (monthly and yearly prices in GBP) and saves their price IDs. */
    public function createProducts()
    {
        $stripe = $this->client();
        $made = 0;
        foreach (config('booksuite.plans') as $key => $plan) {
            if (config("booksuite.plans.$key.prices.month") && config("booksuite.plans.$key.prices.year")) {
                continue;
            }
            $product = $stripe->products->create(['name' => 'BookSuite ' . $plan['name'], 'description' => $plan['blurb'], 'metadata' => ['booksuite_plan' => $key]]);
            foreach (['month', 'year'] as $int) {
                $price = $stripe->prices->create([
                    'product' => $product->id, 'currency' => 'gbp', 'unit_amount' => $plan[$int] * 100,
                    'recurring' => ['interval' => $int], 'tax_behavior' => 'exclusive',
                    'lookup_key' => "booksuite_{$key}_{$int}", 'transfer_lookup_key' => true,
                ]);
                Platform::put("price_{$key}_{$int}", $price->id);
                $made++;
            }
        }
        return back()->with('ok', $made ? "Created {$made} prices in Stripe." : 'All plans already have prices.');
    }

    /** Registers BookSuite's webhook in Stripe and saves its signing secret. */
    public function createWebhook()
    {
        $stripe = $this->client();
        $url = rtrim(config('booksuite.app_url'), '/') . '/stripe/webhook';
        foreach ($stripe->webhookEndpoints->all(['limit' => 100])->data as $w) {
            if ($w->url === $url) {
                $stripe->webhookEndpoints->delete($w->id);
            }
        }
        $hook = $stripe->webhookEndpoints->create(['url' => $url, 'enabled_events' => self::EVENTS, 'description' => 'BookSuite']);
        Platform::put('stripe_webhook_secret', $hook->secret);
        return back()->with('ok', 'Webhook created in Stripe and its signing secret saved.');
    }

    private function client(): StripeClient
    {
        $secret = config('cashier.secret');
        abort_unless($secret, 400, 'Save your Stripe secret key first.');
        return new StripeClient($secret);
    }
}
