<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Collection;
use App\Models\MenuItem;
use App\Models\RecipeLine;
use App\Models\Restaurant;
use App\Models\StockItem;
use App\Services\Inventory;
use App\Support\Hampers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Products, run like an online store and apart from the menus: a product list, collections that group them
 * (a product can be in several), and stock attached to each product: its own count, or a stock item it draws on.
 */
class ProductsController extends Controller
{
    public function index(Request $request, Restaurant $restaurant)
    {
        $tab = in_array($request->query('tab'), ['collections', 'shops', 'discounts', 'reviews'], true) ? $request->query('tab') : 'products';
        $collections = $restaurant->collections()->withCount('products')->get();
        $q = trim((string) $request->query('q', ''));
        $in = (int) $request->query('collection');
        $products = $this->products($restaurant)->with(['collections', 'recipe.stockItem'])
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', '%' . $q . '%')->orWhere('barcode', $q)->orWhere('sku', $q)))
            ->when($in, fn ($w) => $w->whereHas('collections', fn ($c) => $c->where('collections.id', $in)))
            ->when($request->query('show') === 'hampers', fn ($w) => $w->where('kind', 'hamper'))
            ->when($request->query('show') === 'low', fn ($w) => $w->whereHas('recipe.stockItem', fn ($s) => $s->where('track', true)->whereColumn('on_hand', '<=', 'par')))
            ->orderBy('name')->get();
        return view('app.products', ['restaurant' => $restaurant, 'tab' => $tab, 'collections' => $collections, 'products' => $products, 'q' => $q, 'in' => $in,
            'total' => $this->products($restaurant)->count(), 'shop' => $restaurant->productsMenu(), 'shops' => $restaurant->shops()->get(),
            'codes' => \App\Models\DiscountCode::where('restaurant_id', $restaurant->id)->orderByDesc('active')->orderBy('code')->get(),
            'reviews' => \App\Models\ProductReview::where('restaurant_id', $restaurant->id)->with('product')->orderByRaw("status = 'pending' desc")->latest()->limit(100)->get()]);
    }

    // ---- Products -----------------------------------------------------------

    public function create(Request $request, Restaurant $restaurant)
    {
        $hamper = $request->query('kind') === 'hamper';
        $item = new MenuItem(['kind' => $hamper ? 'hamper' : 'product', 'vat_rate' => (float) ($restaurant->setting('tax_default_product') ?? 0), 'hamper_size' => $hamper ? 5 : null, 'available' => true, 'on_menu_page' => true, 'takeaway' => true]);
        $item->setRelation('collections', $restaurant->collections()->whereIn('id', (array) $request->query('collection'))->get());
        $item->setRelation('recipe', collect());
        $item->setRelation('photos', collect());
        return $this->form($restaurant, $item);
    }

    public function edit(Restaurant $restaurant, MenuItem $item)
    {
        $this->mine($restaurant, $item);
        $item->load('collections', 'recipe.stockItem', 'photos');
        return $this->form($restaurant, $item);
    }

    private function form(Restaurant $r, MenuItem $item)
    {
        return view('app.product', ['restaurant' => $r, 'item' => $item, 'collections' => $r->collections()->get(),
            'stock' => $r->stockItems()->where('active', true)->where(fn ($q) => $q->whereNull('menu_item_id')->orWhere('menu_item_id', $item->id ?: 0))->orderBy('name')->get()]);
    }

