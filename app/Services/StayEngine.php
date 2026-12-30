<?php

namespace App\Services;

use App\Models\Guest;
use App\Models\Restaurant;
use App\Models\Stay;
use App\Models\StayBlock;
use App\Models\StayExtra;
use App\Models\StayPackage;
use App\Models\StayPromo;
use App\Models\StayType;
use App\Models\StayUnit;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Rooms, cottages, pods and pitches: what's free, what it costs, and booking it.
 * Dates are calendar dates: a stay from the 10th to the 12th is the nights of the 10th and 11th.
 */
class StayEngine
{
    /** Units of this type free for every night from arrival up to departure. */
    public function freeUnits(StayType $type, CarbonImmutable $arrival, CarbonImmutable $departure, ?int $exceptStay = null): Collection
    {
        $units = $type->units()->where('active', true)->where('housekeeping', '!=', 'out')->get();
        if ($units->isEmpty()) {
            return $units;
        }
        $ids = $units->pluck('id');
        $taken = Stay::whereIn('stay_unit_id', $ids)->whereIn('status', Stay::HOLDING)
            ->where('arrival', '<', $departure->format('Y-m-d'))->where('departure', '>', $arrival->format('Y-m-d'))
            ->when($exceptStay, fn ($q) => $q->where('id', '!=', $exceptStay))
            ->where(fn ($q) => $q->where('status', '!=', 'awaiting_payment')->orWhere('hold_until', '>', now()))
            ->pluck('stay_unit_id');
        $blocked = StayBlock::whereIn('stay_unit_id', $ids)->where('date_from', '<', $departure->format('Y-m-d'))->where('date_to', '>', $arrival->format('Y-m-d'))->pluck('stay_unit_id');
        return $units->reject(fn ($u) => $taken->contains($u->id) || $blocked->contains($u->id))->values();
    }

    /** Is one particular unit free? */
    public function unitFree(StayUnit $u, CarbonImmutable $arrival, CarbonImmutable $departure, ?int $exceptStay = null): bool
    {
        return $u->housekeeping !== 'out' && $this->freeIgnoringHousekeeping($u, $arrival, $departure, $exceptStay);
    }

    private function freeIgnoringHousekeeping(StayUnit $u, CarbonImmutable $a, CarbonImmutable $d, ?int $except): bool
    {
        if (! $u->active) {
            return false;
        }
        $stay = Stay::where('stay_unit_id', $u->id)->whereIn('status', Stay::HOLDING)->where('arrival', '<', $d->format('Y-m-d'))->where('departure', '>', $a->format('Y-m-d'))
            ->when($except, fn ($q) => $q->where('id', '!=', $except))
            ->where(fn ($q) => $q->where('status', '!=', 'awaiting_payment')->orWhere('hold_until', '>', now()))->exists();
        $block = StayBlock::where('stay_unit_id', $u->id)->where('date_from', '<', $d->format('Y-m-d'))->where('date_to', '>', $a->format('Y-m-d'))->exists();
        return ! $stay && ! $block;
    }

