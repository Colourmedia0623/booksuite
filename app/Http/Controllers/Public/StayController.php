<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\Stay;
use App\Models\StayType;
use App\Models\StayUnit;
use App\Services\Payments;
use App\Services\StayCalendar;
use App\Services\StayDining;
use App\Services\StayEngine;
use App\Services\StayMail;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Guests booking rooms, cottages, pods and pitches, and managing their stay. */
class StayController extends Controller
{
    public function __construct(private StayEngine $engine, private StayDining $dining) {}

    public function search(Request $request, Restaurant $restaurant)
    {
        // An agency's or a cottage's own start page: the property search.
        if ($restaurant->allows('lets') && $restaurant->setting('stays_index') === 'properties' && ! $request->hasAny(['arrival', 'type', 'kind', 'browse', 'skip'])) {
            return redirect()->route('public.properties', [$restaurant] + $request->only(['embed', 'adults', 'children', 'code']));
        }
        $open = $this->open($restaurant);
        [$arrival, $departure, $adults, $children] = $this->criteria($request, $restaurant);
        $code = $this->code($request);
        $searched = $open && $request->has('arrival') && $arrival && $departure;
        $found = $searched ? $this->engine->search($restaurant, $arrival, $departure, $adults, $children, $code)->keyBy(fn ($x) => $x['type']->id) : collect();
        $types = $open ? $restaurant->stayTypes()->where('active', true)->with(['units' => fn ($q) => $q->where('active', true)])->get() : collect();
        $only = $types->firstWhere('id', (int) $request->query('type'));
        // Rooms, cottages, apartments… : guests can look at one kind of place at a time.
        $kind = array_key_exists((string) $request->query('kind'), \App\Models\StayType::GROUPS) && $types->contains('kind', $request->query('kind')) ? $request->query('kind') : null;
        // Every room type as a card: bookable ones with their price, the rest marked unavailable for these dates.
        $cards = $types->filter(fn ($t) => (! $only || $t->id === $only->id) && (! $kind || $t->kind === $kind))->map(fn ($t) => [
            'type' => $t, 'hit' => $found->get($t->id), 'units' => $t->units->each(fn ($u) => $u->setRelation('type', $t)),
            'from' => min($t->price_pence, $t->weekend_pence ?: $t->price_pence),
        ])->sortBy(fn ($c) => $searched && ! $c['hit'] ? 1 : 0)->values();
        $embed = $this->embed($request);
        return $this->framed(response()->view('public.stay.search', ['r' => $restaurant, 'open' => $open, 'arrival' => $arrival, 'departure' => $departure, 'adults' => $adults, 'children' => $children,
            'basketCount' => count((array) session($this->basketKey($restaurant), [])),
            'searched' => $searched, 'cards' => $cards, 'only' => $only, 'types' => $types, 'ahead' => (int) $restaurant->setting('stays_ahead_days'),
            // The start page ("What are you looking for?") when nothing's been chosen yet. Off for now: /stay opens on the places to stay.
            'landing' => $open && (bool) $restaurant->setting('stays_landing') && ! $searched && ! $request->hasAny(['browse', 'type', 'arrival', 'kind']), 'kind' => $kind,
            // "When are you visiting?": a full page of dates with the lowest price on each, after choosing what to look at.
            'datesStep' => $open && ! $searched && ($kind || $request->query('browse') === 'rooms') && ! $request->hasAny(['skip', 'type', 'arrival']),
            'browse' => (string) $request->query('browse'),
            'packages' => $open ? $restaurant->stayPackages()->where('active', true)->get()->filter(fn ($p) => ! $p->stay_to || $p->stay_to->gte($restaurant->wallNow()->startOfDay()))->values() : collect(), 'today' => $restaurant->wallNow()->startOfDay(), 'embed' => $embed, 'code' => $code,
            'outlets' => $open ? $restaurant->diningOutlets() : collect(),
            'offers' => $open ? $restaurant->stayPromos()->where('active', true)->whereNull('code')->get()->filter(fn ($p) => ! $p->book_until || $p->book_until->gte($restaurant->wallNow()->startOfDay())) : collect()]), $embed);
    }

    /** "Reserve a table. Where would you like to eat?": the hotel's restaurants, each opening its own booking page. */
    public function dine(Request $request, Restaurant $restaurant)
    {
        $outlets = $restaurant->diningOutlets();
        abort_if($outlets->isEmpty(), 404);
        $embed = $this->embed($request);
        if ($outlets->count() === 1) {
            return redirect()->route('public.book', [$outlets->first()] + ($embed ? ['embed' => 1] : []));
        }
        return $this->framed(response()->view('public.stay.dine', ['r' => $restaurant, 'outlets' => $outlets, 'embed' => $embed]), $embed);
    }

    /** Nightly prices and sold-out nights for the date picker: a month (or two) at a time. */
    public function calendar(Request $request, Restaurant $restaurant)
    {
        abort_unless($this->open($restaurant), 404);
        $today = $restaurant->wallNow()->startOfDay();
        try {
            $from = CarbonImmutable::createFromFormat('!Y-m-d', (string) $request->query('month', $today->format('Y-m')) . '-01', 'UTC');
        } catch (\Throwable) {
            $from = CarbonImmutable::createFromFormat('!Y-m-d', $today->format('Y-m') . '-01', 'UTC');
        }
        $months = max(1, min(2, (int) $request->query('months', 2)));
        $to = $from->addMonths($months);
        $last = CarbonImmutable::createFromFormat('!Y-m-d', $today->addDays((int) $restaurant->setting('stays_ahead_days') + 1)->format('Y-m-d'), 'UTC');
        $start = max($from, CarbonImmutable::createFromFormat('!Y-m-d', $today->format('Y-m-d'), 'UTC'));
        $end = min($to, $last);
        $type = $request->query('type') ? $restaurant->stayTypes()->where('active', true)->find((int) $request->query('type')) : null;
        $days = $start->lt($end) ? $this->engine->calendar($restaurant, $start, $end, max(1, min(30, (int) $request->query('adults', 2))), max(0, min(30, (int) $request->query('children', 0))), $type, array_key_exists((string) $request->query('kind'), \App\Models\StayType::GROUPS) ? $request->query('kind') : null) : [];
        $out = [];
        foreach ($days as $d => $p) {
            $out[$d] = $p === null ? null : preg_replace('/\.00$/', '', \App\Support\Region::money($p, $restaurant));
        }
        // Public prices and free days: a venue's website on its own domain reads them for its own room pages.
        return response()->json(['days' => $out, 'arrive' => $type && $start->lt($end) ? (object) $this->engine->arrivals($type, $start, $end) : (object) []])->header('Cache-Control', 'no-store')->header('Access-Control-Allow-Origin', '*');
    }

    /** A package's rooms (the ones it's for that are on), or 404 when it isn't this venue's live package. */
    private function packageTypes(Restaurant $r, \App\Models\StayPackage $package)
    {
        abort_unless($package->restaurant_id === $r->id && $package->active && $r->allows('packages') && $this->open($r), 404);
        return $r->stayTypes()->where('active', true)->when($package->type_ids, fn ($q) => $q->whereIn('id', (array) $package->type_ids))->get();
    }

    /** The rooms free for a package's stay from one day, each priced with the package: [type, free, quote]. */
    private function packageHits(Restaurant $r, \App\Models\StayPackage $package, $types, CarbonImmutable $a, int $n, int $adults, int $children): array
    {
        $out = [];
        foreach ($types as $t) {
            if ($t->sleeps < $adults + $children || ! $this->engine->packageFits($package, $t, $a, $n)) {
                continue;
            }
            $free = $this->engine->freeUnits($t, $a, $a->addDays($n))->filter(fn ($u) => $u->fits($adults + $children))->count();
            if (! $free) {
                continue;
            }
            $q = $this->engine->quote($t, $a, $a->addDays($n), $adults, $children, [], false, 0, ['package' => $package, 'auto' => false]);
            if (empty($q['problem']) && empty($q['offer']['error']) && $q['total'] > 0) {
                $out[] = ['type' => $t, 'free' => $free, 'quote' => $q];
            }
        }
        return $out;
    }

