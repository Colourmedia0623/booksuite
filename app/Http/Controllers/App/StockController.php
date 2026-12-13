<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use App\Models\PurchaseOrder;
use App\Models\RecipeLine;
use App\Models\Restaurant;
use App\Models\StockCount;
use App\Models\StockItem;
use App\Models\StockMove;
use App\Models\Supplier;
use App\Services\Inventory;
use App\Services\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Stock: items, recipes, deliveries, waste, counts, suppliers, purchase orders and reports. */
class StockController extends Controller
{
    public function __construct(private Inventory $inv) {}

    private function by(Request $request): string { return $request->user()->name; }

    private function own(Restaurant $r, $model): void
    {
        abort_unless($model->restaurant_id === $r->id, 404);
    }

    public function index(Request $request, Restaurant $restaurant)
    {
        $cat = array_key_exists($request->query('cat'), StockItem::CATEGORIES) ? $request->query('cat') : null;
        $q = trim((string) $request->query('q'));
        $all = $restaurant->stockItems()->where('active', true)->with('supplier')->orderBy('category')->orderBy('name')->get();
        $items = $all->when($cat, fn ($c) => $c->where('category', $cat))
            ->when($q !== '', fn ($c) => $c->filter(fn ($i) => str_contains(mb_strtolower($i->name . ' ' . $i->code), mb_strtolower($q))))
            ->when($request->query('low'), fn ($c) => $c->filter->low());
        return view('app.stock', [
            'items' => $items, 'cat' => $cat, 'q' => $q,
            'value' => $all->sum(fn ($i) => $i->value()), 'lowCount' => $all->filter->low()->count(), 'count' => $all->count(),
            'inactive' => $restaurant->stockItems()->where('active', false)->count(),
        ]);
    }

    public function create(Restaurant $restaurant)
    {
        return view('app.stock-item', ['s' => new StockItem(['category' => 'food', 'unit' => 'each', 'pack_name' => 'each', 'pack_size' => 1, 'sell_vat' => \App\Support\Region::of($restaurant)['rate'], 'active' => true]), 'suppliers' => $restaurant->suppliers()->orderBy('name')->get(), 'moves' => collect(), 'usedIn' => collect()]);
    }

    public function show(Restaurant $restaurant, StockItem $item)
    {
        $this->own($restaurant, $item);
        $usedIn = RecipeLine::with('menuItem')->where('stock_item_id', $item->id)->get();
        $spaUse = \App\Models\SpaServiceProduct::with('service')->where('stock_item_id', $item->id)->get();
        return view('app.stock-item', ['spaUse' => $spaUse, 's' => $item, 'suppliers' => $restaurant->suppliers()->orderBy('name')->get(), 'moves' => $item->moves()->limit(40)->get(), 'usedIn' => $usedIn]);
    }

