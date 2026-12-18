<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;

/** The restaurant's public menu: booksuite.net/r/{slug}/menu */
class MenuController extends Controller
{
    /** [name => url] for each online shop with something in it. */
    public static function shopLinks(Restaurant $r): array
    {
        $orders = app(\App\Services\Orders::class);
        $shops = $r->shops()->where('visible', true)->get();
        if ($shops->isEmpty()) {
            return $orders->shop($r)->isNotEmpty() ? ['Visit our shop' => route('public.shop', $r)] : [];
        }
        return $shops->filter(fn ($s) => $orders->shop($r, $s)->isNotEmpty())->mapWithKeys(fn ($s) => [$s->name => $s->url()])->all();
    }

    public function show(Restaurant $restaurant)
    {
        $menus = $restaurant->menus()->where('visible', true)->where('kind', '!=', 'products')->with('sections.items')->get()
            ->each(fn ($m) => $m->sections->each(fn ($s) => $s->setRelation('items', $s->items->filter(fn ($i) => $i->on_menu_page)->values())))
            ->filter(fn ($m) => $m->sections->sum(fn ($s) => $s->items->count()) > 0)->values();
        abort_if($menus->isEmpty(), 404);
        return response()->view('public.menu', ['r' => $restaurant, 'menus' => $menus, 'shops' => $restaurant->ordersOpen('collection') ? self::shopLinks($restaurant) : []])->header('Cache-Control', 'public, max-age=60');
    }
}
