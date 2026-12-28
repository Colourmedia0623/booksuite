<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\MenuSection;
use App\Models\Restaurant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** The restaurant's menus: sections, dishes, prices, dietary labels, allergens and options. */
class MenuController extends Controller
{
    public function index(Request $request, Restaurant $restaurant)
    {
        $menus = $restaurant->menus()->where('kind', '!=', 'products')->get(); // products have their own page
        $menu = $menus->firstWhere('id', (int) $request->query('menu')) ?? $menus->first();
        $menu?->load('sections.items');
        $others = $menu ? MenuItem::where('restaurant_id', $restaurant->id)->with('section.menu')->get()
            ->filter(fn ($i) => $i->section && $i->section->menu && $i->section->menu_id !== $menu->id && ! $i->isProduct())
            ->sortBy(fn ($i) => sprintf('%05d-%05d-%05d', $i->section->menu->sort, $i->section->sort, $i->sort))
            ->groupBy(fn ($i) => $i->section->menu->name . ' · ' . $i->section->name) : collect();
        return view('app.menu', ['menus' => $menus, 'menu' => $menu, 'others' => $others, 'allSections' => $this->sections($restaurant, false)]);
    }

    /** Pictures or a video beside the public menu (Photo beside the menu layout). Without any, the menu page uses the business's Design photos. */
    public function media(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate([
            'menu_hero_photos' => 'nullable|array|max:8', 'menu_hero_photos.*' => 'file|mimes:jpg,jpeg,png,webp|max:8192',
            'menu_hero_remove' => 'nullable|array', 'menu_hero_remove.*' => 'string',
            'menu_hero_order' => 'nullable|array', 'menu_hero_order.*' => 'string',
            'menu_hero_video' => 'nullable|file|mimetypes:video/mp4,video/webm,video/quicktime|max:40960',
            'remove_menu_hero_video' => 'nullable|boolean',
            'menu_hero_instagram' => 'nullable|string|max:300',
            'menu_hero_focus' => 'nullable|array', 'menu_hero_focus.*' => ['nullable', 'regex:/^\d{1,3}(\.\d+)? \d{1,3}(\.\d+)?$/'],
        ], ['menu_hero_photos.*.mimes' => 'Photos must be JPG, PNG or WebP images.', 'menu_hero_photos.*.max' => 'Each photo must be 8MB or smaller.',
            'menu_hero_video.mimetypes' => 'The video must be an MP4, WebM or MOV file.', 'menu_hero_video.max' => 'The video must be 40MB or smaller.']);
        $s = $restaurant->settings ?? [];
        $ig = \App\Support\InstagramPost::normalise($d['menu_hero_instagram'] ?? null);
        if (trim((string) ($d['menu_hero_instagram'] ?? '')) !== '' && ! $ig) {
            return back()->withErrors(['menu_hero_instagram' => __('That doesn’t look like a link to an Instagram post. Open the post, choose Copy link, and paste it here.')])->withInput();
        }
        $s['menu_hero_instagram'] = (string) $ig;
        $disk = \Illuminate\Support\Facades\Storage::disk('public');
        $pics = array_values(array_filter((array) ($s['menu_hero_photos'] ?? [])));
        $order = array_values(array_filter((array) ($d['menu_hero_order'] ?? []), fn ($p) => in_array($p, $pics, true)));
        if ($order) {
            $pics = array_values(array_unique(array_merge($order, $pics)));
        }
        foreach ((array) ($d['menu_hero_remove'] ?? []) as $p) {
            if (in_array($p, $pics, true)) {
                $disk->delete($p);
                $pics = array_values(array_diff($pics, [$p]));
            }
        }
        foreach ((array) $request->file('menu_hero_photos', []) as $f) {
            if (count($pics) < 8) {
                $pics[] = $f->store('brand/' . $restaurant->id . '/menu', 'public');
            }
        }
        $s['menu_hero_photos'] = $pics;
        if ($request->boolean('remove_menu_hero_video') && ! empty($s['menu_hero_video'])) {
            $disk->delete($s['menu_hero_video']);
            $s['menu_hero_video'] = '';
        }
        if ($request->hasFile('menu_hero_video')) {
            if (! empty($s['menu_hero_video'])) {
                $disk->delete($s['menu_hero_video']);
            }
            $s['menu_hero_video'] = $request->file('menu_hero_video')->store('brand/' . $restaurant->id . '/menu', 'public');
        }
        // Where each picture should stay in view ("x y" in percent), keyed by its path; '_video' for the video.
        $focus = [];
        foreach ((array) ($d['menu_hero_focus'] ?? []) as $k => $v) {
            if ($v && (in_array($k, $pics, true) || ($k === '_video' && ! empty($s['menu_hero_video'])))) {
                [$x, $y] = array_map(fn ($n) => max(0, min(100, round((float) $n))), explode(' ', $v));
                $focus[$k] = $x . ' ' . $y;
            }
        }
        $s['menu_hero_focus'] = $focus;
        $restaurant->settings = $s;
        $restaurant->save();
        return back()->with('ok', 'Menu page pictures saved.');
    }

