<?php

namespace App\Support;

use App\Models\MenuItem;
use App\Models\MenuSection;
use App\Models\RecipeLine;
use Illuminate\Support\Facades\DB;

/**
 * Hampers fill from products. Each hamper has a size (how many things go in) and the product categories it
 * fills from. Its list of things to choose is made from those products, so a new product, a price change or a
 * sold-out product shows in every hamper straight away. Stock comes off each product put in.
 */
class Hampers
{
    public static bool $busy = false;

    public const FILL = 'Fill your hamper';

    public static function rebuild(int $restaurantId): void
    {
        if (self::$busy) { return; }
        self::$busy = true;
        try {
            DB::transaction(function () use ($restaurantId) {
                $hampers = MenuItem::where('restaurant_id', $restaurantId)->where('kind', 'hamper')->get();
                if ($hampers->isEmpty()) { return; }
                $products = MenuItem::where('restaurant_id', $restaurantId)->where('kind', 'product')->where('available', true)->whereNotNull('price_pence')
                    ->with('recipe')->get();
                $sectionSort = MenuSection::whereIn('id', $products->pluck('menu_section_id')->unique())->pluck('sort', 'id');
                $products = $products->sortBy(fn ($p) => sprintf('%05d-%05d-%s', $sectionSort[$p->menu_section_id] ?? 0, $p->sort, $p->name))->values();
                foreach ($hampers as $h) {
                    $fill = array_map('intval', (array) ($h->hamper_fill ?? []));
                    $pick = $products->filter(fn ($p) => ! $fill || in_array((int) $p->menu_section_id, $fill, true))->values();
                    $max = max(1, (int) ($h->hamper_size ?: 5));
                    $group = ['name' => self::FILL, 'min' => 1, 'max' => $max, 'choices' => $pick->map(fn ($p) => ['name' => mb_substr($p->name, 0, 80), 'price_pence' => (int) $p->price_pence])->all()];
                    $others = array_values(array_filter((array) ($h->options ?? []), fn ($g) => ($g['name'] ?? '') !== self::FILL));
                    $h->options = array_merge([$group], $others);
                    $h->saveQuietly();
                    // Stock: the basket's own lines stay; each product's stock comes off when it's chosen.
                    $keep = collect($others)->flatMap(fn ($g) => collect($g['choices'] ?? [])->pluck('name'))->all();
                    RecipeLine::where('menu_item_id', $h->id)->whereNotNull('option')->when($keep, fn ($q) => $q->whereNotIn('option', $keep))->delete();
                    foreach ($pick as $p) {
                        foreach ($p->recipe->whereNull('option') as $line) {
                            RecipeLine::create(['menu_item_id' => $h->id, 'option' => mb_substr($p->name, 0, 80), 'stock_item_id' => $line->stock_item_id, 'qty' => $line->qty]);
                        }
                    }
                }
            });
        } finally {
            self::$busy = false;
        }
    }
}
