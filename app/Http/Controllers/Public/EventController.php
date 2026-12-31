<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Event;
use App\Models\Guest;
use App\Models\Restaurant;
use App\Services\Notifier;
use App\Services\Payments;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Diners booking places at a restaurant's events. */
class EventController extends Controller
{
    public function index(Restaurant $restaurant)
    {
        abort_unless($restaurant->allows('events') && $restaurant->hasAccess(), 404);
        return view('public.events', [
            'r' => $restaurant,
            'events' => $restaurant->events()->where('published', true)->where('starts_at', '>', $restaurant->wallNow())->get(),
        ]);
    }

    public function show(Restaurant $restaurant, Event $event)
    {
        $this->check($restaurant, $event);
        return view('public.event', ['r' => $restaurant, 'e' => $event, 'left' => $event->left()]);
    }

    public function book(Request $request, Restaurant $restaurant, Event $event, Payments $payments, Notifier $notify)
    {
        $this->check($restaurant, $event);
        if ($request->filled('website')) { // Honeypot.
            return back();
        }
        $d = $request->validate([
            'party' => 'required|integer|min:1|max:' . $event->max_per_booking,
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:190',
            'phone' => 'nullable|string|max:40',
            'notes' => 'nullable|string|max:1000',
        ] + ($event->price_pence > 0 ? \App\Support\BillingAddress::rules() : []), \App\Support\BillingAddress::messages($restaurant));
        if ($event->starts_at->lte($restaurant->wallNow())) {
            return back()->withErrors(['party' => 'Booking for this event has closed.']);
        }
        $paid = $event->price_pence > 0;
        if ($paid && (! $payments->enabled($restaurant) || ! $restaurant->connect_ready)) {
            return back()->withErrors(['party' => 'Tickets can’t be bought online just now. Please call us to book.']);
        }
        $lock = 'booksuite_event_' . $event->id;
        DB::select('SELECT GET_LOCK(?, 10)', [$lock]);
        try {
            if ($d['party'] > $event->left()) {
                $left = $event->left();
                return back()->withInput()->withErrors(['party' => $left ? "Only {$left} " . ($left === 1 ? 'place' : 'places') . ' left.' : 'Sorry, this event is now full.']);
            }
            $guest = Guest::match($restaurant, $d['name'], $d['email'], $d['phone'] ?? null);
            $b = Booking::create([
                'restaurant_id' => $restaurant->id, 'guest_id' => $guest->id, 'event_id' => $event->id, 'menu_id' => $event->menu_id,
                'starts_at' => $event->starts_at, 'ends_at' => $event->ends_at, 'party' => $d['party'],
                'status' => $paid ? 'awaiting_payment' : 'confirmed', 'source' => 'online',
                'name' => $d['name'], 'email' => $d['email'], 'phone' => $d['phone'] ?? null,
                'notes' => isset($d['notes']) ? Str::limit(strip_tags($d['notes']), 1000, '') : null,
                'token' => Str::random(48), 'deposit_pence' => $paid ? $event->price_pence * $d['party'] : 0,
                'hold_until' => $paid ? $restaurant->wallNow()->addMinutes(35) : null,
            ]);
            if ($paid) { $b->forceFill(\App\Support\BillingAddress::columns($d))->save(); }
        } finally {
            DB::select('SELECT RELEASE_LOCK(?)', [$lock]);
        }
        if ($paid) {
            try {
                return redirect()->away($payments->checkout($b));
            } catch (\Throwable) {
                $b->update(['status' => 'expired']);
                return back()->withErrors(['party' => 'Payment couldn’t be started. Please try again or call us.']);
            }
        }
        $notify->newBooking($b);
        return redirect()->to($b->manageUrl())->with('ok', 'You’re booked! We’ve emailed your confirmation.');
    }

    private function check(Restaurant $r, Event $e): void
    {
        abort_unless($e->restaurant_id === $r->id && $e->published && $r->allows('events') && $r->hasAccess(), 404);
    }
}
