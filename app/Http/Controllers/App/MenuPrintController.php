<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\MenuPrint;
use App\Models\Restaurant;
use Illuminate\Http\Request;

/** Printable menus: built from the dishes in a menu, styled from one of the templates. */
class MenuPrintController extends Controller
{
    public function index(Restaurant $restaurant)
    {
        return view('app.menu-prints', ['prints' => $restaurant->menuPrints()->with('menu')->latest('updated_at')->get(), 'menus' => $restaurant->menus()->get()]);
    }

    public function store(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate(['menu_id' => 'required|integer', 'template' => 'required|in:' . implode(',', array_keys(MenuPrint::TEMPLATES))]);
        $menu = $restaurant->menus()->findOrFail($d['menu_id']);
        $p = new MenuPrint(['menu_id' => $menu->id, 'name' => $menu->name . ' · ' . MenuPrint::TEMPLATES[$d['template']]['name'], 'template' => $d['template'], 'design' => []]);
        $p->restaurant_id = $restaurant->id;
        $p->save();
        return redirect()->route('app.menu.prints.edit', [$restaurant, $p]);
    }

    public function edit(Restaurant $restaurant, MenuPrint $print)
    {
        $this->own($restaurant, $print);
        $print->load('menu.sections');
        return view('app.menu-print-edit', ['p' => $print, 'd' => MenuPrint::designFor($print->template, $print->design ?? [], $restaurant, $print->menu), 'menus' => $restaurant->menus()->get()]);
    }

    public function update(Request $request, Restaurant $restaurant, MenuPrint $print)
    {
        $this->own($restaurant, $print);
        $data = $this->changes($request);
        $menuId = $request->integer('menu_id');
        if ($menuId && $restaurant->menus()->whereKey($menuId)->exists()) {
            $print->menu_id = $menuId;
        }
        $template = array_key_exists($request->input('template'), MenuPrint::TEMPLATES) ? $request->input('template') : $print->template;
        if ($request->boolean('reset')) {
            $data = []; // back to the template's own look, keeping the menu
        }
        $print->fill(['name' => mb_substr((string) $request->input('name', $print->name), 0, 80) ?: $print->name, 'template' => $template, 'design' => $data])->save();
        return back()->with('ok', $request->boolean('reset') ? 'Back to the ' . MenuPrint::TEMPLATES[$template]['name'] . ' template.' : 'Saved.');
    }

    /** The printable page. With ?live=…, shows unsaved changes for the editor preview. */
    public function show(Request $request, Restaurant $restaurant, MenuPrint $print)
    {
        $this->own($restaurant, $print);
        $template = $print->template;
        $changes = $print->design ?? [];
        if ($request->filled('live')) {
            $live = json_decode((string) $request->query('live'), true) ?: [];
            if (array_key_exists($live['template'] ?? '', MenuPrint::TEMPLATES)) {
                $template = $live['template'];
            }
            $changes = $this->clean($live);
        }
        $menu = $print->menu()->with('sections.items')->first();
        $d = MenuPrint::designFor($template, $changes, $restaurant, $menu);
        $sections = $menu ? $menu->sections->filter(fn ($s) => (! $d['sections'] || in_array($s->id, array_map('intval', $d['sections']), true)) && $s->items->filter(fn ($i) => $d['show_soldout'] || $i->available)->isNotEmpty()) : collect();
        return view('app.menu-print', ['p' => $print, 'menu' => $menu, 'd' => $d, 'sections' => $sections, 'r' => $restaurant, 'live' => $request->filled('live')]);
    }

    /** Signed link anyone can open, e.g. to send to a print shop. */
    public function shared(Request $request, MenuPrint $print)
    {
        $restaurant = $print->restaurant;
        $menu = $print->menu()->with('sections.items')->first();
        $d = MenuPrint::designFor($print->template, $print->design ?? [], $restaurant, $menu);
        $sections = $menu ? $menu->sections->filter(fn ($s) => (! $d['sections'] || in_array($s->id, array_map('intval', $d['sections']), true)) && $s->items->filter(fn ($i) => $d['show_soldout'] || $i->available)->isNotEmpty()) : collect();
        return response()->view('app.menu-print', ['p' => $print, 'menu' => $menu, 'd' => $d, 'sections' => $sections, 'r' => $restaurant, 'live' => true, 'shared' => true])->header('X-Robots-Tag', 'noindex');
    }

    public static function shareUrl(MenuPrint $p): string
    {
        return \Illuminate\Support\Facades\URL::signedRoute('public.menu.print', ['print' => $p->id]);
    }

    public function duplicate(Restaurant $restaurant, MenuPrint $print)
    {
        $this->own($restaurant, $print);
        $copy = $print->replicate();
        $copy->name = mb_substr($print->name . ' (copy)', 0, 80);
        $copy->save();
        return redirect()->route('app.menu.prints.edit', [$restaurant, $copy])->with('ok', 'Copied.');
    }

    public function destroy(Restaurant $restaurant, MenuPrint $print)
    {
        $this->own($restaurant, $print);
        $print->delete();
        return redirect()->route('app.menu.prints', $restaurant)->with('ok', 'Design deleted.');
    }

    private function changes(Request $request): array
    {
        return $this->clean($request->all());
    }

    /** Only known settings, with text trimmed to sensible lengths. */
    private function clean(array $in): array
    {
        $out = [];
        foreach (['title' => 80, 'subtitle' => 120, 'intro' => 600, 'footer' => 300, 'word' => 30, 'word2' => 30] as $k => $max) {
            if (array_key_exists($k, $in)) {
                $out[$k] = mb_substr(strip_tags((string) $in[$k]), 0, $max);
            }
        }
        foreach (['bg', 'ink', 'accent', 'head', 'body', 'display', 'paper', 'align', 'price', 'rule', 'frame', 'case', 'title_style', 'deco', 'dishcase'] as $k) {
            if (isset($in[$k]) && is_string($in[$k]) && preg_match('/^[#\w-]{1,20}$/', $in[$k])) {
                $out[$k] = $in[$k];
            }
        }
        foreach (['columns', 'size'] as $k) {
            if (isset($in[$k])) {
                $out[$k] = (int) $in[$k];
            }
        }
        foreach (['landscape', 'show_desc', 'show_prices', 'show_currency', 'show_diet', 'show_allergens', 'show_kcal', 'show_notice', 'show_soldout'] as $k) {
            if (array_key_exists($k, $in)) {
                $out[$k] = filter_var($in[$k], FILTER_VALIDATE_BOOLEAN);
            }
        }
        if (isset($in['sections']) && is_array($in['sections'])) {
            $out['sections'] = array_values(array_filter(array_map('intval', $in['sections'])));
        }
        return $out;
    }

    private function own(Restaurant $r, MenuPrint $p): void
    {
        abort_unless($p->restaurant_id === $r->id, 404);
    }
}
