<?php

namespace App\Services;

use App\Models\Guest;
use App\Models\Restaurant;
use App\Models\Stay;
use App\Models\StayBlock;
use App\Models\StayType;
use App\Support\Channex;
use App\Support\Push;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Keeps a business's rooms and cottages in step with the booking sites through Channex:
 * sets up the property, room types and rates; sends availability, prices and stay rules; and takes their bookings in.
 */
class ChannexSync
{
    public const DAYS = 500;   // how far ahead the booking sites are kept up to date

    public function __construct(private StayEngine $engine, private Notifier $notify) {}

    /* ---------- Set up ---------- */

    /** Types that go to the booking sites: active, with at least one active unit. */
    public function types(Restaurant $r)
    {
        return StayType::where('restaurant_id', $r->id)->where('active', true)->with(['units' => fn ($q) => $q->where('active', true)])->get()
            ->filter(fn ($t) => $t->units->count() > 0)->values();
    }

    /** Create or update the business, its rooms and its rates in Channex. Returns a problem, or null. */
    public function setup(Restaurant $r): ?string
    {
        $types = $this->types($r);
        if ($types->isEmpty()) {
            return 'Add at least one room or cottage, with a unit, before connecting the booking sites.';
        }
        $let = $types->every(fn ($t) => in_array($t->kind, ['cottage', 'house', 'apartment', 'pod', 'pitch', 'tent', 'cabin', 'lodge', 'glamping'], true));
        $set = (array) ($r->settings ?? []);
        $property = array_filter([
            'title' => mb_substr($r->name, 0, 250),
            'currency' => \App\Support\Region::currency($r),
            'email' => $r->setting('notify_email') ?: $r->email,
            'phone' => $r->phone,
            'address' => $r->address,
            'city' => $r->town,
            'zip_code' => $r->postcode,
            'country' => strtoupper((string) ($set['country'] ?? 'GB')),
            'timezone' => $r->timezone ?: 'Europe/London',
            'property_type' => $let ? 'apartment' : 'hotel',
            'website' => $r->website,
        ], fn ($v) => $v !== null && $v !== '');
        $property['settings'] = ['min_stay_type' => 'arrival', 'allow_availability_autoupdate_on_modification' => true, 'allow_availability_autoupdate_on_cancellation' => true];

        $pid = Channex::propertyId($r);
        [$st, $j] = $pid ? Channex::call('PUT', 'properties/' . $pid, ['property' => $property]) : Channex::call('POST', 'properties', ['property' => $property]);
        if ($pid && $st === 404) {
            [$st, $j] = Channex::call('POST', 'properties', ['property' => $property]);
            $pid = null;
        }
        if ($st >= 300) {
            Channex::log($r, 'error', 'Property: ' . Channex::error($j));
            return 'Channex wouldn’t accept the business details: ' . Channex::error($j);
        }
        $pid = $j['data']['id'] ?? $pid;
        Channex::save($r, ['property_id' => $pid, 'type' => $property['property_type']]);

        foreach ($types as $t) {
            if ($problem = $this->setupType($r, $pid, $t)) {
                return $problem;
            }
        }
        Channex::log($r, 'setup', 'Set up ' . $types->count() . ' room type' . ($types->count() === 1 ? '' : 's') . ' in Channex.');
        Channex::save($r, ['set_up_at' => now()->toIso8601String()]);
        return null;
    }

