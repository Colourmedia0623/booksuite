<?php

namespace App\Services;

use App\Models\Check;
use App\Models\CheckItem;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\PurchaseOrder;
use App\Models\RecipeLine;
use App\Models\Restaurant;
use App\Models\StockCount;
use App\Models\StockItem;
use App\Models\StockMove;
use Illuminate\Support\Facades\DB;

/** Stock in and out. Every change is a StockMove, so the history always explains the number on hand. */
class Inventory
{
    public function move(StockItem $item, float $change, string $reason, ?string $ref = null, ?string $note = null, ?string $by = null, ?int $costPence = null): ?StockMove
    {
        // Items not tracked ("unlimited") are always available: nothing to count up or down.
        if (abs($change) < 0.0005 || $item->track === false) {
            return null;
        }
        return DB::transaction(function () use ($item, $change, $reason, $ref, $note, $by, $costPence) {
            DB::table('stock_items')->where('id', $item->id)->update(['on_hand' => DB::raw('on_hand + ' . number_format($change, 3, '.', '')), 'updated_at' => now()]);
            $after = (float) DB::table('stock_items')->where('id', $item->id)->value('on_hand');
            $item->setRawAttributes(array_merge($item->getAttributes(), ['on_hand' => $after]), true);
            return StockMove::create([
                'restaurant_id' => $item->restaurant_id, 'stock_item_id' => $item->id, 'change' => round($change, 3), 'after' => $after,
                'reason' => $reason, 'ref' => $ref ? mb_substr($ref, 0, 40) : null, 'note' => $note ? mb_substr($note, 0, 200) : null, 'by' => $by ? mb_substr($by, 0, 80) : null,
                'cost_pence' => $costPence ?? (int) round(abs($change) * $item->unitCost()),
            ]);
        });
    }

    /** Stock used by one of a dish or drink, with the chosen options. [stock_item_id => base units] */
    public function usage(MenuItem $item, array $choices, int $depth = 0): array
    {
        $out = [];
        // A kit: each part's own stock, as many times as it's in the kit (and the kit's own lines, if any).
        if ($item->isKit() && $depth < 3) {
            foreach ($item->kitParts() as $p) {
                foreach ($this->usage($p['item'], [], $depth + 1) as $sid => $q) { $out[$sid] = ($out[$sid] ?? 0) + $q * $p['qty']; }
            }
        }
        foreach ($item->recipe as $l) {
            // An option chosen twice (two of the same cheese in a hamper) uses its stock twice.
            $times = $l->option === null ? 1 : count(array_keys($choices, $l->option, true));
            if ($times) {
                $out[$l->stock_item_id] = ($out[$l->stock_item_id] ?? 0) + $l->qty * $times;
            }
        }
        return $out;
    }

    /** Take stock off for till lines that have just gone out (sent to the kitchen, or a product sold). */
    public function checkItemsSold(Check $c, iterable $items, ?string $by): void
    {
        $use = [];
        foreach ($items as $i) {
            if ($i->stock_item_id) {
                $p = StockItem::find($i->stock_item_id);
                if ($p) {
                    $use[$p->id] = ($use[$p->id] ?? 0) + $i->qty * ($p->sell_qty ?: $p->pack_size);
                }
            } elseif ($i->menu_item_id && ($m = MenuItem::with('recipe')->find($i->menu_item_id))) {
                foreach ($this->usage($m, $i->options ?? []) as $sid => $q) {
                    $use[$sid] = ($use[$sid] ?? 0) + $q * $i->qty;
                }
            }
        }
        $this->apply($c->restaurant_id, $use, -1, 'sale', 'Bill #' . $c->number, $by);
    }

    /** The products a spa treatment used: out of stock when done ($sign -1), back in if undone (+1). */
    public function spaUsed(\App\Models\SpaService $s, int $restaurantId, string $ref, int $sign = -1, ?string $by = null): void
    {
        $use = [];
        foreach ($s->products()->get() as $p) {
            $use[$p->stock_item_id] = ($use[$p->stock_item_id] ?? 0) + (float) $p->qty;
        }
        $this->apply($restaurantId, $use, $sign, $sign < 0 ? 'sale' : 'return', $ref, $by);
    }

    /** A void of something nobody touched ("not wanted") goes back into stock. */
    public function checkItemReturned(CheckItem $i, ?string $by): void
    {
        $this->checkItemsSoldReverse($i, $by);
    }

    private function checkItemsSoldReverse(CheckItem $i, ?string $by): void
    {
        $use = [];
        if ($i->stock_item_id && ($p = StockItem::find($i->stock_item_id))) {
            $use[$p->id] = $i->qty * ($p->sell_qty ?: $p->pack_size);
        } elseif ($i->menu_item_id && ($m = MenuItem::with('recipe')->find($i->menu_item_id))) {
            foreach ($this->usage($m, $i->options ?? []) as $sid => $q) {
                $use[$sid] = $q * $i->qty;
            }
        }
        $this->apply($i->check->restaurant_id, $use, 1, 'return', 'Bill #' . $i->check->number . ' void', $by);
    }

