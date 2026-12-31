<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Restaurant;
use App\Models\Table;
use App\Models\TableCombo;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Which times a party can book, and which table they get. All times are the restaurant's local
 * wall-clock times (see Restaurant::wallNow()).
 */
class Availability
{
    public function __construct(private Restaurant $r) {}

    public function duration(int $party): int
    {
        return $this->r->durationFor($party);
    }

    public function depositFor(int $party): int
    {
        $r = $this->r;
        if (! $r->setting('deposit_on') || ! $r->connect_ready || ! $r->allows('deposits') || $party < (int) $r->setting('deposit_from')) {
            return 0;
        }
        return (int) $r->setting('deposit_pp') * $party;
    }

    /** Bookings that hold a table between two times. */
    public function holding(CarbonImmutable $from, CarbonImmutable $to, ?int $except = null): Collection
    {
        $now = $this->r->wallNow();
        $blocks = \App\Models\TableBlock::where('restaurant_id', $this->r->id)
            ->where('starts_at', '<', $to)->where('ends_at', '>', $from)->get()
            ->map(fn ($t) => $t->asBooking());
        return Booking::where('restaurant_id', $this->r->id)
            ->where('starts_at', '<', $to)->where('ends_at', '>', $from)
            ->whereIn('status', Booking::HOLDING)
            ->when($except, fn ($q) => $q->where('id', '!=', $except))
            ->get()
            ->filter(fn (Booking $b) => $b->status !== 'awaiting_payment' || ($b->hold_until && $b->hold_until->gt($now)))
            ->concat($blocks)
            ->values();
    }

    /** True when none of the tables is held by a booking overlapping [start, end). */
    public function free(Collection $existing, array $ids, CarbonImmutable $start, CarbonImmutable $end): bool
    {
        return ! $existing->contains(fn (Booking $b) => $b->starts_at->lt($end) && $b->ends_at->gt($start) && array_intersect($ids, $b->tableIds()));
    }

    /**
     * Smallest free table seating the party for [start, end).
     *
     * @param bool $onlineOnly Only tables open to online booking.
     */
    public function pickTable(Collection $tables, Collection $existing, CarbonImmutable $start, CarbonImmutable $end, int $party, bool $onlineOnly = true): ?Table
    {
        return $tables
            ->filter(fn (Table $t) => $t->min_covers <= $party && $t->max_covers >= $party && (! $onlineOnly || $t->online))
            ->sortBy([['max_covers', 'asc'], ['min_covers', 'asc'], ['sort', 'asc']])
            ->first(fn (Table $t) => $this->free($existing, [$t->id], $start, $end));
    }

    /**
     * Best seat for the party: a single table if one fits, otherwise the smallest free set of joined tables.
     *
     * @return array{0: Table, 1: int[]}|null The first table, and the ids of the tables joined to it.
     */
    public function pickSeat(Collection $tables, Collection $combos, Collection $existing, CarbonImmutable $start, CarbonImmutable $end, int $party, bool $onlineOnly = true): ?array
    {
        if ($t = $this->pickTable($tables, $existing, $start, $end, $party, $onlineOnly)) {
            return [$t, []];
        }
        $byId = $tables->keyBy('id');
        $combo = $combos
            ->filter(fn (TableCombo $c) => $c->min_covers <= $party && $c->max_covers >= $party && (! $onlineOnly || $c->online))
            ->filter(fn (TableCombo $c) => count($c->ids()) >= 2 && collect($c->ids())->every(fn ($id) => $byId->has($id)))
            ->sortBy(fn (TableCombo $c) => $c->max_covers * 100 + count($c->ids()))
            ->first(fn (TableCombo $c) => $this->free($existing, $c->ids(), $start, $end));
        if (! $combo) {
            return null;
        }
        $ids = $combo->ids();
        return [$byId[$ids[0]], array_slice($ids, 1)];
    }

    /**
     * The seat staff picked: "12" is table 12, "c5" is joined-tables set 5.
     *
     * @return array{0: Table, 1: int[]}|null
     */
    public function seatFor(string $key, Collection $tables, Collection $combos): ?array
    {
        if (preg_match('/^c(\d+)$/', $key, $m)) {
            $combo = $combos->firstWhere('id', (int) $m[1]);
            $byId = $tables->keyBy('id');
            if (! $combo || ! collect($combo->ids())->every(fn ($id) => $byId->has($id))) {
                return null;
            }
            $ids = $combo->ids();
            return [$byId[$ids[0]], array_slice($ids, 1)];
        }
        $t = ctype_digit($key) ? $tables->firstWhere('id', (int) $key) : null;
        return $t ? [$t, []] : null;
    }