    /**
     * The price for a stay, night by night. Returns nights [{date, pence}], room, breakfast, guests extra,
     * extras [{id, name, qty, pence}], extras total, total, and any rule broken (null if bookable).
     */
    public function quote(StayType $type, CarbonImmutable $arrival, CarbonImmutable $departure, int $adults, int $children = 0, array $extras = [], bool $breakfast = false, int $pets = 0, array $offer = []): array
    {
        $r = $type->restaurant;
        $n = (int) $arrival->diffInDays($departure);
        $guests = $adults + $children;
        $rates = $type->rates()->where('date_from', '<=', $departure->subDay()->format('Y-m-d'))->where('date_to', '>=', $arrival->format('Y-m-d'))->orderByDesc('id')->get();
        $nights = [];
        $minNights = $type->min_nights;
        $seasonIds = [];
        // Nights with their own settings, from the rates calendar.
        $dayRates = $type->dayRates()->whereBetween('date', [$arrival->format('Y-m-d'), $departure->format('Y-m-d')])->get()->keyBy(fn ($x) => $x->date->format('Y-m-d'));
        $closed = null;
        for ($d = $arrival; $d->lt($departure); $d = $d->addDay()) {
            $rate = $rates->first(fn ($x) => $x->date_from->format('Y-m-d') <= $d->format('Y-m-d') && $x->date_to->format('Y-m-d') >= $d->format('Y-m-d'));
            $weekend = in_array($d->dayOfWeekIso, [5, 6], true);
            $p = $rate ? (($weekend && $rate->weekend_pence) ? $rate->weekend_pence : $rate->price_pence) : (($weekend && $type->weekend_pence) ? $type->weekend_pence : $type->price_pence);
            $own = $dayRates->get($d->format('Y-m-d'));
            if ($own && $own->price_pence !== null) {
                $p = $own->price_pence;
            }
            if ($own && $own->closed && ! $closed) {
                $closed = $d;
            }
            // Busy dates: a higher price when most of the business's places are already booked that night (not on a night's own price).
            if (! ($own && $own->price_pence !== null) && ($busyPct = (int) $r->setting('lets_busy_pct')) > 0 && $this->busy($r, $d) >= (int) ($r->setting('lets_busy_at') ?: 80)) {
                $p = (int) round($p * (100 + $busyPct) / 100);
            }
            $nights[] = ['date' => $d->format('Y-m-d'), 'pence' => (int) $p];
            if ($rate) {
                $minNights = max($minNights, (int) $rate->min_nights);
                $seasonIds[] = $rate->id;
            }
        }
        // A weekly price: the whole stay in one season that has one, in full weeks.
        $seasonIds = array_unique($seasonIds);
        if ($n >= 7 && $n % 7 === 0 && count($seasonIds) === 1) {
            $rate = $rates->firstWhere('id', $seasonIds[0]);
            $allIn = $rate && $rate->week_pence && $rate->date_from->format('Y-m-d') <= $arrival->format('Y-m-d') && $rate->date_to->format('Y-m-d') >= $departure->subDay()->format('Y-m-d');
            if ($allIn) {
                $per = intdiv($rate->week_pence * ($n / 7), $n);
                foreach ($nights as $k => $x) {
                    $nights[$k]['pence'] = $per;
                }
                $nights[$n - 1]['pence'] += $rate->week_pence * ($n / 7) - $per * $n;
            }
        }
        $room = array_sum(array_column($nights, 'pence'));
        $extraGuests = max(0, $guests - $type->included) * $type->extra_guest_pence * $n;
        $bfast = ($type->breakfast === 'extra' && $breakfast) ? $type->breakfast_pence * $guests * $n : 0;

        $lines = [];
        if ($bfast) {
            $lines[] = ['id' => 'breakfast', 'name' => 'Breakfast for ' . $guests . ', ' . $n . ' morning' . ($n === 1 ? '' : 's'), 'qty' => 1, 'pence' => $bfast];
        }
        $petFee = (int) $r->setting('stays_pet_fee');
        if ($pets > 0 && $petFee > 0 && $type->dogsSomewhere()) {
            $lines[] = ['id' => 'pets', 'name' => $pets === 1 ? 'Dog' : $pets . ' dogs', 'qty' => 1, 'pence' => $petFee * $pets];
        }
        if ($extraGuests) {
            $lines[] = ['id' => 'guests', 'name' => 'Extra guest' . ($guests - $type->included === 1 ? '' : 's') . ' (' . ($guests - $type->included) . ')', 'qty' => 1, 'pence' => $extraGuests];
        }
        if ($extras) {
            $available = StayExtra::where('restaurant_id', $r->id)->where('active', true)->whereIn('id', array_keys($extras))->get();
            $stayDays = array_column($nights, 'date');
            foreach ($available as $x) {
                $want = $extras[$x->id] ?? 0;
                $qty = max(0, min(20, (int) (is_array($want) ? ($want['qty'] ?? 0) : $want)));
                // A per-night extra (yoga, a picnic) can be for chosen nights only.
                $days = is_array($want) && in_array($x->per, ['night', 'guest_night'], true) ? array_values(array_intersect($stayDays, (array) ($want['days'] ?? []))) : [];
                if ($qty && (! is_array($want) || ! in_array($x->per, ['night', 'guest_night'], true) || $days)) {
                    $line = ['id' => $x->id, 'name' => $x->name, 'qty' => $qty, 'pence' => $x->priceFor($days ? count($days) : $n, $guests, $qty)];
                    if ($days && count($days) < $n) {
                        $line['days'] = $days;
                        $line['name'] .= ' (' . implode(', ', array_map(fn ($d) => \Carbon\CarbonImmutable::parse($d)->format('D j'), $days)) . ')';
                    }
                    $lines[] = $line;
                }
            }
        }
        // A stay that exactly fills a gap between bookings: the gap-night discount, when the business gives one.
        $gapPct = (int) $r->setting('lets_gap_pct');
        if ($gapPct > 0 && $n >= 1 && $type->gap_fill && $this->fillsGap($type, $arrival, $departure)) {
            foreach ($nights as $k => $x) { $nights[$k]['pence'] = (int) round($x['pence'] * (100 - $gapPct) / 100); }
            $room = array_sum(array_column($nights, 'pence'));
        }
        $applied = $this->offers($r, $type, $arrival, $departure, $n, $guests, $nights, $room, $bfast, $lines, $offer);
        // A visitor levy (tourist tax) per adult, and children if it applies to them, per night: never discounted.
        $levy = (int) $r->setting('lets_levy_pence');
        if ($levy > 0 && $n >= 1) {
            $who = $adults + ($r->setting('lets_levy_children') ? $children : 0);
            $ln = min($n, (int) ($r->setting('lets_levy_max_nights') ?: 999));
            if ($who > 0) {
                $lines[] = ['id' => 'levy', 'name' => ($r->setting('lets_levy_name') ?: 'Visitor levy') . ' (' . $who . ' × ' . $ln . ' night' . ($ln === 1 ? '' : 's') . ')', 'qty' => 1, 'pence' => $levy * $who * $ln];
            }
        }
        $extrasTotal = array_sum(array_column($lines, 'pence'));

        // The arrival night's own shortest stay, from the rates calendar, wins over the season's.
        $arrOwn = $dayRates->get($arrival->format('Y-m-d'));
        if ($arrOwn && $arrOwn->min_nights) {
            $minNights = (int) $arrOwn->min_nights;
        }
        $maxNights = $arrOwn && $arrOwn->max_nights ? (int) $arrOwn->max_nights : (int) $type->max_nights;
        // A stay that exactly fills a gap between bookings can skip the stay rules.
        $gap = $n >= 1 && $type->gap_fill && $n >= max(1, (int) $type->gap_min) && $this->fillsGap($type, $arrival, $departure);
        $problem = null;
        if ($n < 1) {
            $problem = 'Choose at least one night.';
        } elseif ($closed) {
            $problem = $type->name . ' isn’t available on ' . $closed->format('D j M') . '.';
        } elseif (! $gap && ($rule = $this->stayRule($type, $arrival, $departure, $n, $rates, $dayRates))) {
            $problem = $rule;
        } elseif (! $gap && $n < $minNights) {
            $problem = 'The shortest stay for these dates is ' . $minNights . ' nights.';
        } elseif ($n > $maxNights) {
            $problem = 'The longest stay ' . ($maxNights === (int) $type->max_nights ? 'is ' : 'for these dates is ') . $maxNights . ' night' . ($maxNights === 1 ? '' : 's') . '.';
        } elseif ($pets > 0 && ! $type->dogsSomewhere()) {
            $problem = 'Sorry, ' . $type->name . ' isn’t dog-friendly.';
        } elseif ($pets > 0 && $type->max_dogs && $pets > $type->max_dogs) {
            $problem = $type->name . ' takes up to ' . $type->max_dogs . ' dog' . ($type->max_dogs === 1 ? '' : 's') . '.';
        } elseif ($guests > $type->sleeps) {
            $problem = $type->name . ' sleeps up to ' . $type->sleeps . '.';
        } elseif ($room <= 0 && $type->price_pence <= 0 && ! $rates->count()) {
            $problem = 'No price is set for these dates yet.';
        }
        return ['nights' => $nights, 'count' => $n, 'room' => $room, 'extras' => $lines, 'extras_total' => $extrasTotal, 'total' => $room + $extrasTotal, 'problem' => $problem, 'min_nights' => $minNights, 'offer' => $applied, 'gap' => $gap, 'break' => $this->breakName($type, $arrival, $n)];
    }

