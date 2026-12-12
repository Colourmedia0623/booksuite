<?php

namespace App\Services;

use App\Models\Check;
use App\Models\CheckPayment;
use App\Models\Order;
use App\Models\PosStaff;
use App\Models\Restaurant;
use App\Models\Shift;
use App\Models\Tip;
use Carbon\CarbonImmutable;

/**
 * Works out a share-out of tips and service charge for a date range.
 * Each day's pot (team tips by card, tips taken at the till, tips on orders and service charge on paid bills)
 * is shared among the people on the rota that day, by hours worked or equally.
 * Tips a guest gave to a named person go to that person in full.
 * Dates are the restaurant's own days (wall clock).
 */
class TipShares
{
    /** @return array{days: array, people: array, totals: array, missing: array} */
    public function calculate(Restaurant $r, string $from, string $to, string $method): array
    {
        $from = CarbonImmutable::parse($from)->startOfDay();
        $to = CarbonImmutable::parse($to)->startOfDay();
        $days = [];
        for ($d = $from; $d <= $to; $d = $d->addDay()) {
            $days[$d->format('Y-m-d')] = ['pot' => 0, 'tips' => 0, 'till' => 0, 'orders' => 0, 'service' => 0, 'named' => [], 'staff' => []];
        }
        // Server times are UTC; the restaurant's day runs on its own clock. Its "wall" times are stored as UTC, so compare like with like.
        $start = $from->format('Y-m-d 00:00:00');
        $end = $to->addDay()->format('Y-m-d 00:00:00');
        $local = fn ($ts) => $r->wallTime($ts)->format('Y-m-d');

        foreach (Tip::where('restaurant_id', $r->id)->where('status', 'paid')->whereBetween('paid_at', [$this->utc($r, $start), $this->utc($r, $end)])->get() as $t) {
            $day = $local($t->paid_at);
            if (! isset($days[$day])) { continue; }
            if ($t->staff_id) {
                $days[$day]['named'][$t->staff_id] = ($days[$day]['named'][$t->staff_id] ?? 0) + $t->amount_pence;
            } else {
                $days[$day]['tips'] += $t->amount_pence;
            }
        }
        foreach (CheckPayment::whereHas('check', fn ($q) => $q->where('restaurant_id', $r->id))->where('status', 'done')->where('tip_pence', '>', 0)
            ->whereBetween('created_at', [$this->utc($r, $start), $this->utc($r, $end)])->get() as $p) {
            $day = $local($p->created_at);
            if (isset($days[$day])) { $days[$day]['till'] += $p->tip_pence; }
        }
        foreach (Order::where('restaurant_id', $r->id)->where('tip_pence', '>', 0)->where('paid', 'paid')->whereBetween('placed_at', [$this->utc($r, $start), $this->utc($r, $end)])->get() as $o) {
            $day = $local($o->placed_at);
            if (isset($days[$day])) { $days[$day]['orders'] += $o->tip_pence; }
        }
        foreach (Check::with(['items', 'restaurant'])->where('restaurant_id', $r->id)->where('status', 'paid')->where('service_percent', '>', 0)
            ->whereBetween('closed_at', [$this->utc($r, $start), $this->utc($r, $end)])->get() as $c) {
            $day = $local($c->closed_at);
            if (isset($days[$day])) { $days[$day]['service'] += $c->service(); }
        }

        $staff = PosStaff::where('restaurant_id', $r->id)->get()->keyBy('id');
        $shifts = Shift::where('restaurant_id', $r->id)->whereBetween('date', [$from->format('Y-m-d'), $to->format('Y-m-d')])->get();
        foreach ($shifts as $s) {
            $p = $staff[$s->staff_id] ?? null;
            if (! $p || ! $p->in_tips) { continue; }
            $day = $s->date->format('Y-m-d');
            $days[$day]['staff'][$s->staff_id] = ($days[$day]['staff'][$s->staff_id] ?? 0) + $s->hours();
        }

        $people = [];
        $missing = [];
        $add = function (int $id, string $key, int $pence, float $hours = 0) use (&$people, $staff) {
            $people[$id] ??= ['staff_id' => $id, 'name' => $staff[$id]->name ?? 'Former staff', 'hours' => 0, 'days' => 0, 'named' => 0, 'share' => 0, 'total' => 0];
            $people[$id][$key] += $pence;
            $people[$id]['total'] += $pence;
            if ($hours) { $people[$id]['hours'] += $hours; $people[$id]['days']++; }
        };
        foreach ($days as $day => &$d) {
            $d['pot'] = $d['tips'] + $d['till'] + $d['orders'] + $d['service'];
            foreach ($d['named'] as $id => $pence) { $add((int) $id, 'named', $pence); }
            $on = $d['staff'];
            if ($d['pot'] > 0 && ! $on) { $missing[] = $day; continue; }
            if (! $on) { continue; }
            $weights = $method === 'hours' ? $on : array_map(fn () => 1, $on);
            $sumW = array_sum($weights) ?: 1;
            // Share in whole pence; the pennies left over go to the people with the largest remainders.
            $raw = []; $given = 0;
            foreach ($weights as $id => $w) { $raw[$id] = $d['pot'] * $w / $sumW; $given += (int) floor($raw[$id]); }
            $left = $d['pot'] - $given;
            uasort($raw, fn ($a, $b) => ($b - floor($b)) <=> ($a - floor($a)));
            $d['shares'] = [];
            foreach ($raw as $id => $v) {
                $pence = (int) floor($v) + ($left-- > 0 ? 1 : 0);
                $d['shares'][$id] = $pence;
                $add((int) $id, 'share', $pence, (float) $on[$id]);
            }
        }
        unset($d);
        usort($people, fn ($a, $b) => strcmp($a['name'], $b['name']));
        $totals = ['tips' => array_sum(array_column($days, 'tips')) + array_sum(array_column($days, 'till')) + array_sum(array_column($days, 'orders')),
            'service' => array_sum(array_column($days, 'service')), 'named' => array_sum(array_column($people, 'named'))];
        $totals['all'] = $totals['tips'] + $totals['service'] + $totals['named'];
        return ['days' => $days, 'people' => array_values($people), 'totals' => $totals, 'missing' => $missing];
    }

    /** A wall-clock time at the restaurant, as the server's UTC timestamp. */
    private function utc(Restaurant $r, string $wall): string
    {
        return CarbonImmutable::parse($wall, $r->timezone ?: 'Europe/London')->utc()->format('Y-m-d H:i:s');
    }
}