    public function save(Request $request, Restaurant $restaurant, ?StockItem $item = null)
    {
        $d = $request->validate([
            'name' => 'required|string|max:120', 'category' => 'required|in:' . implode(',', array_keys(StockItem::CATEGORIES)),
            'unit' => 'required|in:each,g,ml', 'pack_name' => 'required|string|max:30', 'pack_size' => 'required|numeric|min:0.001|max:1000000',
            'pack_cost' => 'nullable|numeric|min:0|max:100000', 'supplier_id' => 'nullable|integer', 'code' => 'nullable|string|max:60',
            'par_packs' => 'nullable|numeric|min:0|max:100000', 'reorder_packs' => 'nullable|numeric|min:0|max:100000',
            'opening_packs' => 'nullable|numeric|min:0|max:1000000',
            'sell_on_till' => 'nullable|boolean', 'track' => 'nullable|boolean', 'sell_price' => 'nullable|numeric|min:0|max:100000', 'sell_vat' => 'nullable|in:' . implode(',', array_keys(\App\Support\Region::of($restaurant)['rates'])), 'sell_qty' => 'nullable|numeric|min:0|max:1000000',
            'active' => 'nullable|boolean',
        ]);
        $item ??= new StockItem();
        $new = ! $item->exists;
        if ($new) {
            $item->restaurant_id = $restaurant->id;
        } else {
            $this->own($restaurant, $item);
        }
        $supplier = ! empty($d['supplier_id']) ? $restaurant->suppliers()->find($d['supplier_id']) : null;
        $item->fill([
            'name' => $d['name'], 'category' => $d['category'], 'unit' => $d['unit'], 'pack_name' => mb_strtolower(trim($d['pack_name'])) ?: 'each', 'pack_size' => (float) $d['pack_size'],
            'pack_cost_pence' => (int) round(((float) ($d['pack_cost'] ?? 0)) * 100), 'supplier_id' => $supplier?->id, 'code' => $d['code'] ?? null,
            'par' => isset($d['par_packs']) && $d['par_packs'] !== null ? (float) $d['par_packs'] * (float) $d['pack_size'] : null,
            'reorder_packs' => $d['reorder_packs'] ?? null,
            'track' => $request->boolean('track'), 'sell_on_till' => (bool) ($d['sell_on_till'] ?? false), 'sell_price_pence' => isset($d['sell_price']) && $d['sell_price'] !== null ? (int) round($d['sell_price'] * 100) : null,
            'sell_vat' => (float) ($d['sell_vat'] ?? \App\Support\Region::of($restaurant)['rate']), 'sell_qty' => ! empty($d['sell_qty']) ? (float) $d['sell_qty'] : null,
            'active' => $new ? true : (bool) ($d['active'] ?? false),
        ])->save();
        if ($new && ! empty($d['opening_packs'])) {
            $this->inv->move($item, (float) $d['opening_packs'] * $item->pack_size, 'adjust', null, 'Opening stock', $this->by($request));
        }
        return redirect()->route('app.stock.item', [$restaurant, $item] + ($request->boolean('panel') ? ['panel' => 1] : []))->with('ok', $item->name . ' saved.');
    }

    /** Waste, spillage, staff drinks, breakages, or a correction. */
    public function adjust(Request $request, Restaurant $restaurant, StockItem $item)
    {
        $this->own($restaurant, $item);
        $d = $request->validate(['kind' => 'required|in:waste,adjust_in,adjust_out', 'qty' => 'required|numeric|min:0.001|max:1000000', 'in' => 'required|in:packs,units', 'note' => 'nullable|string|max:200']);
        $qty = (float) $d['qty'] * ($d['in'] === 'packs' ? $item->pack_size : 1);
        $sign = $d['kind'] === 'adjust_in' ? 1 : -1;
        $this->inv->move($item, $sign * $qty, $d['kind'] === 'waste' ? 'waste' : 'adjust', null, $d['note'] ?? null, $this->by($request));
        return back()->with('ok', ($d['kind'] === 'waste' ? 'Waste recorded: ' : 'Stock adjusted: ') . $item->show($sign * $qty) . '.');
    }

    public function deliveryForm(Request $request, Restaurant $restaurant)
    {
        return view('app.stock-delivery', ['items' => $restaurant->stockItems()->where('active', true)->orderBy('name')->get(), 'suppliers' => $restaurant->suppliers()->orderBy('name')->get(), 'supplierId' => $request->integer('supplier') ?: null]);
    }

    public function delivery(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate(['ref' => 'nullable|string|max:40', 'lines' => 'required|array', 'lines.*.item' => 'nullable|integer', 'lines.*.packs' => 'nullable|numeric|min:0|max:100000', 'lines.*.cost' => 'nullable|numeric|min:0|max:100000']);
        $items = $restaurant->stockItems()->get()->keyBy('id');
        $lines = [];
        foreach ($d['lines'] as $l) {
            if (! empty($l['item']) && ! empty($l['packs']) && isset($items[$l['item']])) {
                $lines[] = [$items[$l['item']], (float) $l['packs'], isset($l['cost']) && $l['cost'] !== '' && $l['cost'] !== null ? (int) round($l['cost'] * 100) : null];
            }
        }
        if (! $lines) {
            return back()->withErrors(['lines' => 'Add at least one item and how many came.'])->withInput();
        }
        $total = $this->inv->delivery($restaurant, $lines, $d['ref'] ?: 'Delivery', $this->by($request));
        return redirect()->route('app.stock', $restaurant)->with('ok', count($lines) . ' items booked in, ' . \App\Models\Booking::money($total) . ' in total.');
    }