    /** How full the business is on a night, as a percentage of its places (bookings and blocks). Cached for the request. */
    private array $busyCache = [];

    public function busy(Restaurant $r, CarbonImmutable $day): int
    {
        $month = $day->format('Y-m');
        if (! isset($this->busyCache[$r->id][$month])) {
            $from = $day->startOfMonth(); $to = $from->addMonth()->addDays(14);
            $units = StayUnit::where('restaurant_id', $r->id)->where('active', true)->pluck('id');
            $taken = [];
            foreach (Stay::where('restaurant_id', $r->id)->whereIn('status', Stay::HOLDING)->whereNotNull('stay_unit_id')->where('arrival', '<', $to->format('Y-m-d'))->where('departure', '>', $from->format('Y-m-d'))->get(['stay_unit_id', 'arrival', 'departure']) as $s) {
                for ($d = max($s->arrival, $from); $d->lt(min($s->departure, $to)); $d = $d->addDay()) { $taken[$d->format('Y-m-d')][$s->stay_unit_id] = 1; }
            }
            foreach (StayBlock::whereIn('stay_unit_id', $units)->where('date_from', '<', $to->format('Y-m-d'))->where('date_to', '>', $from->format('Y-m-d'))->get() as $b) {
                for ($d = max(CarbonImmutable::parse($b->date_from), $from); $d->lt(min(CarbonImmutable::parse($b->date_to), $to)); $d = $d->addDay()) { $taken[$d->format('Y-m-d')][$b->stay_unit_id] = 1; }
            }
            $all = max(1, $units->count());
            $this->busyCache[$r->id][$month] = array_map(fn ($x) => (int) round(count($x) * 100 / $all), $taken);
        }
        return $this->busyCache[$r->id][$month][$day->format('Y-m-d')] ?? 0;
    }

    /** The arrival days that apply to a stay starting on this date: the season's, or the property's. */
    public function arrivalDays(StayType $type, CarbonImmutable $arrival, ?Collection $rates = null): ?array
    {
        $season = $this->seasonOn($type, $arrival, $rates);
        $days = $season && $season->arrival_days ? $season->arrival_days : $type->arrival_days;
        return $days ? array_map('intval', $days) : null;
    }

    private function seasonOn(StayType $type, CarbonImmutable $day, ?Collection $rates = null)
    {
        $ds = $day->format('Y-m-d');
        $rates ??= $type->rates()->where('date_from', '<=', $ds)->where('date_to', '>=', $ds)->orderByDesc('id')->get();
        return $rates->sortByDesc('id')->first(fn ($x) => $x->date_from->format('Y-m-d') <= $ds && $x->date_to->format('Y-m-d') >= $ds);
    }

