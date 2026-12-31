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

    /** What happens on venues' own Stripe accounts: payments, saved cards, memberships, account changes. */
    public const CONNECT_EVENTS = [
        'checkout.session.completed', 'payment_intent.succeeded', 'invoice.paid', 'invoice.payment_failed',
        'customer.subscription.deleted', 'account.updated', 'account.application.deauthorized',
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
            'testPk' => Platform::get('stripe_test_key'),
            'testSkHint' => Platform::hint(Platform::get('stripe_test_secret')),
            'clientId' => Platform::get('stripe_client_id'),
            'testClientId' => Platform::get('stripe_test_client_id'),
            'oauthUrl' => route('stripe.oauth'),
            'hooks' => [
                'live' => (bool) config('cashier.webhook.secret'), 'live_connect' => (bool) Platform::get('stripe_webhook_connect_secret'),
                'test' => (bool) Platform::get('stripe_test_webhook_secret'), 'test_connect' => (bool) Platform::get('stripe_test_webhook_connect_secret'),
            ],
            'demoAccount' => Platform::get('stripe_demo_account'),
            'sameTest' => $secret && $secret === Platform::get('stripe_test_secret'),
            'demos' => \App\Models\Restaurant::orderBy('name')->get()->filter(fn ($r) => \App\Support\DemoReset::has($r))->values(),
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
            // Moving between test and live: prices belong to one mode, so the saved ones are cleared to be made again.
            $was = (string) Platform::get('stripe_secret');
            if ($was !== '' && str_contains($was, '_live_') !== str_contains($d['stripe_secret'], '_live_')) {
                foreach (array_keys(Platform::CONFIG) as $k) { if (str_starts_with($k, 'price_')) { Platform::put($k, null); } }
                Platform::put('price_addons', null);
                Platform::put('price_extra_venue', null);
            }
            Platform::put('stripe_secret', $d['stripe_secret']);
            session()->flash('stripe_account', $acct->settings->dashboard->display_name ?? $acct->business_profile->name ?? $acct->id);
        }
        if (! empty($d['stripe_key'])) {
            Platform::put('stripe_key', $d['stripe_key']);
        }
        return back()->with('ok', 'Stripe keys saved.');
    }

    /** Test keys for demo businesses: they take test payments while everyone else is live. */
    public function saveTestKeys(Request $request)
    {
        $d = $request->validate([
            'stripe_test_key' => ['nullable', 'regex:/^pk_test_[A-Za-z0-9]{10,}$/'],
            'stripe_test_secret' => ['nullable', 'regex:/^(sk|rk)_test_[A-Za-z0-9]{10,}$/'],
        ], [
            'stripe_test_key.regex' => 'Use the test publishable key: it starts pk_test_.',
            'stripe_test_secret.regex' => 'Use the test secret key: it starts sk_test_ or rk_test_.',
        ]);
        if (! empty($d['stripe_test_secret'])) {
            try {
                $acct = (new StripeClient($d['stripe_test_secret']))->accounts->retrieve();
            } catch (\Throwable $e) {
                return back()->withErrors(['stripe_test_secret' => 'Stripe didn’t accept that test key: ' . $e->getMessage()]);
            }
            Platform::put('stripe_test_secret', $d['stripe_test_secret']);
            session()->flash('stripe_account', ($acct->settings->dashboard->display_name ?? $acct->business_profile->name ?? $acct->id) . ' (test)');
        }
        if (! empty($d['stripe_test_key'])) {
            Platform::put('stripe_test_key', $d['stripe_test_key']);
        }
        return back()->with('ok', 'Test keys saved. Demo businesses now take test payments.');
    }

    /** Connect client IDs (Stripe → Settings → Connect → Onboarding options → OAuth): not secret. */
    public function saveConnect(Request $request)
    {
        $d = $request->validate([
            'stripe_client_id' => ['nullable', 'regex:/^ca_[A-Za-z0-9]{10,}$/'],
            'stripe_test_client_id' => ['nullable', 'regex:/^ca_[A-Za-z0-9]{10,}$/'],
        ], ['regex' => 'A Connect client ID starts ca_.']);
        foreach (['stripe_client_id', 'stripe_test_client_id'] as $k) {
            if (array_key_exists($k, $d)) {
                Platform::put($k, ($d[$k] ?? '') ?: null);
            }
        }
        return back()->with('ok', 'Connect settings saved.');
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
        // Add-on modules: a product each (so invoices name them), plus "All modules" at the capped price.
        $addons = \App\Support\Addons::prices();
        $mods = collect(\App\Support\Modules::LIST)->except(\App\Support\Addons::included())->map(fn ($m) => $m[0])->all() + ['_all' => 'All modules'];
        foreach ($mods as $key => $label) {
            foreach (['month', 'year'] as $int) {
                $amount = $key === '_all' ? (int) config('booksuite.addons.all_' . $int) : \App\Support\Addons::each($key, $int);
                if (! $amount) { continue; }
                // Already made at this price (prices made before amounts were noted were at the usual add-on price).
                $had = (int) ($addons[$key][$int . '_gbp'] ?? ($key === '_all' ? config('booksuite.addons.all_' . $int) : config('booksuite.addons.' . $int)));
                if (! empty($addons[$key][$int]) && $had === $amount) { continue; }
                $addons[$key]['product'] ??= $stripe->products->create(['name' => 'BookSuite add-on: ' . $label, 'metadata' => ['booksuite_addon' => $key]])->id;
                $price = $stripe->prices->create(['product' => $addons[$key]['product'], 'currency' => 'gbp', 'unit_amount' => $amount * 100,
                    'recurring' => ['interval' => $int], 'tax_behavior' => 'exclusive', 'lookup_key' => 'booksuite_addon_' . trim($key, '_') . '_' . $int, 'transfer_lookup_key' => true]);
                if (! empty($addons[$key][$int])) { $addons[$key]['old'][] = $addons[$key][$int]; } // still recognised on older subscriptions
                $addons[$key][$int] = $price->id;
                $addons[$key][$int . '_gbp'] = $amount;
                $made++;
            }
        }
        Platform::put('price_addons', json_encode($addons));
        // Extra venues on Pro: one product, a monthly and a yearly price, billed by quantity.
        $vp = \App\Support\Addons::venuePrices();
        foreach (['month', 'year'] as $int) {
            if (! empty($vp[$int]) || ! ($amount = (int) config('booksuite.extra_venue.' . $int))) { continue; }
            $vp['product'] ??= $stripe->products->create(['name' => 'BookSuite Pro: extra venue', 'description' => 'Each extra venue in a group on the Pro plan.', 'metadata' => ['booksuite_extra_venue' => 1]])->id;
            $price = $stripe->prices->create(['product' => $vp['product'], 'currency' => 'gbp', 'unit_amount' => $amount * 100,
                'recurring' => ['interval' => $int], 'tax_behavior' => 'exclusive', 'lookup_key' => 'booksuite_extra_venue_' . $int, 'transfer_lookup_key' => true]);
            $vp[$int] = $price->id;
            $made++;
        }
        Platform::put('price_extra_venue', json_encode($vp));
        // Pro setup: a one-off fee, charged with the first payment.
        if (! config('booksuite.setup_price') && ($fee = (int) config('booksuite.setup.pro.price'))) {
            $product = $stripe->products->create(['name' => 'BookSuite Pro setup', 'description' => config('booksuite.setup.pro.blurb'), 'metadata' => ['booksuite_setup' => 'pro']]);
            $price = $stripe->prices->create(['product' => $product->id, 'currency' => 'gbp', 'unit_amount' => $fee * 100, 'tax_behavior' => 'exclusive',
                'lookup_key' => 'booksuite_setup_pro', 'transfer_lookup_key' => true]);
            Platform::put('price_setup_pro', $price->id);
            $made++;
        }
        return back()->with('ok', $made ? "Created {$made} prices in Stripe." : 'All plans already have prices.');
    }

    /**
     * Registers BookSuite's webhooks in Stripe and saves their signing secrets: one for BookSuite's own account and
     * one for venues' accounts (Connect), with the live keys and, when saved, the test keys.
     */
    public function createWebhook()
    {
        $url = rtrim(config('booksuite.app_url'), '/') . '/stripe/webhook';
        $made = [];
        foreach (['live' => config('cashier.secret'), 'test' => Platform::get('stripe_test_secret')] as $mode => $secret) {
            if (! $secret || ($mode === 'test' && $secret === config('cashier.secret'))) {
                continue;
            }
            $stripe = new StripeClient($secret);
            foreach ($stripe->webhookEndpoints->all(['limit' => 100])->data as $w) {
                if ($w->url === $url) {
                    $stripe->webhookEndpoints->delete($w->id);
                }
            }
            $own = $stripe->webhookEndpoints->create(['url' => $url, 'enabled_events' => array_values(array_unique(array_merge(self::EVENTS, ['payment_intent.succeeded', 'invoice.paid', 'invoice.payment_failed']))), 'description' => 'BookSuite']);
            Platform::put($mode === 'live' ? 'stripe_webhook_secret' : 'stripe_test_webhook_secret', $own->secret);
            try {
                $con = $stripe->webhookEndpoints->create(['url' => $url, 'connect' => true, 'enabled_events' => self::CONNECT_EVENTS, 'description' => 'BookSuite: venues’ own accounts']);
                Platform::put($mode === 'live' ? 'stripe_webhook_connect_secret' : 'stripe_test_webhook_connect_secret', $con->secret);
            } catch (\Throwable $e) {
                return back()->withErrors(['webhook' => 'The ' . $mode . ' webhook is set up, but not the one for venues’ accounts: ' . $e->getMessage() . ' (Turn on Connect in Stripe first.)']);
            }
            $made[] = $mode;
        }
        return back()->with('ok', $made ? 'Webhooks created in Stripe (' . implode(' and ', $made) . ') and their signing secrets saved.' : 'Save your Stripe keys first.');
    }

    private function client(): StripeClient
    {
        $secret = config('cashier.secret');
        abort_unless($secret, 400, 'Save your Stripe secret key first.');
        return new StripeClient($secret);
    }
}
