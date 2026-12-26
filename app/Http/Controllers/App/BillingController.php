<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use Illuminate\Http\Request;

class BillingController extends Controller
{
    public function index(Restaurant $restaurant)
    {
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

    public function portal(Restaurant $restaurant)
    {
        return $restaurant->redirectToBillingPortal(route('app.billing', $restaurant));
    }
}