    /**
     * A package's calendar for one month: the price a person from each day the package can start (the cheapest room
     * that's free for its nights), null on days it can't. For the package's own page, here and on the venue's website.
     */
    public function packageCalendar(Request $request, Restaurant $restaurant, \App\Models\StayPackage $package)
    {
        $types = $this->packageTypes($restaurant, $package);
        $today = CarbonImmutable::createFromFormat('!Y-m-d', $restaurant->wallNow()->format('Y-m-d'), 'UTC');
        try {
            $from = CarbonImmutable::createFromFormat('!Y-m-d', (string) $request->query('month', $today->format('Y-m')) . '-01', 'UTC');
        } catch (\Throwable) {
            $from = $today->startOfMonth();
        }
        $n = max((int) $package->min_nights, min(30, (int) $request->query('nights', $package->min_nights)), 1);
        $adults = max(1, min(10, (int) $request->query('adults', 2)));
        $children = max(0, min(8, (int) $request->query('children', 0)));
        $last = $today->addDays(max(30, (int) $restaurant->setting('stays_ahead_days') ?: 365));
        if ($package->stay_to && $package->stay_to->format('Y-m-d') < $last->format('Y-m-d')) {
            $last = CarbonImmutable::createFromFormat('!Y-m-d', $package->stay_to->format('Y-m-d'), 'UTC');
        }
        $key = 'pkcal:' . $package->id . ':' . $package->updated_at?->timestamp . ':' . $from->format('Y-m') . ":$n:$adults:$children";
        $days = \Illuminate\Support\Facades\Cache::remember($key, 300, function () use ($restaurant, $package, $types, $from, $today, $last, $n, $adults, $children) {
            $out = [];
            for ($d = $from; $d->format('Y-m') === $from->format('Y-m'); $d = $d->addDay()) {
                $out[$d->format('Y-m-d')] = null;
                if ($d->lt($today->addDay()) || $d->gt($last)) {
                    continue;
                }
                $hits = $this->packageHits($restaurant, $package, $types, $d, $n, $adults, $children);
                if ($hits) {
                    $out[$d->format('Y-m-d')] = (int) ceil(min(array_map(fn ($h) => $h['quote']['total'], $hits)) / ($adults + $children));
                }
            }
            return $out;
        });
        $money = fn ($p) => preg_replace('/\.00$/', '', \App\Support\Region::money($p, $restaurant));
        return response()->json([
            'days' => array_map(fn ($p) => $p === null ? null : $money($p), $days),
            'min' => $today->addDay()->format('Y-m'), 'max' => $last->format('Y-m'), 'nights' => $n,
        ])->header('Cache-Control', 'no-store')->header('Access-Control-Allow-Origin', '*');
    }

    /** The rooms free for a package from one day, with the price for the whole stay and a person. */
    public function packageRooms(Request $request, Restaurant $restaurant, \App\Models\StayPackage $package)
    {
        $types = $this->packageTypes($restaurant, $package);
        try {
            $a = CarbonImmutable::createFromFormat('!Y-m-d', (string) $request->query('arrival'), 'UTC');
        } catch (\Throwable) {
            abort(422);
        }
        $n = max((int) $package->min_nights, min(30, (int) $request->query('nights', $package->min_nights)), 1);
        $adults = max(1, min(10, (int) $request->query('adults', 2)));
        $children = max(0, min(8, (int) $request->query('children', 0)));
        $money = fn ($p) => preg_replace('/\.00$/', '', \App\Support\Region::money($p, $restaurant));
        $rooms = array_map(fn ($h) => [
            'id' => $h['type']->id, 'name' => $h['type']->name, 'sleeps' => $h['type']->sleeps, 'free' => $h['free'],
            'photo' => collect((array) $h['type']->photos)->first() ? \Illuminate\Support\Facades\Storage::disk('public')->url(collect((array) $h['type']->photos)->first()) : null,
            'pence' => (int) $h['quote']['total'], 'cur' => preg_replace('/[0-9.,\s]/u', '', \App\Support\Region::money(100, $restaurant)),
            'total' => $money($h['quote']['total']), 'each' => $money((int) ceil($h['quote']['total'] / ($adults + $children))),
        ], $this->packageHits($restaurant, $package, $types, $a, $n, $adults, $children));
        return response()->json(['rooms' => $rooms, 'nights' => $n,
            'until' => $a->addDays($n)->translatedFormat('D j M')])->header('Cache-Control', 'no-store')->header('Access-Control-Allow-Origin', '*');
    }

    /**
     * "Book now" on a package: every room chosen (rooms[type] = how many), for the same dates and guests a room,
     * goes into the booking (BookSuite's basket) with the package; then the checkout, for names and details.
     */
    public function addPackageRooms(Request $request, Restaurant $restaurant, \App\Models\StayPackage $package)
    {
        $this->packageTypes($restaurant, $package);
        $d = $request->validate(['rooms' => 'required|array|max:10', 'rooms.*' => 'integer|min:0|max:6', 'arrival' => 'required|date_format:Y-m-d',
            'nights' => 'required|integer|min:1|max:30', 'adults' => 'required|integer|min:1|max:10', 'children' => 'nullable|integer|min:0|max:8']);
        $list = (array) session($this->basketKey($restaurant), []);
        $want = array_filter(array_map('intval', $d['rooms']));
        if (! $want) {
            throw ValidationException::withMessages(['rooms' => 'Choose at least one room.']);
        }
        if (count($list) + array_sum($want) > 6) {
            throw ValidationException::withMessages(['rooms' => 'You can book up to 6 rooms at once online. For more, please get in touch.']);
        }
        foreach ($want as $typeId => $qty) {
            $type = $restaurant->stayTypes()->where('active', true)->findOrFail((int) $typeId);
            $room = ['arrival' => $d['arrival'], 'nights' => (int) $d['nights'], 'adults' => (int) $d['adults'], 'children' => (int) ($d['children'] ?? 0), 'package' => $package->id];
            $free = $this->engine->freeUnits($type, CarbonImmutable::createFromFormat('!Y-m-d', $d['arrival'], 'UTC'), CarbonImmutable::createFromFormat('!Y-m-d', $d['arrival'], 'UTC')->addDays((int) $d['nights']))->count();
            $already = collect($list)->filter(fn ($b) => (int) ($b['type_id'] ?? 0) === $type->id && ($b['arrival'] ?? '') === $d['arrival'])->count();
            if ($qty + $already > $free) {
                throw ValidationException::withMessages(['rooms' => 'Only ' . $free . ' × ' . $type->name . ' ' . ($free === 1 ? 'is' : 'are') . ' free for those dates.']);
            }
            $this->prepare($restaurant, $type, $room);
            for ($i = 0; $i < $qty; $i++) {
                $list[] = $room + ['type_id' => $type->id];
            }
        }
        session([$this->basketKey($restaurant) => $list]);
        return redirect()->route('public.stay.checkout', $restaurant);
    }

    /** One package on its own page: everything it includes, a calendar of the days it's free, then the rooms. */
    public function packageShow(Request $request, Restaurant $restaurant, \App\Models\StayPackage $package)
    {
        $this->packageTypes($restaurant, $package);
        $embed = $this->embed($request);
        return $this->framed(response()->view('public.package', ['r' => $restaurant, 'pk' => $package, 'embed' => $embed]), $embed);
    }

