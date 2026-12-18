<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\Table;
use App\Services\Orders;
use App\Services\Payments;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Ordering for guests: at the table (from its QR code) or for collection. */
class OrderController extends Controller
{
    /** /t/{code}: the QR code on a table. */
    public function table(string $code, Orders $orders)
    {
        $table = Table::where('order_code', $code)->with('restaurant')->firstOrFail();
        return $this->page($table->restaurant, 'table', $table, $orders);
    }

    /** /stay/{token}/room-service: guests staying order to their room; it goes on the room bill. */
    public function room(string $token, Orders $orders, \App\Services\StayDining $dining)
    {
        $stay = \App\Models\Stay::where('token', $token)->with('restaurant', 'unit', 'type')->firstOrFail();
        abort_unless($dining->roomServiceOpen($stay), 404);
        return $this->page($stay->restaurant, 'room', null, $orders, $stay);
    }

    /** /r/{slug}/order: collection. */
    public function collection(Request $request, Restaurant $restaurant, Orders $orders)
    {
        // ?embed=1: inside the venue's own website (the takeaway widget).
        $resp = $this->page($restaurant, 'collection', null, $orders, null, $request->boolean('embed'));
        return $request->boolean('embed') ? $resp->header('Content-Security-Policy', 'frame-ancestors *')->header('X-Frame-Options', '') : $resp;
    }

    /**
     * /r/{slug}/shop/{shop?}: one of the business's online shops, by collection, with its own basket. Without a
     * shop: the first one (or every collection, for a business that hasn't made any shops).
     */
    public function shop(Request $request, Restaurant $restaurant, Orders $orders, ?string $shop = null)
    {
        $shops = $restaurant->shops()->where('visible', true)->get();
        $s = $shop ? $shops->firstWhere('slug', $shop) : $shops->first();
        abort_if($shop && ! $s, 404);
        abort_if($orders->shop($restaurant, $s)->isEmpty(), 404);
        return $this->page($restaurant, 'collection', null, $orders, null, $request->boolean('embed'), $s ?: true);
    }

    private function page(Restaurant $r, string $type, ?Table $table, Orders $orders, ?\App\Models\Stay $stay = null, bool $embed = false, \App\Models\Shop|bool $shop = false)
    {
        $shopModel = $shop instanceof \App\Models\Shop ? $shop : null;
        $shop = (bool) $shop;
        $modes = [];
        if (! in_array($type, ['table', 'room'], true)) {
            if ($r->ordersOpen('collection') && $r->collectionSlots()) { $modes[] = 'collection'; }
            if ($r->ordersOpen('delivery') && $r->deliverySlots()) { $modes[] = 'delivery'; }
        }
        $open = $type === 'table' ? $r->ordersOpen('table') : ($type === 'room' ? true : (bool) $modes);
        $slots = $type === 'collection' ? $r->collectionSlots() : [];
        $pay = $r->setting('order_pay');
        if (! $r->takesOrderPayments() || $type === 'room') {
            $pay = 'later';
        }
        return response()->view('public.order', [
            'r' => $r, 'type' => $type, 'table' => $table, 'stay' => $stay, 'open' => $open,
            'menus' => $open ? ($shop ? $orders->shop($r, $shopModel) : $orders->menus($r, ! in_array($type, ['table', 'room'], true))) : collect(), 'slots' => $slots, 'pay' => $pay,
            'shop' => $shop, 'shopModel' => $shopModel,
            'modes' => $modes, 'deliverySlots' => in_array('delivery', $modes, true) ? $r->deliverySlots() : [],
            'zones' => in_array('delivery', $modes, true) ? $r->deliveryZones() : [], 'embed' => $embed,
        ])->header('X-Robots-Tag', $type === 'table' ? 'noindex' : 'all');
    }

