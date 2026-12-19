<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Restaurant;
use App\Services\Notifier;
use App\Services\Payments;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Shop orders, apart from the kitchen's: pick, pack, hand over or send by post with tracking, and refund.
 * To pack → Packed (ready to collect, or ready to send) → Sent or collected.
 */
class ShopOrdersController extends Controller
{
    public const TABS = ['pack' => 'To pack', 'packed' => 'Packed', 'sent' => 'Sent or collected', 'cancelled' => 'Cancelled and refunded'];

    public function index(Request $request, Restaurant $restaurant)
    {
        $tab = array_key_exists($request->query('tab'), self::TABS) ? $request->query('tab') : 'pack';
        $base = fn () => $this->orders($restaurant)->when($request->query('shop'), fn ($q, $s) => $q->where('shop_id', (int) $s));
        $q = $base()->with(['items', 'shop', 'parcels']);
        match ($tab) {
            'pack' => $q->whereIn('status', ['new', 'preparing'])->whereNull('packed_at'),
            'packed' => $q->where(fn ($w) => $w->where(fn ($x) => $x->whereNotNull('packed_at')->whereIn('status', ['new', 'preparing']))->orWhere(fn ($x) => $x->where('status', 'ready')->where('type', '!=', 'post'))),
            'sent' => $q->where(fn ($w) => $w->where('status', 'done')->orWhere(fn ($x) => $x->where('status', 'ready')->where('type', 'post'))),
            'cancelled' => $q->where(fn ($w) => $w->where('status', 'cancelled')->orWhere('refunded_pence', '>', 0)),
        };
        $orders = $q->orderBy($tab === 'pack' ? 'placed_at' : 'updated_at', $tab === 'pack' ? 'asc' : 'desc')->paginate(40)->withQueryString();
        $counts = [
            'pack' => $base()->whereIn('status', ['new', 'preparing'])->whereNull('packed_at')->count(),
            'packed' => $base()->where(fn ($w) => $w->where(fn ($x) => $x->whereNotNull('packed_at')->whereIn('status', ['new', 'preparing']))->orWhere(fn ($x) => $x->where('status', 'ready')->where('type', '!=', 'post')))->count(),
        ];
        return view('app.shop-orders', ['restaurant' => $restaurant, 'orders' => $orders, 'tab' => $tab, 'counts' => $counts, 'shops' => $restaurant->shops()->get()]);
    }

    /** Picking list for ticked orders (or everything to pack): each product once with how many, then a slip per order. */
    public function pick(Request $request, Restaurant $restaurant)
    {
        $ids = array_map('intval', (array) $request->query('o', []));
        $orders = $this->orders($restaurant)->with('items', 'shop')->when($ids, fn ($q) => $q->whereIn('id', $ids), fn ($q) => $q->whereIn('status', ['new', 'preparing'])->whereNull('packed_at'))->orderBy('placed_at')->get();
        $lines = $orders->flatMap->items->groupBy(fn ($i) => $i->name . ($i->options ? ' (' . implode(', ', $i->options) . ')' : ''))->map(fn ($g, $k) => ['name' => $k, 'qty' => $g->sum('qty'), 'orders' => $g->pluck('order_id')->unique()->count()])->sortBy('name')->values();
        return view('app.shop-pick', ['restaurant' => $restaurant, 'orders' => $orders, 'lines' => $lines]);
    }

    /** Packed: ready to collect (they're told) or ready to send. */
    public function packed(Restaurant $restaurant, Order $order, Notifier $notify)
    {
        $this->mine($restaurant, $order);
        $order->packed_at ??= now();
        if ($order->type !== 'post' && $order->status !== 'ready') {
            $order->status = 'ready';
            $order->ready_at = now();
            $order->save();
            $notify->orderReady($order);
        } else {
            $order->status = 'preparing';
            $order->save();
        }
        return back()->with('ok', 'Order ' . $order->label() . ' is packed' . ($order->type === 'post' ? '. Send it, then add the tracking.' : ' and the customer has been told it’s ready.'));
    }

    /** Sent by post, with the courier and tracking number: the customer gets an email. */
    public function sent(Request $request, Restaurant $restaurant, Order $order, Notifier $notify)
    {
        $this->mine($restaurant, $order);
        $d = $request->validate(['carrier' => 'nullable|string|max:40', 'tracking' => 'nullable|string|max:80']);
        $order->forceFill(['packed_at' => $order->packed_at ?? now(), 'dispatched_at' => now(), 'status' => 'ready', 'ready_at' => now(),
            'carrier' => ($d['carrier'] ?? '') ?: null, 'tracking' => ($d['tracking'] ?? '') ?: null])->save();
        $notify->orderSent($order);
        return back()->with('ok', 'Order ' . $order->label() . ' is on its way. We’ve emailed the customer' . ($order->tracking ? ' the tracking number.' : '.'));
    }