    /** The stays that can start on a date in one type: each departure with its nights and price. */
    public function options(Request $request, Restaurant $restaurant)
    {
        abort_unless($this->open($restaurant), 404);
        $type = $restaurant->stayTypes()->where('active', true)->findOrFail((int) $request->query('type'));
        [$arrival, , $adults, $children] = $this->criteria($request, $restaurant);
        abort_unless($arrival, 422);
        $res = $this->engine->options($type, $arrival, $adults, $children, $this->code($request));
        $opts = [];
        foreach ($res['options'] as $d => $o) {
            $opts[$d] = ['nights' => $o['nights'], 'total' => preg_replace('/\.00$/', '', \App\Support\Region::money($o['total'], $restaurant)), 'pence' => (int) $o['total'], 'break' => $o['break'], 'gap' => $o['gap']];
        }
        return response()->json(['options' => (object) $opts, 'note' => $res['note']])->header('Cache-Control', 'no-store')->header('Access-Control-Allow-Origin', '*');
    }

    /**
     * The property index: every property, filtered by dates (with flexible dates and a choice of nights), guests,
     * bedrooms, dogs, area and facilities, with the price for the dates chosen, as a list or a map.
     */
    /** The packages page (Packages module): every package on a card, to book or to buy as a gift voucher. */
    public function packages(Request $request, Restaurant $restaurant)
    {
        abort_unless($restaurant->allows('packages') && $restaurant->allows('stays'), 404);
        $today = $restaurant->wallNow()->startOfDay();
        $packages = $this->open($restaurant) ? $restaurant->stayPackages()->where('active', true)->orderBy('sort')->orderBy('id')->get()
            ->filter(fn ($p) => ! $p->stay_to || $p->stay_to->gte($today))->values() : collect();
        $embed = $this->embed($request);
        return $this->framed(response()->view('public.packages', ['r' => $restaurant, 'packages' => $packages, 'embed' => $embed,
            'giftOn' => $restaurant->showsVouchers()]), $embed);
    }

    public function properties(Request $request, Restaurant $restaurant)
    {
        abort_unless($restaurant->allows('lets'), 404);
        $open = $this->open($restaurant);
        $embed = $this->embed($request);
        [$arrival, , $adults, $children] = $this->criteria($request, $restaurant);
        $nights = max(1, min(28, (int) $request->query('nights', 7)));
        $flex = max(0, min(3, (int) $request->query('flex', 0)));
        $f = [
            'bedrooms' => max(0, min(20, (int) $request->query('bedrooms', 0))), 'dogs' => max(0, min(5, (int) $request->query('dogs', 0))),
            'area' => (string) $request->query('area', ''), 'features' => array_values(array_intersect((array) $request->query('features', []), array_keys(StayType::AMENITIES))),
            'kind' => array_key_exists((string) $request->query('kind'), StayType::GROUPS) ? (string) $request->query('kind') : '',
            'sort' => in_array($request->query('sort'), ['price', 'sleeps', 'name'], true) ? $request->query('sort') : 'recommended',
        ];
        $guests = $adults + $children;
        $all = $open ? $restaurant->stayTypes()->where('active', true)->with(['units' => fn ($q) => $q->where('active', true)])->get() : collect();
        $list = $all->filter(function (StayType $t) use ($f, $guests) {
            if ($t->sleeps < $guests) return false;
            if ($f['bedrooms'] && (int) $t->bedrooms < $f['bedrooms']) return false;
            if ($f['dogs'] && (! $t->dogsSomewhere() || ($t->max_dogs && $t->max_dogs < $f['dogs']))) return false;
            if ($f['area'] !== '' && $t->area !== $f['area']) return false;
            if ($f['kind'] !== '' && $t->kind !== $f['kind']) return false;
            foreach ($f['features'] as $x) { if (! in_array($x, (array) $t->amenities, true)) return false; }
            return true;
        });
        // With dates: the price for exactly those dates, and (flexible) the nearest other starts of that length.
        $cards = $list->map(function (StayType $t) use ($arrival, $nights, $flex, $adults, $children, $f, $request) {
            $hit = null; $alts = [];
            if ($arrival) {
                $tryAt = function ($a) use ($t, $nights, $adults, $children, $f, $request) {
                    $dep = $a->addDays($nights);
                    if ($this->engine->freeUnits($t, $a, $dep)->filter(fn ($u) => $u->setRelation('type', $t)->fits($adults + $children, $f['dogs']))->isEmpty()) return null;
                    $q = $this->engine->quote($t, $a, $dep, $adults, $children, [], false, $f['dogs'], ['code' => $this->code($request)]);
                    return $q['problem'] ? null : ['arrival' => $a, 'departure' => $dep, 'total' => $q['total'], 'break' => $q['break']];
                };
                $hit = $tryAt($arrival);
                if ($flex) {
                    for ($i = 1; $i <= $flex; $i++) {
                        foreach ([-$i, $i] as $o) {
                            $a = $arrival->addDays($o);
                            if ($a->lt(CarbonImmutable::createFromFormat('!Y-m-d', $t->restaurant->wallNow()->format('Y-m-d'), 'UTC'))) continue;
                            if ($x = $tryAt($a)) $alts[] = $x;
                        }
                    }
                }
            }
            return ['type' => $t, 'hit' => $hit, 'alts' => $alts, 'from' => min($t->price_pence, $t->weekend_pence ?: $t->price_pence)];
        });
        if ($arrival) {
            $cards = $cards->filter(fn ($c) => $c['hit'] || $c['alts']);
        }
        $cards = match ($f['sort']) {
            'price' => $cards->sortBy(fn ($c) => $c['hit']['total'] ?? ($c['alts'][0]['total'] ?? $c['from'] * $nights)),
            'sleeps' => $cards->sortByDesc(fn ($c) => $c['type']->sleeps),
            'name' => $cards->sortBy(fn ($c) => $c['type']->name),
            default => $cards->sortBy(fn ($c) => [$c['hit'] ? 0 : 1, $c['type']->sort]),
        };
        return $this->framed(response()->view('public.stay.properties', ['r' => $restaurant, 'open' => $open, 'cards' => $cards->values(), 'all' => $all,
            'arrival' => $arrival, 'nights' => $nights, 'flex' => $flex, 'adults' => $adults, 'children' => $children, 'f' => $f, 'embed' => $embed,
            'code' => $this->code($request), 'areas' => $all->pluck('area')->filter()->unique()->sort()->values(),
            'kinds' => $all->pluck('kind')->unique()->values(), 'view' => $request->query('view') === 'map' ? 'map' : 'list',
            'today' => $restaurant->wallNow()->format('Y-m-d'), 'last' => $restaurant->wallNow()->addDays((int) $restaurant->setting('stays_ahead_days'))->format('Y-m-d')]), $embed);
    }

    /** One kind of room on its own page: its photos and details, guests, and a calendar of nightly prices to choose the dates. */
    public function room(Request $request, Restaurant $restaurant, StayType $type)
    {
        abort_unless($type->restaurant_id === $restaurant->id && $type->active && $this->open($restaurant), 404);
        [, , $adults, $children] = $this->criteria($request, $restaurant);
        $types = $restaurant->stayTypes()->where('active', true)->get();
        $units = $type->units()->where('active', true)->get()->each(fn ($u) => $u->setRelation('type', $type));
        $embed = $this->embed($request);
        return $this->framed(response()->view('public.stay.room', ['r' => $restaurant, 't' => $type, 'types' => $types, 'units' => $units,
            'gallery' => array_values(array_unique(array_merge((array) $type->photos, $units->flatMap(fn ($u) => (array) $u->photos)->all()))),
            'from' => min($type->price_pence, $type->weekend_pence ?: $type->price_pence), 'adults' => $adults, 'children' => $children, 'code' => $this->code($request),
            'ahead' => (int) $restaurant->setting('stays_ahead_days'), 'embed' => $embed]), $embed);
    }

