<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Restaurant;
use App\Models\Table;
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
        $key = $party <= 2 ? 'dur_small' : ($party <= 4 ? 'dur_mid' : 'dur_large');
        return max(30, min(360, (int) $this->r->setting($key)));
    }

    public function depositFor(int $party): int
    {
        $r = $this->r;
        if (! $r->setting('deposit_on') || ! $r->connect_ready || $party < (int) $r->setting('deposit_from')) {
            return 0;
        }
        return (int) $r->setting('deposit_pp') * $party;
    }

    /** Bookings that hold a table between two times. */
    public function holding(CarbonImmutable $from, CarbonImmutable $to, ?int $except = null): Collection
    {
        $now = $this->r->wallNow();
        return Booking::where('restaurant_id', $this->r->id)
            ->where('starts_at', '<', $to)->where('ends_at', '>', $from)
            ->whereIn('status', Booking::HOLDING)
            ->when($except, fn ($q) => $q->where('id', '!=', $except))
            ->get()
            ->filter(fn (Booking $b) => $b->status !== 'awaiting_payment' || ($b->hold_until && $b->hold_until->gt($now)))
            ->values();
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
            ->first(fn (Table $t) => ! $existing->contains(fn (Booking $b) => $b->table_id === $t->id && $b->starts_at->lt($end) && $b->ends_at->gt($start)));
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
            return ['slots' => [], 'message' => 'Choose a date.'];
        }
        $now = $r->wallNow();
        if ($day->lt($now->startOfDay()) || $day->gt($now->startOfDay()->addDays((int) $r->setting('days_ahead')))) {
            return ['slots' => [], 'message' => 'Online booking is open up to ' . (int) $r->setting('days_ahead') . ' days ahead.'];
        }
        if ($party < 1 || $party > (int) $r->setting('max_party')) {
            return ['slots' => [], 'message' => 'For groups of more than ' . (int) $r->setting('max_party') . ', please call us to book.'];
        }
        $closures = $r->closures()->whereDate('date', $date)->get();
        foreach ($closures as $c) {
            if (! $c->from_time && ! $c->until_time) {
                return ['slots' => [], 'message' => 'Closed for bookings on this day' . ($c->note ? ': ' . $c->note : '.')];
            }
        }
        $periods = $r->periods()->where('weekday', $day->isoWeekday())->get();
        if ($periods->isEmpty()) {
            return ['slots' => [], 'message' => 'We don’t take bookings on ' . $day->format('l') . 's.'];
        }
        $dur = $this->duration($party);
        $earliest = $now->addMinutes((int) $r->setting('lead'));
        $existing = $this->holding($day, $day->addDay()->addHours(8));
        $tables = $r->tables()->get();
        $step = in_array((int) $r->setting('interval'), [15, 30], true) ? (int) $r->setting('interval') : 15;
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
                    $ok = (bool) $this->pickTable($tables, $existing, $t, $t->addMinutes($dur), $party);
                }
                $out['slots'][] = ['time' => $hm, 'ok' => $ok];
            }
        }
        usort($out['slots'], fn ($a, $b) => strcmp($a['time'], $b['time']));
        if (! collect($out['slots'])->contains('ok', true)) {
            $out['message'] = 'No tables left for ' . $party . ($party === 1 ? ' person' : ' people') . ' on this day. Try another date or time.';
        }
        return $out;
    }
}