    public function save(Request $request, Restaurant $restaurant, Inventory $inventory, ?MenuItem $item = null)
    {
        $item ??= new MenuItem();
        if ($item->exists) {
            $this->mine($restaurant, $item);
        }
        $d = $request->validate([
            'kind' => 'required|in:product,hamper',
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:1000',
            'price' => 'nullable|numeric|min:0|max:10000',
            'vat_rate' => 'nullable|in:' . implode(',', array_keys(\App\Support\Region::of($restaurant)['rates'])),
            'sku' => 'nullable|string|max:40|regex:/^[A-Za-z0-9\-_.\/]+$/', 'weight_grams' => 'nullable|integer|min:0|max:100000', 'photo_layout' => 'nullable|in:main,grid', 'sell_as' => 'nullable|in:shop,gift', 'contents' => 'nullable|string|max:3000', 'kit' => 'nullable|string|max:20000', 'ways' => 'nullable|array', 'ways.*' => 'in:collection,delivery,post',
            'barcode' => 'nullable|string|max:40|regex:/^[A-Za-z0-9\-]+$/',
            'collections' => 'nullable|array', 'collections.*' => 'integer',
            'dietary' => 'array', 'dietary.*' => 'in:' . implode(',', array_keys(MenuItem::DIETARY)),
            'allergens' => 'array', 'allergens.*' => 'in:' . implode(',', array_keys(MenuItem::ALLERGENS)),
            'options' => 'nullable|string|max:3000',
            'available' => 'nullable|boolean', 'takeaway' => 'nullable|boolean', 'on_menu_page' => 'nullable|boolean',
            'hamper_size' => 'nullable|integer|min:1|max:40',
            'hamper_fill' => 'nullable|array', 'hamper_fill.*' => 'integer', 'hamper_limits' => 'nullable|array', 'hamper_limits.*' => 'nullable|integer|min:0|max:99',
            'inventory' => 'nullable|in:own,link,none',
            'on_hand' => 'nullable|numeric|min:0|max:1000000',
            'low_at' => 'nullable|numeric|min:0|max:1000000',
            'stock_item_id' => 'nullable|integer',
            'per_sale' => 'nullable|numeric|min:0.001|max:100000',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:8192',
            'remove_photo' => 'nullable|boolean',
            'photos' => 'nullable|array|max:12', 'photos.*' => 'image|mimes:jpg,jpeg,png,webp|max:8192',
            'remove_photos' => 'nullable|array', 'remove_photos.*' => 'integer',
            'variant_label' => 'nullable|string|max:30',
            'variants' => 'nullable|array|max:20', 'variants.*.name' => 'nullable|string|max:60', 'variants.*.price' => 'nullable|numeric|min:0|max:10000',
            'variants.*.sku' => 'nullable|string|max:40', 'variants.*.barcode' => 'nullable|string|max:40|regex:/^[A-Za-z0-9\-]*$/', 'variants.*.on_hand' => 'nullable|numeric|min:0|max:1000000',
        ], ['barcode.regex' => 'A barcode is letters and numbers only.', 'sku.regex' => 'A SKU is letters, numbers and - _ . / only.']);
        $hamper = $d['kind'] === 'hamper';
        if (! empty($d['barcode']) && $this->products($restaurant)->where('barcode', $d['barcode'])->where('id', '!=', $item->id ?: 0)->exists()) {
            return back()->withInput()->withErrors(['barcode' => 'Another product already has that barcode.']);
        }
        $linked = null;
        if (($d['inventory'] ?? 'none') === 'link') {
            $linked = $restaurant->stockItems()->whereNull('menu_item_id')->find((int) ($d['stock_item_id'] ?? 0));
            if (! $linked) {
                return back()->withInput()->withErrors(['stock_item_id' => 'Choose the stock item this product comes out of.']);
            }
        }
        $own = $restaurant->collections()->whereIn('id', $d['collections'] ?? [])->pluck('id')->map(fn ($v) => (int) $v)->all();
        // Sizes or weights: two or more named, each with a price.
        $variants = collect($d['variants'] ?? [])->filter(fn ($v) => trim((string) ($v['name'] ?? '')) !== '' && isset($v['price']) && $v['price'] !== '')
            ->map(fn ($v) => ['name' => mb_substr(trim($v['name']), 0, 60), 'price_pence' => MenuItem::grossFromEntry($restaurant, (float) $v['price'], (float) ($d['vat_rate'] ?? 0)), 'sku' => ($v['sku'] ?? '') ?: null, 'barcode' => ($v['barcode'] ?? '') ?: null, 'on_hand' => (float) ($v['on_hand'] ?? 0)])
            ->unique('name')->values();
        if ($hamper || $variants->count() < 2) { $variants = collect(); }
        if ($variants->isNotEmpty()) {
            $d['price'] = $variants->min('price_pence') / 100; // replaced by the gross lowest size below
            $codes = $variants->pluck('barcode')->filter();
            if ($codes->count() !== $codes->unique()->count() || ($codes->isNotEmpty() && $this->products($restaurant)->where('id', '!=', $item->id ?: 0)->where(fn ($q) => $codes->each(fn ($c) => $q->orWhere('barcode', $c)->orWhere('variants', 'like', '%"' . $c . '"%')))->exists())) {
                return back()->withInput()->withErrors(['variants' => 'Each barcode can only be on one product or size.']);
            }
        }
        if (! isset($d['price']) || $d['price'] === '') {
            return back()->withInput()->withErrors(['price' => 'Add a price, or two or more sizes with their prices.']);
        }
        $diet = array_values(array_merge(array_diff($d['dietary'] ?? [], array_keys(MenuItem::HEAT)), isset(MenuItem::HEAT[(string) $request->input('heat')]) ? [(string) $request->input('heat')] : []));

        $by = auth()->user()?->name;
        Hampers::$busy = true;
        try {
            DB::transaction(function () use ($request, $restaurant, $inventory, $item, $d, $hamper, $linked, $own, $diet, $by, $variants) {
                $isNew = ! $item->exists;
                $item->fill([
                    'kind' => $d['kind'], 'name' => $d['name'], 'description' => $d['description'] ?? null,
                    'price_pence' => $variants->isNotEmpty() ? (int) $variants->min('price_pence') : MenuItem::grossFromEntry($restaurant, (float) $d['price'], (float) ($d['vat_rate'] ?? 0)),
                    'vat_rate' => (float) ($d['vat_rate'] ?? 0),
                    'sku' => ($d['sku'] ?? '') ?: null, 'barcode' => ($d['barcode'] ?? '') ?: null, 'weight_grams' => ($d['weight_grams'] ?? '') !== '' && $d['weight_grams'] !== null ? (int) $d['weight_grams'] : null,
                    'photo_layout' => $request->has('photo_layout') ? (($d['photo_layout'] ?? '') ?: null) : $item->photo_layout,
                    'sell_as' => $request->has('sell_as') ? (($d['sell_as'] ?? '') ?: null) : $item->sell_as,
                    'ways' => $request->has('ways_sent') ? (count($d['ways'] ?? []) === 3 ? null : array_values(array_unique($d['ways'] ?? []))) : $item->ways,
                    // A kit: only your own products (not itself), with how many of each; its parts' names kept for display.
                    'kit' => $request->has('kit') ? ($kitRows = self::kitRows($restaurant, $d['kit'] ?? '', $item->id)) ?: null : $item->kit,
                    'contents' => $request->has('kit') ? (collect($kitRows ?? [])->map(fn ($k) => ($k['qty'] > 1 ? $k['qty'] . ' × ' : '') . MenuItem::whereKey($k['id'])->value('name'))->implode("\n") ?: null) : $item->contents,
                    'dietary' => $diet, 'allergens' => array_values($d['allergens'] ?? []),
                    'options' => array_merge(
                        $hamper ? array_values(array_filter((array) ($item->options ?? []), fn ($g) => ($g['name'] ?? '') === Hampers::FILL)) : [],
                        $variants->isNotEmpty() ? [['name' => trim((string) ($d['variant_label'] ?? '')) ?: 'Size', 'min' => 1, 'max' => 1, 'variants' => true,
                            'choices' => $variants->map(fn ($v) => ['name' => $v['name'], 'price_pence' => $v['price_pence'] - (int) $variants->min('price_pence')])->all()]] : [],
                        MenuItem::parseOptions($d['options'] ?? '')),
                    'variant_label' => $variants->isNotEmpty() ? (trim((string) ($d['variant_label'] ?? '')) ?: 'Size') : null,
                    'variants' => $variants->isNotEmpty() ? $variants->map(fn ($v) => \Illuminate\Support\Arr::except($v, ['on_hand']))->all() : null,
                    'hamper_size' => $hamper ? (int) ($d['hamper_size'] ?? 5) : null,
                    'hamper_fill' => $hamper ? $restaurant->collections()->whereIn('id', $d['hamper_fill'] ?? [])->pluck('id')->map(fn ($v) => (int) $v)->values()->all() : null,
                    // The most it takes from a collection: only for the ones it fills from, blank = no limit.
                    'hamper_limits' => $hamper ? (collect($d['hamper_limits'] ?? [])->filter(fn ($v, $k) => $v !== null && $v !== '' && in_array((int) $k, array_map('intval', $d['hamper_fill'] ?? []), true))->mapWithKeys(fn ($v, $k) => [(string) (int) $k => (int) $v])->all() ?: null) : null,
                    'available' => (bool) ($d['available'] ?? false), 'takeaway' => (bool) ($d['takeaway'] ?? false), 'on_menu_page' => (bool) ($d['on_menu_page'] ?? false),
                    'course' => 0,
                ]);
                if ($isNew) {
                    $item->restaurant_id = $restaurant->id;
                    $item->menu_section_id = $restaurant->productsSection()->id;
                    $item->sort = 0;
                }
                if (! empty($d['remove_photo']) && $item->photo) {
                    $old = $item->photo; $item->photo = null; $item->save();
                    self::dropFile($old);
                }
                if ($request->hasFile('photo') && ($path = app(MenuController::class)->storePhoto($request->file('photo')->getRealPath(), $restaurant))) {
                    if ($item->photo) { Storage::disk('public')->delete($item->photo); }
                    $item->photo = $path;
                }
                $item->save();

                // More photos for the product page.
                if (! empty($d['remove_photos'])) {
                    foreach ($item->photos()->whereIn('id', $d['remove_photos'])->get() as $ph) { $ph->delete(); self::dropFile($ph->path); }
                }
                foreach (array_slice((array) $request->file('photos', []), 0, 12) as $i => $file) {
                    if ($path = app(MenuController::class)->storePhoto($file->getRealPath(), $restaurant)) {
                        $item->photos()->create(['path' => $path, 'sort' => (int) $item->photos()->max('sort') + 1 + $i]);
                    }
                }
                // No main picture: the next one becomes it.
                if (! $item->photo && ($next = $item->photos()->first())) {
                    $item->photo = $next->path; $item->save(); $next->delete();
                }

                // Collections: keep the place it had in each, new ones at the end.
                $had = DB::table('collection_items')->where('menu_item_id', $item->id)->pluck('collection_id')->map(fn ($v) => (int) $v)->all();
                DB::table('collection_items')->where('menu_item_id', $item->id)->whereNotIn('collection_id', $own ?: [0])->delete();
                foreach (array_diff($own, $had) as $cid) {
                    DB::table('collection_items')->insert(['collection_id' => $cid, 'menu_item_id' => $item->id, 'sort' => (int) DB::table('collection_items')->where('collection_id', $cid)->max('sort') + 1]);
                }

                if (! $hamper) {
                    $this->stock($restaurant, $inventory, $item, $d['inventory'] ?? 'none', $d, $linked, $by, $variants->all());
                }
            });
        } finally {
            Hampers::$busy = false;
        }
        Hampers::rebuild($restaurant->id);
        if ($request->input('next') === 'another') {
            return redirect()->route('app.products.create', [$restaurant, 'kind' => $d['kind'], 'collection' => $own])->with('ok', $item->name . ' saved. Add the next one.');
        }
        return redirect()->route('app.products', $restaurant)->with('ok', $item->name . ' saved.');
    }