    public function moves(Request $request, Restaurant $restaurant)
    {
        $reason = array_key_exists($request->query('reason'), StockMove::REASONS) ? $request->query('reason') : null;
        $list = StockMove::with('item')->where('restaurant_id', $restaurant->id)->when($reason, fn ($q) => $q->where('reason', $reason))->latest('created_at')->paginate(60)->withQueryString();
        return view('app.stock-moves', ['list' => $list, 'reason' => $reason]);
    }

    // ----- Counts -----------------------------------------------------------

    public function counts(Restaurant $restaurant)
    {
        return view('app.stock-counts', ['counts' => $restaurant->stockCounts()->latest()->limit(30)->get()]);
    }

    public function startCount(Request $request, Restaurant $restaurant)
    {
        $area = array_key_exists($request->input('area'), StockItem::CATEGORIES) ? $request->input('area') : null;
        $c = new StockCount(['area' => $area, 'lines' => [], 'by' => $this->by($request)]);
        $c->restaurant_id = $restaurant->id;
        $c->save();
        return redirect()->route('app.stock.count', [$restaurant, $c]);
    }

    public function count(Restaurant $restaurant, StockCount $count)
    {
        $this->own($restaurant, $count);
        $items = $restaurant->stockItems()->where('active', true)->where('track', true)->when($count->area, fn ($q) => $q->where('category', $count->area))->orderBy('category')->orderBy('name')->get();
        return view('app.stock-count', ['c' => $count, 'items' => $items]);
    }

    /** Counted amounts come in as whole packs plus loose units (e.g. 3 bottles + 250 ml). */
    public function saveCount(Request $request, Restaurant $restaurant, StockCount $count)
    {
        $this->own($restaurant, $count);
        abort_unless($count->status === 'open', 422);
        $items = $restaurant->stockItems()->get()->keyBy('id');
        $lines = $count->lines ?? [];
        foreach ((array) $request->input('c', []) as $id => $v) {
            if (! isset($items[$id])) {
                continue;
            }
            $packs = $v['packs'] ?? '';
            $units = $v['units'] ?? '';
            if ($packs === '' && $units === '') {
                unset($lines[$id]);
                continue;
            }
            $lines[$id] = round(max(0, (float) $packs) * $items[$id]->pack_size + max(0, (float) $units), 3);
        }
        $count->update(['lines' => $lines]);
        if ($request->boolean('finish')) {
            $rows = $this->inv->finishCount($count->fresh(), $this->by($request));
            $value = collect($rows)->sum('value');
            return redirect()->route('app.stock.count', [$restaurant, $count])->with('ok', 'Count finished: ' . count($rows) . ' items. Difference ' . ($value < 0 ? '−' : '+') . \App\Models\Booking::money(abs($value)) . '.');
        }
        return back()->with('ok', 'Saved. Carry on counting, or finish when you’re done.');
    }

    // ----- Suppliers and purchase orders -----------------------------------

    public function suppliers(Restaurant $restaurant)
    {
        return view('app.stock-suppliers', ['suppliers' => $restaurant->suppliers()->withCount('items')->orderBy('name')->get()]);
    }

    public function saveSupplier(Request $request, Restaurant $restaurant, ?Supplier $supplier = null)
    {
        $d = $request->validate(['name' => 'required|string|max:120', 'contact' => 'nullable|string|max:120', 'email' => 'nullable|email|max:190', 'phone' => 'nullable|string|max:40', 'account_no' => 'nullable|string|max:60', 'notes' => 'nullable|string|max:500']);
        $supplier ??= new Supplier();
        if ($supplier->exists) {
            $this->own($restaurant, $supplier);
        } else {
            $supplier->restaurant_id = $restaurant->id;
        }
        $supplier->fill($d)->save();
        return back()->with('ok', $supplier->name . ' saved.');
    }

