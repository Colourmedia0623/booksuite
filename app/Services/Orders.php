<?php

namespace App\Services;

use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Turns a guest's basket into a priced order. Prices always come from the menu, never from the browser. */
class Orders
{
    /** Menus people can order from: shown publicly, not set menus. */
    /** $takeaway: only dishes offered for collection and delivery. */
    public function menus(Restaurant $r, bool $takeaway = false)
    {
        return $r->menus()->where('visible', true)->where('is_set', false)->with('sections.items')->get()
            ->each(fn ($m) => $m->sections->each(fn ($s) => $s->setRelation('items', $s->items->filter(fn ($i) => $i->price_pence !== null && (! $takeaway || $i->takeaway))->values())))
            ->filter(fn ($m) => $m->sections->sum(fn ($s) => $s->items->count()) > 0)->values();
    }

    /**
     * @param  array  $cart  [{id, qty, opts: [[group, choice], ...], notes}]
     * @return array{0: array, 1: int} lines and total in pence
     */
    /** $soldOutOk: for orders already taken while offline, which happened whatever the menu says now. */
    public function price(Restaurant $r, array $cart, bool $anyMenu = false, bool $soldOutOk = false, bool $takeaway = false): array
    {
        $cart = array_slice(array_values($cart), 0, 60);
        $ids = collect($cart)->pluck('id')->map(fn ($x) => (int) $x)->unique();
        $menuIds = $anyMenu ? $r->menus()->pluck('id') : $r->menus()->where('visible', true)->where('is_set', false)->pluck('id');
        $items = MenuItem::with('section')->where('restaurant_id', $r->id)->whereIn('id', $ids)->get()->keyBy('id');
        $lines = [];
        $total = 0;
        foreach ($cart as $row) {
            $item = $items[(int) ($row['id'] ?? 0)] ?? null;
            if (! $item || $item->price_pence === null || ! $menuIds->contains($item->section?->menu_id)) {
                throw ValidationException::withMessages(['cart' => 'Something in your basket is no longer on the menu. Please check it and try again.']);
            }
            if ($takeaway && ! $item->takeaway) {
                throw ValidationException::withMessages(['cart' => $item->name . ' isn’t available for takeaway. Please remove it and try again.']);
            }
            if (! $item->available && ! $soldOutOk) {
                throw ValidationException::withMessages(['cart' => $item->name . ' has just sold out. Please remove it and try again.']);
            }
            $qty = max(1, min(30, (int) ($row['qty'] ?? 1)));
            $unit = (int) $item->price_pence;
            $chosen = [];
            $picked = [];
            foreach ((array) ($row['opts'] ?? []) as $pair) {
                [$g, $c] = [(int) ($pair[0] ?? -1), (int) ($pair[1] ?? -1)];
                $choice = $item->options[$g]['choices'][$c] ?? null;
                if (! $choice || isset($picked[$g][$c])) {
                    continue;
                }
                $picked[$g][$c] = true;
                $unit += (int) $choice['price_pence'];
                $chosen[] = $choice['name'];
            }
            foreach ($item->options ?? [] as $g => $group) {
                $n = count($picked[$g] ?? []);
                if ($n < (int) $group['min'] || ($group['max'] && $n > (int) $group['max'])) {
                    throw ValidationException::withMessages(['cart' => 'Please choose ' . strtolower($group['name']) . ' for ' . $item->name . '.']);
                }
            }
            $lines[] = [
                'menu_item_id' => $item->id, 'name' => $item->name, 'section' => $item->section?->name, 'qty' => $qty, 'unit_pence' => $unit,
                'options' => $chosen ?: null, 'notes' => Str::limit(strip_tags((string) ($row['notes'] ?? '')), 200, '') ?: null,
            ];
            $total += $unit * $qty;
        }
        if (! $lines) {
            throw ValidationException::withMessages(['cart' => 'Your basket is empty.']);
        }
        return [$lines, $total];
    }

    /** For the till: staff can sell from any menu, including ones hidden from guests. */
    public function priceAny(Restaurant $r, array $cart): array
    {
        return $this->price($r, $cart, true);
    }

    public function place(Restaurant $r, string $type, ?Table $table, array $guest, array $lines, int $total, bool $payNow): Order
    {
        $lock = 'orders-' . $r->id;
        DB::select('SELECT GET_LOCK(?, 10)', [$lock]);
        try {
            // Numbers restart at local midnight: work out when that was in server time.
            $wall = $r->wallNow();
            $since = now()->subSeconds((int) $wall->startOfDay()->diffInSeconds($wall, true));
            $number = (int) Order::where('restaurant_id', $r->id)->where('created_at', '>=', $since)->max('number');
            $o = new Order([
                'type' => $type, 'dine' => $guest['dine'] ?? null, 'table_id' => $table?->id, 'name' => $guest['name'] ?? null, 'phone' => $guest['phone'] ?? null, 'email' => $guest['email'] ?? null,
                'collect_at' => $guest['collect_at'] ?? null, 'notes' => $guest['notes'] ?? null,
                'address' => $guest['address'] ?? null, 'postcode' => $guest['postcode'] ?? null, 'zone' => $guest['zone'] ?? null, 'delivery_fee_pence' => (int) ($guest['fee'] ?? 0), 'tip_pence' => (int) ($guest['tip'] ?? 0),
                'status' => $payNow ? 'pending_payment' : 'new', 'pay' => $payNow ? 'online' : 'later', 'total_pence' => $total,
                'placed_at' => $payNow ? null : now(),
            ]);
            $o->restaurant_id = $r->id;
            $o->token = Str::random(40);
            $o->number = $number >= 999 ? 1 : $number + 1;
            $o->save();
            foreach ($lines as $l) {
                $o->items()->create($l);
            }
        } finally {
            DB::select('SELECT RELEASE_LOCK(?)', [$lock]);
        }
        if (! $payNow) {
            app(Notifier::class)->orderPlaced($o);
            app(Inventory::class)->orderPlaced($o->load('items'));
        }
        return $o;
    }
}