    private function setupType(Restaurant $r, string $pid, StayType $t): ?string
    {
        $sleeps = max(1, (int) $t->sleeps);
        $room = [
            'property_id' => $pid,
            'title' => mb_substr($t->name, 0, 250),
            'count_of_rooms' => max(1, $t->units->count()),
            'occ_adults' => $sleeps,
            'occ_children' => 0,
            'occ_infants' => 0,
            'default_occupancy' => min($sleeps, max(1, (int) $t->included)),
            'room_kind' => 'room',
        ];
        // Already in Channex under the same name (an earlier attempt stopped part-way): use that one.
        if (! $t->channex_room_type_id && ($found = $this->find('room_types', $pid, $room['title']))) {
            $t->channex_room_type_id = $found;
            $t->channex_rate_plan_id = null;
            $t->channex_bb_rate_plan_id = null;
        }
        [$st, $j] = $t->channex_room_type_id ? Channex::call('PUT', 'room_types/' . $t->channex_room_type_id, ['room_type' => $room]) : [404, []];
        if ($st === 404) {
            [$st, $j] = Channex::call('POST', 'room_types', ['room_type' => $room]);
            $t->channex_rate_plan_id = null;
            $t->channex_bb_rate_plan_id = null;
        }
        if ($st >= 300) {
            Channex::log($r, 'error', $t->name . ': ' . Channex::error($j));
            return 'Channex wouldn’t accept ' . $t->name . ': ' . Channex::error($j);
        }
        $t->channex_room_type_id = $j['data']['id'] ?? $t->channex_room_type_id;
        $t->saveQuietly();   // keep the link even if the rate below fails

        $base = max(1, (int) $t->price_pence);
        $plan = [
            'title' => mb_substr($t->name, 0, 230) . ' · Standard rate',
            'property_id' => $pid,
            'room_type_id' => $t->channex_room_type_id,
            'currency' => \App\Support\Region::currency($r),
            'sell_mode' => $this->perPerson($t) ? 'per_person' : 'per_room',
            'rate_mode' => 'manual',
            'meal_type' => $t->breakfast === 'included' ? 'breakfast' : 'none',
            'options' => $this->options($t, $base),
        ];
        if (! $t->channex_rate_plan_id && ($found = $this->find('rate_plans', $pid, $plan['title']))) {
            $t->channex_rate_plan_id = $found;
        }
        [$st, $j] = $t->channex_rate_plan_id ? Channex::call('PUT', 'rate_plans/' . $t->channex_rate_plan_id, ['rate_plan' => $plan]) : [404, []];
        if ($st === 404) {
            [$st, $j] = Channex::call('POST', 'rate_plans', ['rate_plan' => $plan]);
        }
        if ($st >= 300) {
            Channex::log($r, 'error', $t->name . ' rate: ' . Channex::error($j));
            return 'Channex wouldn’t accept the rate for ' . $t->name . ': ' . Channex::error($j);
        }
        $t->channex_rate_plan_id = $j['data']['id'] ?? $t->channex_rate_plan_id;
        $t->saveQuietly();

        // Breakfast is an extra: a second rate, Bed and breakfast, priced from the room price plus breakfast.
        if ($this->bb($t) || $t->channex_bb_rate_plan_id) {
            $bb = ['title' => mb_substr($t->name, 0, 220) . ' · Bed and breakfast', 'meal_type' => 'breakfast', 'options' => $this->options($t, $base, true)] + $plan;
            if (! $t->channex_bb_rate_plan_id && ($found = $this->find('rate_plans', $pid, $bb['title']))) {
                $t->channex_bb_rate_plan_id = $found;
            }
            [$st, $j] = $t->channex_bb_rate_plan_id ? Channex::call('PUT', 'rate_plans/' . $t->channex_bb_rate_plan_id, ['rate_plan' => $bb]) : [404, []];
            if ($st === 404) {
                [$st, $j] = Channex::call('POST', 'rate_plans', ['rate_plan' => $bb]);
            }
            if ($st >= 300) {
                Channex::log($r, 'error', $t->name . ' bed and breakfast rate: ' . Channex::error($j));
                return 'Channex wouldn’t accept the bed and breakfast rate for ' . $t->name . ': ' . Channex::error($j);
            }
            $t->channex_bb_rate_plan_id = $j['data']['id'] ?? $t->channex_bb_rate_plan_id;
            $t->saveQuietly();
        }
        return null;
    }

    /** Breakfast is sold as an extra, at a price: the booking sites get a Bed and breakfast rate too. */
    public function bb(StayType $t): bool
    {
        return $t->sellsBb();
    }

    /** A night's price for $guests guests: the room price for the guests it covers, extra guests, and breakfast for everyone on the B&B rate. */
    private function priceFor(StayType $t, int $pence, int $guests, bool $bb): int
    {
        $included = max(1, (int) $t->included);
        $p = $pence + ($this->perPerson($t) ? max(0, $guests - $included) * (int) $t->extra_guest_pence : 0);
        return $p + ($bb ? (int) $t->breakfast_pence * ($this->perPerson($t) ? $guests : min($included, max(1, (int) $t->sleeps))) : 0);
    }

    /** A room type or rate plan already in Channex with this exact name. */
    private function find(string $what, string $pid, string $title): ?string
    {
        [$st, $j] = Channex::call('GET', $what, [], ['filter[property_id]' => $pid, 'pagination[page]' => 1, 'pagination[limit]' => 100]);
        if ($st !== 200) {
            return null;
        }
        foreach ((array) ($j['data'] ?? []) as $row) {
            if (($row['attributes']['title'] ?? null) === $title) {
                return $row['id'] ?? null;
            }
        }
        return null;
    }