    /** Attach stock: the product's own count, a stock item it draws on, or none. */
    private function stock(Restaurant $r, Inventory $inventory, MenuItem $item, string $mode, array $d, ?StockItem $linked, ?string $by, array $variants = []): void
    {
        $ownItem = StockItem::where('menu_item_id', $item->id)->whereNull('variant')->first();
        RecipeLine::where('menu_item_id', $item->id)->whereNull('option')->delete();
        // Variants with their own counts: one stock item each, taken off when that size is chosen.
        $names = array_column($variants, 'name');
        RecipeLine::where('menu_item_id', $item->id)->whereNotNull('option')->whereIn('stock_item_id', StockItem::where('menu_item_id', $item->id)->whereNotNull('variant')->pluck('id'))->delete();
        StockItem::where('menu_item_id', $item->id)->whereNotNull('variant')->when($mode === 'own' && $names, fn ($q) => $q->whereNotIn('variant', $names))->update(['active' => false]);
        if ($mode === 'own' && $variants) {
            $ownItem?->update(['active' => false]);
            foreach ($variants as $v) {
                $si = StockItem::where('menu_item_id', $item->id)->where('variant', $v['name'])->first();
                if (! $si) {
                    $si = new StockItem(['name' => mb_substr($item->name . ', ' . $v['name'], 0, 120), 'category' => 'retail', 'unit' => 'each', 'pack_size' => 1, 'par' => (float) ($d['low_at'] ?? 0), 'track' => true, 'sell_on_till' => false, 'active' => true, 'code' => $v['barcode']]);
                    $si->restaurant_id = $r->id; $si->menu_item_id = $item->id; $si->variant = $v['name'];
                    $si->save();
                } else {
                    $si->update(['name' => mb_substr($item->name . ', ' . $v['name'], 0, 120), 'par' => (float) ($d['low_at'] ?? 0), 'active' => true]);
                }
                RecipeLine::create(['menu_item_id' => $item->id, 'option' => $v['name'], 'stock_item_id' => $si->id, 'qty' => 1]);
                $inventory->move($si->fresh(), $v['on_hand'] - (float) $si->fresh()->on_hand, 'count', null, 'Set on the product', $by);
            }
            return;
        }
        if ($mode === 'own') {
            if (! $ownItem) {
                $ownItem = new StockItem(['name' => mb_substr($item->name, 0, 120), 'category' => 'retail', 'unit' => 'each', 'pack_size' => 1, 'par' => (float) ($d['low_at'] ?? 0), 'track' => true, 'sell_on_till' => false, 'active' => true]);
                $ownItem->restaurant_id = $r->id;
                $ownItem->menu_item_id = $item->id;
                $ownItem->save();
            } else {
                $ownItem->update(['name' => mb_substr($item->name, 0, 120), 'par' => (float) ($d['low_at'] ?? 0), 'track' => true, 'active' => true]);
            }
            RecipeLine::create(['menu_item_id' => $item->id, 'stock_item_id' => $ownItem->id, 'qty' => 1]);
            $want = (float) ($d['on_hand'] ?? 0);
            $inventory->move($ownItem->fresh(), $want - (float) $ownItem->fresh()->on_hand, 'count', null, 'Set on the product', $by);
        } elseif ($mode === 'link' && $linked) {
            RecipeLine::create(['menu_item_id' => $item->id, 'stock_item_id' => $linked->id, 'qty' => (float) ($d['per_sale'] ?? 1)]);
            $ownItem?->update(['active' => false]);
        } else {
            $ownItem?->update(['active' => false]);
        }
    }

