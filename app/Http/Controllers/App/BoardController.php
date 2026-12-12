<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\MenuBoard;
use App\Models\MenuPrint;
use App\Models\Restaurant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Digital menu boards: menus shown on TV screens in the restaurant. */
class BoardController extends Controller
{
    private function own(Restaurant $r, MenuBoard $board): MenuBoard
    {
        abort_unless($board->restaurant_id === $r->id, 404);
        return $board;
    }

    public function index(Restaurant $restaurant)
    {
        return view('app.boards', [
            'boards' => MenuBoard::where('restaurant_id', $restaurant->id)->latest()->get(),
            'menus' => $restaurant->menus()->withCount('sections')->get(),
        ]);
    }

    public function store(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate([
            'name' => 'required|string|max:80',
            'template' => ['required', Rule::in(array_keys(MenuBoard::TEMPLATES))],
            'orientation' => 'required|in:landscape,portrait',
            'screens' => 'required|integer|min:1|max:6',
            'menus' => 'required|array|min:1', 'menus.*' => 'integer',
        ], ['menus.required' => 'Choose at least one menu to show.']);
        $menuIds = $restaurant->menus()->whereIn('id', $d['menus'])->pluck('id')->sortBy(fn ($id) => array_search($id, $d['menus']))->values()->all();
        $b = new MenuBoard(['name' => $d['name'], 'template' => $d['template'], 'orientation' => $d['orientation'],
            'screens' => MenuBoard::autoSplit($restaurant, $menuIds, (int) $d['screens']), 'style' => [],
            'promo' => \App\Models\MenuItem::where('restaurant_id', $restaurant->id)->whereNotNull('photo')->whereNotNull('price_pence')->where('available', true)->limit(4)->pluck('id')->all()]);
        $b->restaurant_id = $restaurant->id;
        $b->save();
        return redirect()->route('app.boards.edit', [$restaurant, $b])->with('ok', 'Your menu screens are ready. Open each screen’s link on the TV it belongs to.');
    }

    public function edit(Restaurant $restaurant, MenuBoard $board)
    {
        $this->own($restaurant, $board);
        $menus = $restaurant->menus()->with(['sections' => fn ($q) => $q->orderBy('sort')->orderBy('id'), 'sections.items' => fn ($q) => $q->whereNotNull('price_pence')])->get();
        return view('app.board-edit', ['board' => $board, 'menus' => $menus, 'look' => $board->look()]);
    }

