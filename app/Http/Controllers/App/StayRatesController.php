<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\Stay;
use App\Models\StayBlock;
use App\Models\StayDayRate;
use App\Models\StayType;
use App\Services\StayEngine;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * The rates calendar: a property's price for every night, the shortest stay starting that night, and whether guests
 * can arrive, leave, or book at all. Change one night or a range of dates.
 */
class StayRatesController extends Controller
{
    public function show(Request $request, Restaurant $restaurant, StayType $type, StayEngine $engine)
    {
        abort_unless($type->restaurant_id === $restaurant->id, 404);
        $today = CarbonImmutable::createFromFormat('!Y-m-d', $restaurant->wallNow()->format('Y-m-d'), 'UTC');
        try {
            $from = CarbonImmutable::createFromFormat('!Y-m-d', (string) $request->query('month', $today->format('Y-m')) . '-01', 'UTC');
        } catch (\Throwable) {
            $from = $today->startOfMonth();
        }
        $to = $from->addMonths(3);
        // Each night's price (seasons, weekend prices and the night's own price), for the guests the price includes.
        $nights = collect($engine->quote($type, $from, $to, max(1, (int) $type->included), 0, [], false, 0, ['auto' => false])['nights'])->pluck('pence', 'date');
        $own = $type->dayRates()->whereBetween('date', [$from->format('Y-m-d'), $to->format('Y-m-d')])->get()->keyBy(fn ($x) => $x->date->format('Y-m-d'));
        $rates = $type->rates()->where('date_from', '<=', $to->format('Y-m-d'))->where('date_to', '>=', $from->format('Y-m-d'))->get();
        $arrive = $engine->arrivals($type, $from, $to);
        // How many units are taken each night.
        $units = $type->units()->where('active', true)->pluck('id');
        $taken = [];
        $stays = Stay::whereIn('stay_unit_id', $units)->whereIn('status', Stay::HOLDING)->where('arrival', '<', $to->format('Y-m-d'))->where('departure', '>', $from->format('Y-m-d'))->get(['arrival', 'departure']);
        $blocks = StayBlock::whereIn('stay_unit_id', $units)->where('date_from', '<', $to->format('Y-m-d'))->where('date_to', '>', $from->format('Y-m-d'))->get(['date_from', 'date_to']);
        foreach ($stays as $s) {
            for ($d = $s->arrival; $d->lt($s->departure); $d = $d->addDay()) { $k = $d->format('Y-m-d'); $taken[$k] = ($taken[$k] ?? 0) + 1; }
        }
        foreach ($blocks as $b) {
            for ($d = CarbonImmutable::parse($b->date_from); $d->lt(CarbonImmutable::parse($b->date_to)); $d = $d->addDay()) { $k = $d->format('Y-m-d'); $taken[$k] = ($taken[$k] ?? 0) + 1; }
        }
        $bb = $type->sellsBb() && $request->query('plan') === 'bb';
        $days = [];
        for ($d = $from; $d->lt($to); $d = $d->addDay()) {
            $k = $d->format('Y-m-d');
            $season = $rates->sortByDesc('id')->first(fn ($x) => $x->date_from->format('Y-m-d') <= $k && $x->date_to->format('Y-m-d') >= $k);
            $o = $own->get($k);
            $days[$k] = [
                'price' => (int) ($nights[$k] ?? 0), 'own_price' => $o && $o->price_pence !== null,
                'max' => $o && $o->max_nights ? (int) $o->max_nights : null,
                'min' => $o && $o->min_nights ? (int) $o->min_nights : max((int) $type->min_nights, (int) ($season?->min_nights ?? 0)), 'own_min' => (bool) ($o && $o->min_nights),
                'arrive' => ! isset($arrive[$k]), 'no_departure' => (bool) $o?->no_departure, 'closed' => (bool) $o?->closed,
                'season' => $season?->name, 'taken' => $taken[$k] ?? 0,
            ];
            if ($bb) {
                // The Bed and breakfast rate: the night's own B&B settings, otherwise the room-only ones plus breakfast.
                $x = $days[$k];
                $days[$k] = array_merge($x, [
                    'price' => $o && $o->bb_price_pence !== null ? (int) $o->bb_price_pence : $type->bbPrice($x['price']), 'own_price' => $o && $o->bb_price_pence !== null,
                    'min' => $o && $o->bb_min_nights ? (int) $o->bb_min_nights : $x['min'], 'max' => $o && $o->bb_max_nights ? (int) $o->bb_max_nights : $x['max'],
                    'arrive' => $o && $o->bb_no_arrival !== null ? ! $o->bb_no_arrival : $x['arrive'], 'no_departure' => $o && $o->bb_no_departure !== null ? (bool) $o->bb_no_departure : $x['no_departure'],
                    'closed' => $x['closed'] || (bool) $o?->bb_closed,
                ]);
            }
        }
        $types = $restaurant->stayTypes()->get(['id', 'name']);
        return view('app.lets.ratecal', ['plan' => $bb ? 'bb' : 'room', 'p' => self::prefix(), 'types' => $types, 't' => $type, 'from' => $from, 'days' => $days, 'units' => $units->count(), 'today' => $today->format('Y-m-d'),
            ]);
    }

