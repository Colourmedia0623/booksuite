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
        // The food menus. Products are in the shop (shop() below), not here.
        return $r->menus()->where('visible', true)->where('is_set', false)->where('kind', '!=', 'products')->with('sections.items')->get()
            ->each(fn ($m) => $m->sections->each(fn ($s) => $s->setRelation('items', $s->items->filter(fn ($i) => $i->price_pence !== null && (! $takeaway || $i->takeaway))->values())))
            ->filter(fn ($m) => $m->sections->sum(fn ($s) => $s->items->count()) > 0)->values();
    }

    /**
     * The online shop, shaped like a menu so the order page shows it: one "menu" whose sections are the
     * visible collections, each with its products (a product in two collections shows in both).
     */
    public function shop(Restaurant $r, ?\App\Models\Shop $shop = null, ?int $collection = null)
    {
        $menu = $r->menus()->where('kind', 'products')->where('visible', true)->first();
        if (! $menu) { return collect(); }
        // One of several shops: only its collections, in its order.
        $only = $shop ? $shop->collectionIds() : null;
        $cols = $r->collections()->where('visible', true)->when($only !== null && ! $collection, fn ($q) => $q->whereIn('id', $only ?: [0]))->when($collection, fn ($q) => $q->whereKey($collection))->with(['products' => fn ($q) => $q->with('recipe.stockItem', 'photos')])->get();
        if ($only) { $cols = $cols->sortBy(fn ($c) => array_search((int) $c->id, $only, true))->values(); }
        $secs = $cols->map(function ($c) {
            $s = new \App\Models\MenuSection(['name' => $c->name, 'note' => $c->description, 'photo' => $c->photo]);
            $s->id = $c->id;
            $s->setAttribute('photo_layout', $c->photo_layout);
            $s->setRelation('items', $c->products->filter(fn ($i) => $i->price_pence !== null && $i->takeaway)->each(function ($i) {
                if ($i->hasVariants()) {
                    // Each size sold out on its own; the product only when every size is.
                    $opts = (array) $i->options;
                    foreach ($opts as $gi => $g) {
                        if (empty($g['variants'])) { continue; }
                        foreach ($g['choices'] as $ci => $ch) {
                            $line = $i->recipe->firstWhere('option', $ch['name']);
                            $opts[$gi]['choices'][$ci]['out'] = $line && $line->stockItem && $line->stockItem->track !== false && (float) $line->stockItem->on_hand < (float) $line->qty;
                        }
                        if (collect($opts[$gi]['choices'])->every(fn ($ch) => ! empty($ch['out']))) { $i->available = false; }
                    }
                    $i->options = $opts;
                } elseif ($i->kind === 'product' && $i->available && $i->outOfStock()) { $i->available = false; }
            })->values());
            return $s;
        })->filter(fn ($s) => $s->items->isNotEmpty())->values();
        if ($secs->isEmpty()) { return collect(); }
        $menu->setRelation('sections', $secs);
        return collect([$menu]);
    }

    /**
     * @param  array  $cart  [{id, qty, opts: [[group, choice], ...], notes}]
     * @return array{0: array, 1: int} lines and total in pence
     */
    /** $soldOutOk: for orders already taken while offline, which happened whatever the menu says now. */
    /** Rung up on the till: a hamper's online fill list isn't asked for (the things in it are sold on their own). */
    public bool $tillSale = false;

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
            // A kit can only be sold when every part is available and in stock.
            if ($item->isKit() && ! $soldOutOk && ($short = $item->kitShort($qty))) {
                throw ValidationException::withMessages(['cart' => $item->name . ' can’t be made up right now: ' . implode(', ', $short) . (count($short) === 1 ? ' is' : ' are') . ' out of stock. Please remove it and try again.']);
            }
            $unit = (int) $item->price_pence;
            $chosen = [];
            $picked = [];
            foreach ((array) ($row['opts'] ?? []) as $pair) {
                [$g, $c] = [(int) ($pair[0] ?? -1), (int) ($pair[1] ?? -1)];
                $choice = $item->options[$g]['choices'][$c] ?? null;
                // A hamper can hold more than one of the same thing; other choices count once.
                $repeat = ($item->options[$g]['name'] ?? '') === \App\Support\Hampers::FILL;
                if (! $choice || (isset($picked[$g][$c]) && ! $repeat)) {
                    continue;
                }
                $picked[$g][$c] = ($picked[$g][$c] ?? 0) + 1;
                $unit += (int) $choice['price_pence'];
                $chosen[] = $choice['name'];
            }
            $tillKeep = $this->tillSale ? $item->tillGroups() : null;
            foreach ($item->options ?? [] as $g => $group) {
                if ($tillKeep !== null && ! in_array($g, $tillKeep, true)) { continue; }
                $n = array_sum($picked[$g] ?? []);
                if ($n < (int) $group['min'] || ($group['max'] && $n > (int) $group['max'])) {
                    throw ValidationException::withMessages(['cart' => 'Please choose ' . strtolower($group['name']) . ' for ' . $item->name . '.']);
                }
                // The most from one collection (e.g. two bottles of wine in this hamper).
                foreach ((array) ($group['limits'] ?? []) as $lim) {
                    $in = array_sum(array_intersect_key($picked[$g] ?? [], array_flip(array_map('intval', (array) ($lim['choices'] ?? [])))));
                    if ($in > (int) $lim['max']) {
                        throw ValidationException::withMessages(['cart' => 'The ' . $item->name . ' takes at most ' . (int) $lim['max'] . ' from ' . $lim['name'] . '. Please take ' . ($in - (int) $lim['max']) . ' out.']);
                    }
                }
            }
            $lines[] = [
                'menu_item_id' => $item->id, 'name' => $item->name, 'section' => $item->section?->name, 'qty' => $qty, 'unit_pence' => $unit,
                'options' => $chosen ?: null, 'notes' => Str::limit(strip_tags((string) ($row['notes'] ?? '')), 250, '') ?: null,
                'dispatch_on' => ! empty($row['ship_on']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $row['ship_on']) ? $row['ship_on'] : null,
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
                'paid' => ! empty($guest['paid_by_voucher']) ? 'paid' : null,
            ]);
            // Shop checkout: money off, loyalty card, gift voucher and postage.
            foreach (['shop_id', 'discount_code_id', 'discount_pence', 'loyalty_card_id', 'member_pence', 'points_pence', 'points_used', 'voucher_id', 'voucher_pence', 'post_pence', 'town', 'billing', 'shipping', 'dispatch_on'] as $k) {
                if (array_key_exists($k, $guest)) { $o->{$k} = $guest[$k]; }
            }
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
            app(Checkout::class)->settle($o);
            app(Notifier::class)->orderPlaced($o);
            app(Inventory::class)->orderPlaced($o->load('items'));
            if ($o->paid === 'paid') {
                try { app(Loyalty::class)->orderPaid($o); } catch (\Throwable $e) { report($e); }
            }
        }
        return $o;
    }
}
