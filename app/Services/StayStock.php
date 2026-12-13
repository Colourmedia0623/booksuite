<?php

namespace App\Services;

use App\Models\Restaurant;
use App\Models\Stay;
use App\Models\StayExtra;

/**
 * Room extras that come out of stock (champagne, chocolates). Booked extras are held for their stay and taken off
 * stock when the guest checks in, so the till and room bookings never sell the same bottle twice.
 */
class StayStock
{
    public function __construct(private Inventory $inventory) {}

    /** Stock held for stays not yet checked in, by extra id, in stock units. */
    public function reserved(Restaurant $r): array
    {
        $extras = StayExtra::where('restaurant_id', $r->id)->whereNotNull('stock_item_id')->with('stockItem')->get()->keyBy('id');
        if ($extras->isEmpty()) {
            return [];
        }
        $out = [];
        Stay::where('restaurant_id', $r->id)->whereIn('status', ['confirmed', 'awaiting_payment'])->whereNull('stock_taken_at')
            ->where('departure', '>=', $r->wallNow()->format('Y-m-d'))->get(['id', 'extras', 'adults', 'children', 'arrival', 'departure'])
            ->each(function (Stay $s) use ($extras, &$out) {
                foreach ($this->uses($s, $extras) as $id => [$x, $units]) {
                    $out[$id] = ($out[$id] ?? 0) + $units * $x->stockPer();
                }
            });
        return $out;
    }

    /** Can this extra still be booked? Untracked stock is always available. */
    public function available(StayExtra $x, array $reserved, int $units = 1): bool
    {
        $s = $x->stockItem;
        if (! $s || $s->track === false || ! $s->active) {
            return (bool) ($s?->active ?? true);
        }
        return $s->on_hand - ($reserved[$x->id] ?? 0) >= $units * $x->stockPer() - 0.0005;
    }

    /** Takes a stay's stocked extras off stock (at check-in). */
    public function take(Stay $s, ?string $by = null): void
    {
        if ($s->stock_taken_at) {
            return;
        }
        $extras = StayExtra::where('restaurant_id', $s->restaurant_id)->whereNotNull('stock_item_id')->with('stockItem')->get()->keyBy('id');
        foreach ($this->uses($s, $extras) as [$x, $units]) {
            if ($x->stockItem) {
                $this->inventory->move($x->stockItem, -$units * $x->stockPer(), 'sale', 'Stay ' . $s->ref, $x->name . ' for ' . $s->name, $by);
            }
        }
        $s->forceFill(['stock_taken_at' => now()])->save();
    }

    /** Puts them back (check-in undone). */
    public function giveBack(Stay $s, ?string $by = null): void
    {
        if (! $s->stock_taken_at) {
            return;
        }
        $extras = StayExtra::where('restaurant_id', $s->restaurant_id)->whereNotNull('stock_item_id')->with('stockItem')->get()->keyBy('id');
        foreach ($this->uses($s, $extras) as [$x, $units]) {
            if ($x->stockItem) {
                $this->inventory->move($x->stockItem, $units * $x->stockPer(), 'return', 'Stay ' . $s->ref, 'Check-in undone', $by);
            }
        }
        $s->forceFill(['stock_taken_at' => null])->save();
    }

    /** [extra id => [extra, units]] for the stocked extras on a stay, including those in a package. */
    private function uses(Stay $s, $extras): array
    {
        $out = [];
        $n = max(1, (int) $s->arrival->diffInDays($s->departure));
        foreach ((array) $s->extras as $l) {
            $id = is_int($l['id'] ?? null) ? $l['id'] : (preg_match('/^pkg_(\d+)$/', (string) ($l['id'] ?? ''), $m) ? (int) $m[1] : null);
            if ($id && ($x = $extras->get($id))) {
                $units = $x->units(isset($l['days']) ? count($l['days']) : $n, $s->adults + $s->children, (int) ($l['qty'] ?? 1));
                $out[$id] = [$x, ($out[$id][1] ?? 0) + $units];
            }
        }
        return $out;
    }
}
