<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\StayDayRate;
use App\Models\StayRate;
use App\Models\StayType;
use App\Services\StayEngine;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * Bulk rates: change many properties and dates at once. Either each night's own price and rules
 * (set a price, or move the current price up or down by a percentage or an amount; shortest stay, arrivals,
 * departures, open or closed; or back to the season prices), or add the same season to them all.
 * Always previewed first; nothing changes until Apply.
 */
class LetsBulkController extends Controller
{
    public function show(Request $request, Restaurant $restaurant)
    {
        return view('app.lets.bulk', ['p' => StayRatesController::prefix(), 'props' => $this->props($restaurant), 'owners' => $restaurant->stayOwners()->get(['id', 'name']), 'preview' => null, 'in' => []]);
    }

    public function run(Request $request, Restaurant $restaurant, StayEngine $engine)
    {
        $d = $request->validate([
            'mode' => 'required|in:nights,season',
            'types' => 'required|array|min:1', 'types.*' => 'integer',
            'from' => 'required|date_format:Y-m-d', 'to' => 'required|date_format:Y-m-d|after_or_equal:from',
            'days' => 'nullable|array', 'days.*' => 'integer|min:1|max:7',
            'price_how' => 'nullable|in:keep,set,up_pct,down_pct,up_amt,down_amt,clear',
            'price' => 'nullable|numeric|min:0|max:100000', 'round' => 'nullable|in:none,pound,five',
            'min_nights' => 'nullable|integer|min:1|max:60', 'max_nights' => 'nullable|integer|min:1|max:365',
            'arrival' => 'nullable|in:keep,yes,no', 'departure' => 'nullable|in:keep,yes,no', 'open' => 'nullable|in:keep,open,closed',
            'season_name' => 'nullable|required_if:mode,season|string|max:60', 'season_how' => 'nullable|in:set,pct',
            'season_price' => 'nullable|numeric|min:0|max:100000', 'season_weekend' => 'nullable|numeric|min:0|max:100000', 'season_week' => 'nullable|numeric|min:0|max:1000000',
            'season_min' => 'nullable|integer|min:1|max:60', 'season_arrive' => 'nullable|array', 'season_arrive.*' => 'integer|min:1|max:7', 'season_breaks' => 'nullable|in:,0,1',
        ], ['types.required' => 'Tick at least one property.', 'season_name.required_if' => 'Give the season a name.']);
        $from = CarbonImmutable::createFromFormat('!Y-m-d', $d['from'], 'UTC');
        $to = CarbonImmutable::createFromFormat('!Y-m-d', $d['to'], 'UTC');
        if ($from->diffInDays($to) > 400) {
            return back()->withErrors(['to' => 'Choose up to about a year at a time.'])->withInput();
        }
        $types = $this->props($restaurant)->whereIn('id', array_map('intval', $d['types']))->values();
        $apply = $request->input('go') === 'apply';
        $days = array_map('intval', $d['days'] ?? [1, 2, 3, 4, 5, 6, 7]);
        $rows = [];

        foreach ($types as $t) {
            if ($d['mode'] === 'season') {
                $base = $t->price_pence;
                $price = ($d['season_how'] ?? 'set') === 'pct' ? (int) round($base * (1 + ((float) ($d['season_price'] ?? 0)) / 100)) : (int) round(((float) ($d['season_price'] ?? 0)) * 100);
                $row = ['type' => $t, 'nights' => $from->diffInDays($to) + 1, 'before' => $base, 'after' => $price, 'note' => $d['season_name']];
                if ($apply) {
                    StayRate::create(['stay_type_id' => $t->id, 'name' => $d['season_name'], 'date_from' => $d['from'], 'date_to' => $d['to'], 'price_pence' => $price,
                        'weekend_pence' => isset($d['season_weekend']) && $d['season_weekend'] !== '' ? (int) round($d['season_weekend'] * 100) : null,
                        'week_pence' => isset($d['season_week']) && $d['season_week'] !== '' ? (int) round($d['season_week'] * 100) : null,
                        'min_nights' => $d['season_min'] ?? null,
                        'arrival_days' => ! empty($d['season_arrive']) && count($d['season_arrive']) < 7 ? array_values(array_map('intval', $d['season_arrive'])) : null,
                        'breaks_only' => isset($d['season_breaks']) && $d['season_breaks'] !== '' ? (bool) $d['season_breaks'] : null]);
                }
                $rows[] = $row;
                continue;
            }
            // Each night's current price, from seasons, weekend prices and its own price.
            $now = collect($engine->quote($t, $from, $to->addDay(), max(1, (int) $t->included), 0, [], false, 0, ['auto' => false])['nights'])->pluck('pence', 'date');
            $own = $t->dayRates()->whereBetween('date', [$from->format('Y-m-d'), $to->format('Y-m-d')])->get()->keyBy(fn ($x) => $x->date->format('Y-m-d'));
            $count = 0; $before = []; $after = [];
            for ($x = $from; $x->lte($to); $x = $x->addDay()) {
                if (! in_array($x->dayOfWeekIso, $days, true)) continue;
                $k = $x->format('Y-m-d');
                $cur = (int) ($now[$k] ?? $t->price_pence);
                $row = $own->get($k) ?? new StayDayRate(['stay_type_id' => $t->id, 'date' => $k]);
                $how = $d['price_how'] ?? 'keep';
                if ($how === 'clear') {
                    $count++;
                    if ($apply && $row->exists) { $row->delete(); }
                    continue;
                }
                $new = $this->price($how, $cur, (float) ($d['price'] ?? 0), $d['round'] ?? 'none');
                if ($new !== null) { $row->price_pence = $new; $before[] = $cur; $after[] = $new; }
                if (! empty($d['min_nights'])) { $row->min_nights = (int) $d['min_nights']; }
                if (! empty($d['max_nights'])) { $row->max_nights = (int) $d['max_nights']; }
                if (($d['arrival'] ?? 'keep') !== 'keep') { $row->no_arrival = $d['arrival'] === 'no'; }
                if (($d['departure'] ?? 'keep') !== 'keep') { $row->no_departure = $d['departure'] === 'no'; }
                if (($d['open'] ?? 'keep') !== 'keep') { $row->closed = $d['open'] === 'closed'; }
                $count++;
                if ($apply) {
                    if ($row->price_pence === null && ! $row->min_nights && ! $row->max_nights && ! $row->no_arrival && ! $row->no_departure && ! $row->closed) {
                        if ($row->exists) { $row->delete(); }
                    } else {
                        $row->save();
                    }
                }
            }
            $rows[] = ['type' => $t, 'nights' => $count, 'before' => $before ? (int) round(array_sum($before) / count($before)) : null, 'after' => $after ? (int) round(array_sum($after) / count($after)) : null,
                'note' => ($d['price_how'] ?? 'keep') === 'clear' ? 'Back to season prices' : null];
        }

        if ($apply) {
            $n = collect($rows)->sum('nights');
            return redirect()->route(StayRatesController::prefix() . 'bulk', $restaurant)->with('ok', $d['mode'] === 'season'
                ? 'Season “' . $d['season_name'] . '” added to ' . count($rows) . ' propert' . (count($rows) === 1 ? 'y' : 'ies') . '.'
                : $n . ' night' . ($n === 1 ? '' : 's') . ' changed across ' . count($rows) . ' propert' . (count($rows) === 1 ? 'y' : 'ies') . '.');
        }
        return view('app.lets.bulk', ['p' => StayRatesController::prefix(), 'props' => $this->props($restaurant), 'owners' => $restaurant->stayOwners()->get(['id', 'name']), 'preview' => $rows, 'in' => $d]);
    }

    /** A night's new price, in pence: set, or the current price moved by a percentage or an amount; null to leave it. */
    private function price(string $how, int $cur, float $v, string $round): ?int
    {
        $p = match ($how) {
            'set' => $v * 100,
            'up_pct' => $cur * (1 + $v / 100),
            'down_pct' => $cur * (1 - $v / 100),
            'up_amt' => $cur + $v * 100,
            'down_amt' => $cur - $v * 100,
            default => null,
        };
        if ($p === null) return null;
        $p = max(0, $p);
        return (int) match ($round) {
            'pound' => round($p / 100) * 100,
            'five' => round($p / 500) * 500,
            default => round($p),
        };
    }

    /** Holiday lets: the let properties. Hotels and B&Bs: every room type. */
    private function props(Restaurant $restaurant)
    {
        return StayRatesController::prefix() === 'app.stays.' ? $restaurant->stayTypes()->with(['owner', 'units'])->get() : LetsController::properties($restaurant);
    }
}
