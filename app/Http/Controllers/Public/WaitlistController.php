<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\App\WaitlistController as StaffWaitlist;
use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\WaitlistEntry;
use Illuminate\Http\Request;

/** Diners join the waitlist when the time they want is full. */
class WaitlistController extends Controller
{
    public function form(Request $request, Restaurant $restaurant)
    {
        abort_unless($restaurant->allows('waitlist') && $restaurant->isLive(), 404);
        return response()->view('public.waitlist', [
            'r' => $restaurant,
            'date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('date')) ? $request->query('date') : $restaurant->wallNow()->format('Y-m-d'),
            'party' => max(1, min(99, (int) $request->query('party', 2))),
            'today' => $restaurant->wallNow()->format('Y-m-d'),
        ])->header('Content-Security-Policy', 'frame-ancestors *')->header('X-Frame-Options', '');
    }

    public function store(Request $request, Restaurant $restaurant)
    {
        abort_unless($restaurant->allows('waitlist') && $restaurant->isLive(), 404);
        if ($request->filled('website')) { // Honeypot.
            return back();
        }
        $d = StaffWaitlist::validated($request);
        abort_if($d['date'] < $restaurant->wallNow()->format('Y-m-d'), 422);
        $w = new WaitlistEntry($d);
        $w->restaurant_id = $restaurant->id;
        $w->save();
        return response()->view('public.waitlist', ['r' => $restaurant, 'done' => $w])
            ->header('Content-Security-Policy', 'frame-ancestors *')->header('X-Frame-Options', '');
    }
}