    public function update(Request $request, Restaurant $restaurant, MenuBoard $board)
    {
        $this->own($restaurant, $board);
        $hex = ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'];
        $d = $request->validate([
            'name' => 'required|string|max:80',
            'template' => ['required', Rule::in(array_keys(MenuBoard::TEMPLATES))],
            'orientation' => 'required|in:landscape,portrait',
            'count' => 'required|integer|min:1|max:6',
            'resplit' => 'nullable|boolean',
            'place' => 'nullable|array', 'place.*' => 'nullable|integer|min:0|max:6',
            'screen' => 'nullable|array|max:6',
            'screen.*.mode' => 'nullable|in:menu,mixed,promo', 'screen.*.title' => 'nullable|string|max:60',
            'screen.*.columns' => 'nullable|in:auto,1,2,3,4', 'screen.*.headline' => 'nullable|string|max:60', 'screen.*.subline' => 'nullable|string|max:120',
            'promo' => 'nullable|array|max:20', 'promo.*' => 'integer',
            'bg' => $hex, 'panel' => $hex, 'ink' => $hex, 'muted' => $hex, 'accent' => $hex,
            'head' => ['nullable', Rule::in(array_keys(MenuPrint::FONTS))], 'body' => ['nullable', Rule::in(array_keys(MenuPrint::FONTS))],
            'photos' => 'nullable|boolean', 'descriptions' => 'nullable|boolean', 'dietary' => 'nullable|boolean', 'currency' => 'nullable|boolean',
            'logo' => 'nullable|boolean', 'clock' => 'nullable|boolean', 'soldout' => 'nullable|in:mark,hide',
            'footer' => 'nullable|string|max:100', 'rotate' => 'nullable|integer|min:4|max:60',
            'reset_look' => 'nullable|boolean',
        ]);
        $n = (int) $d['count'];
        $sectionIds = \App\Models\MenuSection::whereIn('menu_id', $restaurant->menus()->pluck('id'))->pluck('id')->all();
        $old = $board->screens ?? [];
        if (! empty($d['resplit']) || ($n !== count($old) && empty($d['place']))) {
            $menuIds = $restaurant->menus()->pluck('id')->filter(fn ($id) => collect($old)->pluck('sections')->flatten()->contains(fn ($s) => \App\Models\MenuSection::where('menu_id', $id)->where('id', $s)->exists()))->values()->all();
            $split = MenuBoard::autoSplit($restaurant, $menuIds ?: $restaurant->menus()->pluck('id')->all(), $n);
            $placed = array_map(fn ($s) => $s['sections'], $split);
        } else {
            $placed = array_fill(0, $n, []);
            // Keep the existing order on each screen, then add newly placed sections at the end.
            $order = collect($old)->pluck('sections')->flatten()->map(fn ($x) => (int) $x)->all();
            $want = collect($d['place'] ?? [])->map(fn ($v) => (int) $v)->filter(fn ($v, $k) => $v >= 1 && $v <= $n && in_array((int) $k, $sectionIds, true));
            $ids = $want->keys()->map(fn ($k) => (int) $k)->sortBy(fn ($id) => ($p = array_search($id, $order)) === false ? 100000 + $id : $p)->values();
            foreach ($ids as $id) { $placed[$want[$id] - 1][] = $id; }
        }
        $screens = [];
        for ($i = 0; $i < $n; $i++) {
            $s = $d['screen'][$i] ?? [];
            $screens[] = ['mode' => $s['mode'] ?? ($old[$i]['mode'] ?? 'menu'), 'title' => trim((string) ($s['title'] ?? '')), 'columns' => $s['columns'] ?? 'auto',
                'headline' => trim((string) ($s['headline'] ?? '')), 'subline' => trim((string) ($s['subline'] ?? '')), 'sections' => $placed[$i]];
        }
        $style = [];
        if (empty($d['reset_look']) && $d['template'] === $board->template) {
            foreach (['bg', 'panel', 'ink', 'muted', 'accent', 'head', 'body'] as $k) { if (! empty($d[$k])) { $style[$k] = $d[$k]; } }
        }
        foreach (['photos', 'descriptions', 'dietary', 'currency', 'logo', 'clock'] as $k) { $style[$k] = (bool) ($d[$k] ?? false); }
        $style['soldout'] = $d['soldout'] ?? 'mark';
        $style['footer'] = trim((string) ($d['footer'] ?? ''));
        $style['rotate'] = (int) ($d['rotate'] ?? 8);
        $promo = \App\Models\MenuItem::where('restaurant_id', $restaurant->id)->whereIn('id', $d['promo'] ?? [])->pluck('id')->all();
        $board->fill(['name' => $d['name'], 'template' => $d['template'], 'orientation' => $d['orientation'], 'screens' => $screens, 'style' => $style, 'promo' => $promo]);
        $board->touch();
        $board->save();
        return back()->with('ok', 'Saved. The screens update by themselves within 30 seconds.');
    }

    public function destroy(Restaurant $restaurant, MenuBoard $board)
    {
        $this->own($restaurant, $board)->delete();
        return redirect()->route('app.boards', $restaurant)->with('ok', 'Menu screens deleted.');
    }

    public function newLink(Restaurant $restaurant, MenuBoard $board)
    {
        $this->own($restaurant, $board);
        $board->forceFill(['token' => \Illuminate\Support\Str::random(32)])->save();
        return back()->with('ok', 'New screen links made. Open them again on each TV; the old links have stopped working.');
    }
}
