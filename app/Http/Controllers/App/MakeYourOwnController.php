<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Collection;
use App\Models\MenuItem;
use App\Models\Restaurant;
use App\Models\Shop;
use Illuminate\Http\Request;

/**
 * Make your own: things customers make up themselves. A hamper shop's baskets and trays, a computer shop's cases,
 * a kit's box. The bases (what everything goes in), what they're filled from and their limits, the ready-made ones,
 * and each shop's own words and gift options.
 */
class MakeYourOwnController extends Controller
{
    public function index(Restaurant $restaurant)
    {
        $bases = MenuItem::where('restaurant_id', $restaurant->id)->where('kind', 'hamper')->with('collections')->orderBy('hamper_size')->orderBy('price_pence')->get();
        $ready = MenuItem::where('restaurant_id', $restaurant->id)->where('kind', 'product')->whereNotNull('contents')->orderBy('name')->get();
        $cols = Collection::where('restaurant_id', $restaurant->id)->pluck('name', 'id');
        return view('app.make-your-own', ['restaurant' => $restaurant, 'bases' => $bases, 'ready' => $ready, 'cols' => $cols, 'shops' => $restaurant->shops()->get()]);
    }

    /** One shop's words (what the base is called, what goes in, the extras) and whether made-up ones are gifts. */
    public function words(Request $request, Restaurant $restaurant, Shop $shop)
    {
        abort_unless($shop->restaurant_id === $restaurant->id, 404);
        $d = $request->validate([
            'base' => 'nullable|string|max:30', 'bases' => 'nullable|string|max:60', 'names' => 'nullable|string|max:120',
            'items' => 'nullable|string|max:30', 'addons' => 'nullable|string|max:60', 'gifts' => 'nullable|boolean', 'where' => 'nullable|in:shop,page',
            'basket_first' => 'nullable|integer|in:0,1,2,3', 'step_texts' => 'nullable|array', 'step_texts.*' => 'nullable|string|max:200',
        ]);
        $shop->forceFill([
            'basket_first' => (int) ($d['basket_first'] ?? 0),
            'step_texts' => array_filter(array_map(fn ($x) => trim((string) $x), array_slice((array) ($d['step_texts'] ?? []), 0, 4, true))) ?: null,
        ]);
        $shop->forceFill(['myo' => [
            'base' => trim((string) ($d['base'] ?? '')) ?: null, 'bases' => trim((string) ($d['bases'] ?? '')) ?: null,
            'names' => trim((string) ($d['names'] ?? '')) ?: null, 'items' => trim((string) ($d['items'] ?? '')) ?: null,
            'addons' => trim((string) ($d['addons'] ?? '')) ?: null, 'gifts' => (bool) ($d['gifts'] ?? false),
            'where' => ($d['where'] ?? 'shop') === 'page' ? 'page' : 'shop',
        ]])->save();
        return redirect()->route('app.myo', $restaurant)->with('status', 'Saved the words for ' . $shop->name . '.');
    }
}