    /** With an extra-guest charge, the price depends on the number of guests (Channex's per-person mode); otherwise one price for the room. */
    private function perPerson(StayType $t): bool
    {
        return (int) $t->extra_guest_pence > 0 && (int) $t->sleeps > max(1, (int) $t->included);
    }

    /** Per room: one price. Per person: a price for each number of guests (the nightly price covers `included`; each guest over adds the extra-guest price). */
    private function options(StayType $t, int $base, bool $bb = false): array
    {
        $sleeps = max(1, min(12, (int) $t->sleeps));
        if (! $this->perPerson($t)) {
            return [['occupancy' => $sleeps, 'is_primary' => true, 'rate' => $this->money($this->priceFor($t, $base, $sleeps, $bb))]];
        }
        $included = min($sleeps, max(1, (int) $t->included));
        $out = [];
        for ($n = 1; $n <= $sleeps; $n++) {
            $out[] = ['occupancy' => $n, 'is_primary' => $n === $included, 'rate' => $this->money($this->priceFor($t, $base, $n, $bb))];
        }
        return $out;
    }

    private function money(int $pence): string
    {
        return number_format($pence / 100, 2, '.', '');
    }

    /* ---------- Availability, prices and stay rules ---------- */

    /** Rooms free each night: [date => count]. */
    public function availability(StayType $t, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $units = $t->units()->where('active', true)->get();
        $usable = $units->where('housekeeping', '!=', 'out')->pluck('id');
        $ids = $units->pluck('id');
        $end = $to->addDay()->format('Y-m-d');
        $stays = Stay::whereIn('stay_unit_id', $ids)->whereIn('status', Stay::HOLDING)->where('arrival', '<', $end)->where('departure', '>', $from->format('Y-m-d'))
            ->where(fn ($q) => $q->where('status', '!=', 'awaiting_payment')->orWhere('hold_until', '>', now()))->get(['stay_unit_id', 'arrival', 'departure']);
        $blocks = StayBlock::whereIn('stay_unit_id', $ids)->where('date_from', '<', $end)->where('date_to', '>', $from->format('Y-m-d'))->get(['stay_unit_id', 'date_from', 'date_to']);
        $out = [];
        for ($d = $from; $d->lte($to); $d = $d->addDay()) {
            $ds = $d->format('Y-m-d');
            $busy = $stays->filter(fn ($s) => $s->arrival->format('Y-m-d') <= $ds && $s->departure->format('Y-m-d') > $ds)->pluck('stay_unit_id')
                ->merge($blocks->filter(fn ($b) => \Carbon\Carbon::parse($b->date_from)->format('Y-m-d') <= $ds && \Carbon\Carbon::parse($b->date_to)->format('Y-m-d') > $ds)->pluck('stay_unit_id'))->unique();
            $out[$ds] = $usable->diff($busy)->count();
        }
        return $out;
    }

    /** Each night's price and rules: [date => [pence, min, cta, ctd, stop]]. Same rules as BookSuite's own booking pages. */
    public function nightly(StayType $t, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $rates = $t->rates()->where('date_from', '<=', $to->format('Y-m-d'))->where('date_to', '>=', $from->format('Y-m-d'))->orderByDesc('id')->get();
        $own = $t->dayRates()->whereBetween('date', [$from->format('Y-m-d'), $to->format('Y-m-d')])->get()->keyBy(fn ($x) => $x->date->format('Y-m-d'));
        $out = [];
        for ($d = $from; $d->lte($to); $d = $d->addDay()) {
            $ds = $d->format('Y-m-d');
            $rate = $rates->first(fn ($x) => $x->date_from->format('Y-m-d') <= $ds && $x->date_to->format('Y-m-d') >= $ds);
            $weekend = in_array($d->dayOfWeekIso, [5, 6], true);
            $p = $rate ? (($weekend && $rate->weekend_pence) ? $rate->weekend_pence : $rate->price_pence) : (($weekend && $t->weekend_pence) ? $t->weekend_pence : $t->price_pence);
            $o = $own->get($ds);
            if ($o && $o->price_pence !== null) {
                $p = $o->price_pence;
            }
            $min = max((int) $t->min_nights, (int) ($rate->min_nights ?? 0));
            if ($o && $o->min_nights) {
                $min = (int) $o->min_nights;
            }
            $max = $o && $o->max_nights ? (int) $o->max_nights : (int) $t->max_nights;
            $days = $this->engine->arrivalDays($t, $d, $rates);
            $out[$ds] = [
                'pence' => (int) $p,
                'min' => max(1, $min),
                'max' => $max,
                'cta' => ($o && $o->no_arrival) || ($days && ! in_array($d->dayOfWeekIso, $days, true)),
                'ctd' => (bool) ($o && $o->no_departure),
                'stop' => ($o && $o->closed) || (int) $p <= 0,
                // The Bed and breakfast rate's own settings for the night (null: follow the room-only rate).
                'bb' => $o ? ['pence' => $o->bb_price_pence, 'min' => $o->bb_min_nights, 'max' => $o->bb_max_nights, 'cta' => $o->bb_no_arrival, 'ctd' => $o->bb_no_departure, 'stop' => $o->bb_closed] : null,
            ];
        }
        return $out;
    }