    /**
     * The short-break rules: arrival and departure days (the season's or the property's), nights with no arrivals or
     * departures, and set breaks only. Returns what's wrong, or null.
     */
    private function stayRule(StayType $type, CarbonImmutable $arrival, CarbonImmutable $departure, int $n, Collection $rates, Collection $dayRates): ?string
    {
        $names = fn (array $days) => collect($days)->map(fn ($d) => StayType::DAYS[(int) $d] ?? '')->filter()->implode(' or ');
        if (($dayRates->get($arrival->format('Y-m-d'))?->no_arrival)) {
            return 'Stays can’t start on ' . $arrival->format('D j M') . '.';
        }
        if (($dayRates->get($departure->format('Y-m-d'))?->no_departure)) {
            return 'Stays can’t end on ' . $departure->format('D j M') . '.';
        }
        $arrive = $this->arrivalDays($type, $arrival, $rates);
        if ($arrive && ! in_array($arrival->dayOfWeekIso, $arrive, true)) {
            return 'Stays in ' . $type->name . ' start on a ' . $names($arrive) . ' at this time of year.';
        }
        $depart = $type->depart_days ? array_map('intval', $type->depart_days) : null;
        if ($depart && ! in_array($departure->dayOfWeekIso, $depart, true)) {
            return 'Stays in ' . $type->name . ' end on a ' . $names($depart) . '.';
        }
        $season = $this->seasonOn($type, $arrival, $rates);
        $only = $season && $season->breaks_only !== null ? $season->breaks_only : $type->breaks_only;
        if ($only && $type->breaks && ! $this->breakName($type, $arrival, $n)) {
            return 'Stays in ' . $type->name . ' are ' . $type->breaksText() . (collect($type->breaks)->contains(fn ($b) => (int) ($b['nights'] ?? 0) === 7) ? ', or whole weeks' : '') . '.';
        }
        return null;
    }

    /** The set break a stay matches ("Weekend"), or whole weeks from a week's start day; null if none. */
    public function breakName(StayType $type, CarbonImmutable $arrival, int $n): ?string
    {
        foreach ((array) $type->breaks as $b) {
            $start = (int) ($b['start'] ?? 0); $len = (int) ($b['nights'] ?? 0);
            if (! $start || ! $len || $arrival->dayOfWeekIso !== $start) continue;
            if ($n === $len) return ($b['name'] ?? '') !== '' ? $b['name'] : $len . ' nights';
            if ($len === 7 && $n > 7 && $n % 7 === 0) return ($n / 7) . ' weeks';
        }
        return null;
    }

    /** Does the stay exactly fill a gap: a free unit with a booking (or block) ending on arrival and one starting on departure? */
    public function fillsGap(StayType $type, CarbonImmutable $arrival, CarbonImmutable $departure): bool
    {
        $a = $arrival->format('Y-m-d'); $d = $departure->format('Y-m-d');
        foreach ($this->freeUnits($type, $arrival, $departure) as $u) {
            $live = fn ($q) => $q->whereIn('status', Stay::HOLDING)->where(fn ($q) => $q->where('status', '!=', 'awaiting_payment')->orWhere('hold_until', '>', now()));
            $before = Stay::where('stay_unit_id', $u->id)->where($live)->where('departure', $a)->exists() || StayBlock::where('stay_unit_id', $u->id)->where('date_to', $a)->exists();
            $after = Stay::where('stay_unit_id', $u->id)->where($live)->where('arrival', $d)->exists() || StayBlock::where('stay_unit_id', $u->id)->where('date_from', $d)->exists();
            if ($before && $after) return true;
        }
        return false;
    }

    /**
     * The stays that can start on this date: each possible departure with its nights, price and break name.
     * For a cottage's calendar: choose the arrival, then one of these.
     */
    public function options(StayType $type, CarbonImmutable $arrival, int $adults, int $children = 0, ?string $code = null): array
    {
        $out = []; $note = null;
        $most = min(max(1, (int) $type->max_nights), 28);
        for ($n = 1; $n <= $most; $n++) {
            $dep = $arrival->addDays($n);
            if ($this->freeUnits($type, $arrival, $dep)->filter(fn ($u) => $u->setRelation('type', $type)->fits($adults + $children))->isEmpty()) break;
            $q = $this->quote($type, $arrival, $dep, $adults, $children, [], false, 0, ['code' => $code]);
            if ($q['problem']) { $note ??= $q['problem']; continue; }
            $out[$dep->format('Y-m-d')] = ['nights' => $n, 'total' => $q['total'], 'break' => $q['break'], 'gap' => $q['gap']];
        }
        return ['options' => $out, 'note' => $out ? null : ($note ?? 'Nothing can start on this date.')];
    }

