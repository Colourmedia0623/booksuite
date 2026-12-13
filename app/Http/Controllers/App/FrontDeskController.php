<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\Stay;
use App\Models\StayBlock;
use App\Services\StayEngine;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** The front desk: today at a glance (occupancy, who's arriving and leaving, problems to sort) and the days ahead. */
class FrontDeskController extends Controller
{
    public const TABS = ['arrivals' => 'Arrivals', 'departures' => 'Departures', 'inhouse' => 'In house', 'stayovers' => 'Stayovers', 'bookings' => 'New bookings', 'cancellations' => 'Cancellations', 'overbookings' => 'Overbookings'];

    public function __construct(private StayEngine $engine) {}

    public const PRINTS = ['arrivals' => 'Arrivals', 'departures' => 'Departures', 'inhouse' => 'Who’s staying', 'housekeeping' => 'Housekeeping'];

    /** Lists to print: arrivals, departures, who's staying tonight, and the housekeeping sheet. */
    public function print(Request $request, Restaurant $restaurant)
    {
        $today = $restaurant->wallNow()->startOfDay();
        $day = $this->date($request->query('day')) ?? CarbonImmutable::createFromFormat('!Y-m-d', $today->format('Y-m-d'), 'UTC');
        $d = $day->format('Y-m-d');
        $list = array_key_exists($request->query('list'), self::PRINTS) ? $request->query('list') : 'arrivals';
        $base = fn () => Stay::where('restaurant_id', $restaurant->id)->with('unit', 'type', 'charges');
        $arr = $base()->where('arrival', $d)->whereIn('status', ['confirmed', 'awaiting_payment', 'checked_in'])->get();
        $dep = $base()->where('departure', $d)->whereIn('status', ['checked_in', 'confirmed', 'checked_out'])->get();
        $stay = $base()->whereIn('status', ['checked_in', 'confirmed'])->where('arrival', '<=', $d)->where('departure', '>', $d)->get();
        $rows = match ($list) {
            'arrivals' => $arr->sortBy(fn ($s) => [$s->eta ?: '99', $s->unit?->name]),
            'departures' => $dep->sortBy(fn ($s) => $s->unit?->name),
            default => $stay->sortBy(fn ($s) => $s->unit?->name),
        };
        $rooms = collect();
        if ($list === 'housekeeping') {
            // Every room, with what it needs today.
            foreach ($restaurant->stayUnits()->where('active', true)->orderBy('name')->get() as $u) {
                $out = $dep->firstWhere('stay_unit_id', $u->id);
                $in = $arr->firstWhere('stay_unit_id', $u->id);
                $over = $stay->first(fn ($s) => $s->stay_unit_id === $u->id && $s->arrival->format('Y-m-d') < $d);
                $job = match (true) {
                    $u->housekeeping === 'out' => 'Out of order',
                    (bool) $out => 'Departure clean' . ($in ? ', then arrival' : ''),
                    (bool) $over => 'Stayover service',
                    (bool) $in => $u->housekeeping === 'clean' ? 'Ready: check for arrival' : 'Clean for arrival',
                    default => $u->housekeeping === 'clean' ? 'Empty' : 'Clean (empty)',
                };
                $rooms->push(['unit' => $u, 'job' => $job, 'out' => $out, 'in' => $in, 'over' => $over]);
            }
        }
        return view('app.stays.print', ['day' => $day, 'list' => $list, 'rows' => $rows->values(), 'rooms' => $rooms]);
    }

    public function index(Request $request, Restaurant $restaurant)
    {
        $today = $restaurant->wallNow()->startOfDay();
        $day = $this->date($request->query('day')) ?? CarbonImmutable::createFromFormat('!Y-m-d', $today->format('Y-m-d'), 'UTC');
        $d = $day->format('Y-m-d');
        $tab = array_key_exists($request->query('tab'), self::TABS) ? $request->query('tab') : 'arrivals';
        $base = fn () => Stay::where('restaurant_id', $restaurant->id)->with('unit', 'type', 'charges');

        // Today's rooms: booked, blocked (closed dates or out of order), available.
        $units = $restaurant->stayUnits()->where('active', true)->get();
        $night = $base()->whereIn('status', Stay::HOLDING)->where('arrival', '<=', $d)->where('departure', '>', $d)
            ->where(fn ($q) => $q->where('status', '!=', 'awaiting_payment')->orWhere('hold_until', '>', now()))->get();
        $bookedIds = $night->pluck('stay_unit_id')->filter()->unique();
        $blockedIds = StayBlock::whereIn('stay_unit_id', $units->pluck('id'))->where('date_from', '<=', $d)->where('date_to', '>', $d)->pluck('stay_unit_id')
            ->merge($units->where('housekeeping', 'out')->pluck('id'))->unique()->diff($bookedIds);
        $booked = $bookedIds->count() + $night->whereNull('stay_unit_id')->count();
        $occ = ['total' => $units->count(), 'booked' => min($booked, $units->count()), 'blocked' => $blockedIds->count()];
        $occ['available'] = max(0, $occ['total'] - $occ['booked'] - $occ['blocked']);

        $lists = [
            'arrivals' => $base()->where('arrival', $d)->whereIn('status', ['confirmed', 'awaiting_payment', 'checked_in'])->orderBy('eta')->get(),
            'departures' => $base()->where('departure', $d)->whereIn('status', ['checked_in', 'confirmed', 'checked_out'])->get(),
            'inhouse' => $base()->where('status', 'checked_in')->where('arrival', '<=', $d)->where('departure', '>=', $d)->get(),
            'stayovers' => $base()->whereIn('status', ['checked_in', 'confirmed'])->where('arrival', '<', $d)->where('departure', '>', $d)->get(),
            'bookings' => $base()->where('created_at', '>=', $this->utc($restaurant, $day))->where('created_at', '<', $this->utc($restaurant, $day->addDay()))->latest()->get(),
            'cancellations' => $base()->whereIn('status', ['cancelled', 'no_show'])->where('cancelled_at', '>=', $this->utc($restaurant, $day))->where('cancelled_at', '<', $this->utc($restaurant, $day->addDay()))->get(),
            'overbookings' => $this->clashes($restaurant, $day),
        ];
        $counts = array_map(fn ($l) => $l->count(), $lists);

        // The days ahead.
        $span = in_array((int) $request->query('span'), [7, 14, 30], true) ? (int) $request->query('span') : 14;
        $forecast = [];
        for ($i = 0; $i < $span; $i++) {
            $x = $day->addDays($i);
            $forecast[] = ['date' => $x] + $this->engine->stats($restaurant, $x, $x);
        }
        $total = $this->engine->stats($restaurant, $day, $day->addDays($span - 1));

        // Messages from guests: web chat, texts and emails, newest first, the ones waiting for a reply at the top.
        $messages = \App\Models\Conversation::where('restaurant_id', $restaurant->id)->where('status', 'open')
            ->orderByDesc('needs_staff')->orderByDesc('last_at')->limit(8)
            ->with(['messages' => fn ($q) => $q->reorder('id', 'desc')->limit(1), 'guest'])->get();
        return view('app.stays.desk', ['messages' => $messages, 'waiting' => $messages->where('needs_staff', true)->count(), 'day' => $day, 'today' => $today, 'tab' => $tab, 'occ' => $occ, 'list' => $lists[$tab], 'counts' => $counts,
            'forecast' => $forecast, 'total' => $total, 'span' => $span, 'free' => $this->freeByType($restaurant, $lists['arrivals']->merge($lists['overbookings'])->whereNull('stay_unit_id')->merge($lists['overbookings'])->unique('id'))]);
    }

    /** Puts a stay into a room (from the Assign button). */
    public function assign(Request $request, Restaurant $restaurant, Stay $stay)
    {
        abort_unless($stay->restaurant_id === $restaurant->id, 404);
        $unit = $restaurant->stayUnits()->where('active', true)->findOrFail((int) $request->validate(['unit' => 'required|integer'])['unit']);
        if (! $this->engine->unitFree($unit, $stay->arrival, $stay->departure, $stay->id)) {
            return back()->withErrors(['unit' => $unit->name . ' isn’t free for those nights.']);
        }
        if ($unit->stay_type_id !== $stay->stay_type_id && $unit->type->sleeps < $stay->guests()) {
            return back()->withErrors(['unit' => $unit->name . ' only sleeps ' . $unit->type->sleeps . '.']);
        }
        $stay->update(['stay_unit_id' => $unit->id, 'stay_type_id' => $unit->stay_type_id]);
        return back()->with('ok', $stay->name . ' is in ' . $unit->name . '.');
    }

    /**
     * Stays that need a room sorting from this day on: no room given yet, two stays in one room,
     * or a room that's out of order or closed on those nights.
     */
    private function clashes(Restaurant $r, CarbonImmutable $from)
    {
        $to = $from->addDays(60)->format('Y-m-d');
        $stays = Stay::where('restaurant_id', $r->id)->whereIn('status', ['confirmed', 'checked_in'])->where('departure', '>', $from->format('Y-m-d'))->where('arrival', '<', $to)
            ->with('unit', 'type', 'charges')->orderBy('arrival')->get();
        $bad = collect();
        foreach ($stays as $s) {
            $why = null;
            if (! $s->stay_unit_id) {
                $why = 'No room given yet';
            } elseif ($s->unit && $s->unit->housekeeping === 'out') {
                $why = $s->unit->name . ' is out of order';
            } elseif ($stays->contains(fn ($o) => $o->id !== $s->id && $o->stay_unit_id === $s->stay_unit_id && $o->arrival->lt($s->departure) && $o->departure->gt($s->arrival))) {
                $why = 'Another stay is in ' . $s->unit->name . ' too';
            } elseif (StayBlock::where('stay_unit_id', $s->stay_unit_id)->where('date_from', '<', $s->departure->format('Y-m-d'))->where('date_to', '>', $s->arrival->format('Y-m-d'))->exists()) {
                $why = $s->unit->name . ' is closed on some of those nights';
            }
            if ($why) {
                $s->setAttribute('problem', $why);
                $bad->push($s);
            }
        }
        return $bad;
    }

    /** For each stay needing a room: the rooms free for its nights (same type first). */
    private function freeByType(Restaurant $r, $stays): array
    {
        $out = [];
        $units = $r->stayUnits()->where('active', true)->with('type')->get();
        foreach ($stays as $s) {
            $out[$s->id] = $units->filter(fn ($u) => $u->type && $u->type->sleeps >= $s->guests() && $this->engine->unitFree($u, $s->arrival, $s->departure, $s->id))
                ->sortBy(fn ($u) => ($u->stay_type_id === $s->stay_type_id ? 0 : 1) . $u->name)->values();
        }
        return $out;
    }

    /** Midnight at the venue on that day, as a real (UTC) time. */
    private function utc(Restaurant $r, CarbonImmutable $day): CarbonImmutable
    {
        return CarbonImmutable::parse($day->format('Y-m-d') . ' 00:00:00', $r->timezone)->utc();
    }

    private function date(?string $d): ?CarbonImmutable
    {
        try {
            return $d ? CarbonImmutable::createFromFormat('!Y-m-d', $d, 'UTC') : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
