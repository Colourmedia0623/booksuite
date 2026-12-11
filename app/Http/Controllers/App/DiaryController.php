<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Restaurant;
use App\Services\Availability;
use App\Services\BookingException;
use App\Services\Bookings;
use App\Services\Notifier;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class DiaryController extends Controller
{
    /** /app: straight into the restaurant, or a chooser if there are several. */
    public function pick(Request $request)
    {
        $list = $request->user()->is_admin && ! $request->user()->restaurants()->exists()
            ? Restaurant::orderBy('name')->limit(50)->get()
            : $request->user()->restaurants;
        if ($list->count() === 1) {
            return redirect()->route('app.diary', $list->first());
        }
        return view('app.pick', ['list' => $list]);
    }

    public function today(Restaurant $restaurant)
    {
        return redirect()->route('app.diary', $restaurant);
    }

    private function day(Request $request, Restaurant $r): CarbonImmutable
    {
        $d = (string) $request->query('day', '');
        try {
            $day = $d ? CarbonImmutable::createFromFormat('!Y-m-d', $d, 'UTC') : null;
        } catch (\Throwable) {
            $day = null;
        }
        return $day ?: $r->wallNow()->startOfDay();
    }

    private function bookingsOn(Restaurant $r, CarbonImmutable $day)
    {
        return Booking::with(['guest', 'table'])->where('restaurant_id', $r->id)
            ->where('starts_at', '>=', $day)->where('starts_at', '<', $day->addDay())
            ->orderBy('starts_at')->orderBy('id')->get();
    }

    /** Printable list of the day's bookings for the kitchen and front of house. */
    public function print(Request $request, Restaurant $restaurant)
    {
        $day = $this->day($request, $restaurant);
        $bookings = $this->bookingsOn($restaurant, $day)->whereNotIn('status', ['cancelled', 'no_show', 'expired', 'awaiting_payment'])->values();
        return view('app.print', ['r' => $restaurant, 'day' => $day, 'bookings' => $bookings, 'tables' => $restaurant->tables()->get()]);
    }

    public function diary(Request $request, Restaurant $restaurant)
    {
        $day = $this->day($request, $restaurant);
        $bookings = $this->bookingsOn($restaurant, $day);
        $live = $bookings->whereIn('status', ['pending', 'confirmed', 'arrived', 'seated', 'completed', 'awaiting_payment']);
        $periods = $restaurant->periods()->where('weekday', $day->isoWeekday())->get();
        $pending = Booking::where('restaurant_id', $restaurant->id)->where('status', 'pending')->where('starts_at', '>=', $restaurant->wallNow())->count();
        $week = collect(range(0, 6))->map(function ($i) use ($restaurant, $day) {
            $d = $day->startOfWeek()->addDays($i);
            $q = Booking::where('restaurant_id', $restaurant->id)->whereIn('status', ['pending', 'confirmed', 'arrived', 'seated', 'completed'])
                ->where('starts_at', '>=', $d)->where('starts_at', '<', $d->addDay());
            return ['day' => $d, 'covers' => (int) $q->sum('party'), 'count' => $q->count()];
        });
        return view('app.diary', [
            'day' => $day,
            'today' => $restaurant->wallNow()->startOfDay(),
            'bookings' => $bookings,
            'covers' => $live->sum('party'),
            'count' => $live->count(),
            'periods' => $periods,
            'tables' => $restaurant->tables()->with('area')->get(),
            'combos' => $restaurant->combos()->get(),
            'areas' => $restaurant->areas,
            'pending' => $pending,
            'week' => $week,
            'view' => $request->query('view', 'timeline'),
        ]);
    }

    /** JSON for live updates (polled every 20s) and the floor plan. */
    public function feed(Request $request, Restaurant $restaurant)
    {
        $day = $this->day($request, $restaurant);
        return response()->json([
            'stamp' => Booking::where('restaurant_id', $restaurant->id)->max('updated_at'),
            'bookings' => $this->bookingsOn($restaurant, $day)->map(fn (Booking $b) => $this->json($b))->values(),
            'now' => $restaurant->wallNow()->format('Y-m-d H:i'),
        ]);
    }

    private function json(Booking $b): array
    {
        return [
            'id' => $b->id,
            'name' => $b->name,
            'party' => $b->party,
            'start' => $b->starts_at->format('H:i'),
            'end' => $b->ends_at->format('H:i'),
            'endsNextDay' => ! $b->ends_at->isSameDay($b->starts_at),
            'table' => $b->table_id,
            'tables' => $b->tableIds(),
            'status' => $b->status,
            'statusLabel' => $b->statusLabel(),
            'source' => $b->source,
            'notes' => $b->notes,
            'tags' => $b->guest?->tags ?? [],
            'visits' => $b->guest?->visits ?? 0,
            'phone' => $b->phone,
            'deposit' => $b->deposit_pence ? Booking::money($b->deposit_pence) . ' ' . ($b->paid ?: 'unpaid') : null,
        ];
    }

    public function show(Restaurant $restaurant, Booking $booking)
    {
        abort_unless($booking->restaurant_id === $restaurant->id, 404);
        return view('app.booking', [
            'b' => $booking->load('guest', 'table'),
            'tables' => $restaurant->tables,
            'combos' => $restaurant->combos()->get(),
            'history' => $booking->guest ? $booking->guest->bookings()->where('id', '!=', $booking->id)->limit(8)->get() : collect(),
        ]);
    }

    public function store(Request $request, Restaurant $restaurant, Bookings $svc, Notifier $notify)
    {
        $d = $request->validate([
            'source' => 'required|in:phone,walkin',
            'date' => 'required|date_format:Y-m-d',
            'time' => 'nullable|date_format:H:i',
            'party' => 'required|integer|min:1|max:99',
            'name' => 'nullable|string|max:120',
            'phone' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:190',
            'notes' => 'nullable|string|max:1000',
            'table_id' => ['nullable', 'regex:/^c?\d{1,9}$/'],
            'minutes' => 'nullable|integer|min:15|max:600',
            'force' => 'nullable|boolean',
            'send_email' => 'nullable|boolean',
            'waitlist_entry' => 'nullable|integer',
        ]);
        if ($d['source'] === 'walkin') {
            $now = $restaurant->wallNow();
            $d['date'] = $now->format('Y-m-d');
            $d['time'] = $now->format('H:i');
            $d['name'] = $d['name'] ?: 'Walk-in';
        } elseif (empty($d['time'])) {
            return back()->withErrors(['time' => 'Choose a time.'])->withInput();
        }
        try {
            $b = $svc->create($restaurant, $d, $d['source'], $request->user()->id);
        } catch (BookingException $e) {
            return back()->withErrors(['booking' => $e->getMessage()])->withInput()->with('open_add', true);
        }
        if (! empty($d['send_email']) && $b->email) {
            $notify->diner($b, 'confirmed');
        }
        return redirect()->route('app.diary', [$restaurant, 'day' => $b->starts_at->format('Y-m-d')])->with('ok', 'Booking added for ' . $b->name . ', ' . $b->who() . ' at ' . $b->starts_at->format('g:ia') . ($b->table_id ? ' on ' . $b->seatName() : '') . '.');
    }

    /** Edit a booking: time, party, table, details. */
    public function update(Request $request, Restaurant $restaurant, Booking $booking)
    {
        abort_unless($booking->restaurant_id === $restaurant->id, 404);
        $d = $request->validate([
            'date' => 'required|date_format:Y-m-d',
            'time' => 'required|date_format:H:i',
            'minutes' => 'required|integer|min:15|max:600',
            'party' => 'required|integer|min:1|max:99',
            'table_id' => ['nullable', 'regex:/^c?\d{1,9}$/'],
            'name' => 'required|string|max:120',
            'phone' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:190',
            'notes' => 'nullable|string|max:1000',
            'staff_notes' => 'nullable|string|max:2000',
            'force' => 'nullable|boolean',
        ]);
        $start = CarbonImmutable::createFromFormat('Y-m-d H:i', $d['date'] . ' ' . $d['time'], 'UTC');
        $end = $start->addMinutes((int) $d['minutes']);
        $avail = new Availability($restaurant);
        $seat = null;
        if ($d['table_id']) {
            $seat = $avail->seatFor((string) $d['table_id'], $restaurant->tables()->get(), $restaurant->combos()->get());
            if (! $seat) {
                return back()->withErrors(['booking' => 'That table no longer exists.'])->withInput();
            }
        }
        if ($seat && empty($d['force'])) {
            $ids = array_merge([$seat[0]->id], $seat[1]);
            $clash = $avail->holding($start, $end, $booking->id)->first(fn ($b) => array_intersect($ids, $b->tableIds()));
            if ($clash) {
                return back()->withErrors(['booking' => 'That table is taken then by ' . $clash->name . ' (' . $clash->starts_at->format('H:i') . '). Pick another table or tick “Double-book anyway”.'])->withInput();
            }
        }
        $booking->fill([
            'starts_at' => $start, 'ends_at' => $end, 'party' => $d['party'], 'table_id' => $seat ? $seat[0]->id : null, 'joined' => $seat && $seat[1] ? $seat[1] : null,
            'name' => $d['name'], 'phone' => $d['phone'], 'email' => $d['email'], 'notes' => $d['notes'], 'staff_notes' => $d['staff_notes'],
        ])->save();
        return redirect()->route('app.diary', [$restaurant, 'day' => $start->format('Y-m-d')])->with('ok', 'Booking updated.');
    }

    public function status(Request $request, Restaurant $restaurant, Booking $booking, Bookings $svc)
    {
        abort_unless($booking->restaurant_id === $restaurant->id, 404);
        $status = $request->validate(['status' => 'required|in:' . implode(',', array_keys(Booking::STATUSES))])['status'];
        if ($request->filled('table_id')) {
            $booking->update(['table_id' => $restaurant->tables()->whereKey($request->integer('table_id'))->value('id'), 'joined' => null]);
        }
        $svc->setStatus($booking, $status, 'venue');
        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'status' => $booking->status]);
        }
        return back()->with('ok', $booking->name . ': ' . strtolower($booking->statusLabel()) . '.');
    }

    /** Staff view of free times (ignores notice period, includes all tables). */
    public function availability(Request $request, Restaurant $restaurant)
    {
        return response()->json((new Availability($restaurant))->slots((string) $request->query('date'), (int) $request->query('party', 2)));
    }
}
