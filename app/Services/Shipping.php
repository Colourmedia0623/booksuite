<?php

namespace App\Services;

use App\Models\MenuItem;
use App\Models\Restaurant;
use App\Models\ShippingMethod;
use App\Models\Shop;

/** Which shipping options a parcel can go by, and what each costs. */
class Shipping
{
    /** UK postcode areas and districts that couriers price differently from the mainland. */
    public static function zone(string $postcode): string
    {
        $pc = strtoupper(preg_replace('/\s+/', '', $postcode));
        if (! preg_match('/^([A-Z]{1,2})(\d{1,2})[A-Z]?/', $pc, $m)) { return 'mainland'; }
        [$area, $d] = [$m[1], (int) $m[2]];
        $in = fn (array $list) => in_array($d, $list, true);
        $range = fn (int $a, int $b) => range($a, $b);
        if ($area === 'BT') { return 'ni'; }
        if (in_array($area, ['HS', 'ZE', 'IM', 'JE', 'GY'], true)) { return 'islands'; }
        if ($area === 'KW' && $d >= 15 && $d <= 17) { return 'islands'; }                   // Orkney
        if ($area === 'TR' && $d >= 21 && $d <= 25) { return 'islands'; }                   // Scilly
        if ($area === 'PO' && $d >= 30 && $d <= 41) { return 'islands'; }                   // Isle of Wight
        if ($area === 'KA' && ($d === 27 || $d === 28)) { return 'islands'; }               // Arran, Cumbrae
        if ($area === 'PA' && ($in($range(20, 49)) || $in($range(60, 78)))) { return $in([20, 41, 42, 43, 44, 45, 46, 47, 48, 49, 60, 61, 62, 63, 64, 65, 66, 67, 68, 69, 70, 71, 72, 73, 74, 75, 76, 77, 78]) ? 'islands' : 'highlands'; }
        if ($area === 'PH' && ($d >= 17 && $d <= 26 || $d >= 30 && $d <= 44 || $d === 49 || $d === 50)) { return $d >= 42 && $d <= 44 ? 'islands' : 'highlands'; }
        if (in_array($area, ['IV', 'KW'], true)) { return $area === 'IV' && in_array($d, [41, 42, 43, 44, 45, 46, 47, 48, 49, 51, 55, 56], true) ? 'islands' : 'highlands'; }
        if ($area === 'AB' && ($d >= 31 && $d <= 38 || $d >= 44 && $d <= 56)) { return 'highlands'; }
        if ($area === 'FK' && $d >= 17 && $d <= 21) { return 'highlands'; }
        return 'mainland';
    }

    public static function zoneName(string $zone): string
    {
        return ['mainland' => 'UK mainland', 'highlands' => 'Scottish Highlands', 'ni' => 'Northern Ireland', 'islands' => 'the islands'][$zone] ?? $zone;
    }

    /** A shop sends by its own shipping options when it has any; otherwise by its single postage price. */
    public function uses(Restaurant $r, ?Shop $shop): bool
    {
        return $shop && ShippingMethod::where('restaurant_id', $r->id)->where('active', true)->get()->contains(fn ($m) => $m->forShop($shop->id));
    }

    /** The parcel's weight in grams: each line's product weight times how many. */
    public function grams(array $lines): int
    {
        $ids = collect($lines)->pluck('menu_item_id')->filter()->unique()->all();
        $w = MenuItem::whereIn('id', $ids)->pluck('weight_grams', 'id');
        return (int) collect($lines)->sum(fn ($l) => (int) ($w[$l['menu_item_id'] ?? 0] ?? 0) * (int) ($l['qty'] ?? 1));
    }

    /** The options for a parcel to this postcode: [{id, name, eta, price}], cheapest first. */
    public function options(Restaurant $r, ?Shop $shop, string $postcode, array $lines, ?string $county = null): array
    {
        $zone = self::zone($postcode);
        $grams = $this->grams($lines);
        $spend = (int) collect($lines)->sum(fn ($l) => (int) $l['unit_pence'] * (int) $l['qty']);
        $items = (int) collect($lines)->sum('qty');
        $out = [];
        foreach (ShippingMethod::where('restaurant_id', $r->id)->where('active', true)->orderBy('sort')->orderBy('id')->get() as $m) {
            if (! $m->forShop($shop?->id) || ! $m->goesTo($postcode, $zone, $county)) { continue; }
            $p = $m->priceFor($grams, $spend, $items);
            if ($p === null) { continue; }
            $out[] = ['id' => $m->id, 'name' => $m->name, 'eta' => (string) $m->eta, 'price' => $p];
        }
        usort($out, fn ($a, $b) => $a['price'] <=> $b['price']);
        return $out;
    }
}
