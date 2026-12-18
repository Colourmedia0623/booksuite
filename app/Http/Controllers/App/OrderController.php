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
        $orders = $restaurant->orders()->with(['items', 'table'])->whereNull('shop_id')->where('type', '!=', 'post')
            ->where(fn ($q) => $q->whereIn('status', ['new', 'preparing', 'ready'])->orWhere(fn ($q2) => $q2->whereIn('status', ['done', 'cancelled'])->where('updated_at', '>=', now()->subMinutes(45))))
            ->orderBy('placed_at')->limit(200)->get();
        return response()->json([
            'orders' => $orders->map(fn (Order $o) => [
                'id' => $o->id, 'number' => $o->number, 'type' => $o->type, 'where' => $o->type === 'room' ? 'Room service · ' . (\Illuminate\Support\Str::before((string) $o->name, ' · ') ?: 'Room') : ($o->type === 'kiosk' ? 'Kiosk' . ($o->dineLabel() ? ' · ' . $o->dineLabel() : '') : ($o->type === 'table' ? ($o->table?->name ?? 'Table') : ($o->type === 'delivery' ? 'Deliver ' . $o->collect_at?->format('H:i') . ' · ' . $o->address . ', ' . $o->postcode : 'Collect ' . $o->collect_at?->format('H:i')))),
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
        $nowPaid = ! empty($d['paid']) && ! $order->paid;
        if ($nowPaid) {
            $order->paid = 'paid';
        }
        $order->save();
        if ($nowPaid) {
            try {
                app(\App\Services\Loyalty::class)->orderPaid($order);
            } catch (\Throwable $e) {
                report($e);
            }
        }
        if ($d['status'] === 'cancelled' && $was !== 'cancelled') {
            app(\App\Services\StayDining::class)->orderCancelled($order);
        }
        if ($d['status'] === 'ready' && $was !== 'ready') {
            $notify->orderReady($order);
        }
        return response()->json(['ok' => true]);
    }

    /** Block (or unblock) today's collection and delivery times when the kitchen is too busy. */
    public function blockTimes(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate(['times' => 'nullable|array|max:300', 'times.*' => 'date_format:H:i']);
        $times = array_values(array_unique($d['times'] ?? []));
        sort($times);
        $restaurant->settings = array_merge($restaurant->settings ?? [], ['order_blocked' => ['date' => $restaurant->wallNow()->format('Y-m-d'), 'times' => $times]]);
        $restaurant->save();
        return response()->json(['blocked' => $times, 'open' => count(array_diff($restaurant->orderTimesToday(), $times))]);
    }

    public function settings(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate([
            'ordering_on' => 'nullable|boolean', 'collection_on' => 'nullable|boolean', 'delivery_on' => 'nullable|boolean',
            'delivery_lead' => 'nullable|integer|min:10|max:300',
            'zones' => 'nullable|array|max:20', 'zones.*.name' => 'nullable|string|max:60', 'zones.*.areas' => 'nullable|string|max:600',
            'zones.*.fee' => 'nullable|numeric|min:0|max:100', 'zones.*.min' => 'nullable|numeric|min:0|max:1000', 'zones.*.free' => 'nullable|numeric|min:0|max:1000',
            'kiosk_on' => 'nullable|boolean', 'kiosk_pay' => 'nullable|in:counter,card,either', 'kiosk_dine' => 'nullable|in:ask,eatin,takeaway', 'kiosk_idle' => 'nullable|integer|min:30|max:600', 'kiosk_reset' => 'nullable|boolean',
            'order_pay' => 'required|in:online,later,either', 'collection_lead' => 'required|integer|min:5|max:240', 'order_note' => 'nullable|string|max:300',
            'order_layout' => 'nullable|in:auto,standard,modern',
        ]);
        $times = \App\Support\OrderTimes::fromRequest($request);
        $restaurant->settings = array_merge($restaurant->settings ?? [], [
            'ordering_on' => (bool) ($d['ordering_on'] ?? false), 'collection_on' => (bool) ($d['collection_on'] ?? false),
            'delivery_on' => (bool) ($d['delivery_on'] ?? false), 'delivery_lead' => (int) ($d['delivery_lead'] ?? 45),
            'delivery_zones' => collect($d['zones'] ?? [])->filter(fn ($z) => trim((string) ($z['areas'] ?? '')) !== '')->map(fn ($z) => [
                'name' => trim(strip_tags((string) ($z['name'] ?? ''))) ?: 'Delivery', 'areas' => implode(', ', array_filter(array_map([\App\Models\Restaurant::class, 'cleanArea'], preg_split('/[,;\n]+/', (string) $z['areas'])))),
                'fee' => (int) round(((float) ($z['fee'] ?? 0)) * 100), 'min' => (int) round(((float) ($z['min'] ?? 0)) * 100), 'free' => (int) round(((float) ($z['free'] ?? 0)) * 100),
            ])->filter(fn ($z) => $z['areas'] !== '')->values()->all(),
            'kiosk_on' => (bool) ($d['kiosk_on'] ?? false), 'kiosk_pay' => $d['kiosk_pay'] ?? 'counter', 'kiosk_dine' => $d['kiosk_dine'] ?? 'ask', 'kiosk_idle' => (int) ($d['kiosk_idle'] ?? 90),
            'kiosk_token' => ! empty($d['kiosk_reset']) || (! $restaurant->setting('kiosk_token') && ! empty($d['kiosk_on'])) ? \Illuminate\Support\Str::random(32) : $restaurant->setting('kiosk_token'),
            'order_pay' => $d['order_pay'], 'collection_lead' => (int) $d['collection_lead'], 'order_note' => (string) ($d['order_note'] ?? ''),
            'order_layout' => $d['order_layout'] ?? 'auto',
        ] + $times);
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
