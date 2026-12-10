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
            'plans' => config('booksuite.plans'),
            'sub' => $restaurant->subscription('default'),
            'stripeOn' => (bool) config('cashier.secret'),
        ]);
    }

    public function checkout(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate(['plan' => 'required|in:' . implode(',', array_keys(config('booksuite.plans'))), 'interval' => 'required|in:month,year']);
        $price = config("booksuite.plans.{$d['plan']}.prices.{$d['interval']}");
        if (! $price) {
            return back()->with('warn', 'That plan isn’t available to buy yet.');
        }
        $builder = $restaurant->newSubscription('default', $price);
        if ($restaurant->trial_ends_at?->isFuture()) {
            $builder->trialUntil($restaurant->trial_ends_at);
        }
        return $builder->allowPromotionCodes()->checkout([
            'success_url' => route('app.billing', $restaurant) . '?done=1',
            'cancel_url' => route('app.billing', $restaurant),
            'metadata' => ['restaurant_id' => $restaurant->id, 'plan' => $d['plan']],
        ]);
    }

    public function portal(Restaurant $restaurant)
    {
        return $restaurant->redirectToBillingPortal(route('app.billing', $restaurant));
    }
}