    /**
     * Packages and offers. Adds a package's extras and its saving, then the best special offer, or the promo code given.
     * Discounts are lines with a negative amount. $offer: code (string), package (StayPackage), auto (bool, default true).
     */
    private function offers(Restaurant $r, StayType $type, CarbonImmutable $arrival, CarbonImmutable $departure, int $n, int $guests, array $nights, int $room, int $bfast, array &$lines, array $offer): array
    {
        $out = ['promo' => null, 'package' => null, 'error' => null, 'saving' => 0, 'label' => null];
        $today = $r->wallNow()->startOfDay();
        $pkg = $offer['package'] ?? null;
        if ($pkg && ! $this->packageFits($pkg, $type, $arrival, $n)) {
            $out['error'] = 'The ' . $pkg->name . ' package isn’t available for these dates.';
            $pkg = null;
        }
        if ($pkg) {
            $sum = $room;
            if ($pkg->breakfast && $type->breakfast === 'extra' && ! $bfast && $type->breakfast_pence) {
                $p = $type->breakfast_pence * $guests * $n;
                $lines[] = ['id' => 'pkg_breakfast', 'name' => 'Breakfast (in the package)', 'qty' => 1, 'pence' => $p];
                $sum += $p;
            }
            $inc = StayExtra::where('restaurant_id', $r->id)->whereIn('id', array_keys((array) $pkg->includes))->get();
            foreach ($inc as $x) {
                $qty = max(1, (int) ($pkg->includes[$x->id] ?? 1));
                $p = $x->priceFor($n, $guests, $qty);
                $lines[] = ['id' => 'pkg_' . $x->id, 'name' => $x->name . ' (in the package)', 'qty' => $qty, 'pence' => $p];
                $sum += $p;
            }
            $save = (int) round($sum * $pkg->discount / 100);
            if ($save > 0) {
                $lines[] = ['id' => 'package', 'name' => $pkg->name . ': you save', 'qty' => 1, 'pence' => -$save];
            }
            $out['package'] = $pkg->id;
            $out['saving'] += $save;
        }
        $code = strtoupper(trim((string) ($offer['code'] ?? '')));
        $promo = null;
        if ($code !== '') {
            $promo = StayPromo::where('restaurant_id', $r->id)->where('active', true)->where('code', $code)->first();
            if (! $promo) {
                $out['error'] = 'Sorry, the code ' . $code . ' isn’t recognised.';
            } elseif (! $this->promoFits($promo, $type, $arrival, $n, $today)) {
                $out['error'] = 'The code ' . $code . ' can’t be used for this stay' . ($promo->min_nights > 1 ? ' (it’s for ' . $promo->min_nights . ' nights or more)' : '') . '.';
                $promo = null;
            }
        } elseif ($offer['auto'] ?? true) {
            $promo = StayPromo::where('restaurant_id', $r->id)->where('active', true)->whereNull('code')->get()
                ->filter(fn ($p) => $this->promoFits($p, $type, $arrival, $n, $today))
                ->sortByDesc(fn ($p) => $this->promoSaving($p, $room, $nights))->first();
        }
        if ($promo && ($off = $this->promoSaving($promo, $room, $nights)) > 0) {
            $lines[] = ['id' => 'promo', 'name' => ($promo->code ? 'Code ' . $promo->code : $promo->name) . ' (' . $promo->summary() . ')', 'qty' => 1, 'pence' => -$off];
            $out['promo'] = $promo->id;
            $out['saving'] += $off;
            $out['label'] = $promo->code ? null : $promo->name . ': ' . $promo->summary();
        }
        return $out;
    }

    private function promoFits(StayPromo $p, StayType $type, CarbonImmutable $arrival, int $n, CarbonImmutable $today): bool
    {
        return (! $p->type_ids || in_array($type->id, array_map('intval', $p->type_ids), true))
            && $n >= $p->min_nights
            && (! $p->stay_from || $arrival->gte($p->stay_from)) && (! $p->stay_to || $arrival->lte($p->stay_to))
            && (! $p->book_until || $today->lte($p->book_until))
            && (! $p->within_days || $arrival->lte($today->addDays((int) $p->within_days)))
            && ($p->max_uses === null || $p->uses < $p->max_uses);
    }

    /** What an offer takes off the room price (never more than the room). */
    private function promoSaving(StayPromo $p, int $room, array $nights): int
    {
        $off = match ($p->kind) {
            'percent' => (int) round($room * min(100, $p->value) / 100),
            'amount' => (int) round($p->value * 100),
            'free_night' => (function () use ($p, $nights) {
                $every = max(2, (int) $p->value);
                $free = intdiv(count($nights), $every);
                $prices = array_column($nights, 'pence');
                sort($prices);
                return (int) array_sum(array_slice($prices, 0, $free));
            })(),
            default => 0,
        };
        return max(0, min($room, $off));
    }

    public function packageFits(StayPackage $p, StayType $type, CarbonImmutable $arrival, int $n): bool
    {
        return $p->active && (! $p->type_ids || in_array($type->id, array_map('intval', $p->type_ids), true))
            && $n >= $p->min_nights && (! $p->stay_from || $arrival->gte($p->stay_from)) && (! $p->stay_to || $arrival->lte($p->stay_to));
    }

    /** Packages a guest can choose for this room and these dates, each priced. */
    public function packagesFor(StayType $type, CarbonImmutable $arrival, CarbonImmutable $departure, int $adults, int $children, ?string $code = null): \Illuminate\Support\Collection
    {
        $n = (int) $arrival->diffInDays($departure);
        return $type->restaurant->stayPackages()->where('active', true)->get()->filter(fn ($p) => $this->packageFits($p, $type, $arrival, $n))
            ->map(fn ($p) => ['package' => $p, 'quote' => $this->quote($type, $arrival, $departure, $adults, $children, [], false, 0, ['package' => $p, 'code' => $code])])->values();
    }