    /** Channex availability values for one type, with runs of identical nights joined into date ranges. */
    public function availabilityValues(Restaurant $r, StayType $t, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $pid = Channex::propertyId($r);
        return array_map(fn ($run) => ['property_id' => $pid, 'room_type_id' => $t->channex_room_type_id, 'date_from' => $run[0], 'date_to' => $run[1], 'availability' => $run[2]],
            $this->runs($this->availability($t, $from, $to)));
    }

    /** $only: null for every rate, 'bb' for just the Bed and breakfast rate. */
    public function restrictionValues(Restaurant $r, StayType $t, CarbonImmutable $from, CarbonImmutable $to, ?string $only = null): array
    {
        $pid = Channex::propertyId($r);
        $sleeps = max(1, min(12, (int) $t->sleeps));
        $nightly = $this->nightly($t, $from, $to);
        $plans = $only === 'bb' ? [] : [[$t->channex_rate_plan_id, false]];
        if ($t->channex_bb_rate_plan_id) {
            $plans[] = [$t->channex_bb_rate_plan_id, true];
        }
        $out = [];
        foreach ($plans as [$plan, $bb]) {
            $off = $bb && ! $this->bb($t);   // breakfast no longer an extra: the B&B rate stops selling
            $nights = array_map(function ($n) use ($t, $sleeps, $bb, $off) {
                $own = $bb ? (array) ($n['bb'] ?? []) : [];
                $pick = fn ($k, $room) => isset($own[$k]) && $own[$k] !== null && $own[$k] !== 0 ? $own[$k] : $room;
                $v = ['min_stay_arrival' => (int) $pick('min', $n['min']), 'max_stay' => (int) $pick('max', $n['max']),
                    'closed_to_arrival' => isset($own['cta']) ? (bool) $own['cta'] : $n['cta'], 'closed_to_departure' => isset($own['ctd']) ? (bool) $own['ctd'] : $n['ctd'],
                    'stop_sell' => $n['stop'] || $off || ! empty($own['stop'])];
                // The B&B rate's own price for the night is for the guests the price covers; other numbers of guests move from it.
                $ownPrice = isset($own['pence']) ? (int) $own['pence'] : null;
                $at = fn ($k) => $ownPrice !== null ? $ownPrice + ($this->priceFor($t, $n['pence'], $k, true) - $this->priceFor($t, $n['pence'], min(max(1, (int) $t->included), $sleeps), true)) : $this->priceFor($t, $n['pence'], $k, $bb);
                if (($n['pence'] > 0 || $ownPrice) && ! $off && ! $this->perPerson($t)) {
                    $v['rate'] = $this->money($ownPrice ?? $this->priceFor($t, $n['pence'], $sleeps, $bb));
                } elseif (($n['pence'] > 0 || $ownPrice) && ! $off) {
                    $v['rates'] = [];
                    for ($k = 1; $k <= $sleeps; $k++) {
                        $v['rates'][] = ['occupancy' => $k, 'rate' => $this->money(max(0, $at($k)))];
                    }
                }
                return $v;
            }, $nightly);
            foreach ($this->runs($nights) as $run) {
                $out[] = ['property_id' => $pid, 'rate_plan_id' => $plan, 'date_from' => $run[0], 'date_to' => $run[1]] + $run[2];
            }
        }
        return $out;
    }