    public function show(Request $request, Restaurant $restaurant, StayType $type)
    {
        abort_unless($type->restaurant_id === $restaurant->id && $type->active && $this->open($restaurant), 404);
        [$arrival, $departure, $adults, $children] = $this->criteria($request, $restaurant);
        if (! $arrival || ! $departure) {
            return redirect()->route('public.stay.search', [$restaurant] + ($this->embed($request) ? ['embed' => 1] : []));
        }
        $code = $this->code($request);
        $package = $request->query('package') ? $restaurant->stayPackages()->where('active', true)->find((int) $request->query('package')) : null;
        $quote = $this->engine->quote($type, $arrival, $departure, $adults, $children, [], false, 0, ['code' => $code, 'package' => $package]);
        // The free rooms that take this many guests: to choose from (if allowed) and to know whether a cot can be offered.
        $fitting = $this->engine->freeUnits($type, $arrival, $departure)->each(fn ($u) => $u->setRelation('type', $type))->filter(fn ($u) => $u->fits($adults + $children))->values();
        $free = $fitting->count();
        $plain = $package ? $this->engine->quote($type, $arrival, $departure, $adults, $children, [], false, 0, ['code' => $code]) : $quote;
        return $this->framed(response()->view('public.stay.book', ['basketItems' => $this->basket($restaurant), 'express' => $this->expressReady($restaurant) && ! $this->embed($request), 'rooms' => $type->choose_room ? $fitting : collect(), 'cotOk' => $fitting->contains('cot', true), 'plain' => $plain,
            'gallery' => array_merge((array) $type->photos, $type->units()->where('active', true)->get()->flatMap(fn ($u) => (array) $u->photos)->all()),'r' => $restaurant, 't' => $type, 'arrival' => $arrival, 'departure' => $departure, 'adults' => $adults, 'children' => $children,
            'quote' => $quote, 'free' => $free, 'extras' => $this->bookableExtras($restaurant), 'deposit' => $this->engine->deposit($restaurant, $quote),
            'payMode' => $this->payMode($restaurant), 'dining' => $this->dining->offersTables($restaurant), 'days' => $this->dayList($arrival, $departure),
            'petFee' => (int) $restaurant->setting('stays_pet_fee'), 'opts' => $restaurant->stayRequestOptions(), 'embed' => $this->embed($request),
            'code' => $code, 'package' => $package, 'packages' => $this->engine->packagesFor($type, $arrival, $departure, $adults, $children, $code)]), $this->embed($request));
    }

    /** What a guest chooses for one room: dates, guests, rate, extras, and that room's own details. */
    private function roomRules(Restaurant $restaurant): array
    {
        return [
            'arrival' => 'required|date_format:Y-m-d', 'nights' => 'required|integer|min:1|max:60',
            'adults' => 'required|integer|min:1|max:30', 'children' => 'nullable|integer|min:0|max:30',
            'eta' => 'nullable|string|max:20', 'requests' => 'nullable|string|max:1000',
            'extras' => 'nullable|array', 'extras.*' => 'nullable', 'extras.*.qty' => 'nullable|integer|min:0|max:20', 'extras.*.days' => 'nullable|array|max:60', 'extras.*.days.*' => 'date_format:Y-m-d',
            'breakfast' => 'nullable|boolean', 'extra_notes' => 'nullable|array', 'extra_notes.*' => 'nullable|string|max:300',
            'pets' => 'nullable|integer|min:0|max:3', 'pet_names' => 'nullable|string|max:120', 'dietary' => 'nullable|string|max:300',
            'special' => 'nullable|array|max:20', 'special.*' => ['string', \Illuminate\Validation\Rule::in($restaurant->stayRequestOptions())],
            'code' => 'nullable|string|max:30', 'package' => 'nullable|integer', 'unit' => 'nullable|integer', 'cot' => 'nullable|boolean',
            'someone_else' => 'nullable|boolean', 'staying_name' => 'nullable|required_if:someone_else,1|string|max:120',
            'dine' => 'nullable|boolean', 'dine_date' => 'nullable|required_if:dine,1|date_format:Y-m-d', 'dine_time' => 'nullable|required_if:dine,1|date_format:H:i', 'dine_party' => 'nullable|integer|min:1|max:30',
        ];
    }

    /** Who's booking: shared by every room in the basket. */
    private function guestRules(): array
    {
        return [
            'name' => 'nullable|required_without:first_name|string|max:120', 'first_name' => 'nullable|required_without:name|string|max:60', 'last_name' => 'nullable|string|max:60',
            'country' => 'nullable|string|size:2',
            'news' => 'nullable|boolean', 'terms' => 'accepted', 'voucher' => 'nullable|string|max:40',
        ] + \App\Support\BillingAddress::rules();
    }

    private const MESSAGES = ['terms.accepted' => 'Please agree to the booking terms.', 'dine_time.required_if' => 'Choose a time for your table, or untick “Book a table”.'] + \App\Support\BillingAddress::MESSAGES;

    /**
     * Checks one room choice and prices it. Throws a ValidationException if it can't be booked.
     * Returns the item: type, dates, quote, rate, chosen room, pay mode and the choices themselves.
     */
    private function prepare(Restaurant $restaurant, StayType $type, array $d): array
    {
        abort_unless($type->restaurant_id === $restaurant->id && $type->active, 404);
        $arrival = CarbonImmutable::createFromFormat('!Y-m-d', $d['arrival'], 'UTC');
        $departure = $arrival->addDays((int) $d['nights']);
        $this->bookable($restaurant, $arrival);
        $package = ! empty($d['package']) ? $restaurant->stayPackages()->where('active', true)->find((int) $d['package']) : null;
        $okExtras = $this->bookableExtras($restaurant)->where('sold_out', false)->pluck('id')->all();
        foreach ((array) ($d['extras'] ?? []) as $xid => $want) {
            $qty = is_array($want) ? (int) ($want['qty'] ?? 0) : (int) $want;
            if ($qty > 0 && ! in_array((int) $xid, $okExtras, true)) {
                throw ValidationException::withMessages(['extras' => 'Sorry, one of the extras you chose has just sold out.']);
            }
        }
        $quote = $this->engine->quote($type, $arrival, $departure, (int) $d['adults'], (int) ($d['children'] ?? 0), (array) ($d['extras'] ?? []), ! empty($d['breakfast']), (int) ($d['pets'] ?? 0),
            ['code' => $d['code'] ?? null, 'package' => $package]);
        if ($quote['problem']) {
            throw ValidationException::withMessages(['arrival' => $quote['problem']]);
        }
        if ($quote['offer']['error']) {
            throw ValidationException::withMessages(['code' => $quote['offer']['error']]);
        }
        $quote['extras'] = $this->withNotes($quote['extras'], (array) ($d['extra_notes'] ?? []));
        $mode = $this->payMode($restaurant);
        // A non-refundable rate is paid in full when booking (when online payment is set up).
        if ($package && $package->nonrefundable && $restaurant->connect_ready && app(Payments::class)->enabled($restaurant)) {
            $mode = 'full';
        }
        $d['cot'] = ! empty($d['cot']);
        if ($d['cot']) {
            $d['special'] = array_values(array_unique(array_merge((array) ($d['special'] ?? []), ['Cot needed'])));
        }
        // The room the guest picked, if this type lets them choose.
        $unit = null;
        if ($type->choose_room && ! empty($d['unit'])) {
            $unit = $type->units()->where('active', true)->find((int) $d['unit']);
            $guests = (int) $d['adults'] + (int) ($d['children'] ?? 0);
            if (! $unit || ! $unit->fits($guests, (int) ($d['pets'] ?? 0), $d['cot'])) {
                throw ValidationException::withMessages(['unit' => ($unit ? $unit->name : 'That room') . ' can’t take ' . (! $unit ? 'this booking' : ($d['cot'] && ! $unit->cot ? 'a cot' : ((int) ($d['pets'] ?? 0) && ! $unit->dogsWelcome() ? 'dogs' : $guests . ' guests'))) . '. Please choose another room.']);
            }
        }
        return ['type' => $type, 'arrival' => $arrival, 'departure' => $departure, 'quote' => $quote, 'package' => $package, 'unit' => $unit, 'mode' => $mode, 'd' => $d,
            'due' => $this->engine->deposit($restaurant, $quote, $mode)];
    }