    /** Every type with free units for these dates, priced. */
    public function search(Restaurant $r, CarbonImmutable $arrival, CarbonImmutable $departure, int $adults, int $children = 0, ?string $code = null): Collection
    {
        return $r->stayTypes()->where('active', true)->get()->map(function (StayType $t) use ($arrival, $departure, $adults, $children, $code) {
            $free = $this->freeUnits($t, $arrival, $departure);
            $q = $this->quote($t, $arrival, $departure, $adults, $children, [], false, 0, ['code' => $code]);
            $before = $this->quote($t, $arrival, $departure, $adults, $children, [], false, 0, ['auto' => false])['total'];
            return ['type' => $t, 'free' => $free->count(), 'quote' => $q, 'before' => $before, 'packages' => $this->packagesFor($t, $arrival, $departure, $adults, $children, $code)];
        })->filter(fn ($x) => $x['free'] > 0 && ($x['type']->sleeps >= $adults + $children))->values();
    }

    /**
     * The guest calendar: for each night from $from to $to (exclusive), the lowest nightly price among room types
     * that take this party and still have a room free that night. Null when nothing is free.
     * Returns ['Y-m-d' => pence|null].
     */
    /**
     * The days a stay of so many nights could start in a place between two dates, with its price before any offer:
     * [date => pence]. From the free days and the arrival-day rules (the booking step still checks the stay itself).
     */
    public function freeStarts(StayType $type, CarbonImmutable $from, CarbonImmutable $to, int $nights, int $adults, int $children = 0): array
    {
        if ($nights < max(1, (int) $type->min_nights) || ($type->max_nights && $nights > (int) $type->max_nights) || (int) $type->sleeps < $adults + $children || ! $from->lt($to)) {
            return [];
        }
        $r = $type->restaurant;
        $cal = $this->calendar($r, $from, $to->addDays($nights), $adults, $children, $type);
        $arr = $this->arrivals($type, $from, $to);
        $out = [];
        for ($d = $from; $d->lt($to); $d = $d->addDay()) {
            $ds = $d->format('Y-m-d');
            if (($arr[$ds] ?? true) === false) {
                continue;
            }
            $sum = 0;
            for ($i = 0; $i < $nights; $i++) {
                $p = $cal[$d->addDays($i)->format('Y-m-d')] ?? null;
                if ($p === null) { $sum = null; break; }
                $sum += $p;
            }
            if ($sum !== null) {
                $out[$ds] = $sum;
            }
        }
        return $out;
    }

    /** A late deal that would apply to a stay starting on this day (an offer with no code, for arrivals within so many days). */
    public function lateDeal(StayType $type, CarbonImmutable $arrival, int $nights): ?StayPromo
    {
        $today = CarbonImmutable::createFromFormat('!Y-m-d', $type->restaurant->wallNow()->format('Y-m-d'), 'UTC');
        return StayPromo::where('restaurant_id', $type->restaurant_id)->where('active', true)->whereNull('code')->whereNotNull('within_days')->get()
            ->first(fn ($p) => $this->promoFits($p, $type, $arrival, $nights, $today));
    }

    public function calendar(Restaurant $r, CarbonImmutable $from, CarbonImmutable $to, int $adults, int $children = 0, ?StayType $only = null, ?string $kind = null): array
    {
        $guests = $adults + $children;
        $types = $r->stayTypes()->where('active', true)->when($only, fn ($q) => $q->whereKey($only->id))->when($kind && ! $only, fn ($q) => $q->where('kind', $kind))
            ->with(['units' => fn ($q) => $q->where('active', true)->where('housekeeping', '!=', 'out')])->get();
        $unitIds = $types->flatMap->units->pluck('id');
        $f = $from->format('Y-m-d');
        $t = $to->format('Y-m-d');
        $stays = Stay::whereIn('stay_unit_id', $unitIds)->whereIn('status', Stay::HOLDING)->where('arrival', '<', $t)->where('departure', '>', $f)
            ->where(fn ($q) => $q->where('status', '!=', 'awaiting_payment')->orWhere('hold_until', '>', now()))
            ->get(['stay_unit_id', 'arrival', 'departure'])->groupBy('stay_unit_id');
        $blocks = StayBlock::whereIn('stay_unit_id', $unitIds)->where('date_from', '<', $t)->where('date_to', '>', $f)->get()->groupBy('stay_unit_id');
        $out = [];
        for ($d = $from; $d->lt($to); $d = $d->addDay()) {
            $out[$d->format('Y-m-d')] = null;
        }
        foreach ($types as $type) {
            $units = $type->units->each(fn ($u) => $u->setRelation('type', $type))->filter(fn ($u) => $u->fits($guests));
            if ($units->isEmpty()) {
                continue;
            }
            $closedDays = $type->dayRates()->where('closed', true)->whereBetween('date', [$f, $t])->pluck('date')->map(fn ($x) => $x->format('Y-m-d'))->all();
            $extra = max(0, $guests - $type->included) * $type->extra_guest_pence;
            $nights = $this->quote($type, $from, $to, $adults, $children, [], false, 0, ['auto' => false])['nights'];
            foreach ($nights as $n) {
                $ds = $n['date'];
                $free = $units->contains(fn ($u) => ! $stays->get($u->id, collect())->contains(fn ($s) => $s->arrival->format('Y-m-d') <= $ds && $s->departure->format('Y-m-d') > $ds)
                    && ! $blocks->get($u->id, collect())->contains(fn ($b) => $b->date_from->format('Y-m-d') <= $ds && $b->date_to->format('Y-m-d') > $ds));
                if ($free && ! in_array($ds, $closedDays, true)) {
                    $price = (int) $n['pence'] + $extra;
                    $out[$ds] = $out[$ds] === null ? $price : min($out[$ds], $price);
                }
            }
        }
        return $out;
    }