    /** [date => value] to [[from, to, value]], joining neighbouring nights with the same value. */
    private function runs(array $byDate): array
    {
        $runs = [];
        foreach ($byDate as $d => $v) {
            $last = count($runs) - 1;
            if ($last >= 0 && $runs[$last][2] === $v && CarbonImmutable::parse($runs[$last][1])->addDay()->format('Y-m-d') === $d) {
                $runs[$last][1] = $d;
            } else {
                $runs[] = [$d, $d, $v];
            }
        }
        return $runs;
    }

    /** Send availability and rates for some types and dates. False if Channex's per-minute limit is reached. */
    public function push(Restaurant $r, $types, CarbonImmutable $from, CarbonImmutable $to, string $why = 'update'): bool
    {
        $types = collect($types)->filter(fn ($t) => $t->channex_room_type_id && $t->channex_rate_plan_id);
        $ranges = $this->merge([[$from->format('Y-m-d'), $to->format('Y-m-d')]], $r);
        if ($types->isEmpty() || ! $ranges) {
            return true;
        }
        $avail = [];
        $rest = [];
        foreach ($types as $t) {
            foreach ($ranges as [$f, $l]) {
                array_push($avail, ...$this->availabilityValues($r, $t, $f, $l));
                array_push($rest, ...$this->restrictionValues($r, $t, $f, $l));
            }
        }
        return $this->send($r, $avail, $rest, $why);
    }

    /** Waiting changes for one business: for each type, only the dates that changed, and only availability or prices as needed. */
    public function pushChanges(Restaurant $r, $rows): bool
    {
        $all = $this->types($r)->filter(fn ($t) => $t->channex_room_type_id && $t->channex_rate_plan_id)->keyBy('id');
        foreach ($all as $t) {
            if ($this->bb($t) && ! $t->channex_bb_rate_plan_id) {
                $this->setupType($r, (string) Channex::propertyId($r), $t);   // breakfast has just become an extra
            }
        }
        $want = [];
        foreach ($rows as $x) {
            foreach ($x->stay_type_id === null ? $all->keys() : [$x->stay_type_id] as $id) {
                foreach ($x->what ? [$x->what] : ['avail', 'rates'] as $k) {
                    if ($k === 'bb' && ! empty($want[$id]['rates'])) {
                        $want[$id]['rates'][] = [substr((string) $x->date_from, 0, 10), substr((string) $x->date_to, 0, 10)];
                        continue;
                    }
                    $want[$id][$k][] = [substr((string) $x->date_from, 0, 10), substr((string) $x->date_to, 0, 10)];
                }
            }
        }
        $avail = [];
        $rest = [];
        foreach ($want as $id => $kinds) {
            if (! ($t = $all->get($id))) {
                continue;
            }
            foreach ($kinds as $k => $ranges) {
                foreach ($this->merge($ranges, $r) as [$f, $l]) {
                    $k === 'avail' ? array_push($avail, ...$this->availabilityValues($r, $t, $f, $l)) : array_push($rest, ...$this->restrictionValues($r, $t, $f, $l, $k === 'bb' ? 'bb' : null));
                }
            }
        }
        return $this->send($r, $avail, $rest, 'Change');
    }

    /** Date ranges within the next DAYS days, overlapping or touching ones joined. */
    private function merge(array $ranges, Restaurant $r): array
    {
        $today = CarbonImmutable::now($r->timezone ?: 'Europe/London')->startOfDay();
        $first = $today->format('Y-m-d');
        $last = $today->addDays(self::DAYS - 1)->format('Y-m-d');
        $ranges = array_filter(array_map(fn ($x) => [max($x[0], $first), min($x[1], $last)], $ranges), fn ($x) => $x[0] <= $x[1]);
        usort($ranges, fn ($a, $b) => strcmp($a[0], $b[0]));
        $out = [];
        foreach ($ranges as $x) {
            $n = count($out) - 1;
            if ($n >= 0 && CarbonImmutable::parse($out[$n][1])->addDay()->format('Y-m-d') >= $x[0]) {
                $out[$n][1] = max($out[$n][1], $x[1]);
            } else {
                $out[] = $x;
            }
        }
        return array_map(fn ($x) => [CarbonImmutable::parse($x[0]), CarbonImmutable::parse($x[1])], $out);
    }

