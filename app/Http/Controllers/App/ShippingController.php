<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\ShippingMethod;
use Illuminate\Http\Request;

/** Shop › Shipping: the ways orders are sent, where each goes and what each costs. */
class ShippingController extends Controller
{
    public function index(Request $request, Restaurant $restaurant)
    {
        $list = ShippingMethod::where('restaurant_id', $restaurant->id)->orderBy('sort')->orderBy('id')->get();
        $edit = $request->filled('edit') ? $list->firstWhere('id', (int) $request->query('edit')) : null;
        $noWeight = $restaurant->menuItems()->whereIn('kind', ['product', 'hamper'])->whereNull('weight_grams')->count();
        return view('app.shop-shipping', ['restaurant' => $restaurant, 'list' => $list, 'edit' => $edit, 'shops' => $restaurant->shops()->get(), 'noWeight' => $noWeight]);
    }

    public function save(Request $request, Restaurant $restaurant, ?int $method = null)
    {
        $d = $request->validate([
            'name' => 'required|string|max:80', 'eta' => 'nullable|string|max:80', 'shops' => 'nullable|array', 'shops.*' => 'integer',
            'zones' => 'nullable|array', 'zones.*' => 'in:' . implode(',', array_keys(ShippingMethod::ZONES)),
            'areas' => 'nullable|string|max:500', 'counties' => 'nullable|string|max:500',
            'rate' => 'required|in:' . implode(',', array_keys(ShippingMethod::RATES)), 'price' => 'nullable|numeric|min:0|max:1000',
            'bands' => 'nullable|array|max:12', 'bands.*.upto' => 'nullable|numeric|min:0|max:100000', 'bands.*.price' => 'nullable|numeric|min:0|max:1000',
            'free_over' => 'nullable|numeric|min:0|max:100000', 'max_kg' => 'nullable|numeric|min:0|max:1000', 'active' => 'nullable|boolean',
        ]);
        $parts = fn (string $k) => preg_split('/[,;\n]+/', (string) ($d[$k] ?? '')) ?: [];
        $areas = array_values(array_unique(array_filter(array_map(fn ($v) => strtoupper(preg_replace('/\s+/', '', $v)), $parts('areas')), fn ($v) => (bool) preg_match('/^[A-Z]{1,2}\d{0,2}[A-Z]?$/', $v))));
        $counties = array_values(array_unique(array_filter(array_map(fn ($v) => trim(strip_tags($v)), $parts('counties')))));
        if (empty($d['zones']) && ! $areas && ! $counties) {
            return back()->withInput()->withErrors(['zones' => 'Say where it goes: tick an area, or list postcode areas or counties.']);
        }
        $bands = [];
        foreach ((array) ($d['bands'] ?? []) as $b) {
            if (($b['upto'] ?? '') === '' || ($b['price'] ?? '') === '' || $b['upto'] === null || $b['price'] === null) { continue; }
            // Weight bands are typed in kg and kept in grams; value bands in pounds, kept in pence.
            $bands[] = [(int) round((float) $b['upto'] * ($d['rate'] === 'weight' ? 1000 : 100)), (int) round((float) $b['price'] * 100)];
        }
        if (in_array($d['rate'], ['weight', 'value'], true) && ! $bands) {
            return back()->withInput()->withErrors(['bands' => 'Add at least one band: up to how much, and the price.']);
        }
        usort($bands, fn ($a, $b) => $a[0] <=> $b[0]);
        $m = $method ? ShippingMethod::where('restaurant_id', $restaurant->id)->findOrFail($method) : new ShippingMethod();
        $m->fill([
            'name' => trim(strip_tags($d['name'])), 'eta' => trim(strip_tags((string) ($d['eta'] ?? ''))) ?: null,
            'shops' => $restaurant->shops()->whereIn('id', $d['shops'] ?? [])->pluck('id')->map(fn ($v) => (int) $v)->values()->all() ?: null,
            'zones' => array_values($d['zones'] ?? []) ?: null, 'areas' => $areas ?: null, 'counties' => $counties ?: null, 'rate' => $d['rate'], 'price_pence' => (int) round(((float) ($d['price'] ?? 0)) * 100),
            'bands' => $bands ?: null, 'free_over_pence' => ($d['free_over'] ?? '') !== '' && $d['free_over'] !== null ? (int) round((float) $d['free_over'] * 100) : null,
            'max_grams' => ($d['max_kg'] ?? '') !== '' && $d['max_kg'] !== null ? (int) round((float) $d['max_kg'] * 1000) : null,
            'active' => $request->boolean('active'),
        ]);
        if (! $m->exists) { $m->restaurant_id = $restaurant->id; $m->sort = (int) ShippingMethod::where('restaurant_id', $restaurant->id)->max('sort') + 1; }
        $m->save();
        return redirect()->route('app.shop.shipping', $restaurant)->with('ok', $m->name . ' saved.');
    }

    public function destroy(Restaurant $restaurant, int $method)
    {
        $m = ShippingMethod::where('restaurant_id', $restaurant->id)->findOrFail($method);
        $m->delete();
        return redirect()->route('app.shop.shipping', $restaurant)->with('ok', $m->name . ' removed.');
    }
}