    public function destroy(Restaurant $restaurant, MenuItem $item)
    {
        $this->mine($restaurant, $item);
        $name = $item->name;
        StockItem::where('menu_item_id', $item->id)->update(['active' => false]);
        if ($item->photo && ! MenuItem::where('photo', $item->photo)->where('id', '!=', $item->id)->exists()) {
            Storage::disk('public')->delete($item->photo);
        }
        $item->delete();
        return redirect()->route('app.products', $restaurant)->with('ok', $name . ' deleted.');
    }

    /** Copy a product: same details and collections, its own stock count starting at nothing. */
    public function duplicate(Restaurant $restaurant, MenuItem $item)
    {
        $this->mine($restaurant, $item);
        $copy = $item->replicate(['barcode']);
        $copy->name = mb_substr($item->name . ' (copy)', 0, 120);
        $copy->available = false;
        $copy->save();
        foreach ($item->collections as $c) {
            DB::table('collection_items')->insert(['collection_id' => $c->id, 'menu_item_id' => $copy->id, 'sort' => (int) DB::table('collection_items')->where('collection_id', $c->id)->max('sort') + 1]);
        }
        foreach ($item->recipe()->with('stockItem')->get() as $l) {
            if ($l->stockItem?->menu_item_id === $item->id) { continue; }
            RecipeLine::create(['menu_item_id' => $copy->id, 'stock_item_id' => $l->stock_item_id, 'qty' => $l->qty, 'option' => $l->option]);
        }
        return redirect()->route('app.products.edit', [$restaurant, $copy])->with('ok', 'Copied. It’s hidden until you tick Available.');
    }

