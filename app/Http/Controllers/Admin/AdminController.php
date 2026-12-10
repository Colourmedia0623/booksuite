<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Restaurant;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        return view('admin.index', [
            'restaurants' => Restaurant::withCount('bookings')->with('subscriptions')
                ->when($q !== '', fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('town', 'like', "%{$q}%"))
                ->orderByDesc('created_at')->paginate(50)->withQueryString(),
            'q' => $q,
            'stats' => [
                'restaurants' => Restaurant::count(),
                'live' => Restaurant::where('online_enabled', true)->count(),
                'bookings30' => Booking::where('created_at', '>=', now()->subDays(30))->count(),
                'covers30' => (int) Booking::where('created_at', '>=', now()->subDays(30))->whereNotIn('status', ['cancelled', 'expired'])->sum('party'),
            ],
        ]);
    }

    /** Free access, e.g. when included with a Green Dining Guide Premium plan. */
    public function comp(Request $request, Restaurant $restaurant)
    {
        $restaurant->comped = $request->boolean('comped');
        $restaurant->source = $request->input('source') ?: $restaurant->source;
        $restaurant->save();
        return back()->with('ok', $restaurant->name . ($restaurant->comped ? ' now has free access.' : ' no longer has free access.'));
    }
}