    public function place(Request $request, Restaurant $restaurant, Orders $orders, Payments $payments)
    {
        $d = $request->validate([
            'type' => 'required|in:table,collection,delivery,room',
            'address' => 'nullable|string|max:200',
            'postcode' => 'nullable|string|max:12',
            'table' => 'nullable|string|max:64',
            'cart' => 'required|array|min:1|max:60',
            'name' => 'nullable|string|max:120',
            'phone' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:190',
            'time' => 'nullable|string|max:5',
            'notes' => 'nullable|string|max:500',
            'pay' => 'required|in:online,later',
            'tip_percent' => 'nullable|numeric|min:0|max:30',
        ]);
        $type = $d['type'];
        if ($type === 'room') {
            return $this->placeRoom($restaurant, $d, $orders);
        }
        abort_unless($restaurant->ordersOpen($type), 403, 'Ordering is closed just now.');
        $table = null;
        $guest = ['name' => $d['name'] ?? null, 'phone' => $d['phone'] ?? null, 'email' => $d['email'] ?? null, 'notes' => $d['notes'] ?? null];
        if ($type === 'table') {
            $table = Table::where('order_code', (string) ($d['table'] ?? ''))->where('restaurant_id', $restaurant->id)->first();
            if (! $table) {
                throw ValidationException::withMessages(['table' => 'Please scan the QR code on your table again.']);
            }
        } elseif ($type === 'delivery') {
            if (empty($d['name']) || empty($d['phone'])) {
                throw ValidationException::withMessages(['name' => 'Add your name and mobile number, so the driver can reach you.']);
            }
            $pc = \App\Support\Region::postcode((string) ($d['postcode'] ?? ''), $restaurant);
            if (! $pc) {
                throw ValidationException::withMessages(['postcode' => 'Please enter your full ' . strtolower(\App\Support\Region::of($restaurant)['postcode']) . '.']);
            }
            $zone = $restaurant->deliveryZoneFor($pc);
            if (! $zone) {
                throw ValidationException::withMessages(['postcode' => 'Sorry, we don’t deliver to ' . $pc . '.']);
            }
            if (trim((string) ($d['address'] ?? '')) === '') {
                throw ValidationException::withMessages(['address' => 'Please add your address.']);
            }
            if (! in_array($d['time'] ?? '', $restaurant->deliverySlots(), true)) {
                throw ValidationException::withMessages(['time' => 'Please choose a delivery time.']);
            }
            $guest += ['collect_at' => $restaurant->wallNow()->format('Y-m-d') . ' ' . $d['time'] . ':00', 'address' => trim(strip_tags($d['address'])), 'postcode' => $pc, 'zone' => $zone['name']];
        } else {
            if (empty($d['name']) || (empty($d['phone']) && empty($d['email']))) {
                throw ValidationException::withMessages(['name' => 'Add your name and a mobile number or email, so we can tell you when it’s ready.']);
            }
            if (! in_array($d['time'] ?? '', $restaurant->collectionSlots(), true)) {
                throw ValidationException::withMessages(['time' => 'Please choose a collection time.']);
            }
            $guest['collect_at'] = $restaurant->wallNow()->format('Y-m-d') . ' ' . $d['time'] . ':00';
        }
        $mode = $restaurant->takesOrderPayments() ? $restaurant->setting('order_pay') : 'later';
        $payNow = $mode === 'online' || ($mode === 'either' && $d['pay'] === 'online');
        [$lines, $total] = $orders->price($restaurant, $d['cart'], false, false, in_array($type, ['collection', 'delivery'], true));
        if ($type === 'delivery') {
            if ($total < $zone['min']) {
                throw ValidationException::withMessages(['cart' => 'The minimum order for delivery to ' . $guest['postcode'] . ' is ' . \App\Models\Booking::money($zone['min']) . '.']);
            }
            $guest['fee'] = Restaurant::deliveryFee($zone, $total);
            $total += $guest['fee'];
        }
        if ($payNow && $restaurant->takesTips() && ! empty($d['tip_percent'])) {
            $guest['tip'] = (int) round($total * (float) $d['tip_percent'] / 100);
        }
        $o = $orders->place($restaurant, $type, $table, $guest, $lines, $total, $payNow);
        if ($payNow) {
            try {
                return response()->json(['redirect' => $payments->orderCheckout($o->load('items', 'restaurant', 'table'))]);
            } catch (\Throwable $e) {
                report($e);
                $o->delete();
                throw ValidationException::withMessages(['pay' => 'Card payments aren’t working just now. Please try again, or ask a member of staff.']);
            }
        }
        return response()->json(['redirect' => $o->url()]);
    }

    /** Room service: no payment now, it goes on the room bill. */
    private function placeRoom(Restaurant $r, array $d, Orders $orders)
    {
        $dining = app(\App\Services\StayDining::class);
        $stay = \App\Models\Stay::where('token', (string) ($d['table'] ?? ''))->where('restaurant_id', $r->id)->with('restaurant', 'unit')->first();
        if (! $stay || ! $dining->roomServiceOpen($stay)) {
            throw ValidationException::withMessages(['table' => 'Room service isn’t available for this booking just now. Please call reception.']);
        }
        [$lines, $total] = $orders->price($r, $d['cart']);
        $room = $stay->unit?->name ?? 'Room';
        $o = \Illuminate\Support\Facades\DB::transaction(function () use ($r, $stay, $d, $lines, $total, $orders, $dining, $room) {
            $o = $orders->place($r, 'room', null, ['name' => $room . ' · ' . $stay->name, 'phone' => $stay->phone, 'email' => $stay->email,
                'notes' => trim('Deliver to ' . $room . '. ' . ($d['notes'] ?? ''))], $lines, $total, false);
            $o->forceFill(['stay_id' => $stay->id, 'pay' => 'room'])->save();
            $dining->chargeOrder($stay, $o);
            return $o;
        });
        return response()->json(['redirect' => $o->url()]);
    }

    /** /o/{token}: order tracking. */
    public function status(Request $request, string $token, Payments $payments)
    {
        $o = Order::where('token', $token)->with(['restaurant', 'items', 'table'])->firstOrFail();
        if ($request->filled('session_id') && $o->status === 'pending_payment' && $o->stripe_session === $request->query('session_id') && $payments->enabled($o->restaurant)) {
            try {
                $payments->markOrderPaid($payments->stripe($o->restaurant)->checkout->sessions->retrieve($o->stripe_session));
                $o->refresh();
            } catch (\Throwable) {
            }
        }
        if ($request->wantsJson()) {
            return response()->json(['status' => $o->status, 'label' => $o->statusLabel()]);
        }
        return response()->view('public.order-status', ['o' => $o, 'r' => $o->restaurant])->header('X-Robots-Tag', 'noindex')->header('Referrer-Policy', 'no-referrer')
            // An order placed in the takeaway widget lands here inside the venue's website.
            ->header('Content-Security-Policy', 'frame-ancestors *')->header('X-Frame-Options', '');
    }
}