    /** Ticked products from the list: add to or take out of a collection, show or hide. */
    public function bulk(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate(['items' => 'required|array|max:500', 'items.*' => 'integer', 'action' => 'required|in:add,remove,hide,show', 'collection_id' => 'nullable|integer']);
        $ids = $this->products($restaurant)->whereIn('id', $d['items'])->pluck('id');
        if (in_array($d['action'], ['add', 'remove'], true)) {
            $c = $restaurant->collections()->findOrFail((int) ($d['collection_id'] ?? 0));
            if ($d['action'] === 'add') {
                $n = (int) DB::table('collection_items')->where('collection_id', $c->id)->max('sort');
                foreach ($ids as $id) {
                    DB::table('collection_items')->insertOrIgnore(['collection_id' => $c->id, 'menu_item_id' => $id, 'sort' => ++$n]);
                }
            } else {
                DB::table('collection_items')->where('collection_id', $c->id)->whereIn('menu_item_id', $ids)->delete();
            }
            $msg = $ids->count() . ($ids->count() === 1 ? ' product ' : ' products ') . ($d['action'] === 'add' ? 'added to ' : 'taken out of ') . $c->name . '.';
        } else {
            Hampers::$busy = true;
            try { MenuItem::whereIn('id', $ids)->update(['available' => $d['action'] === 'show']); } finally { Hampers::$busy = false; }
            $msg = $ids->count() . ($ids->count() === 1 ? ' product ' : ' products ') . ($d['action'] === 'show' ? 'available again.' : 'marked sold out.');
        }
        Hampers::rebuild($restaurant->id);
        return back()->with('ok', $msg);
    }

    // ---- Collections ----------------------------------------------------------

    public function editCollection(Restaurant $restaurant, ?Collection $collection = null)
    {
        $collection ??= new Collection(['visible' => true]);
        if ($collection->exists) { $this->mineC($restaurant, $collection); }
        return view('app.collection', ['restaurant' => $restaurant, 'c' => $collection,
            'products' => $this->products($restaurant)->orderBy('name')->get(),
            'in' => $collection->exists ? $collection->products()->pluck('menu_items.id')->map(fn ($v) => (int) $v)->all() : []]);
    }