    /**
     * Which days a stay in this type can start on, from the arrival-day rules and the rates calendar:
     * [date => false] for the days it can't (a gap-filling stay may still start there when gap fill is on).
     */
    public function arrivals(StayType $type, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $f = $from->format('Y-m-d'); $t = $to->format('Y-m-d');
        $rates = $type->rates()->where('date_from', '<=', $t)->where('date_to', '>=', $f)->orderByDesc('id')->get();
        $own = $type->dayRates()->whereBetween('date', [$f, $t])->get()->keyBy(fn ($x) => $x->date->format('Y-m-d'));
        // Days a booking or block ends on: a gap can start there.
        $gapStarts = [];
        if ($type->gap_fill) {
            $ids = $type->units()->pluck('id');
            $gapStarts = Stay::whereIn('stay_unit_id', $ids)->whereIn('status', Stay::HOLDING)->whereBetween('departure', [$f, $t])->pluck('departure')->map(fn ($x) => $x->format('Y-m-d'))
                ->merge(StayBlock::whereIn('stay_unit_id', $ids)->whereBetween('date_to', [$f, $t])->pluck('date_to')->map(fn ($x) => \Carbon\Carbon::parse($x)->format('Y-m-d')))->unique()->all();
        }
        $out = [];
        for ($d = $from; $d->lt($to); $d = $d->addDay()) {
            $ds = $d->format('Y-m-d');
            $days = $this->arrivalDays($type, $d, $rates);
            $ok = (! $days || in_array($d->dayOfWeekIso, $days, true)) && ! ($own->get($ds)?->no_arrival) && ! ($own->get($ds)?->closed);
            if (! $ok && ! in_array($ds, $gapStarts, true)) {
                $out[$ds] = false;
            }
        }
        return $out;
    }

    /** What to take now, by the restaurant's payment setting. */
    public function deposit(Restaurant $r, array $quote, ?string $mode = null): int
    {
        return match ($mode ?? $r->setting('stays_pay')) {
            'full' => $quote['total'],
            'deposit' => $r->setting('stays_deposit') === 'percent'
                ? (int) round($quote['total'] * max(1, min(100, (int) $r->setting('stays_deposit_percent'))) / 100)
                : min($quote['total'], (int) ($quote['nights'][0]['pence'] ?? 0)),
            default => 0,
        };
    }

    /**
     * Books a stay. $d: name, email, phone, adults, children, requests, eta. Throws a ValidationException if it's
     * no longer free. Staff can choose the unit and a price; guests get the first free unit.
     */
    public function book(StayType $type, CarbonImmutable $arrival, CarbonImmutable $departure, array $d, array $quote, string $source, ?StayUnit $unit = null, ?string $payMode = null): Stay
    {
        $r = $type->restaurant;
        return DB::transaction(function () use ($r, $type, $arrival, $departure, $d, $quote, $source, $unit, $payMode) {
            DB::select('SELECT GET_LOCK(?, 10)', ['stays-' . $r->id]);
            try {
                if ($unit) {
                    if (! $this->unitFree($unit, $arrival, $departure)) {
                        throw ValidationException::withMessages(['unit' => $unit->name . ' isn’t free for those dates.']);
                    }
                } else {
                    // The first free room that takes this party: enough beds, dogs welcome if they're bringing one, a cot if asked.
                    $guests = (int) ($d['adults'] ?? 2) + (int) ($d['children'] ?? 0);
                    $unit = $this->freeUnits($type, $arrival, $departure)->first(fn ($u) => $u->fits($guests, (int) ($d['pets'] ?? 0), ! empty($d['cot'])));
                    if (! $unit && $this->freeUnits($type, $arrival, $departure)->isNotEmpty()) {
                        throw ValidationException::withMessages(['dates' => 'Sorry, none of the free ' . mb_strtolower($type->name) . 's for those dates ' . (! empty($d['cot']) ? 'can take a cot' : ((int) ($d['pets'] ?? 0) ? 'takes dogs' : 'sleeps ' . $guests)) . '. Please choose another room or dates.']);
                    }
                    if (! $unit) {
                        throw ValidationException::withMessages(['dates' => 'Sorry, ' . $type->name . ' has just been booked for those dates. Please choose again.']);
                    }
                }
                $guest = ! empty($d['name']) ? Guest::match($r, $d['name'], $d['email'] ?? null, $d['phone'] ?? null) : null;
                $mode = $payMode ?? ($source === 'online' ? $r->setting('stays_pay') : 'arrival');
                // Holiday lets: the balance is due some weeks before arrival; booked later than that, it's paid in full now.
                $lets = $this->isLet($type);
                $dueOn = null;
                if ($lets && ($days = (int) $r->setting('lets_balance_days')) > 0) {
                    $dueOn = $arrival->subDays($days);
                    $today = CarbonImmutable::createFromFormat('!Y-m-d', $r->wallNow()->format('Y-m-d'), 'UTC');
                    if ($dueOn->lte($today)) {
                        $dueOn = $today;
                        if ($mode === 'deposit' && $source === 'online') {
                            $mode = 'full';
                        }
                    }
                }
                $deposit = in_array($mode, ['deposit', 'full'], true) ? $this->deposit($r, $quote, $mode) : 0;
                $s = new Stay([
                    'stay_type_id' => $type->id, 'stay_unit_id' => $unit->id, 'guest_id' => $guest?->id,
                    'status' => ($deposit > 0 || $mode === 'guarantee') && $source === 'online' ? 'awaiting_payment' : 'confirmed',
                    'source' => $source, 'name' => $d['name'], 'email' => $d['email'] ?? null, 'phone' => $d['phone'] ?? null,
                    'adults' => (int) ($d['adults'] ?? 2), 'children' => (int) ($d['children'] ?? 0),
                    'arrival' => $arrival->format('Y-m-d'), 'departure' => $departure->format('Y-m-d'), 'eta' => $d['eta'] ?? null,
                    'room_pence' => $quote['room'], 'extras_pence' => $quote['extras_total'], 'total_pence' => $quote['total'], 'commission_pence' => $type->stay_owner_id || $type->commission_pct !== null ? (int) round($quote['room'] * $type->commission() / 100) : null,
                    'deposit_pence' => $deposit, 'pay_mode' => $mode, 'extras' => $quote['extras'], 'nights' => $quote['nights'],
                    'requests' => $d['requests'] ?? null, 'notes' => $d['notes'] ?? null,
                    'pets' => (int) ($d['pets'] ?? 0), 'pet_names' => $d['pet_names'] ?? null,
                    'special' => array_values(array_filter((array) ($d['special'] ?? []))) ?: null, 'dietary' => $d['dietary'] ?? null,
                    'hold_until' => $source === 'online' && ($deposit > 0 || $mode === 'guarantee') ? now()->addMinutes(30) : null,
                ]);
                $s->restaurant_id = $r->id;
                if ($lets) {
                    $s->balance_due_on = $dueOn?->format('Y-m-d');
                    $s->damage_pence = (int) ($type->damage_pence ?? 0);
                    $s->damage_status = $s->damage_pence > 0 ? 'due' : null;
                }
                $s->promo_id = $quote['offer']['promo'] ?? null;
                $s->package_id = $quote['offer']['package'] ?? null;
                $s->save();
                if ($s->promo_id) {
                    StayPromo::whereKey($s->promo_id)->increment('uses');
                }
                return $s;
            } finally {
                DB::select('SELECT RELEASE_LOCK(?)', ['stays-' . $r->id]);
            }
        });
    }