    public function orders(Restaurant $restaurant)
    {
        return view('app.stock-orders', [
            'orders' => $restaurant->purchaseOrders()->with(['supplier', 'lines'])->latest()->limit(40)->get(),
            'suggest' => collect($this->inv->suggestions($restaurant))->groupBy(fn ($x) => $x[0]->supplier_id ?: 0),
            'suppliers' => $restaurant->suppliers()->orderBy('name')->get()->keyBy('id'),
        ]);
    }

    /** New order for a supplier, filled with what's running low from them. */
    public function newOrder(Request $request, Restaurant $restaurant)
    {
        $supplierId = $request->integer('supplier_id') ?: null;
        $supplier = $supplierId ? $restaurant->suppliers()->findOrFail($supplierId) : null;
        $po = new PurchaseOrder(['supplier_id' => $supplier?->id, 'status' => 'draft']);
        $po->restaurant_id = $restaurant->id;
        $po->number = (int) $restaurant->purchaseOrders()->max('number') + 1;
        $po->save();
        if ($request->boolean('suggested')) {
            foreach ($this->inv->suggestions($restaurant, $supplier?->id) as [$item, $packs]) {
                if ($supplier || ! $item->supplier_id) {
                    $po->lines()->create(['stock_item_id' => $item->id, 'packs' => $packs, 'pack_cost_pence' => $item->pack_cost_pence]);
                }
            }
        }
        return redirect()->route('app.stock.order', [$restaurant, $po]);
    }

    public function order(Restaurant $restaurant, PurchaseOrder $po)
    {
        $this->own($restaurant, $po);
        $po->load(['supplier', 'lines.item']);
        $items = $restaurant->stockItems()->where('active', true)->when($po->supplier_id, fn ($q) => $q->orderByRaw('supplier_id = ? desc', [$po->supplier_id]))->orderBy('name')->get();
        return view('app.stock-order', ['po' => $po, 'items' => $items, 'suppliers' => $restaurant->suppliers()->orderBy('name')->get()]);
    }

    public function saveOrder(Request $request, Restaurant $restaurant, PurchaseOrder $po, Notifier $notify)
    {
        $this->own($restaurant, $po);
        $d = $request->validate(['supplier_id' => 'nullable|integer', 'deliver_on' => 'nullable|date', 'notes' => 'nullable|string|max:500', 'lines' => 'array', 'lines.*.item' => 'nullable|integer', 'lines.*.packs' => 'nullable|numeric|min:0|max:100000', 'lines.*.cost' => 'nullable|numeric|min:0|max:100000', 'do' => 'nullable|in:save,send,receive,cancel', 'received' => 'array']);
        $do = $d['do'] ?? 'save';
        if ($do === 'receive') {
            $total = $this->inv->receive($po, array_map('floatval', $d['received'] ?? []), $this->by($request));
            return redirect()->route('app.stock', $restaurant)->with('ok', 'Order ' . $po->number . ' received: ' . \App\Models\Booking::money($total) . ' booked into stock.');
        }
        if ($do === 'cancel') {
            $po->update(['status' => 'cancelled']);
            return redirect()->route('app.stock.orders', $restaurant)->with('ok', 'Order cancelled.');
        }
        if ($po->status === 'draft') {
            $supplier = ! empty($d['supplier_id']) ? $restaurant->suppliers()->find($d['supplier_id']) : null;
            $po->fill(['supplier_id' => $supplier?->id, 'deliver_on' => $d['deliver_on'] ?? null, 'notes' => $d['notes'] ?? null])->save();
            $items = $restaurant->stockItems()->get()->keyBy('id');
            DB::transaction(function () use ($po, $d, $items) {
                $po->lines()->delete();
                foreach ($d['lines'] ?? [] as $l) {
                    if (! empty($l['item']) && ! empty($l['packs']) && isset($items[$l['item']])) {
                        $po->lines()->create(['stock_item_id' => $l['item'], 'packs' => (float) $l['packs'], 'pack_cost_pence' => isset($l['cost']) && $l['cost'] !== '' ? (int) round($l['cost'] * 100) : $items[$l['item']]->pack_cost_pence]);
                    }
                }
            });
        }
        if ($do === 'send') {
            $po->load(['supplier', 'lines.item', 'restaurant']);
            if (! $po->supplier?->email) {
                return back()->with('ok', 'Saved. Add an email address for the supplier to send it from here.');
            }
            $notify->mail($po->supplier->email, 'Order ' . $po->number . ' from ' . $restaurant->name, 'mail.purchase-order', ['po' => $po, 'r' => $restaurant], $restaurant->setting('notify_email') ?: $restaurant->email);
            $po->update(['status' => 'sent', 'sent_at' => now()]);
            return back()->with('ok', 'Order emailed to ' . $po->supplier->name . '.');
        }
        return back()->with('ok', 'Order saved.');
    }

