<?php

namespace App\Http\Controllers;

use App\Models\Restaurant;
use App\Support\DemoReset;
use Illuminate\Http\Request;

/** Demo businesses: BookSuite admin saves the starting point; anyone on the venue's team can put it back. */
class DemoController extends Controller
{
    public function save(Restaurant $restaurant)
    {
        self::testPayments($restaurant, true);
        $n = DemoReset::save($restaurant->fresh());
        return back()->with('ok', $restaurant->name . ' is now a demo business. Its starting point is saved (' . number_format($n) . ' records), and its team can reset it to this point.');
    }

    public function forget(Restaurant $restaurant)
    {
        DemoReset::forget($restaurant);
        return back()->with('ok', $restaurant->name . ' is no longer a demo business.');
    }

    /** Super admin: a test property takes test payments (test keys), through the shared demo Stripe account. */
    public function test(Request $request, Restaurant $restaurant)
    {
        $on = $request->boolean('on');
        self::testPayments($restaurant, $on);
        if (DemoReset::has($restaurant)) {
            DemoReset::save($restaurant->fresh());
        }
        return back()->with('ok', $restaurant->name . ($on ? ' is a test property: it takes test card payments only.' : ' is no longer a test property.'));
    }

    /** Switch test payments on or off. On: use the shared demo Stripe account, unless it already has its own. */
    public static function testPayments(Restaurant $r, bool $on): void
    {
        $shared = \App\Support\Platform::get('stripe_demo_account');
        $settings = array_merge($r->settings ?? [], ['stripe_test' => $on ?: null]);
        if ($on && $shared && ! $r->connect_id) {
            $r->connect_id = $shared;
            $settings = array_merge($settings, ['stripe_direct' => true, 'wallet_domain' => null, 'card_stripe_location' => null]);
        } elseif (! $on && $shared && $r->connect_id === $shared) {
            $r->connect_id = null;
            $r->connect_ready = false;
            $settings = array_merge($settings, ['stripe_direct' => null, 'wallet_domain' => null, 'card_stripe_location' => null]);
        }
        $r->settings = $settings;
        $r->save();
        if ($on && $r->connect_id) {
            app(\App\Services\Payments::class)->refreshConnect($r);
        }
    }

    public function reset(Request $request, Restaurant $restaurant)
    {
        abort_unless(DemoReset::has($restaurant), 404);
        $lock = \Illuminate\Support\Facades\Cache::lock('demo-reset:' . $restaurant->id, 120);
        if (! $lock->get()) {
            return back()->with('ok', 'The demo is already being reset. Give it a moment.');
        }
        try {
            DemoReset::restore($restaurant);
        } finally {
            $lock->release();
        }
        return redirect()->route('app.home', $restaurant)->with('ok', 'The demo is back to its starting point.');
    }
}