    public function basketKey(Restaurant $r): string
    {
        return 'stay_basket.' . $r->id;
    }

    /** The rooms waiting in the guest's basket, checked and priced again. Ones that can't be booked any more are dropped, with a note. */
    private function basket(Restaurant $r): array
    {
        $items = [];
        $gone = [];
        $keep = [];
        foreach ((array) session($this->basketKey($r), []) as $raw) {
            $type = $r->stayTypes()->where('active', true)->find((int) ($raw['type_id'] ?? 0));
            try {
                if (! $type) {
                    throw ValidationException::withMessages(['type' => 'gone']);
                }
                $items[] = $this->prepare($r, $type, $raw);
                $keep[] = $raw;
            } catch (ValidationException) {
                $gone[] = $type?->name ?? 'A room';
            }
        }
        if ($gone) {
            session([$this->basketKey($r) => $keep]);
            session()->flash('basket_gone', implode(', ', $gone) . ' can’t be booked for those dates any more, so it’s been taken out of your basket.');
        }
        return $items;
    }

    /** The rooms in the guest's booking, checked and priced again, for the website's own checkout page. */
    public function siteBasket(Restaurant $r): array
    {
        return $this->basket($r);
    }

    /** "Add another room": keeps this room in the basket and goes back to choose another. */
    public function addToBasket(Request $request, Restaurant $restaurant, StayType $type)
    {
        abort_unless($this->open($restaurant), 404);
        $d = $request->validate($this->roomRules($restaurant), self::MESSAGES);
        $this->prepare($restaurant, $type, $d);
        $list = (array) session($this->basketKey($restaurant), []);
        // Edit on the checkout: this replaces the room it was, keeping its place (and the guest's name for it).
        $edit = $request->filled('edit') ? (int) $request->input('edit') : null;
        if ($edit !== null && isset($list[$edit])) {
            $list[$edit] = $d + ['type_id' => $type->id] + array_intersect_key($list[$edit], ['someone_else' => 1, 'staying_name' => 1]);
            session([$this->basketKey($restaurant) => $list]);
            return redirect()->route('public.stay.checkout', $restaurant);
        }
        if (count($list) >= 6) {
            throw ValidationException::withMessages(['basket' => 'You can book up to 6 rooms at once online. For more, please get in touch.']);
        }
        $list[] = $d + ['type_id' => $type->id];
        session([$this->basketKey($restaurant) => $list]);
        return redirect()->route('public.stay.search', [$restaurant, 'arrival' => $d['arrival'], 'nights' => $d['nights'], 'adults' => $d['adults'], 'children' => $d['children'] ?? 0] + ($request->boolean('embed') ? ['embed' => 1] : []))
            ->with('basket_added', $type->name . ' is in your basket. Choose another room, or check out.');
    }

    /**
     * "Add to your stay" at checkout: sets how many of an extra one room in the booking has (0 takes it off),
     * for every night of that room's stay when it's charged by the night.
     */
    public function basketExtra(Request $request, Restaurant $restaurant)
    {
        abort_unless($this->open($restaurant), 404);
        $d = $request->validate(['room' => 'required|integer|min:0|max:10', 'extra' => 'required|integer', 'qty' => 'required|integer|min:0|max:10']);
        $list = (array) session($this->basketKey($restaurant), []);
        // The room has gone from the booking (another tab, or the booking timed out): back to the checkout, not an error page.
        if (! isset($list[$d['room']])) {
            return back();
        }
        $x = $restaurant->stayExtras()->where('active', true)->findOrFail($d['extra']);
        $raw = $list[$d['room']];
        $extras = (array) ($raw['extras'] ?? []);
        if ($d['qty'] > 0) {
            $days = [];
            if (in_array($x->per, ['night', 'guest_night'], true)) {
                $a = CarbonImmutable::createFromFormat('!Y-m-d', $raw['arrival'], 'UTC');
                for ($i = 0; $i < (int) $raw['nights']; $i++) { $days[] = $a->addDays($i)->format('Y-m-d'); }
            }
            $extras[$x->id] = ['qty' => $d['qty']] + ($days ? ['days' => $days] : []);
        } else {
            unset($extras[$x->id]);
        }
        $raw['extras'] = $extras;
        $type = $restaurant->stayTypes()->where('active', true)->findOrFail((int) $raw['type_id']);
        $this->prepare($restaurant, $type, $raw); // checks stock and the price again
        $list[$d['room']] = $raw;
        session([$this->basketKey($restaurant) => $list]);
        return redirect()->route('public.stay.checkout', $restaurant)->with('ok', $d['qty'] ? $x->name . ' added.' : $x->name . ' taken off.');
    }

    public function removeFromBasket(Request $request, Restaurant $restaurant, int $i)
    {
        $list = (array) session($this->basketKey($restaurant), []);
        unset($list[$i]);
        session([$this->basketKey($restaurant) => array_values($list)]);
        return back();
    }

    /** The basket: every room chosen so far, then checkout. */
    public function checkoutPage(Request $request, Restaurant $restaurant)
    {
        abort_unless($this->open($restaurant), 404);
        $items = $this->basket($restaurant);
        if (! $items) {
            return redirect()->route('public.stay.search', $restaurant);
        }
        return $this->framed(response()->view('public.stay.checkout', ['r' => $restaurant, 'items' => $items, 'embed' => $this->embed($request),
            'payMode' => $this->payMode($restaurant), 'express' => $this->expressReady($restaurant) && ! $this->embed($request)]), $this->embed($request));
    }

    public function checkout(Request $request, Restaurant $restaurant, Payments $payments, StayMail $mail)
    {
        abort_unless($this->open($restaurant), 404);
        $g = $request->validate($this->guestRules() + ['room_names' => 'nullable|array|max:6', 'room_names.*' => 'nullable|string|max:120',
            'guests' => 'nullable|array|max:6', 'guests.*' => 'array|max:10', 'guests.*.*.name' => 'nullable|string|max:80', 'guests.*.*.treat' => 'nullable|array|max:3', 'guests.*.*.treat.*' => 'nullable|integer'], self::MESSAGES);
        // Each guest's name and the treatments they chose for a package: kept on that room's booking for the team.
        if (! empty($g['guests'])) {
            $list = (array) session($this->basketKey($restaurant), []);
            foreach ($list as $i => $raw) {
                $pkg = ! empty($raw['package']) ? $restaurant->stayPackages()->find((int) $raw['package']) : null;
                $choices = $pkg ? $pkg->treatmentChoices()->keyBy('id') : collect();
                $lines = [];
                foreach ((array) ($g['guests'][$i] ?? []) as $n => $guest) {
                    $name = trim((string) ($guest['name'] ?? '')) ?: ((int) $n === 0 ? trim((string) ($g['room_names'][$i] ?? '')) : '') ?: 'Guest ' . ((int) $n + 1);
                    $picked = collect((array) ($guest['treat'] ?? []))->map(fn ($id) => $choices->get((int) $id)?->name)->filter();
                    if ($pkg && $pkg->treatments_each > 0 && $choices->isNotEmpty() && $picked->count() < $pkg->treatments_each) {
                        throw ValidationException::withMessages(['guests' => 'Please choose ' . ($pkg->treatments_each === 1 ? 'a treatment' : $pkg->treatments_each . ' treatments') . ' for ' . $name . '.']);
                    }
                    $lines[] = $name . ($picked->isNotEmpty() ? ' (' . $picked->implode(', ') . ')' : '');
                }
                if ($lines) {
                    $note = 'Guests' . ($choices->isNotEmpty() ? ' and treatments' : '') . ': ' . implode('; ', $lines);
                    $kept = collect(preg_split('/\R/', (string) ($raw['requests'] ?? '')))->reject(fn ($l) => str_starts_with($l, 'Guests'))->implode("\n");
                    $list[$i]['requests'] = mb_substr(trim($kept . "\n" . $note), 0, 1000);
                }
            }
            session([$this->basketKey($restaurant) => $list]);
        }
        unset($g['guests']);
        // A name for each room (the website's checkout): who's staying in it.
        if (! empty($g['room_names'])) {
            $list = (array) session($this->basketKey($restaurant), []);
            foreach ($list as $i => $raw) {
                $n = trim((string) ($g['room_names'][$i] ?? ''));
                if ($n !== '') {
                    $list[$i]['someone_else'] = 1;
                    $list[$i]['staying_name'] = $n;
                }
            }
            session([$this->basketKey($restaurant) => $list]);
        }
        unset($g['room_names']);
        $items = $this->basket($restaurant);
        if (! $items) {
            throw ValidationException::withMessages(['basket' => session('basket_gone') ?: 'Your basket is empty.']);
        }
        return $this->complete($request, $restaurant, $items, $g, $payments, $mail);
    }

