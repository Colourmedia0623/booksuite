<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\Till;
use App\Models\ZReport;
use App\Services\CashUp;
use Illuminate\Http\Request;

/** Tills in a restaurant, and cashing each one up (X and Z reports). */
class TillsController extends Controller
{
    public function index(Restaurant $restaurant, CashUp $cash)
    {
        $restaurant->mainTill();
        $tills = $restaurant->tills()->get();
        $now = $tills->mapWithKeys(fn ($t) => [$t->id => $t->active ? $cash->figures($t) : null]);
        return view('app.tills', [
            'tills' => $tills, 'now' => $now,
            'reports' => ZReport::where('restaurant_id', $restaurant->id)->with('till')->orderByDesc('id')->limit(30)->get(),
            'max' => $restaurant->limit('tills'),
            'menus' => $restaurant->menus()->where('is_set', false)->orderBy('name')->get(['id', 'name']),
            'cats' => $restaurant->stockItems()->where('active', true)->where('sell_on_till', true)->whereNotNull('sell_price_pence')->distinct()->pluck('category')
                ->mapWithKeys(fn ($k) => [$k => \App\Models\StockItem::CATEGORIES[$k] ?? $k])->all(),
        ]);
    }

    public function store(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate(['name' => 'required|string|max:60', 'float' => 'nullable|numeric|min:0|max:5000']);
        $max = $restaurant->limit('tills');
        if ($max !== null && $restaurant->tills()->where('active', true)->count() >= $max) {
            return back()->withErrors(['name' => 'Your plan includes ' . $max . ' tills. Move to Pro for as many as you need.']);
        }
        $restaurant->mainTill();
        $restaurant->tills()->create(['name' => $d['name'], 'float_pence' => (int) round(($d['float'] ?? 0) * 100), 'sort' => (int) $restaurant->tills()->max('sort') + 1]);
        return back()->with('ok', $d['name'] . ' added. On that device, open the till and choose “' . $d['name'] . '”.');
    }

    public function update(Request $request, Restaurant $restaurant, Till $till)
    {
        $this->mine($restaurant, $till);
        $d = $request->validate(['name' => 'required|string|max:60', 'float' => 'nullable|numeric|min:0|max:5000', 'active' => 'boolean']);
        $active = $request->boolean('active');
        if (! $active && $restaurant->tills()->where('active', true)->where('id', '!=', $till->id)->doesntExist()) {
            return back()->withErrors(['name' => 'You need at least one till in use.']);
        }
        if ($active && ! $till->active) {
            $max = $restaurant->limit('tills');
            if ($max !== null && $restaurant->tills()->where('active', true)->count() >= $max) {
                return back()->withErrors(['name' => 'Your plan includes ' . $max . ' tills.']);
            }
        }
        $till->update(['name' => $d['name'], 'float_pence' => (int) round(($d['float'] ?? 0) * 100), 'active' => $active]);
        return back()->with('ok', 'Saved.');
    }

    /**
     * What this till sells: which menus, which kinds of product, and the spa. Null means everything,
     * so a till set up before this, or with everything ticked, picks up new menus by itself.
     */
    private function sells(Request $request, Restaurant $r): ?array
    {
        if (! $request->has('sells_set')) {
            return null;
        }
        $menus = $r->menus()->where('is_set', false)->pluck('id')->map(fn ($i) => (int) $i)->all();
        $pickM = array_values(array_intersect($menus, array_map('intval', (array) $request->input('sells_menus', []))));
        $pickC = array_values(array_intersect(array_keys(\App\Models\StockItem::CATEGORIES), (array) $request->input('sells_cats', [])));
        $allC = $r->stockItems()->where('sell_on_till', true)->distinct()->pluck('category')->all();
        $spa = $request->boolean('sells_spa');
        if (count($pickM) === count($menus) && ! array_diff($allC, $pickC) && ($spa || ! $r->allows('leisure'))) {
            return null;
        }
        return ['menus' => $pickM, 'cats' => $pickC, 'spa' => $spa];
    }

    /** Printing on this till: receipts (ask, print automatically, or never), kitchen tickets, paper width. */
    public function printing(Request $request, Restaurant $restaurant, Till $till)
    {
        $this->mine($restaurant, $till);
        $d = $request->validate(['receipt' => 'required|in:ask,auto,off', 'width' => 'required|in:58,80', 'layout' => 'required|in:tabs,buttons,side', 'start' => 'required|in:sale,tables']);
        $till->update(['settings' => array_merge((array) $till->settings, ['receipt' => $d['receipt'], 'width' => (int) $d['width'], 'kitchen' => $request->boolean('kitchen'),
            'layout' => $d['layout'], 'images' => $request->boolean('images'), 'item_images' => $request->boolean('item_images'), 'start' => $d['start'],
            'sells' => $this->sells($request, $restaurant)])]);
        return back()->with('ok', 'Saved for ' . $till->name . '. Reopen the till on that device to see it.');
    }

    /** What every receipt shows: VAT number and a line at the bottom. */
    public function receipt(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate(['vat_number' => 'nullable|string|max:20', 'receipt_footer' => 'nullable|string|max:200']);
        $restaurant->settings = array_merge($restaurant->settings ?? [], ['vat_number' => $d['vat_number'] ? strtoupper(trim($d['vat_number'])) : null, 'receipt_footer' => $d['receipt_footer'] ?: null]);
        $restaurant->save();
        return back()->with('ok', 'Receipt details saved.');
    }

    public function cashup(Restaurant $restaurant, Till $till, CashUp $cash)
    {
        $this->mine($restaurant, $till);
        return view('app.cashup', ['till' => $till, 'f' => $cash->figures($till), 'methods' => CashUp::METHODS]);
    }

    public function close(Request $request, Restaurant $restaurant, Till $till, CashUp $cash)
    {
        $this->mine($restaurant, $till);
        $d = $request->validate(['counted' => 'required|numeric|min:0|max:100000', 'note' => 'nullable|string|max:255']);
        $z = $cash->close($till, $request->user(), (int) round($d['counted'] * 100), $d['note'] ?? null);
        return redirect()->route('app.zreport', [$restaurant, $z])->with('ok', $till->name . ' is cashed up. Z report ' . $z->number . ' saved.');
    }

    public function show(Restaurant $restaurant, ZReport $z)
    {
        abort_unless($z->restaurant_id === $restaurant->id, 404);
        return view('app.zreport', ['z' => $z, 'f' => $z->data, 'methods' => CashUp::METHODS]);
    }

    private function mine(Restaurant $r, Till $till): void
    {
        abort_unless($till->restaurant_id === $r->id, 404);
    }
}
