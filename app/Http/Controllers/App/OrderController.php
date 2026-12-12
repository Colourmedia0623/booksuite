<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Restaurant;
use App\Services\Notifier;
use Illuminate\Http\Request;

/** The live orders board for staff and the kitchen, plus ordering settings and table QR codes. */
class OrderController extends Controller
{
    public function index(Restaurant $restaurant)
    {
        return view('app.orders', ['s' => $restaurant->allSettings(), 'stripeReady' => $restaurant->takesOrderPayments()]);
    }

    public function feed(Restaurant $restaurant)
    {
        $orders = $restaurant->orders()->with(['items', 'table'])
            ->where(fn ($q) => $q->whereIn('status', ['new', 'preparing', 'ready'])->orWhere(fn ($q2) => $q2->whereIn('status', ['done', 'cancelled'])->where('updated_at', '>=', now()->subMinutes(45))))
            ->orderBy('placed_at')->limit(200)->get();
        return response()->json([
            'orders' => $orders->map(fn (Order $o) => [
                'id' => $o->id, 'number' => $o->number, 'type' => $o->type, 'where' => $o->type === 'table' ? ($o->table?->name ?? 'Table') : 'Collect ' . $o->collect_at?->format('H:i'),
                'name' => $o->name, 'phone' => $o->phone, 'status' => $o->status, 'paid' => $o->paid === 'paid', 'total' => $o->total(), 'notes' => $o->notes,
                'placed' => $o->placed_at?->getTimestamp(), 'items' => $o->items->map(fn ($i) => ['qty' => $i->qty, 'name' => $i->name, 'section' => $i->section, 'options' => $i->options, 'notes' => $i->notes])->values(),
            ])->values(),
            'now' => now()->getTimestamp(),
        ]);
    }

    public function status(Request $request, Restaurant $restaurant, Order $order, Notifier $notify)
    {
        abort_unless($order->restaurant_id === $restaurant->id, 404);
        $d = $request->validate(['status' => 'required|in:new,preparing,ready,done,cancelled', 'paid' => 'nullable|boolean']);
        if ($order->status === 'pending_payment') {
            return response()->json(['error' => 'This order hasn’t been paid for yet.'], 422);
        }
        $was = $order->status;
        $order->status = $d['status'];
        if ($d['status'] === 'ready' && $was !== 'ready') {
            $order->ready_at = now();
        }
        if (! empty($d['paid']) && ! $order->paid) {
            $order->paid = 'paid';
        }
        $order->save();
        if ($d['status'] === 'ready' && $was !== 'ready') {
            $notify->orderReady($order);
        }
        return response()->json(['ok' => true]);
    }

    public function settings(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate([
            'ordering_on' => 'nullable|boolean', 'collection_on' => 'nullable|boolean',
            'order_pay' => 'required|in:online,later,either', 'collection_lead' => 'required|integer|min:5|max:240', 'order_note' => 'nullable|string|max:300',
        ]);
        $restaurant->settings = array_merge($restaurant->settings ?? [], [
            'ordering_on' => (bool) ($d['ordering_on'] ?? false), 'collection_on' => (bool) ($d['collection_on'] ?? false),
            'order_pay' => $d['order_pay'], 'collection_lead' => (int) $d['collection_lead'], 'order_note' => (string) ($d['order_note'] ?? ''),
        ]);
        $restaurant->save();
        return back()->with('ok', 'Ordering settings saved.');
    }

    /** Printable QR codes, one per table. */
    public function qr(Restaurant $restaurant)
    {
        $tables = $restaurant->tables()->orderBy('sort')->orderBy('name')->get();
        $tables->each->orderUrl();
        return view('app.order-qr', ['tables' => $tables]);
    }

    /** Today's takings from orders. */
    public function history(Request $request, Restaurant $restaurant)
    {
        $list = $restaurant->orders()->with('table')->whereNotIn('status', ['pending_payment'])->latest('placed_at')->paginate(40);
        return view('app.orders-history', ['list' => $list]);
    }
}
