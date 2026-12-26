<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use Illuminate\Http\Request;

class BillingController extends Controller
{
    public function index(Restaurant $restaurant)
    {
        if (($payer = $restaurant->coveringVenue()) && ! $restaurant->ownPlan()) {
            return view('app.billing-covered', ['payer' => $payer]);
        }
        return view('app.billing', [
            'plans' => config('booksuite.plans'), 'setup' => config('booksuite.setup'), 'addons' => \App\Support\Addons::paid($restaurant), 'setupOn' => (bool) config('booksuite.setup_price'),
            'sub' => $restaurant->subscription('default'),
            'stripeOn' => (bool) config('cashier.secret'),
        ]);
    }

    public function checkout(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate(['plan' => 'required|in:' . implode(',', array_keys(config('booksuite.plans'))), 'interval' => 'required|in:month,year', 'setup' => 'nullable|in:self,pro']);
        $price = config("booksuite.plans.{$d['plan']}.prices.{$d['interval']}");
        if (! $price) {
            return back()->with('warn', 'That plan isn’t available to buy yet.');
        }
        $builder = $restaurant->newSubscription('default', $price);
        // Add-on modules switched on now, at this plan's interval (none on a plan that includes them all).
        foreach (\App\Support\Addons::priceIds($restaurant, $d['interval'], $d['plan']) as $addonPrice) { $builder->price($addonPrice); }
        // Extra venues in the group, on Pro.
        if (($nv = \App\Support\Addons::extraVenues($restaurant, $d['plan'])) && ($vid = \App\Support\Addons::venuePrices()[$d['interval']] ?? null)) {
            $builder->price($vid, $nv);
        }
        // Pro setup: the one-off fee goes on the first payment.
        $pro = ($d['setup'] ?? 'self') === 'pro';
        if ($pro) {
            if (! config('booksuite.setup_price')) { return back()->with('warn', 'Pro setup isn’t available to buy yet. Choose “Set it up yourself”, or contact us.'); }
            $builder->price(config('booksuite.setup_price'));
        }
        if ($restaurant->trial_ends_at?->isFuture()) {
            $builder->trialUntil($restaurant->trial_ends_at);
        }
        return $builder->allowPromotionCodes()->checkout([
            'success_url' => route('app.billing', $restaurant) . '?done=1',
            'cancel_url' => route('app.billing', $restaurant),
            'metadata' => ['restaurant_id' => $restaurant->id, 'plan' => $d['plan'], 'setup' => $pro ? 'pro' : 'self'],
        ]);
    }

    /** Move a running subscription to another plan, at the same interval; add-on lines follow (none on Pro). */
    public function changePlan(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate(['plan' => 'required|in:' . implode(',', array_keys(config('booksuite.plans')))]);
        $sub = $restaurant->subscription('default');
        if (! $sub || ! $sub->valid()) {
            return back()->with('warn', 'Choose a plan below first.');
        }
        $interval = \App\Support\Addons::interval($restaurant);
        $price = config("booksuite.plans.{$d['plan']}.prices.{$interval}");
        if (! $price) {
            return back()->with('warn', 'That plan isn’t available to buy yet.');
        }
        try {
            $items = array_fill_keys(array_merge([$price], \App\Support\Addons::priceIds($restaurant, $interval, $d['plan'])), ['quantity' => 1]);
            if (($nv = \App\Support\Addons::extraVenues($restaurant, $d['plan'])) && ($vid = \App\Support\Addons::venuePrices()[$interval] ?? null)) {
                $items[$vid] = ['quantity' => $nv];
            }
            $sub->swap($items);
        } catch (\Throwable $e) {
            report($e);
            return back()->with('warn', 'We couldn’t change your plan just now. Please try again, or contact us.');
        }
        $name = config("booksuite.plans.{$d['plan']}.name");
        return back()->with('ok', 'You’re now on ' . $name . '.' . (\App\Support\Addons::coversAll($d['plan']) ? ' Every module is included.' : '') . ' Your next bill changes to match.');
    }

    public function portal(Restaurant $restaurant)
    {
        return $restaurant->redirectToBillingPortal(route('app.billing', $restaurant));
    }
}