    /** Collected, or delivered. */
    /** A sub-order packed: when they all are, so is the order. */
    public function parcelPacked(Restaurant $restaurant, Order $order, int $parcel)
    {
        $this->mine($restaurant, $order);
        $p = $order->parcels()->findOrFail($parcel);
        $p->update(['packed_at' => $p->packed_at ?? now()]);
        if (! $order->parcels()->whereNull('packed_at')->exists()) { $order->forceFill(['packed_at' => $order->packed_at ?? now(), 'status' => $order->status === 'new' ? 'preparing' : $order->status])->save(); }
        return back()->with('ok', 'Sub-order ' . $p->number() . ' packed.');
    }

    /** A sub-order sent, with its own tracking: the customer hears about that parcel; when all are sent, so is the order. */
    public function parcelSent(Request $request, Restaurant $restaurant, Order $order, int $parcel, Notifier $notify)
    {
        $this->mine($restaurant, $order);
        $d = $request->validate(['carrier' => 'nullable|string|max:40', 'tracking' => 'nullable|string|max:80']);
        $p = $order->parcels()->findOrFail($parcel);
        $p->update(['packed_at' => $p->packed_at ?? now(), 'dispatched_at' => now(), 'carrier' => ($d['carrier'] ?? '') ?: null, 'tracking' => ($d['tracking'] ?? '') ?: null]);
        $notify->parcelSent($order, $p);
        if (! $order->parcels()->whereNull('dispatched_at')->exists()) {
            $order->forceFill(['packed_at' => $order->packed_at ?? now(), 'dispatched_at' => now(), 'status' => 'ready', 'ready_at' => now()])->save();
        }
        return back()->with('ok', 'Sub-order ' . $p->number() . ' sent.');
    }

    public function done(Restaurant $restaurant, Order $order)
    {
        $this->mine($restaurant, $order);
        $order->update(['status' => 'done']);
        if ($order->paid !== 'paid' && $order->pay === 'later') {
            $order->update(['paid' => 'paid']);
            try { app(\App\Services\Loyalty::class)->orderPaid($order); } catch (\Throwable $e) { report($e); }
        }
        return back()->with('ok', 'Order ' . $order->label() . ' is done.');
    }

    /**
     * Refund all or part of an order: back to the card it was paid with, and (in full) any gift voucher gets its
     * money back. A full refund cancels the order and can put the stock back.
     */
    public function refund(Request $request, Restaurant $restaurant, Order $order, Payments $payments, Notifier $notify)
    {
        $this->mine($restaurant, $order);
        $d = $request->validate(['amount' => 'nullable|numeric|min:0.01|max:100000', 'full' => 'nullable|boolean', 'restock' => 'nullable|boolean', 'note' => 'nullable|string|max:200']);
        $cardPaid = $order->stripe_pi && $order->paid === 'paid' ? max(0, $order->dueOnline() - (int) $order->refunded_pence) : 0;
        $full = (bool) ($d['full'] ?? false);
        $amount = $full ? $cardPaid : min($cardPaid, (int) round(((float) ($d['amount'] ?? 0)) * 100));
        if (! $full && $amount <= 0) {
            return back()->withErrors(['amount' => $cardPaid ? 'Enter how much to refund (up to ' . \App\Models\Booking::money($cardPaid) . ').' : 'There’s no card payment on this order to refund.']);
        }
        try {
            if ($amount > 0) { $payments->refundOrder($order, $amount); }
        } catch (\Throwable $e) {
            report($e);
            return back()->withErrors(['amount' => 'Stripe didn’t refund it: ' . $e->getMessage()]);
        }
        DB::transaction(function () use ($order, $amount, $full, $d) {
            $order->refunded_pence = (int) $order->refunded_pence + $amount;
            $order->refund_note = ($d['note'] ?? '') ?: $order->refund_note;
            if ($full) {
                // The voucher gets back what it paid; the order is cancelled.
                if ($order->voucher_id && $order->voucher_pence > 0 && ($v = \App\Models\Voucher::whereKey($order->voucher_id)->lockForUpdate()->first())) {
                    $v->balance_pence += $order->voucher_pence;
                    if ($v->status === 'used') { $v->status = 'active'; }
                    $v->save();
                    $v->redemptions()->create(['amount_pence' => 0, 'order_id' => $order->id, 'note' => \App\Models\Booking::money($order->voucher_pence) . ' put back: order ' . $order->label() . ' refunded']);
                }
                $order->status = 'cancelled';
                $order->paid = $order->paid === 'paid' ? 'refunded' : $order->paid;
            }
            $order->save();
        });
        if ($full && ! empty($d['restock'])) {
            app(\App\Services\Inventory::class)->orderReturned($order->load('items'));
        }
        $notify->orderRefunded($order->fresh());
        return back()->with('ok', 'Order ' . $order->label() . ($full ? ' is cancelled and refunded' : ' has a ' . \App\Models\Booking::money($amount) . ' refund') . '. The customer has been emailed.');
    }

    private function orders(Restaurant $r)
    {
        return Order::where('restaurant_id', $r->id)->where(fn ($q) => $q->whereNotNull('shop_id')->orWhere('type', 'post'))->where('status', '!=', 'pending_payment');
    }

    private function mine(Restaurant $r, Order $o): void
    {
        abort_unless($o->restaurant_id === $r->id && ($o->shop_id || $o->type === 'post'), 404);
    }
}