    /** One call for availability and one for prices and rules, each logged with Channex's task ID. */
    private function send(Restaurant $r, array $avail, array $rest, string $why): bool
    {
        $names = $this->types($r)->mapWithKeys(fn ($t) => [(string) $t->channex_room_type_id => $t->name, (string) $t->channex_rate_plan_id => $t->name, (string) ($t->channex_bb_rate_plan_id ?: '-') => $t->name . ' (B&B)']);
        foreach ([['availability', $avail, 'Availability', 'room_type_id'], ['restrictions', $rest, 'Prices and rules', 'rate_plan_id']] as [$path, $values, $label, $key]) {
            if (! $values) {
                continue;
            }
            $res = Channex::ari($path, $values);
            if ($res === false) {
                return false;
            }
            [$st, $j] = $res;
            if ($st >= 300 || ! empty($j['meta']['warnings'])) {
                Channex::log($r, 'error', $label . ': ' . Channex::error($j), Channex::taskId($j));
                if ($st >= 300) {
                    continue;
                }
            }
            Channex::log($r, 'ari', $why . '. ' . $label . ': ' . $this->describe($values, $key, $names), Channex::taskId($j));
        }
        return true;
    }

    /** "Twin Room 21 Nov 2027; Double Room 25 – 29 Nov 2027". */
    private function describe(array $values, string $key, $names): string
    {
        return collect($values)->groupBy($key)->map(function ($v, $id) use ($names) {
            $from = CarbonImmutable::parse($v->min('date_from'));
            $to = CarbonImmutable::parse($v->max('date_to'));
            return ($names[$id] ?? 'Room') . ' ' . ($from->eq($to) ? $from->format('j M Y') : $from->format('j M Y') . ' – ' . $to->format('j M Y'));
        })->implode('; ');
    }

    /** Everything, 500 days ahead: when a business is first connected, or when the super admin asks. */
    public function fullSync(Restaurant $r): bool
    {
        $today = CarbonImmutable::now($r->timezone ?: 'Europe/London')->startOfDay();
        $ok = $this->push($r, $this->types($r), $today, $today->addDays(self::DAYS - 1), 'Full update');
        if ($ok) {
            DB::table('channex_dirty')->where('restaurant_id', $r->id)->delete();
            Channex::save($r, ['synced_at' => now()->toIso8601String()]);
        }
        return $ok;
    }

    /**
     * Send waiting changes (from the minute-by-minute scheduler). Only what changed is sent. While someone is still
     * making changes (the last one under half a minute ago), they wait, up to three minutes, so they go as one update.
     */
    public function flush(bool $now = false): void
    {
        $ids = DB::table('channex_dirty')->distinct()->pluck('restaurant_id');
        foreach (Restaurant::whereIn('id', $ids)->get() as $r) {
            if (! Channex::on($r) || ! Channex::propertyId($r)) {
                DB::table('channex_dirty')->where('restaurant_id', $r->id)->delete();
                continue;
            }
            $rows = DB::table('channex_dirty')->where('restaurant_id', $r->id)->orderBy('id')->get();
            if (! $now && \Carbon\Carbon::parse($rows->max('created_at'))->gt(now()->subSeconds(30)) && \Carbon\Carbon::parse($rows->min('created_at'))->gt(now()->subMinutes(3))) {
                continue;
            }
            if (! $this->pushChanges($r, $rows)) {
                return;   // this minute's allowance is used up; the rest go next minute
            }
            DB::table('channex_dirty')->where('restaurant_id', $r->id)->where('id', '<=', $rows->max('id'))->delete();
        }
    }

    /* ---------- Bookings from the booking sites ---------- */

    /** Fetch new, changed and cancelled bookings, save them, then tell Channex they're safely received. */
    public function pull(): int
    {
        $done = 0;
        for ($page = 1; $page <= 5; $page++) {
            [$st, $j] = Channex::call('GET', 'booking_revisions/feed', [], ['order[inserted_at]' => 'asc', 'pagination[page]' => 1, 'pagination[limit]' => 50]);
            if ($st >= 300) {
                Channex::log(null, 'error', 'Bookings feed: ' . Channex::error($j));
                return $done;
            }
            $list = $j['data'] ?? [];
            if (! $list) {
                return $done;
            }
            $acked = 0;
            foreach ($list as $rev) {
                $a = $rev['attributes'] ?? [];
                $r = $this->restaurantFor($a['property_id'] ?? '');
                if (! $r) {
                    continue;   // not one of ours in this environment: leave it
                }
                try {
                    DB::transaction(fn () => $this->apply($r, $a));
                } catch (\Throwable $e) {
                    report($e);
                    Channex::log($r, 'error', 'Booking ' . ($a['ota_reservation_code'] ?? $a['booking_id'] ?? '') . ': ' . $e->getMessage());
                    continue;   // not acknowledged, so Channex sends it again
                }
                [$ast] = Channex::call('POST', 'booking_revisions/' . $rev['id'] . '/ack');
                if ($ast < 300) {
                    $acked++;
                    $done++;
                }
            }
            if (! $acked) {
                return $done;
            }
        }
        return $done;
    }