    /** Booking straight from a room's page (with anything already in the basket). */
    public function book(Request $request, Restaurant $restaurant, StayType $type, Payments $payments, StayMail $mail)
    {
        abort_unless($type->restaurant_id === $restaurant->id && $type->active && $this->open($restaurant), 404);
        $all = $request->validate($this->roomRules($restaurant) + $this->guestRules(), self::MESSAGES);
        $items = array_merge($this->basket($restaurant), [$this->prepare($restaurant, $type, $all)]);
        return $this->complete($request, $restaurant, $items, array_intersect_key($all, $this->guestRules()), $payments, $mail);
    }

    /**
     * Books every room in one go (all or none), takes a gift voucher if given, then sends the guest to pay what's due now:
     * one payment for all the rooms. Answers JSON with a payment to confirm when the guest paid with Apple Pay or Google Pay.
     */
    private function complete(Request $request, Restaurant $restaurant, array $items, array $g, Payments $payments, StayMail $mail)
    {
        $g['name'] = trim((string) ($g['name'] ?? '')) ?: trim(($g['first_name'] ?? '') . ' ' . ($g['last_name'] ?? ''));
        // A gift voucher code is checked before anything is booked.
        if (! empty($g['voucher'])) {
            $v = \App\Models\Voucher::findCode($restaurant, $g['voucher']);
            if (! $v || ! $v->usable()) {
                throw ValidationException::withMessages(['voucher' => $v ? 'That gift voucher can’t be used: ' . strtolower($v->statusLabel()) . '.' : 'We couldn’t find that gift voucher code. Please check it.']);
            }
        }
        $country = isset($g['country']) && strtoupper($g['country']) !== 'ZZ' ? strtoupper($g['country']) : null;
        $basket = count($items) > 1 ? strtoupper(\Illuminate\Support\Str::random(8)) : null;
        $spaMade = [];
        $stays = \Illuminate\Support\Facades\DB::transaction(function () use ($items, $g, $country, $basket, $restaurant, &$spaMade) {
            $out = [];
            foreach ($items as $it) {
                $d = $it['d'] + ['name' => $g['name'], 'email' => $g['email'], 'phone' => $g['phone'], 'children' => (int) ($it['d']['children'] ?? 0)];
                $stay = $this->engine->book($it['type'], $it['arrival'], $it['departure'], $d, $it['quote'], 'online', $it['unit'], $it['mode']);
                $stay->forceFill(\App\Support\BillingAddress::columns($g) + ['country' => $country, 'basket' => $basket,
                    'staying_name' => ! empty($it['d']['someone_else']) ? ($it['d']['staying_name'] ?? null) : null])->save();
                $out[] = [$stay, $it];
            }
            // Treatments waiting in the guest's booking: booked now too, and paid in the same payment as the rooms.
            // (The website's one checkout books them itself.)
            if (! request()->attributes->get('bs_collect')) $spaMade = app(LeisureController::class)->bookBasketFor($restaurant,
                ['name' => $g['name'], 'email' => $g['email'], 'phone' => $g['phone'], 'guest_id' => $out[0][0]->guest_id], $g);
            return $out;
        });
        $first = $stays[0][0];
        $spaPay = array_values(array_filter($spaMade, fn ($a) => $a->price_pence > 0 && ! $a->paid && \App\Support\Leisure::paysOnline($restaurant, $a->service->area)));
        foreach ($spaMade as $a) {
            if (! in_array($a, $spaPay, true)) { \App\Support\LeisureMail::booked($a); }
        }
        if (! empty($g['news']) && $first->guest) {
            $first->guest->forceFill(['marketing_opt_in' => true])->save();
        }
        session()->forget($this->basketKey($restaurant));
        // Tables in the restaurant, booked along with each room. If a time has gone, the room is still booked and we say so.
        foreach ($stays as [$stay, $it]) {
            $d = $it['d'];
            if (! empty($d['dine']) && $this->dining->offersTables($restaurant)) {
                try {
                    $this->dining->bookTable($stay->load('restaurant', 'unit', 'type'), $d['dine_date'], $d['dine_time'], (int) ($d['dine_party'] ?? ($d['adults'] + ($d['children'] ?? 0))));
                } catch (\App\Services\BookingException $e) {
                    $stay->update(['notes' => trim(($stay->notes ? $stay->notes . "\n" : '') . 'Asked for a table on ' . $d['dine_date'] . ' at ' . $d['dine_time'] . ', but it wasn’t free online.')]);
                    session()->flash('table_problem', 'We couldn’t book your table for ' . CarbonImmutable::parse($d['dine_date'])->format(\App\Support\Region::fmt('D j M')) . ' at ' . $d['dine_time'] . ': ' . $e->getMessage() . ' You can choose another time below.');
                }
            }
        }
        $list = array_map(fn ($x) => $x[0], $stays);
        if (! empty($g['voucher'])) {
            $this->useVoucher($restaurant, $g['voucher'], $list);
        }
        $list = array_map(fn ($s) => $s->fresh(['charges', 'type', 'restaurant']), $list);
        // What's due now, room by room, after any voucher.
        $due = [];
        foreach ($list as $s) {
            $left = max(0, $s->deposit_pence - $s->charges->where('kind', 'payment')->sum('amount_pence'));
            if ($s->status === 'awaiting_payment' && $s->deposit_pence > 0 && $left === 0) {
                $s->update(['status' => 'confirmed', 'hold_until' => null]);
            }
            $due[$s->id] = $s->status === 'awaiting_payment' ? $left : 0;
        }
        $card = collect($list)->contains(fn ($s) => $s->status === 'awaiting_payment' && $s->pay_mode === 'guarantee');
        // The website's one checkout: hand back what was booked, for its single payment.
        if ($request->attributes->get('bs_collect')) {
            return ['stays' => $list, 'due' => $due, 'card' => $card, 'manage' => $first->manageUrl()];
        }
        $owed = array_sum($due) + array_sum(array_map(fn ($a) => (int) $a->price_pence, $spaPay));
        if ($request->boolean('express')) {
            if ($owed <= 0) {
                return response()->json(['done' => $first->manageUrl() . '?booked=1'] + $this->mailAll($list, $mail));
            }
            $pi = $payments->basketIntent($list, $due, $card, $spaPay);
            return response()->json(['client_secret' => $pi['secret'], 'return_url' => $first->manageUrl() . '?booked=1', 'amount' => $owed]);
        }
        if ($owed > 0) {
            return redirect()->away($payments->basketCheckout($list, $due, $card, $spaPay));
        }
        if ($card) {
            return redirect()->away($payments->basketGuarantee($list));
        }
        $this->mailAll($list, $mail);
        return redirect()->to($first->manageUrl() . '?booked=1');
    }