    /** The same screens serve Holiday lets (app.lets.*) and hotels and B&Bs (app.stays.*). */
    public static function prefix(): string
    {
        return request()->routeIs('app.stays.*') ? 'app.stays.' : 'app.lets.';
    }

    /** Set or clear a range of nights: their price, shortest stay, no arrivals or departures, closed. Only the days of the week ticked. */
    public function save(Request $request, Restaurant $restaurant, StayType $type)
    {
        abort_unless($type->restaurant_id === $restaurant->id, 404);
        $d = $request->validate(['from' => 'required|date_format:Y-m-d', 'to' => 'required|date_format:Y-m-d|after_or_equal:from',
            'days' => 'nullable|array', 'days.*' => 'integer|min:1|max:7',
            'price' => 'nullable|numeric|min:0|max:100000', 'min_nights' => 'nullable|integer|min:1|max:60', 'max_nights' => 'nullable|integer|min:1|max:365',
            'arrival' => 'nullable|in:keep,yes,no', 'departure' => 'nullable|in:keep,yes,no', 'open' => 'nullable|in:keep,open,closed', 'clear' => 'nullable|boolean', 'plan' => 'nullable|in:room,bb']);
        $bb = ($d['plan'] ?? 'room') === 'bb' && $type->sellsBb();
        $from = CarbonImmutable::createFromFormat('!Y-m-d', $d['from'], 'UTC');
        $to = CarbonImmutable::createFromFormat('!Y-m-d', $d['to'], 'UTC');
        abort_if($from->diffInDays($to) > 400, 422, 'Choose up to about a year at a time.');
        $days = array_map('intval', $d['days'] ?? [1, 2, 3, 4, 5, 6, 7]);
        $n = 0;
        for ($x = $from; $x->lte($to); $x = $x->addDay()) {
            if (! in_array($x->dayOfWeekIso, $days, true)) {
                continue;
            }
            $row = StayDayRate::firstOrNew(['stay_type_id' => $type->id, 'date' => $x->format('Y-m-d')]);
            if ($bb) {
                // The Bed and breakfast rate's own settings for these nights.
                if ($request->boolean('clear')) {
                    $row->fill(['bb_price_pence' => null, 'bb_min_nights' => null, 'bb_max_nights' => null, 'bb_no_arrival' => null, 'bb_no_departure' => null, 'bb_closed' => null]);
                } else {
                    if (isset($d['price']) && $d['price'] !== '') { $row->bb_price_pence = (int) round($d['price'] * 100); }
                    if (! empty($d['min_nights'])) { $row->bb_min_nights = (int) $d['min_nights']; }
                    if (! empty($d['max_nights'])) { $row->bb_max_nights = (int) $d['max_nights']; }
                    if (($d['arrival'] ?? 'keep') !== 'keep') { $row->bb_no_arrival = $d['arrival'] === 'no'; }
                    if (($d['departure'] ?? 'keep') !== 'keep') { $row->bb_no_departure = $d['departure'] === 'no'; }
                    if (($d['open'] ?? 'keep') !== 'keep') { $row->bb_closed = $d['open'] === 'closed'; }
                }
                $row->editedRate = 'bb';
                if ($row->isEmpty()) {
                    if ($row->exists) { $row->delete(); }
                } else {
                    $row->save();
                }
                $n++;
                continue;
            }
            if ($request->boolean('clear')) {
                $row->fill(['price_pence' => null, 'min_nights' => null, 'max_nights' => null, 'no_arrival' => false, 'no_departure' => false, 'closed' => false]);
                if ($row->exists) { $row->isEmpty() ? $row->delete() : $row->save(); $n++; }
                continue;
            }
            if (isset($d['price']) && $d['price'] !== '') { $row->price_pence = (int) round($d['price'] * 100); }
            if (! empty($d['min_nights'])) { $row->min_nights = (int) $d['min_nights']; }
            if (! empty($d['max_nights'])) { $row->max_nights = (int) $d['max_nights']; }
            if (($d['arrival'] ?? 'keep') !== 'keep') { $row->no_arrival = $d['arrival'] === 'no'; }
            if (($d['departure'] ?? 'keep') !== 'keep') { $row->no_departure = $d['departure'] === 'no'; }
            if (($d['open'] ?? 'keep') !== 'keep') { $row->closed = $d['open'] === 'closed'; }
            // A night with nothing of its own left is removed.
            if ($row->isEmpty()) {
                if ($row->exists) { $row->delete(); }
                continue;
            }
            $row->save();
            $n++;
        }
        return redirect()->route(self::prefix() . 'ratecal', [$restaurant, $type, 'month' => $from->format('Y-m')] + ($bb ? ['plan' => 'bb'] : []))
            ->with('ok', $request->boolean('clear') ? $n . ' night' . ($n === 1 ? '' : 's') . ' back to the season prices.' : $n . ' night' . ($n === 1 ? '' : 's') . ' updated.');
    }
}