    private function restaurantFor(string $pid): ?Restaurant
    {
        static $map = null;
        $map ??= Restaurant::whereNotNull('settings')->get()->mapWithKeys(fn ($r) => [Channex::propertyId($r) ?: ('none-' . $r->id) => $r]);
        $r = $pid ? ($map[$pid] ?? null) : null;
        return Channex::on($r) ? $r : null;
    }

    /** One booking revision: new, modified or cancelled. One BookSuite stay per room booked. */
    public function apply(Restaurant $r, array $a): void
    {
        $bid = (string) ($a['booking_id'] ?? '');
        $ota = $this->otaName((string) ($a['ota_name'] ?? 'Booking site'));
        $code = (string) ($a['ota_reservation_code'] ?? $a['unique_id'] ?? '');
        $status = $a['status'] ?? 'new';
        $existing = Stay::where('restaurant_id', $r->id)->where('channex_booking_id', $bid)->get()->keyBy('channex_room_key');

        if ($status === 'cancelled') {
            foreach ($existing as $s) {
                if ($s->status !== 'cancelled') {
                    $s->update(['status' => 'cancelled', 'cancel_reason' => 'Cancelled on ' . $ota]);
                }
            }
            if ($existing->isNotEmpty()) {
                $first = $existing->first();
                Push::venue($r, 'Cancelled on ' . $ota . ': ' . $first->name, $first->dates(), ['type' => 'stay', 'id' => $first->id]);
            }
            Channex::log($r, 'booking', 'Cancelled: ' . $ota . ' ' . $code . '.');
            return;
        }

        $c = (array) ($a['customer'] ?? []);
        $name = trim(($c['name'] ?? '') . ' ' . ($c['surname'] ?? '')) ?: ('Guest from ' . $ota);
        $email = filter_var($c['mail'] ?? '', FILTER_VALIDATE_EMAIL) ?: null;
        $phone = mb_substr((string) ($c['phone'] ?? ''), 0, 40) ?: null;
        $guest = Guest::match($r, $name, $email, $phone);
        $rooms = array_values((array) ($a['rooms'] ?? []));
        $made = [];
        foreach ($rooms as $i => $room) {
            $key = $bid . ':' . $i;
            $type = StayType::where('restaurant_id', $r->id)->where('channex_room_type_id', $room['room_type_id'] ?? '-')->first();
            if (! $type) {
                Channex::log($r, 'error', $ota . ' ' . $code . ': a room that isn’t linked to BookSuite (' . ($room['room_type_id'] ?? '?') . ').');
                continue;
            }
            $arrival = CarbonImmutable::parse($room['checkin_date'] ?? $a['arrival_date']);
            $departure = CarbonImmutable::parse($room['checkout_date'] ?? $a['departure_date']);
            $occ = (array) ($room['occupancy'] ?? $a['occupancy'] ?? []);
            $nights = collect((array) ($room['days'] ?? []))->map(fn ($v, $d) => ['date' => $d, 'pence' => (int) round(((float) $v) * 100)])->values()->all();
            $total = (int) round(((float) ($room['amount'] ?? (count($rooms) === 1 ? ($a['amount'] ?? 0) : 0))) * 100);
            $s = $existing->get($key);
            // Keep the same room or cottage if it's still free; otherwise the first free one. None free: save it anyway and warn.
            $unit = $s && $s->stay_type_id === $type->id && $s->unit && $this->engine->unitFree($s->unit, $arrival, $departure, $s->id) ? $s->unit
                : $this->engine->freeUnits($type, $arrival, $departure, $s?->id)->first();
            $fields = [
                'stay_type_id' => $type->id, 'stay_unit_id' => $unit?->id, 'guest_id' => $guest->id,
                'status' => 'confirmed', 'source' => 'channel', 'ota_name' => $ota, 'ota_code' => mb_substr($code, 0, 80),
                'name' => mb_substr($name, 0, 120), 'email' => $email, 'phone' => $phone,
                'adults' => max(1, (int) ($occ['adults'] ?? 1)), 'children' => (int) ($occ['children'] ?? 0) + (int) ($occ['infants'] ?? 0),
                'arrival' => $arrival->format('Y-m-d'), 'departure' => $departure->format('Y-m-d'),
                'eta' => mb_substr((string) ($a['arrival_hour'] ?? ''), 0, 20) ?: null,
                'room_pence' => $total, 'total_pence' => $total, 'pay_mode' => 'channel', 'nights' => $nights ?: null,
                'requests' => mb_substr((string) ($a['notes'] ?? ''), 0, 5000) ?: null,
            ];
            // Booked on the Bed and breakfast rate: breakfast is part of the price, shown as its own line.
            $bb = $type->channex_bb_rate_plan_id && ($room['rate_plan_id'] ?? null) === $type->channex_bb_rate_plan_id;
            $lines = collect((array) ($s?->extras ?? []))->reject(fn ($l) => ($l['id'] ?? null) === 'channel_breakfast')->values()->all();
            if ($bb) {
                $guests = $this->perPerson($type) ? $fields['adults'] + $fields['children'] : min(max(1, (int) $type->included), max(1, (int) $type->sleeps));
                $n = max(1, $arrival->diffInDays($departure));
                $bp = min($total, (int) $type->breakfast_pence * $guests * $n);
                $lines[] = ['id' => 'channel_breakfast', 'name' => 'Breakfast for ' . $guests . ', ' . $n . ' morning' . ($n === 1 ? '' : 's') . ' (in the ' . $ota . ' rate)', 'qty' => 1, 'pence' => $bp];
                $fields['room_pence'] = $total - $bp;
            }
            if ($bb || count($lines) !== count((array) ($s?->extras ?? []))) {
                $fields['extras'] = $lines ?: null;
                $fields['extras_pence'] = (int) collect($lines)->sum('pence');
            }
            if ($s) {
                $s->update($fields);
            } else {
                $s = new Stay($fields + ['channex_booking_id' => $bid, 'channex_room_key' => $key, 'paid_pence' => 0]);
                $s->restaurant_id = $r->id;
                $s->save();
            }
            $made[] = $s;
            if (! $unit) {
                Push::venue($r, 'Overbooked: ' . $ota . ' booking with no free room', $type->name . ', ' . $s->dates() . '. Find them a room in Stays.', ['type' => 'stay', 'id' => $s->id]);
                Channex::log($r, 'error', 'Overbooked: ' . $ota . ' ' . $code . ' (' . $type->name . ', ' . $s->dates() . ') has no free unit.');
            }
        }
        // Fewer rooms than before: cancel the ones no longer in the booking.
        foreach ($existing as $key => $s) {
            if ((int) substr((string) $key, strrpos((string) $key, ':') + 1) >= count($rooms) && $s->status !== 'cancelled') {
                $s->update(['status' => 'cancelled', 'cancel_reason' => 'Removed from the ' . $ota . ' booking']);
            }
        }
        if ($made) {
            $first = $made[0];
            $what = ($status === 'modified' ? 'Changed on ' : 'New booking from ') . $ota;
            Push::venue($r, $what . ': ' . $first->name, $first->dates() . (count($made) > 1 ? ', ' . count($made) . ' rooms' : ''), ['type' => 'stay', 'id' => $first->id]);
            $to = $r->setting('notify_email') ?: $r->email;
            if ($to && $status === 'new') {
                $this->notify->mail($to, $what . ': ' . $first->name . ', ' . $first->dates(), 'mail.stay', ['s' => $first, 'r' => $r, 'kind' => 'venue']);
            }
        }
        Channex::log($r, 'booking', ucfirst($status) . ': ' . $ota . ' ' . $code . ', ' . count($made) . ' room' . (count($made) === 1 ? '' : 's') . '.');
    }

    private function otaName(string $raw): string
    {
        return ['BookingCom' => 'Booking.com', 'Booking.com' => 'Booking.com', 'Airbnb' => 'Airbnb', 'Expedia' => 'Expedia', 'VRBO' => 'Vrbo', 'Agoda' => 'Agoda'][$raw] ?? mb_substr($raw, 0, 40);
    }
}