    /** A cancelled or returned online order: its stock goes back. */
    public function orderReturned(Order $o): void
    {
        $use = [];
        foreach ($o->items as $i) {
            if ($i->menu_item_id && ($m = MenuItem::with('recipe')->find($i->menu_item_id))) {
                foreach ($this->usage($m, $i->options ?? []) as $sid => $q) {
                    $use[$sid] = ($use[$sid] ?? 0) + $q * $i->qty;
                }
            }
        }
        $this->apply($o->restaurant_id, $use, 1, 'return', 'Order #' . $o->number . ' refunded', null);
    }

    /** An online order has gone to the kitchen. */
    public function orderPlaced(Order $o): void
    {
        $use = [];
        foreach ($o->items as $i) {
            if ($i->menu_item_id && ($m = MenuItem::with('recipe')->find($i->menu_item_id))) {
                foreach ($this->usage($m, $i->options ?? []) as $sid => $q) {
                    $use[$sid] = ($use[$sid] ?? 0) + $q * $i->qty;
                }
            }
        }
        $this->apply($o->restaurant_id, $use, -1, 'sale', 'Order #' . $o->number, null);
    }

    private function apply(int $restaurantId, array $use, int $sign, string $reason, string $ref, ?string $by): void
    {
        if (! $use) {
            return;
        }
        foreach (StockItem::where('restaurant_id', $restaurantId)->whereIn('id', array_keys($use))->get() as $s) {
            $this->move($s, $sign * $use[$s->id], $reason, $ref, null, $by);
        }
    }

    /** Goods in. Updates each item's pack cost to the latest price paid. */
    public function delivery(Restaurant $r, array $lines, ?string $ref, ?string $by): int
    {
        $total = 0;
        foreach ($lines as [$item, $packs, $packCost]) {
            if ($packs <= 0) {
                continue;
            }
            if ($packCost !== null && $packCost >= 0) {
                $item->forceFill(['pack_cost_pence' => (int) $packCost])->save();
            }
            $cost = (int) round($packs * $item->pack_cost_pence);
            $total += $cost;
            $this->move($item, $packs * $item->pack_size, 'delivery', $ref, null, $by, $cost);
        }
        return $total;
    }

    /** Finish a stock count: set each counted item to what was counted and record the difference. */
    public function finishCount(StockCount $count, ?string $by): array
    {
        $rows = [];
        $items = StockItem::where('restaurant_id', $count->restaurant_id)->whereIn('id', array_keys($count->lines ?? []))->get()->keyBy('id');
        foreach ($count->lines ?? [] as $id => $counted) {
            if ($counted === null || $counted === '' || ! isset($items[$id])) {
                continue;
            }
            $item = $items[$id];
            $expected = (float) $item->on_hand;
            $diff = round((float) $counted - $expected, 3);
            $this->move($item, $diff, 'count', 'Count #' . $count->id, null, $by);
            $rows[] = ['id' => $item->id, 'name' => $item->name, 'expected' => $expected, 'counted' => (float) $counted, 'diff' => $diff, 'value' => (int) round($diff * $item->unitCost())];
        }
        $count->forceFill(['status' => 'done', 'finished_at' => now(), 'result' => $rows, 'by' => $by])->save();
        return $rows;
    }

    /** What to order: everything under its alert level, topped up to twice that level (or the set reorder amount). */
    public function suggestions(Restaurant $r, ?int $supplierId = null): array
    {
        return $r->stockItems()->where('active', true)->where('track', true)->whereNotNull('par')->when($supplierId, fn ($q) => $q->where('supplier_id', $supplierId))->get()
            ->filter(fn ($s) => $s->low())
            ->map(fn ($s) => [$s, $s->reorder_packs ?: max(1, (int) ceil(($s->par * 2 - $s->on_hand) / max(1, $s->pack_size)))])->values()->all();
    }

    public function receive(PurchaseOrder $po, array $received, ?string $by): int
    {
        $lines = [];
        foreach ($po->lines()->with('item')->get() as $l) {
            $got = array_key_exists($l->id, $received) ? max(0, (float) $received[$l->id]) : $l->packs;
            $l->update(['received_packs' => $got]);
            if ($l->item) {
                $lines[] = [$l->item, $got, $l->pack_cost_pence];
            }
        }
        $total = $this->delivery($po->restaurant, $lines, 'PO ' . $po->number, $by);
        $po->update(['status' => 'received', 'received_at' => now()]);
        return $total;
    }
}