    /** The parts of a kit from the form: this business's own products (never the kit itself), each once, 1 to 99 of it. */
    public static function kitRows(Restaurant $r, string $json, ?int $self): array
    {
        $rows = json_decode($json, true);
        if (! is_array($rows)) { return []; }
        $out = [];
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0); $qty = max(1, min(99, (int) ($row['qty'] ?? 1)));
            if (! $id || $id === $self || isset($out[$id]) || ! MenuItem::where('restaurant_id', $r->id)->where('kind', 'product')->whereKey($id)->exists()) { continue; }
            $out[$id] = ['id' => $id, 'qty' => $qty];
        }
        return array_values($out);
    }

    /** Delete a picture file, unless another product, product picture or collection still uses it. */
    public static function dropFile(?string $path): void
    {
        if (! $path) { return; }
        $used = MenuItem::where('photo', $path)->exists() || \App\Models\ProductPhoto::where('path', $path)->exists()
            || Collection::where('photo', $path)->exists() || Collection::whereJsonContains('photos', $path)->exists();
        if (! $used) { Storage::disk('public')->delete($path); }
    }

    public function saveCollection(Request $request, Restaurant $restaurant, ?Collection $collection = null)
    {
        $collection ??= new Collection();
        if ($collection->exists) { $this->mineC($restaurant, $collection); }
        $d = $request->validate([
            'name' => 'required|string|max:80', 'description' => 'nullable|string|max:300', 'visible' => 'nullable|boolean',
            'items' => 'nullable|array', 'items.*' => 'integer',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:8192', 'remove_photo' => 'nullable|boolean', 'photo_layout' => 'nullable|in:main,grid',
            'photos' => 'nullable|array|max:12', 'photos.*' => 'image|mimes:jpg,jpeg,png,webp|max:8192',
            'remove_photos' => 'nullable|array', 'remove_photos.*' => 'integer',
        ]);
        $collection->fill(['name' => $d['name'], 'description' => $d['description'] ?? null, 'visible' => (bool) ($d['visible'] ?? false)]);
        if ($request->has('photo_layout')) { $collection->photo_layout = ($d['photo_layout'] ?? '') ?: null; }
        if (! $collection->exists) {
            $collection->restaurant_id = $restaurant->id;
            $collection->sort = (int) $restaurant->collections()->max('sort') + 1;
        }
        $gone = [];
        if (! empty($d['remove_photo']) && $collection->photo) { $gone[] = $collection->photo; $collection->photo = null; }
        if ($request->hasFile('photo') && ($path = app(MenuController::class)->storePhoto($request->file('photo')->getRealPath(), $restaurant))) {
            if ($collection->photo) { $gone[] = $collection->photo; }
            $collection->photo = $path;
        }
        // More pictures: the ones ticked to remove go; new ones are added after the rest.
        $more = array_values((array) $collection->photos);
        foreach ($d['remove_photos'] ?? [] as $k) { if (isset($more[(int) $k])) { $gone[] = $more[(int) $k]; unset($more[(int) $k]); } }
        $more = array_values($more);
        foreach (array_slice((array) $request->file('photos', []), 0, 12) as $file) {
            if ($path = app(MenuController::class)->storePhoto($file->getRealPath(), $restaurant)) { $more[] = $path; }
        }
        if (! $collection->photo && $more) { $collection->photo = array_shift($more); }
        $collection->photos = $more ?: null;
        $collection->save();
        foreach ($gone as $g) { self::dropFile($g); }
        if ($request->has('items_sent')) {
            $want = $this->products($restaurant)->whereIn('id', $d['items'] ?? [])->pluck('id')->map(fn ($v) => (int) $v)->all();
            $had = DB::table('collection_items')->where('collection_id', $collection->id)->pluck('menu_item_id')->map(fn ($v) => (int) $v)->all();
            DB::table('collection_items')->where('collection_id', $collection->id)->whereNotIn('menu_item_id', $want ?: [0])->delete();
            $n = (int) DB::table('collection_items')->where('collection_id', $collection->id)->max('sort');
            foreach (array_diff($want, $had) as $id) {
                DB::table('collection_items')->insert(['collection_id' => $collection->id, 'menu_item_id' => $id, 'sort' => ++$n]);
            }
        }
        Hampers::rebuild($restaurant->id);
        return redirect()->route('app.products', [$restaurant, 'tab' => 'collections'])->with('ok', $collection->name . ' saved.');
    }

    public function destroyCollection(Restaurant $restaurant, Collection $collection)
    {
        $this->mineC($restaurant, $collection);
        $name = $collection->name;
        if ($collection->photo) { Storage::disk('public')->delete($collection->photo); }
        $collection->delete();
        Hampers::rebuild($restaurant->id);
        return redirect()->route('app.products', [$restaurant, 'tab' => 'collections'])->with('ok', $name . ' deleted. Its products are still in your product list.');
    }

    /** Move a collection up or down the shop's tabs, or a product within a collection. */
    public function move(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate(['collection' => 'required|integer', 'item' => 'nullable|integer', 'dir' => 'required|in:up,down']);
        $c = $restaurant->collections()->findOrFail($d['collection']);
        if (! empty($d['item'])) {
            $rows = DB::table('collection_items')->join('menu_items', 'menu_items.id', '=', 'collection_items.menu_item_id')->where('collection_id', $c->id)
                ->orderBy('collection_items.sort')->orderBy('menu_items.name')->pluck('collection_items.menu_item_id')->map(fn ($v) => (int) $v)->all();
            $this->swap($rows, (int) $d['item'], $d['dir']);
            foreach ($rows as $i => $id) { DB::table('collection_items')->where('collection_id', $c->id)->where('menu_item_id', $id)->update(['sort' => $i]); }
            return redirect()->route('app.products.collections.edit', [$restaurant, $c])->with('ok', 'Moved.');
        }
        $rows = $restaurant->collections()->pluck('id')->map(fn ($v) => (int) $v)->all();
        $this->swap($rows, $c->id, $d['dir']);
        foreach ($rows as $i => $id) { Collection::where('id', $id)->update(['sort' => $i]); }
        Hampers::rebuild($restaurant->id);
        return redirect()->route('app.products', [$restaurant, 'tab' => 'collections']);
    }

    private function swap(array &$rows, int $id, string $dir): void
    {
        $i = array_search($id, $rows, true);
        $j = $dir === 'up' ? $i - 1 : $i + 1;
        if ($i !== false && isset($rows[$j])) { [$rows[$i], $rows[$j]] = [$rows[$j], $rows[$i]]; }
    }

    // ---- Shops ----------------------------------------------------------------------

    /** Make or change one of the business's online shops: a name, a line under it, and its collections. */
    public function saveShop(Request $request, Restaurant $restaurant, ?\App\Models\Shop $shop = null)
    {
        $shop ??= new \App\Models\Shop();
        if ($shop->exists) { abort_unless($shop->restaurant_id === $restaurant->id, 404); }
        $d = $request->validate(['name' => 'required|string|max:80', 'intro' => 'nullable|string|max:300', 'visible' => 'nullable|boolean',
            'collections' => 'nullable|array', 'collections.*' => 'integer',
            'collect_on' => 'nullable|boolean', 'delivery_on' => 'nullable|boolean', 'post_on' => 'nullable|boolean', 'post_price' => 'nullable|numeric|min:0|max:500',
            'post_free_over' => 'nullable|numeric|min:0|max:10000', 'post_note' => 'nullable|string|max:160',
            'notice_hours' => 'nullable|integer|min:0|max:720', 'days_ahead' => 'nullable|integer|min:0|max:90', 'basket_first' => 'nullable|integer|in:0,1,2,3', 'dispatch_cutoff' => 'nullable|date_format:H:i', 'dispatch_notice' => 'nullable|integer|min:0|max:60',
            'dispatch_blocks' => 'nullable|array', 'dispatch_blocks.*.from' => 'nullable|date', 'dispatch_blocks.*.to' => 'nullable|date', 'dispatch_blocks.*.note' => 'nullable|string|max:120', 'step_texts' => 'nullable|array', 'step_texts.*' => 'nullable|string|max:200', 'photo_layout' => 'nullable|in:main,grid']);
        if ($request->has('post_price') && empty($d['collect_on']) && empty($d['delivery_on']) && empty($d['post_on'])) {
            return back()->withInput()->withErrors(['collect_on' => 'Leave at least one of collection, delivery or post on, so customers can get their order.']);
        }
        $ids = $restaurant->collections()->whereIn('id', $d['collections'] ?? [])->pluck('id')->map(fn ($v) => (int) $v)->values()->all();
        $shop->fill(['name' => $d['name'], 'intro' => $d['intro'] ?? null, 'visible' => (bool) ($d['visible'] ?? false), 'collections' => $ids,
            'collect_on' => $request->has('post_price') ? (bool) ($d['collect_on'] ?? false) : ($shop->collect_on ?? true),
            'delivery_on' => $request->has('post_price') ? (bool) ($d['delivery_on'] ?? false) : ($shop->delivery_on ?? true),
            'post_on' => (bool) ($d['post_on'] ?? false),
            'post_pence' => (int) round(((float) ($d['post_price'] ?? 3.95)) * 100), 'post_free_over_pence' => (int) round(((float) ($d['post_free_over'] ?? 0)) * 100),
            'post_note' => ($d['post_note'] ?? '') ?: null,
            'notice_hours' => ($d['notice_hours'] ?? null) ?: null, 'days_ahead' => isset($d['days_ahead']) && $d['days_ahead'] !== '' ? (int) $d['days_ahead'] : null,
            'basket_first' => $request->has('basket_first') ? (int) $d['basket_first'] : (int) $shop->basket_first,
            'dispatch_cutoff' => $d['dispatch_cutoff'] ?? null,
            'dispatch_notice' => (int) ($d['dispatch_notice'] ?? 0),
            // Days or ranges with no dispatch: a blank "to" is that one day; "to" before "from" is put the right way round.
            'dispatch_blocks' => collect($d['dispatch_blocks'] ?? [])->filter(fn ($b) => ! empty($b['from']))->map(function ($b) {
                $f = \Carbon\Carbon::parse($b['from'])->format('Y-m-d'); $t = ! empty($b['to']) ? \Carbon\Carbon::parse($b['to'])->format('Y-m-d') : $f;
                if ($t < $f) { [$f, $t] = [$t, $f]; }
                return ['from' => $f, 'to' => $t, 'note' => trim((string) ($b['note'] ?? '')) ?: null];
            })->sortBy('from')->values()->all() ?: null,
            'step_texts' => $request->has('step_texts') ? (array_filter(array_map(fn ($x) => trim((string) $x), array_slice((array) ($d['step_texts'] ?? []), 0, 4, true))) ?: null) : $shop->step_texts,
            'photo_layout' => $d['photo_layout'] ?? ($shop->photo_layout ?: 'main')]);
        if (! $shop->exists) {
            $shop->restaurant_id = $restaurant->id;
            $shop->sort = (int) $restaurant->shops()->max('sort') + 1;
            $base = \Illuminate\Support\Str::slug($d['name']) ?: 'shop';
            $slug = $base; $n = 2;
            while ($restaurant->shops()->where('slug', $slug)->exists()) { $slug = $base . '-' . $n++; }
            $shop->slug = mb_substr($slug, 0, 60);
        }
        $shop->save();
        return redirect()->route('app.products', [$restaurant, 'tab' => 'shops'])->with('ok', $shop->name . ' saved.');
    }

    /** One click from the products page: switch on collection, so the shop gets a basket and checkout. */
    public function openCollection(Restaurant $restaurant)
    {
        abort_unless($restaurant->allows('ordering'), 403);
        $restaurant->settings = array_merge($restaurant->settings ?? [], ['collection_on' => true]);
        $restaurant->save();
        return back()->with('ok', 'Collection is on, so customers can now add to the basket and check out. Set the collection times in Online ordering.');
    }

    public function destroyShop(Restaurant $restaurant, \App\Models\Shop $shop)
    {
        abort_unless($shop->restaurant_id === $restaurant->id, 404);
        $shop->delete();
        return redirect()->route('app.products', [$restaurant, 'tab' => 'shops'])->with('ok', $shop->name . ' deleted. Its products and collections are still there.');
    }

    // ---- Discount codes ----------------------------------------------------------------

    public function saveDiscount(Request $request, Restaurant $restaurant, ?\App\Models\DiscountCode $code = null)
    {
        $code ??= new \App\Models\DiscountCode();
        if ($code->exists) { abort_unless($code->restaurant_id === $restaurant->id, 404); }
        $d = $request->validate([
            'code' => 'required|string|max:30', 'kind' => 'required|in:percent,amount,free_post', 'value' => 'nullable|numeric|min:0|max:10000',
            'min_spend' => 'nullable|numeric|min:0|max:10000', 'starts_on' => 'nullable|date', 'ends_on' => 'nullable|date|after_or_equal:starts_on',
            'max_uses' => 'nullable|integer|min:1|max:1000000', 'once_per_customer' => 'nullable|boolean', 'applies' => 'required|in:all,shops,takeaway',
            'shop_ids' => 'nullable|array', 'shop_ids.*' => 'integer', 'active' => 'nullable|boolean', 'note' => 'nullable|string|max:200',
        ]);
        $clean = \App\Models\DiscountCode::clean($d['code']);
        if (strlen($clean) < 3) { return back()->withInput()->withErrors(['code' => 'Make the code at least 3 letters or numbers, like XMAS10.']); }
        if (\App\Models\DiscountCode::where('restaurant_id', $restaurant->id)->where('code', $clean)->where('id', '!=', $code->id ?: 0)->exists()) {
            return back()->withInput()->withErrors(['code' => 'You already have a code ' . $clean . '.']);
        }
        if ($d['kind'] === 'percent' && ((float) ($d['value'] ?? 0) <= 0 || (float) $d['value'] > 100)) { return back()->withInput()->withErrors(['value' => 'A percentage between 1 and 100.']); }
        $code->fill([
            'code' => $clean, 'kind' => $d['kind'],
            'value' => $d['kind'] === 'percent' ? (int) $d['value'] : ($d['kind'] === 'amount' ? (int) round(((float) ($d['value'] ?? 0)) * 100) : 0),
            'min_spend_pence' => (int) round(((float) ($d['min_spend'] ?? 0)) * 100), 'starts_on' => $d['starts_on'] ?? null, 'ends_on' => $d['ends_on'] ?? null,
            'max_uses' => $d['max_uses'] ?? null, 'once_per_customer' => (bool) ($d['once_per_customer'] ?? false), 'applies' => $d['applies'],
            'shop_ids' => $d['applies'] === 'shops' ? $restaurant->shops()->whereIn('id', $d['shop_ids'] ?? [])->pluck('id')->map(fn ($v) => (int) $v)->values()->all() : null,
            'active' => (bool) ($d['active'] ?? false), 'note' => $d['note'] ?? null,
        ]);
        if (! $code->exists) { $code->restaurant_id = $restaurant->id; }
        $code->save();
        return redirect()->route('app.products', [$restaurant, 'tab' => 'discounts'])->with('ok', 'Code ' . $code->code . ' saved.');
    }

    public function destroyDiscount(Restaurant $restaurant, \App\Models\DiscountCode $code)
    {
        abort_unless($code->restaurant_id === $restaurant->id, 404);
        $code->delete();
        return redirect()->route('app.products', [$restaurant, 'tab' => 'discounts'])->with('ok', 'Code ' . $code->code . ' deleted.');
    }

    /** Show or hide a customer's review. */
    public function review(Request $request, Restaurant $restaurant, \App\Models\ProductReview $review)
    {
        abort_unless($review->restaurant_id === $restaurant->id, 404);
        $d = $request->validate(['status' => 'required|in:shown,hidden']);
        $review->update(['status' => $d['status']]);
        return back()->with('ok', $d['status'] === 'shown' ? 'Review shown in your shop.' : 'Review hidden.');
    }

    // ---- Inventory and settings ---------------------------------------------------------

    /** Stock for everything in the shop: each product (and each size) with its count, to count or receive. */
    public function inventory(Request $request, Restaurant $restaurant)
    {
        $rows = collect();
        foreach ($this->products($restaurant)->where('kind', 'product')->with('recipe.stockItem', 'collections')->orderBy('name')->get() as $p) {
            $lines = $p->recipe->filter(fn ($l) => $l->stockItem);
            if ($lines->isEmpty()) {
                $rows->push(['p' => $p, 'size' => null, 'item' => null, 'mode' => 'none', 'per' => null]);
                continue;
            }
            foreach ($lines->unique('stock_item_id') as $l) {
                $own = $l->stockItem->menu_item_id === $p->id;
                $rows->push(['p' => $p, 'size' => $l->option, 'item' => $l->stockItem, 'mode' => $own ? 'own' : 'link', 'per' => (float) $l->qty]);
            }
        }
        if ($request->query('show') === 'low') {
            $rows = $rows->filter(fn ($x) => $x['item'] && $x['item']->track !== false && (float) $x['item']->on_hand <= (float) $x['item']->par)->values();
        }
        $value = $rows->filter(fn ($x) => $x['mode'] === 'own')->sum(fn ($x) => max(0, (float) $x['item']->on_hand) * (int) ($x['p']->price_pence ?? 0));
        return view('app.shop-inventory', ['restaurant' => $restaurant, 'rows' => $rows, 'value' => (int) $value]);
    }

    /** Count, receive or write off stock for one shop stock item. */
    public function adjust(Request $request, Restaurant $restaurant, StockItem $item, Inventory $inventory)
    {
        abort_unless($item->restaurant_id === $restaurant->id, 404);
        $d = $request->validate(['how' => 'required|in:count,delivery,waste', 'qty' => 'required|numeric|min:0|max:1000000']);
        $q = (float) $d['qty'];
        $change = match ($d['how']) { 'count' => $q - (float) $item->on_hand, 'delivery' => $q, 'waste' => -$q };
        $inventory->move($item, $change, $d['how'], null, null, auth()->user()?->name);
        \App\Support\Hampers::rebuild($restaurant->id);
        return back()->with('ok', $item->name . ': ' . rtrim(rtrim(number_format((float) $item->fresh()->on_hand, 2), '0'), '.') . ' in stock now.');
    }

    public function settings(Restaurant $restaurant)
    {
        return view('app.shop-settings', ['restaurant' => $restaurant, 's' => fn ($k, $def = true) => $restaurant->setting($k) ?? $def]);
    }

    public function saveSettings(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate(['shop_notify_email' => 'nullable|email|max:190', 'shop_terms' => 'nullable|string|max:3000', 'shop_returns' => 'nullable|string|max:3000']);
        $restaurant->settings = array_merge($restaurant->settings ?? [], [
            'shop_remind' => $request->boolean('shop_remind'), 'shop_alerts' => $request->boolean('shop_alerts'), 'shop_reviews' => $request->boolean('shop_reviews'),
            'shop_related' => $request->boolean('shop_related'), 'shop_notify_email' => ($d['shop_notify_email'] ?? '') ?: null,
            'shop_terms' => ($d['shop_terms'] ?? '') ?: null, 'shop_returns' => ($d['shop_returns'] ?? '') ?: null,
        ]);
        $restaurant->save();
        return back()->with('ok', 'Shop settings saved.');
    }

    // ---- Helpers ----------------------------------------------------------------

    private function products(Restaurant $r)
    {
        return MenuItem::where('restaurant_id', $r->id)->whereIn('kind', ['product', 'hamper']);
    }

    private function mine(Restaurant $r, MenuItem $item): void
    {
        abort_unless($item->restaurant_id === $r->id && $item->isProduct(), 404);
    }

    private function mineC(Restaurant $r, Collection $c): void
    {
        abort_unless($c->restaurant_id === $r->id, 404);
    }
}
