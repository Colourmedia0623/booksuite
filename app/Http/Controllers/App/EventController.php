<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Restaurant;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** Ticketed evenings: supper clubs, tasting menus, quiz nights. */
class EventController extends Controller
{
    public function index(Restaurant $restaurant)
    {
        $now = $restaurant->wallNow();
        return view('app.events', [
            'upcoming' => $restaurant->events()->where('ends_at', '>=', $now)->withSum(['bookings as booked' => fn ($q) => $q->whereIn('status', ['confirmed', 'pending', 'arrived', 'seated', 'completed'])], 'party')->get(),
            'past' => $restaurant->events()->where('ends_at', '<', $now)->latest('starts_at')->limit(10)->withSum(['bookings as booked' => fn ($q) => $q->whereIn('status', ['confirmed', 'arrived', 'seated', 'completed'])], 'party')->get(),
        ]);
    }

    public function create(Restaurant $restaurant)
    {
        return view('app.event-form', ['e' => new Event(['capacity' => 30, 'max_per_booking' => 8, 'published' => true]), 'bookings' => collect()]);
    }

    public function edit(Restaurant $restaurant, Event $event)
    {
        abort_unless($event->restaurant_id === $restaurant->id, 404);
        return view('app.event-form', ['e' => $event, 'bookings' => $event->bookings()->whereNotIn('status', ['expired'])->orderBy('created_at')->get()]);
    }

    public function store(Request $request, Restaurant $restaurant)
    {
        $e = new Event();
        $e->restaurant_id = $restaurant->id;
        return $this->save($request, $restaurant, $e);
    }

    public function update(Request $request, Restaurant $restaurant, Event $event)
    {
        abort_unless($event->restaurant_id === $restaurant->id, 404);
        return $this->save($request, $restaurant, $event);
    }

    public function destroy(Restaurant $restaurant, Event $event)
    {
        abort_unless($event->restaurant_id === $restaurant->id, 404);
        if ($event->bookings()->whereIn('status', ['confirmed', 'pending', 'awaiting_payment'])->exists()) {
            $event->update(['published' => false]);
            return back()->with('warn', 'This event has bookings, so it’s been hidden rather than deleted. Cancel the bookings first to delete it.');
        }
        $event->delete();
        return redirect()->route('app.events', $restaurant)->with('ok', 'Event deleted.');
    }

    private function save(Request $request, Restaurant $restaurant, Event $e)
    {
        $d = $request->validate([
            'title' => 'required|string|max:120',
            'description' => 'nullable|string|max:3000',
            'date' => 'required|date_format:Y-m-d',
            'start' => 'required|date_format:H:i',
            'end' => 'required|date_format:H:i',
            'capacity' => 'required|integer|min:1|max:2000',
            'max_per_booking' => 'required|integer|min:1|max:50',
            'price' => 'nullable|numeric|min:0|max:1000',
            'menu_id' => 'nullable|integer',
            'published' => 'nullable|boolean',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:8192', 'remove_photo' => 'nullable|boolean',
        ]);
        $price = (int) round(($d['price'] ?? 0) * 100);
        if ($price > 0 && ! $restaurant->connect_ready) {
            return back()->withInput()->withErrors(['price' => 'To sell tickets, connect Stripe first in Settings → Deposits. Or set the price to 0 for a free event.']);
        }
        $start = CarbonImmutable::createFromFormat('Y-m-d H:i', $d['date'] . ' ' . $d['start'], 'UTC');
        $end = CarbonImmutable::createFromFormat('Y-m-d H:i', $d['date'] . ' ' . $d['end'], 'UTC');
        if ($end->lte($start)) {
            $end = $end->addDay(); // Runs past midnight.
        }
        $e->fill([
            'title' => $d['title'], 'description' => $d['description'] ?? null, 'starts_at' => $start, 'ends_at' => $end,
            'capacity' => $d['capacity'], 'max_per_booking' => $d['max_per_booking'], 'price_pence' => $price, 'published' => $request->boolean('published'),
            'menu_id' => ! empty($d['menu_id']) ? $restaurant->setMenus()->find($d['menu_id'])?->id : null,
        ]);
        // Its own picture: a new one replaces the old; "remove" goes back to the venue's photo.
        if ($request->hasFile('photo') && ($path = app(MenuController::class)->storePhoto($request->file('photo')->getRealPath(), $restaurant))) {
            if ($e->photo) { \Illuminate\Support\Facades\Storage::disk('public')->delete($e->photo); }
            $e->photo = $path;
        } elseif ($request->boolean('remove_photo') && $e->photo) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($e->photo);
            $e->photo = null;
        }
        $e->save();
        return redirect()->route('app.events.edit', [$restaurant, $e])->with('ok', 'Event saved.');
    }
}