    private function mailAll(array $stays, StayMail $mail): array
    {
        foreach ($stays as $s) {
            if ($s->status === 'confirmed') {
                $mail->confirmed($s);
            }
        }
        return [];
    }

    /** Pays towards the stays from a gift voucher: as much as it holds, up to the full cost, room by room. */
    private function useVoucher(Restaurant $r, string $code, array $stays): void
    {
        $found = \App\Models\Voucher::findCode($r, $code);
        if (! $found) {
            return;
        }
        \Illuminate\Support\Facades\DB::transaction(function () use ($found, $stays) {
            $v = \App\Models\Voucher::whereKey($found->id)->lockForUpdate()->first();
            if (! $v->usable()) {
                return;
            }
            foreach ($stays as $s) {
                $use = min($v->balance_pence, $s->total_pence);
                if ($use <= 0) {
                    break;
                }
                $s->charges()->create(['kind' => 'payment', 'description' => 'Gift voucher ' . $v->code, 'amount_pence' => $use, 'method' => 'voucher']);
                $s->update(['paid_pence' => $s->fresh()->load('charges')->paid()]);
                $v->redemptions()->create(['amount_pence' => $use, 'stay_id' => $s->id, 'note' => 'Stay ' . $s->ref . ' booked online']);
                $v->balance_pence -= $use;
            }
            if ($v->balance_pence <= 0) {
                $v->status = 'used';
            }
            $v->save();
        });
    }

    /** Checks a gift voucher code for the checkout, without using it. */
    public function voucherCheck(Request $request, Restaurant $restaurant)
    {
        $v = \App\Models\Voucher::findCode($restaurant, (string) $request->query('code'));
        if (! $v || ! $v->usable()) {
            return response()->json(['ok' => false, 'message' => $v ? 'That gift voucher can’t be used: ' . strtolower($v->statusLabel()) . '.' : 'We couldn’t find that code.']);
        }
        return response()->json(['ok' => true, 'balance' => $v->balance_pence, 'label' => $v->balance() . ' left on this voucher']);
    }

    /** Apple Pay and Google Pay on the checkout: needs online payments and the platform's publishable key. */
    private function expressReady(Restaurant $r): bool
    {
        if (! ($r->connect_ready && app(Payments::class)->enabled($r) && app(Payments::class)->publishable($r) && in_array($this->payMode($r), ['deposit', 'full'], true))) {
            return false;
        }
        return app()->runningUnitTests() || app(Payments::class)->walletDomain($r);
    }

    /** After the stay: the guest reviews the place (once). */
    public function review(string $token)
    {
        $s = Stay::where('token', $token)->with('restaurant', 'type')->firstOrFail();
        abort_unless($s->departure->lte($s->restaurant->wallNow()->addDay()) && ! in_array($s->status, ['cancelled', 'expired', 'awaiting_payment'], true), 404);
        return view('public.stay.review', ['s' => $s, 'r' => $s->restaurant, 'done' => \App\Models\StayReview::where('stay_id', $s->id)->first()]);
    }

    public function reviewSave(Request $request, string $token)
    {
        $s = Stay::where('token', $token)->with('restaurant', 'type')->firstOrFail();
        abort_unless($s->departure->lte($s->restaurant->wallNow()->addDay()) && ! in_array($s->status, ['cancelled', 'expired', 'awaiting_payment'], true), 404);
        $d = $request->validate(['rating' => 'required|integer|min:1|max:5', 'title' => 'nullable|string|max:120', 'body' => 'required|string|min:10|max:3000',
            'name' => 'required|string|max:80', 'town' => 'nullable|string|max:80']);
        if (! \App\Models\StayReview::where('stay_id', $s->id)->exists()) {
            $rv = new \App\Models\StayReview(['stay_type_id' => $s->stay_type_id, 'stay_id' => $s->id, 'name' => trim($d['name']), 'town' => $d['town'] ?? null,
                'rating' => (int) $d['rating'], 'title' => $d['title'] ?? null, 'body' => trim($d['body']), 'stayed_on' => $s->arrival]);
            $rv->restaurant_id = $s->restaurant_id;
            $rv->save();
            if ($s->restaurant->email) {
                app(\App\Services\Notifier::class)->mail($s->restaurant->email, 'New review: ' . $d['rating'] . '/5 for ' . ($s->type?->name ?? 'a stay'), 'mail.stay-review-venue', ['r' => $s->restaurant, 'rv' => $rv->load('type')], $s->email);
            }
        }
        return redirect()->route('public.stay.review', $s->token);
    }

    /** A printable invoice for a stay: what was booked, what's been paid, and what's left to pay. */
    public function invoice(string $token)
    {
        $s = Stay::where('token', $token)->with('restaurant', 'type', 'unit', 'charges')->firstOrFail();
        return view('public.stay.invoice', ['s' => $s, 'r' => $s->restaurant]);
    }

    public function manage(Request $request, string $token)
    {
        $s = Stay::where('token', $token)->with('restaurant', 'type', 'unit', 'charges')->firstOrFail();
        // Back from Apple Pay / Google Pay: record it now rather than wait for Stripe's message.
        $pi = (string) $request->query('payment_intent');
        if (str_starts_with($pi, 'pi_') && $s->stripe_session === $pi && $s->status === 'awaiting_payment') {
            try {
                app(Payments::class)->markIntentPaid($pi, $s->restaurant);
                $s->refresh();
            } catch (\Throwable $e) {
                report($e);
            }
        }
        $s->load('tableBookings', 'orders');
        $s->setRelation('siblings', $s->basket ? Stay::where('basket', $s->basket)->where('restaurant_id', $s->restaurant_id)->whereKeyNot($s->id)->with('type', 'unit')->get() : collect());
        return view('public.stay.manage', ['s' => $s, 'r' => $s->restaurant, 'canPay' => $this->canPay($s),
            'dining' => $this->dining->offersTables($s->restaurant) && $s->holds() && $s->departure->gte($s->restaurant->wallNow()->startOfDay()),
            'days' => collect($this->dining->days($s))->filter(fn ($l, $d) => $d >= $s->restaurant->wallNow()->format('Y-m-d'))->all(),
            'roomService' => $this->dining->roomServiceOpen($s)]);
    }