    /** How the public menu page looks: the venue's photo beside the menu (default), or a plain card. */
    public function layout(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate(['menu_layout' => 'required|in:wide,modern,classic']);
        $restaurant->settings = array_merge($restaurant->settings ?? [], ['menu_layout' => $d['menu_layout']]);
        $restaurant->save();
        return back()->with('ok', 'Menu page layout saved.');
    }

    /** First menu, with the usual sections to start from. */
    public function starter(Restaurant $restaurant)
    {
        $m = $this->newMenu($restaurant, 'Main menu');
        foreach (['Starters', 'Mains', 'Sides', 'Desserts'] as $i => $name) {
            $m->sections()->create(['name' => $name, 'sort' => $i]);
        }
        return redirect()->route('app.menu', [$restaurant, 'menu' => $m->id])->with('ok', 'Menu started. Add your dishes to each section.');
    }

    public function storeMenu(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate(['name' => 'required|string|max:80']);
        $m = $this->newMenu($restaurant, $d['name']);
        return redirect()->route('app.menu', [$restaurant, 'menu' => $m->id])->with('ok', $m->name . ' added.');
    }

    public function updateMenu(Request $request, Restaurant $restaurant, Menu $menu)
    {
        abort_unless($menu->restaurant_id === $restaurant->id, 404);
        $d = $request->validate(['name' => 'required|string|max:80', 'note' => 'nullable|string|max:200', 'visible' => 'nullable|boolean', 'is_set' => 'nullable|boolean', 'set_price' => 'nullable|numeric|min:0|max:1000']);
        $menu->update([
            'name' => $d['name'], 'note' => $d['note'] ?? null, 'visible' => (bool) ($d['visible'] ?? false),
            'is_set' => (bool) ($d['is_set'] ?? false), 'set_price_pence' => ! empty($d['is_set']) && ! empty($d['set_price']) ? (int) round($d['set_price'] * 100) : null,
        ]);
        return back()->with('ok', 'Menu saved.');
    }

    public function destroyMenu(Restaurant $restaurant, Menu $menu)
    {
        abort_unless($menu->restaurant_id === $restaurant->id, 404);
        foreach ($restaurant->menuItems()->whereIn('menu_section_id', $menu->sections()->pluck('id'))->whereNotNull('photo')->pluck('photo') as $p) {
            Storage::disk('public')->delete($p);
        }
        $menu->delete();
        return redirect()->route('app.menu', $restaurant)->with('ok', 'Menu deleted.');
    }

    public function storeSection(Request $request, Restaurant $restaurant, Menu $menu)
    {
        abort_unless($menu->restaurant_id === $restaurant->id, 404);
        $d = $request->validate(['name' => 'required|string|max:80']);
        $menu->sections()->create(['name' => $d['name'], 'sort' => (int) $menu->sections()->max('sort') + 1]);
        return back()->with('ok', $d['name'] . ' added.');
    }

    public function updateSection(Request $request, Restaurant $restaurant, MenuSection $section)
    {
        $this->own($restaurant, $section);
        $d = $request->validate(['name' => 'required|string|max:80', 'note' => 'nullable|string|max:200', 'photo' => 'nullable|file|max:8192', 'remove_photo' => 'nullable|boolean']);
        $section->fill(['name' => $d['name'], 'note' => $d['note'] ?? null]);
        if (! empty($d['remove_photo']) && $section->photo) {
            Storage::disk('public')->delete($section->photo);
            $section->photo = null;
        }
        if ($request->hasFile('photo')) {
            $path = $this->storePhoto($request->file('photo')->getRealPath(), $restaurant);
            if (! $path) {
                return back()->withErrors(['photo' => 'That photo couldn’t be used. Please choose a JPEG, PNG or WebP picture.']);
            }
            if ($section->photo) { Storage::disk('public')->delete($section->photo); }
            $section->photo = $path;
        }
        $section->save();
        return back()->with('ok', 'Section saved.');
    }

