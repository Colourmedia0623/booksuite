<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;

/** Products: goods sold as they are, in categories, apart from the dishes on the menus. */
class ProductsController extends Controller
{
    public function index(Restaurant $restaurant)
    {
        $menu = $restaurant->productsMenu();
        $menu->load(['sections' => fn ($q) => $q->orderBy('sort'), 'sections.items' => fn ($q) => $q->orderBy('sort')]);
        $stock = \App\Models\RecipeLine::whereIn('menu_item_id', $menu->sections->flatMap->items->pluck('id'))->whereNull('option')->with('stockItem')->get()->groupBy('menu_item_id');
        return view('app.products', ['restaurant' => $restaurant, 'menu' => $menu, 'stock' => $stock, 'allSections' => \App\Models\MenuSection::with('menu')->whereIn('menu_id', $restaurant->menus()->pluck('id'))->get()->sortBy(fn ($s) => sprintf('%05d-%05d', $s->menu->sort, $s->sort))]);
    }
}