    public function action(Request $request, string $token, Payments $payments, StayMail $mail)
    {
        $s = Stay::where('token', $token)->with('restaurant', 'type', 'charges')->firstOrFail();
        $r = $s->restaurant;
        $do = (string) $request->input('do');
        // The balance, and a holiday let's damage deposit with it when it's still to pay.
        $damageDue = $s->damage_status === 'due' && $s->damage_pence > 0 && $s->holds() ? (int) $s->damage_pence : 0;
        // Paying in stages: any amount towards the balance (at least £20, or what's left if less).
        if ($do === 'pay_part' && $this->canPay($s) && $s->holds() && $s->balance() > 0) {
            $bal = $s->balance();
            $amt = (int) round(((float) str_replace([',', '£', ' '], '', (string) $request->input('amount'))) * 100);
            if ($amt < min(2000, $bal) || $amt > $bal) {
                return back()->withErrors(['amount' => __('Choose an amount between :v1 and :v2.', ['v1' => \App\Models\Booking::money(min(2000, $bal)), 'v2' => \App\Models\Booking::money($bal)])]);
            }
            return redirect()->away($payments->stayCheckout($s, $amt, $amt >= $bal ? 'Balance' : 'Part payment'));
        }
        if ($do === 'pay' && $this->canPay($s) && ($s->balance() > 0 || $damageDue)) {
            return redirect()->away($payments->stayCheckout($s, max(0, $s->balance()), $s->paid() > 0 ? 'Balance' : 'Payment', $damageDue));
        }
        if ($do === 'table' && $s->holds()) {
            $t = $request->validate(['dine_date' => 'required|date_format:Y-m-d', 'dine_time' => 'required|date_format:H:i', 'dine_party' => 'required|integer|min:1|max:30'],
                ['dine_time.required' => 'Choose a time.']);
            try {
                $b = $this->dining->bookTable($s->load('unit', 'type'), $t['dine_date'], $t['dine_time'], (int) $t['dine_party']);
            } catch (\App\Services\BookingException $e) {
                return back()->withErrors(['dine_time' => $e->getMessage()])->withInput();
            }
            if ($r->email) {
                app(\App\Services\Notifier::class)->mail($r->email, 'Table booked by a room guest: ' . $s->name . ', ' . $b->starts_at->format(\App\Support\Region::fmt('D j M H:i')), 'mail.stay', ['s' => $s->fresh(), 'r' => $r, 'kind' => 'venue_table'], $s->email);
            }
            return redirect()->to($s->manageUrl())->with('ok', 'Your table is booked for ' . $b->party . ' on ' . $b->starts_at->format(\App\Support\Region::fmt('l j F')) . ' at ' . $b->starts_at->format('H:i') . '.');
        }
        if ($do === 'complete' && in_array($s->status, ['awaiting_payment', 'expired'], true)) {
            // Finishing a payment that was left: only if the room is still free.
            if ($s->status === 'expired' || ($s->hold_until && $s->hold_until->isPast())) {
                if (! $s->unit || ! $this->engine->unitFree($s->unit, $s->arrival, $s->departure, $s->id)) {
                    return back()->withErrors(['stay' => 'Sorry, those dates have been booked since. Please search again.']);
                }
                $s->update(['status' => 'awaiting_payment', 'hold_until' => now()->addMinutes(30)]);
            }
            if ($s->pay_mode === 'guarantee') {
                return redirect()->away($payments->stayGuarantee($s));
            }
            return redirect()->away($payments->stayCheckout($s, max(1, $s->deposit_pence ?: $s->balance()), $s->pay_mode === 'full' ? 'Stay paid in full' : 'Deposit'));
        }
        if ($do === 'cancel' && in_array($s->status, ['confirmed', 'awaiting_payment'], true) && $s->arrival->gte($r->wallNow()->startOfDay())) {
            $free = $s->canCancelFree() || $s->status === 'awaiting_payment';
            if ($free) {
                foreach ($s->charges->where('kind', 'payment')->where('method', 'stripe') as $c) {
                    if ($payments->refundStay($c, $c->amount_pence)) {
                        $s->charges()->create(['kind' => 'refund', 'description' => 'Refunded: cancelled in time', 'amount_pence' => $c->amount_pence, 'method' => 'stripe', 'stripe_pi' => $c->stripe_pi]);
                    }
                }
            }
            $s->update(['status' => 'cancelled', 'cancelled_at' => now(), 'cancel_reason' => $free ? 'Cancelled by the guest' : 'Cancelled by the guest, after the free cancellation date']);
            $s->unsetRelation('charges');
            $mail->cancelled($s->fresh(), true);
            if ($r->email) {
                app(\App\Services\Notifier::class)->mail($r->email, 'Stay cancelled: ' . $s->name . ', ' . $s->dates(), 'mail.stay', ['s' => $s->fresh(), 'r' => $r, 'kind' => 'venue'], $s->email);
            }
            return redirect()->to($s->manageUrl())->with('ok', 'Your stay is cancelled.');
        }
        return back();
    }

    /** One unit's calendar, for Airbnb, Booking.com and others to read. */
    public function ical(string $token, StayCalendar $cal)
    {
        $u = StayUnit::where('ical_token', $token)->with('type.restaurant')->firstOrFail();
        return response($cal->export($u), 200, ['Content-Type' => 'text/calendar; charset=utf-8', 'Cache-Control' => 'no-cache, max-age=0']);
    }

    // ------------------------------------------------------------------

    /** Active extras, each marked sold out if its stock is all held or gone. */
    private function bookableExtras(Restaurant $r)
    {
        $stock = app(\App\Services\StayStock::class);
        $held = $stock->reserved($r);
        return $r->stayExtras()->where('active', true)->with('stockItem')->get()->each(fn ($x) => $x->setAttribute('sold_out', ! $stock->available($x, $held)));
    }

    private function code(Request $request): ?string
    {
        $c = strtoupper(trim((string) $request->query('code', '')));
        return $c !== '' ? mb_substr($c, 0, 30) : null;
    }

    private function embed(Request $request): bool
    {
        return $request->boolean('embed');
    }

    /** Pages shown inside a restaurant's own website (the room booking widget) may be framed by any site. */
    private function framed($response, bool $embed)
    {
        return $embed ? $response->header('Content-Security-Policy', 'frame-ancestors *')->header('X-Frame-Options', '') : $response;
    }

    private function dayList(CarbonImmutable $a, CarbonImmutable $d): array
    {
        $out = [];
        for ($x = $a; $x->lte($d); $x = $x->addDay()) {
            $out[$x->format('Y-m-d')] = $x->format(\App\Support\Region::fmt('D j M'));
        }
        return $out;
    }

    /** Adds what the guest wrote for an extra (a message for the flowers' card) to its line. */
    private function withNotes(array $lines, array $notes): array
    {
        foreach ($lines as $k => $l) {
            $n = trim(strip_tags((string) ($notes[$l['id']] ?? '')));
            if ($n !== '' && is_int($l['id'])) {
                $lines[$k]['note'] = mb_substr($n, 0, 300);
            }
        }
        return $lines;
    }

    private function open(Restaurant $r): bool
    {
        return $r->allows('stays') && $r->hasAccess() && (bool) $r->setting('stays_on') && $r->stayTypes()->where('active', true)->exists();
    }

    /** The payment the guest is asked for. Online payment needs Stripe; without it, they pay on arrival. */
    private function payMode(Restaurant $r): string
    {
        $m = $r->setting('stays_pay');
        $stripe = $r->connect_ready && app(Payments::class)->enabled($r);
        return in_array($m, ['deposit', 'full', 'guarantee'], true) && ! $stripe ? 'arrival' : $m;
    }

    public function canPay(Stay $s): bool
    {
        return in_array($s->status, ['confirmed', 'checked_in'], true) && $s->restaurant->connect_ready && app(Payments::class)->enabled($s->restaurant);
    }

    private function bookable(Restaurant $r, CarbonImmutable $arrival): void
    {
        $today = $r->wallNow()->startOfDay();
        if ($arrival->lt($today) || $arrival->gt($today->addDays((int) $r->setting('stays_ahead_days')))) {
            throw ValidationException::withMessages(['arrival' => 'Choose an arrival date between today and ' . $today->addDays((int) $r->setting('stays_ahead_days'))->format(\App\Support\Region::fmt('j M Y')) . '.']);
        }
    }

    /** arrival (Y-m-d), nights, adults, children from the query string. */
    private function criteria(Request $request, Restaurant $r): array
    {
        $arrival = null;
        try {
            $arrival = $request->query('arrival') ? CarbonImmutable::createFromFormat('!Y-m-d', (string) $request->query('arrival'), 'UTC') : null;
        } catch (\Throwable) {
        }
        $today = $r->wallNow()->startOfDay();
        if ($arrival && $arrival->lt($today)) {
            $arrival = null;
        }
        $nights = max(1, min(60, (int) $request->query('nights', 2)));
        return [$arrival, $arrival?->addDays($nights), max(1, min(30, (int) $request->query('adults', 2))), max(0, min(30, (int) $request->query('children', 0)))];
    }
}