    public function destroySection(Restaurant $restaurant, MenuSection $section)
    {
        $this->own($restaurant, $section);
        foreach ($section->items()->whereNotNull('photo')->pluck('photo') as $p) {
            Storage::disk('public')->delete($p);
        }
        $section->delete();
        return back()->with('ok', 'Section deleted.');
    }

    public function createItem(Request $request, Restaurant $restaurant)
    {
        $section = MenuSection::with('menu')->findOrFail((int) $request->query('section'));
        $this->own($restaurant, $section);
        if ($section->menu->kind === 'products') {
            return redirect()->route('app.products.create', [$restaurant, 'kind' => $request->query('kind')]);
        }
        $kind = $section->menu->kind === 'products' ? ($request->query('kind') === 'hamper' ? 'hamper' : 'product') : 'dish';
        return view('app.menu-item', ['item' => new MenuItem(['menu_section_id' => $section->id, 'kind' => $kind, 'vat_rate' => $kind === 'dish' ? null : (float) ($restaurant->setting('tax_default_product') ?? 0), 'hamper_size' => $kind === 'hamper' ? 5 : null, 'available' => true, 'on_menu_page' => true, 'takeaway' => true]), 'section' => $section, 'sections' => $this->sections($restaurant, $kind !== 'dish')]);
    }

    public function editItem(Restaurant $restaurant, MenuItem $item)
    {
        abort_unless($item->restaurant_id === $restaurant->id, 404);
        if ($item->isProduct()) {
            return redirect()->route('app.products.edit', [$restaurant, $item]);
        }
        return view('app.menu-item', ['item' => $item, 'section' => $item->section()->with('menu')->first(), 'sections' => $this->sections($restaurant, $item->isProduct())]);
    }

    public function saveItem(Request $request, Restaurant $restaurant, ?MenuItem $item = null)
    {
        $item ??= new MenuItem();
        if ($item->exists) {
            abort_unless($item->restaurant_id === $restaurant->id, 404);
        }
        $d = $request->validate([
            'menu_section_id' => 'required|integer',
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:1000',
            'price' => 'nullable|numeric|min:0|max:10000',
            'dietary' => 'array',
            'dietary.*' => 'in:' . implode(',', array_keys(MenuItem::DIETARY)),
            'allergens' => 'array',
            'allergens.*' => 'in:' . implode(',', array_keys(MenuItem::ALLERGENS)),
            'options' => 'nullable|string|max:3000',
            'kcal' => 'nullable|integer|min:0|max:9999',
            'vat_rate' => 'nullable|in:' . implode(',', array_keys(\App\Support\Region::of($restaurant)['rates'])),
            'course' => 'nullable|in:0,1,2,3,9',
            'available' => 'nullable|boolean', 'on_menu_page' => 'nullable|boolean', 'takeaway' => 'nullable|boolean',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:8192',
            'remove_photo' => 'nullable|boolean',
            'kind' => 'nullable|in:dish,product,hamper',
            'barcode' => 'nullable|string|max:40|regex:/^[A-Za-z0-9\-]+$/',
            'hamper_size' => 'nullable|integer|min:1|max:40',
            'hamper_fill' => 'nullable|array', 'hamper_fill.*' => 'integer',
        ], ['barcode.regex' => 'A barcode is letters and numbers only.']);
        // Heat is one level at most: the Heat buttons on the form, or the first heat label sent.
        $heatKeys = array_keys(MenuItem::HEAT);
        $heat = $request->has('heat') ? (isset(MenuItem::HEAT[(string) $request->input('heat')]) ? (string) $request->input('heat') : null) : (array_values(array_intersect($d['dietary'] ?? [], $heatKeys))[0] ?? null);
        $diet = array_values(array_merge(array_diff($d['dietary'] ?? [], $heatKeys), $heat ? [$heat] : []));
        $section = MenuSection::with('menu')->findOrFail($d['menu_section_id']);
        $this->own($restaurant, $section);
        $isNew = ! $item->exists;
        // Products live in the products menu; dishes everywhere else.
        $kind = $section->menu->kind === 'products' ? (($d['kind'] ?? $item->kind) === 'hamper' ? 'hamper' : 'product') : 'dish';
        $fillIds = $kind === 'hamper' ? MenuSection::where('menu_id', $section->menu_id)->whereIn('id', $d['hamper_fill'] ?? [])->pluck('id')->map(fn ($v) => (int) $v)->values()->all() : null;
        $item->fill([
            'kind' => $kind,
            'barcode' => $kind === 'dish' ? null : (($d['barcode'] ?? '') ?: null),
            'hamper_size' => $kind === 'hamper' ? (int) ($d['hamper_size'] ?? 5) : null,
            'hamper_fill' => $fillIds,
            'menu_section_id' => $section->id,
            'name' => $d['name'],
            'description' => $d['description'] ?? null,
            'price_pence' => isset($d['price']) && $d['price'] !== '' ? MenuItem::grossFromEntry($restaurant, (float) $d['price'], (float) ($d['vat_rate'] ?? \App\Support\Region::of($restaurant)['rate'])) : null,
            'dietary' => $diet,
            'allergens' => array_values($d['allergens'] ?? []),
            'options' => MenuItem::parseOptions($d['options'] ?? ''),
            'kcal' => $d['kcal'] ?? null,
            'vat_rate' => (float) ($d['vat_rate'] ?? \App\Support\Region::of($restaurant)['rate']),
            'course' => (int) ($d['course'] ?? 0),
            'available' => (bool) ($d['available'] ?? false),
            'on_menu_page' => (bool) ($d['on_menu_page'] ?? false),
            'takeaway' => (bool) ($d['takeaway'] ?? false),
        ]);
        if ($isNew) {
            $item->restaurant_id = $restaurant->id;
            $item->sort = (int) $section->items()->max('sort') + 1;
        }
        if (! empty($d['remove_photo']) && $item->photo) {
            Storage::disk('public')->delete($item->photo);
            $item->photo = null;
        }
        if ($request->hasFile('photo')) {
            $path = $this->storePhoto($request->file('photo')->getRealPath(), $restaurant);
            if ($path) {
                if ($item->photo) {
                    Storage::disk('public')->delete($item->photo);
                }
                $item->photo = $path;
            }
        }
        $item->save();
        $back = $kind === 'dish' ? route('app.menu', [$restaurant, 'menu' => $section->menu_id]) . '#section-' . $section->id : route('app.products', $restaurant) . '#cat-' . $section->id;
        if ($request->input('next') === 'another') {
            return redirect()->route('app.menu.items.create', [$restaurant, 'section' => $section->id])->with('ok', $item->name . ' saved. Add the next one.');
        }
        return redirect($back)->with('ok', $item->name . ' saved.');
    }