    /** A holiday let (the Holiday lets module's property), not a hotel room. */
    public function isLet(StayType $type): bool
    {
        return ! in_array($type->kind, ['room', 'dorm'], true) && $type->restaurant->allows('lets');
    }

    /** Arrivals, departures and who's in, for one day. */
    public function day(Restaurant $r, CarbonImmutable $day): array
    {
        $d = $day->format('Y-m-d');
        $base = Stay::where('restaurant_id', $r->id)->with('unit', 'type');
        return [
            'arrivals' => (clone $base)->where('arrival', $d)->whereIn('status', ['confirmed', 'checked_in', 'awaiting_payment'])->orderBy('eta')->get(),
            'departures' => (clone $base)->where('departure', $d)->whereIn('status', ['checked_in', 'confirmed', 'checked_out'])->get(),
            'inhouse' => (clone $base)->where('arrival', '<=', $d)->where('departure', '>', $d)->whereIn('status', ['checked_in', 'confirmed'])->get(),
        ];
    }

    /** Occupancy, average nightly rate and revenue per available unit-night, for nights from $from to $to. */
    public function stats(Restaurant $r, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $units = $r->stayUnits()->where('active', true)->count();
        $nightsAvailable = $units * ((int) $from->diffInDays($to) + 1);
        $stays = Stay::where('restaurant_id', $r->id)->whereIn('status', ['confirmed', 'checked_in', 'checked_out'])
            ->where('arrival', '<=', $to->format('Y-m-d'))->where('departure', '>', $from->format('Y-m-d'))->with('type')->get();
        $sold = 0;
        $revenue = 0;
        $byType = [];
        foreach ($stays as $s) {
            foreach ((array) $s->nights as $n) {
                if ($n['date'] >= $from->format('Y-m-d') && $n['date'] <= $to->format('Y-m-d')) {
                    $sold++;
                    $revenue += (int) $n['pence'];
                    $k = $s->type?->name ?? '—';
                    $byType[$k] = ['nights' => ($byType[$k]['nights'] ?? 0) + 1, 'revenue' => ($byType[$k]['revenue'] ?? 0) + (int) $n['pence']];
                }
            }
        }
        return [
            'units' => $units, 'available' => $nightsAvailable, 'sold' => $sold, 'revenue' => $revenue,
            'occupancy' => $nightsAvailable ? round($sold / $nightsAvailable * 100, 1) : 0,
            'adr' => $sold ? (int) round($revenue / $sold) : 0,
            'revpar' => $nightsAvailable ? (int) round($revenue / $nightsAvailable) : 0,
            'stays' => $stays->count(), 'byType' => $byType,
        ];
    }
}