    /**
     * Times on a date for a party.
     *
     * @return array{slots: array<int, array{time: string, ok: bool}>, message: string}
     */
    public function slots(string $date, int $party): array
    {
        $r = $this->r;
        $out = ['slots' => [], 'message' => ''];
        try {
            $day = CarbonImmutable::createFromFormat('!Y-m-d', $date, 'UTC');
        } catch (\Throwable) {
            $day = null;
        }
        if (! $day || $day->format('Y-m-d') !== $date) {
            return ['slots' => [], 'message' => __('Choose a date.')];
        }
        $now = $r->wallNow();
        if ($day->lt($now->startOfDay()) || $day->gt($now->startOfDay()->addDays((int) $r->setting('days_ahead')))) {
            return ['slots' => [], 'message' => __('Online booking is open up to :n days ahead.', ['n' => (int) $r->setting('days_ahead')])];
        }
        if ($party < 1 || $party > (int) $r->setting('max_party')) {
            return ['slots' => [], 'message' => __('For groups of more than :n, please call us to book.', ['n' => (int) $r->setting('max_party')])];
        }
        $closures = $r->closures()->whereDate('date', $date)->get();
        foreach ($closures as $c) {
            if (! $c->from_time && ! $c->until_time) {
                return ['slots' => [], 'message' => $c->note ? __('Closed for bookings on this day: :note', ['note' => $c->note]) : __('Closed for bookings on this day.')];
            }
        }
        $periods = $r->periods()->where('weekday', $day->isoWeekday())->get();
        if ($periods->isEmpty()) {
            return ['slots' => [], 'message' => __('We don’t take bookings on this day of the week.')];
        }
        $dur = $this->duration($party);
        $earliest = $now->addMinutes((int) $r->setting('lead'));
        $existing = $this->holding($day, $day->addDay()->addHours(8));
        $tables = $r->tables()->get();
        $combos = $r->combos()->get();
        $step = (int) $r->setting('interval');
        $step = $step >= 5 && $step <= 120 ? $step : 15;
        $pacing = (int) $r->setting('pacing');
        $seen = [];
        foreach ($periods as $p) {
            $t = CarbonImmutable::parse($date . ' ' . substr($p->first_booking, 0, 5), 'UTC');
            $last = CarbonImmutable::parse($date . ' ' . substr($p->last_booking, 0, 5), 'UTC');
            for (; $t->lte($last); $t = $t->addMinutes($step)) {
                $hm = $t->format('H:i');
                if (isset($seen[$hm])) {
                    continue;
                }
                $seen[$hm] = true;
                $ok = $t->gte($earliest);
                foreach ($closures as $c) {
                    $from = $c->from_time ? substr($c->from_time, 0, 5) : '00:00';
                    $until = $c->until_time ? substr($c->until_time, 0, 5) : '24:00';
                    if ($hm >= $from && $hm < $until) {
                        $ok = false;
                    }
                }
                if ($ok && $pacing > 0) {
                    $arriving = $existing->filter(fn ($b) => $b->starts_at->format('H:i') === $hm && $b->starts_at->isSameDay($t))->sum('party');
                    $ok = $arriving + $party <= $pacing;
                }
                if ($ok) {
                    $ok = (bool) $this->pickSeat($tables, $combos, $existing, $t, $t->addMinutes($dur), $party);
                }
                $out['slots'][] = ['time' => $hm, 'ok' => $ok, 'sitting' => self::sitting((string) $p->name, $hm)];
            }
        }
        usort($out['slots'], fn ($a, $b) => strcmp($a['time'], $b['time']));
        if (! collect($out['slots'])->contains('ok', true)) {
            $out['message'] = 'No tables left for ' . $party . ($party === 1 ? ' person' : ' people') . ' on this day. Try another date or time.';
        }
        return $out;
    }

    /** The sitting a time belongs to, for the tabs over the times: the opening period's own name, or breakfast, lunch or dinner by the clock. */
    public static function sitting(string $name, string $hm): string
    {
        $name = trim($name);
        if ($name !== '') {
            return mb_substr($name, 0, 30);
        }
        return $hm < '11:30' ? __('Breakfast') : ($hm < '17:00' ? __('Lunch') : __('Dinner'));
    }
}