    public function destroyItem(Restaurant $restaurant, MenuItem $item)
    {
        abort_unless($item->restaurant_id === $restaurant->id, 404);
        $menuId = $item->section?->menu_id;
        if ($item->photo) {
            Storage::disk('public')->delete($item->photo);
        }
        $product = $item->isProduct();
        $item->delete();
        if ($product) {
            return redirect()->route('app.products', $restaurant)->with('ok', 'Product deleted.');
        }
        return redirect()->route('app.menu', [$restaurant, 'menu' => $menuId])->with('ok', 'Dish deleted.');
    }

    /** Sold out / back on: any staff member can do this during service. */
    public function toggleItem(Request $request, Restaurant $restaurant, MenuItem $item)
    {
        abort_unless($item->restaurant_id === $restaurant->id, 404);
        $item->update(['available' => ! $item->available]);
        if ($request->wantsJson()) {
            return response()->json(['available' => $item->available]);
        }
        return back()->with('ok', $item->name . ($item->available ? ' is back on.' : ' is marked sold out.'));
    }

    /** Move a menu, section or dish up or down one place. */
    public function move(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate(['type' => 'required|in:menu,section,item', 'id' => 'required|integer', 'dir' => 'required|in:up,down']);
        [$row, $siblings] = match ($d['type']) {
            'menu' => [$m = $restaurant->menus()->findOrFail($d['id']), $restaurant->menus()->get()],
            'section' => [$s = MenuSection::with('menu')->findOrFail($d['id']), $s->menu->restaurant_id === $restaurant->id ? $s->menu->sections()->get() : abort(404)],
            'item' => [$i = $restaurant->menuItems()->findOrFail($d['id']), $i->section->items()->get()],
        };
        $list = $siblings->values();
        $pos = $list->search(fn ($x) => $x->id === $row->id);
        $swap = $d['dir'] === 'up' ? $pos - 1 : $pos + 1;
        if ($swap >= 0 && $swap < $list->count()) {
            $tmp = $list[$swap];
            $list[$swap] = $list[$pos];
            $list[$pos] = $tmp;
        }
        foreach ($list as $n => $x) {
            if ($x->sort !== $n) {
                $x->forceFill(['sort' => $n])->save();
            }
        }
        return back();
    }