    // ----- Recipes ------------------------------------------------------------

    public function saveRecipe(Request $request, Restaurant $restaurant, MenuItem $item)
    {
        abort_unless($item->restaurant_id === $restaurant->id, 404);
        $d = $request->validate(['r' => 'array', 'r.*.stock' => 'nullable|integer', 'r.*.qty' => 'nullable|numeric|min:0|max:1000000', 'r.*.option' => 'nullable|string|max:60']);
        $stock = $restaurant->stockItems()->pluck('id')->flip();
        $options = collect($item->options ?? [])->flatMap(fn ($g) => collect($g['choices'])->pluck('name'))->all();
        DB::transaction(function () use ($item, $d, $stock, $options) {
            $item->recipe()->delete();
            foreach ($d['r'] ?? [] as $l) {
                if (! empty($l['stock']) && ! empty($l['qty']) && isset($stock[$l['stock']])) {
                    $opt = ($l['option'] ?? '') !== '' && in_array($l['option'], $options, true) ? $l['option'] : null;
                    $item->recipe()->create(['stock_item_id' => $l['stock'], 'qty' => (float) $l['qty'], 'option' => $opt]);
                }
            }
        });
        return back()->with('ok', 'Recipe saved.');
    }

    // ----- Reports --------------------------------------------------------------

    public function report(Request $request, Restaurant $restaurant)
    {
        $days = in_array($request->integer('days'), [7, 30, 90], true) ? $request->integer('days') : 30;
        $since = now()->subDays($days);
        $items = $restaurant->stockItems()->where('active', true)->get();
        $byCat = $items->groupBy('category')->map(fn ($g) => $g->sum(fn ($i) => $i->value()));
        $moves = StockMove::where('restaurant_id', $restaurant->id)->where('created_at', '>=', $since)->get();
        $sum = fn ($reason) => (int) $moves->where('reason', $reason)->sum('cost_pence');
        $countDiff = (int) $moves->where('reason', 'count')->sum(fn ($m) => $m->change < 0 ? -$m->cost_pence : $m->cost_pence);
        $dishes = MenuItem::with(['recipe.stockItem', 'section.menu'])->where('restaurant_id', $restaurant->id)->whereNotNull('price_pence')->whereHas('recipe')->get()
            ->map(function ($m) {
                $net = $m->price_pence / (1 + $m->vat_rate / 100);
                $cost = $m->cost();
                return ['name' => $m->name, 'menu' => $m->section?->menu?->name, 'price' => $m->price_pence, 'cost' => (int) round($cost), 'gp' => $net > 0 ? round(($net - $cost) / $net * 100) : null];
            })->sortBy('gp')->values();
        $wasteTop = $moves->where('reason', 'waste')->groupBy('stock_item_id')->map(fn ($g) => ['name' => $g->first()->item?->name, 'value' => (int) $g->sum('cost_pence')])->sortByDesc('value')->take(10)->values();
        return view('app.stock-report', ['days' => $days, 'value' => $items->sum(fn ($i) => $i->value()), 'byCat' => $byCat, 'used' => $sum('sale'), 'bought' => $sum('delivery'), 'waste' => $sum('waste'), 'countDiff' => $countDiff, 'dishes' => $dishes, 'wasteTop' => $wasteTop, 'low' => $items->filter->low()]);
    }
}