    private function newMenu(Restaurant $r, string $name): Menu
    {
        $m = new Menu(['name' => $name, 'visible' => true, 'sort' => (int) $r->menus()->max('sort') + 1]);
        $m->restaurant_id = $r->id;
        $m->save();
        return $m;
    }

    /** Put copies of existing dishes into a section: price, options, allergens, photo and stock recipe come too. */
    public function copyItems(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate(['items' => 'required|array|min:1|max:200', 'items.*' => 'integer', 'section_id' => 'required|integer'], ['items.required' => 'Tick at least one dish to add.']);
        $section = MenuSection::with('menu')->findOrFail($d['section_id']);
        $this->own($restaurant, $section);
        $items = MenuItem::where('restaurant_id', $restaurant->id)->whereIn('id', $d['items'])->with('recipe')->get();
        $sort = (int) $section->items()->max('sort');
        $n = 0;
        DB::transaction(function () use ($items, $section, $restaurant, &$sort, &$n) {
            foreach ($items as $src) {
                $copy = $src->replicate(['photo']);
                $copy->restaurant_id = $restaurant->id;
                $copy->menu_section_id = $section->id;
                $copy->sort = ++$sort;
                // Copied into the product categories it's a product; into a menu, a dish.
                $copy->kind = $section->menu->kind === 'products' ? ($src->kind === 'hamper' ? 'hamper' : 'product') : 'dish';
                if ($copy->kind === 'dish') { $copy->barcode = null; $copy->hamper_size = null; $copy->hamper_fill = null; }
                if ($src->photo && Storage::disk('public')->exists($src->photo)) {
                    $ext = pathinfo($src->photo, PATHINFO_EXTENSION) ?: 'jpg';
                    $path = 'menu/' . $restaurant->id . '/' . Str::random(24) . '.' . $ext;
                    Storage::disk('public')->copy($src->photo, $path);
                    $copy->photo = $path;
                }
                $copy->save();
                foreach ($src->recipe as $line) {
                    $l = $line->replicate();
                    $l->menu_item_id = $copy->id;
                    $l->save();
                }
                $n++;
            }
        });
        return redirect()->route('app.menu', [$restaurant, 'menu' => $section->menu_id])->withFragment('section-' . $section->id)
            ->with('ok', $n === 1 ? $items->first()->name . ' added to ' . $section->menu->name . ' › ' . $section->name . '.' : $n . ' dishes added to ' . $section->menu->name . ' › ' . $section->name . '.');
    }

    private function own(Restaurant $r, MenuSection $section): void
    {
        abort_unless($section->menu && $section->menu->restaurant_id === $r->id, 404);
    }

    /** Sections to choose from: dishes' menus, or the product categories. */
    private function sections(Restaurant $r, ?bool $products = null)
    {
        $menus = $r->menus()->when($products !== null, fn ($q) => $products ? $q->where('kind', 'products') : $q->where('kind', '!=', 'products'));
        return MenuSection::with('menu')->whereIn('menu_id', $menus->pluck('id'))->get()->sortBy(fn ($s) => sprintf('%05d-%05d', $s->menu->sort, $s->sort));
    }

    /** Resizes to at most 1400px, strips camera data, saves as JPEG. */
    public function storePhoto(string $file, Restaurant $r): ?string
    {
        $info = @getimagesize($file);
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) || $info[0] * $info[1] > 40_000_000) {
            return null;
        }
        $src = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($file),
            IMAGETYPE_PNG => @imagecreatefrompng($file),
            IMAGETYPE_WEBP => @imagecreatefromwebp($file),
        };
        if (! $src) {
            return null;
        }
        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $o = (int) (@exif_read_data($file)['Orientation'] ?? 1);
            $src = match ($o) { 3 => imagerotate($src, 180, 0), 6 => imagerotate($src, -90, 0), 8 => imagerotate($src, 90, 0), default => $src };
        }
        $w = imagesx($src); $h = imagesy($src);
        $scale = min(1, 1400 / max($w, $h));
        $nw = (int) round($w * $scale); $nh = (int) round($h * $scale);
        $dst = imagecreatetruecolor($nw, $nh);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        $path = 'menu/' . $r->id . '/' . Str::random(24) . '.jpg';
        ob_start();
        imagejpeg($dst, null, 82);
        Storage::disk('public')->put($path, ob_get_clean());
        imagedestroy($src);
        imagedestroy($dst);
        return $path;
    }
}
