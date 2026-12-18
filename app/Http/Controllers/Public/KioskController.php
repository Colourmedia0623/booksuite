<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Restaurant;
use App\Services\Inventory;
use App\Services\Notifier;
use App\Services\Orders;
use App\Services\Payments;
use App\Support\DesignKit;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Kiosk mode: a self-serve ordering screen on a tablet in the restaurant (/k/{token}),
 * plus an order-number screen for a TV (/k/{token}/screen). The secret token in the link is the key.
 */
class KioskController extends Controller
{
    private function venue(string $token): Restaurant
    {
        $r = Restaurant::byKioskToken($token);
        abort_unless($r, 404);
        return $r;
    }

    public function show(string $token, Orders $orders)
    {
        $r = $this->venue($token);
        $open = $r->ordersOpen('kiosk');
        $menus = $open ? $orders->menus($r)->map(fn ($m) => [
            'id' => $m->id, 'name' => $m->name,
            'sections' => $m->sections->filter(fn ($s) => $s->items->isNotEmpty())->map(fn ($s) => [
                'name' => $s->name,
                'items' => $s->items->map(fn ($i) => [
                    'id' => $i->id, 'name' => $i->name, 'desc' => (string) $i->description, 'price' => (int) $i->price_pence,
                    'photo' => $i->photoUrl(), 'available' => (bool) $i->available, 'options' => $i->options ?? [],
                    'diet' => collect($i->dietary ?? [])->map(fn ($k) => MenuItem::DIETARY[$k][0] ?? $k)->values(),
                    'allergens' => collect($i->allergens ?? [])->map(fn ($a) => strtolower(MenuItem::ALLERGENS[$a] ?? $a))->values(),
                ])->values(),
            ])->values(),
        ])->values() : collect();
        return response()->view('public.kiosk', [
            'r' => $r, 'token' => $token, 'open' => $open, 'menus' => $menus, 'pay' => $r->kioskPay(),
            'dine' => $r->setting('kiosk_dine'), 'idle' => (int) $r->setting('kiosk_idle'),
            'logo' => DesignKit::logoUrl($r), 'photo' => DesignKit::photoUrl($r),
        ])->header('X-Robots-Tag', 'noindex')->header('Referrer-Policy', 'no-referrer');
    }

    public function place(Request $request, string $token, Orders $orders, Payments $payments)
    {
        $r = $this->venue($token);
        abort_unless($r->ordersOpen('kiosk'), 403, 'The kiosk is switched off just now.');
        $d = $request->validate([
            'cart' => 'required|array|min:1|max:60',
            'name' => 'required|string|max:60',
            'phone' => 'nullable|string|max:40',
            'notes' => 'nullable|string|max:300',
            'dine' => 'nullable|in:eatin,takeaway',
            'pay' => 'required|in:card,counter',
        ], ['name.required' => 'Please add your name, so we can call you when it’s ready.']);
        $mode = $r->kioskPay();
        $payNow = $mode === 'card' || ($mode === 'either' && $d['pay'] === 'card');
        $fixed = $r->setting('kiosk_dine');
        $dine = $fixed === 'ask' ? ($d['dine'] ?? null) : $fixed;
        [$lines, $total] = $orders->price($r, $d['cart']);
        $o = $orders->place($r, 'kiosk', null, [
            'name' => trim(strip_tags($d['name'])), 'phone' => $d['phone'] ?? null, 'notes' => $d['notes'] ?? null, 'dine' => $dine,
        ], $lines, $total, $payNow);
        $done = route('public.kiosk.done', [$token, $o->token]);
        if ($payNow) {
            try {
                return response()->json(['redirect' => $payments->orderCheckout($o->load('items', 'restaurant'), $done)]);
            } catch (\Throwable $e) {
                report($e);
                $o->delete();
                throw ValidationException::withMessages(['pay' => 'Card payments aren’t working just now. Please choose to pay at the counter.']);
            }
        }
        return response()->json(['number' => $o->number, 'total' => $o->total(), 'paid' => false, 'name' => $o->name]);
    }

    /**
     * Orders taken on the kiosk while the internet was down (pay at the counter). The counter has
     * already dealt with them, so they're saved as done: they count in sales and stock but don't
     * go to the kitchen now. Each has the device's own id, so sending one twice saves it once.
     */
    public function sync(Request $request, string $token, Orders $orders)
    {
        $r = $this->venue($token);
        $d = $request->validate(['orders' => 'present|array|max:200']);
        $done = [];
        foreach ($d['orders'] as $o) {
            $uid = (string) ($o['uid'] ?? '');
            if (! is_array($o) || ! preg_match('/^[A-Za-z0-9_-]{6,60}$/', $uid)) {
                continue;
            }
            if (\App\Models\OfflineOp::seen($r->id, $uid)) {
                $done[] = $uid;
                continue;
            }
            $id = null;
            $problem = null;
            try {
                [$lines, $total] = $orders->price($r, (array) ($o['cart'] ?? []), true, true);
                $fixed = $r->setting('kiosk_dine');
                $dine = $fixed === 'ask' ? (in_array($o['dine'] ?? null, ['eatin', 'takeaway'], true) ? $o['dine'] : null) : $fixed;
                $num = mb_substr(preg_replace('/[^A-Z0-9]/', '', strtoupper((string) ($o['number'] ?? ''))), 0, 8);
                $name = mb_substr(trim(strip_tags((string) ($o['name'] ?? ''))), 0, 60) ?: 'Guest';
                $notes = trim('Taken while offline as ' . $num . '. ' . mb_substr(strip_tags((string) ($o['notes'] ?? '')), 0, 250));
                $order = $orders->place($r, 'kiosk', null, ['name' => $name, 'phone' => isset($o['phone']) ? mb_substr((string) $o['phone'], 0, 40) : null, 'notes' => $notes, 'dine' => $dine], $lines, $total, false);
                try {
                    $at = \Carbon\CarbonImmutable::parse((string) ($o['at'] ?? 'now'))->utc();
                } catch (\Throwable) {
                    $at = now()->toImmutable();
                }
                if ($at->isFuture() || $at->lt(now()->subDays(7))) {
                    $at = now()->toImmutable();
                }
                $order->forceFill(['status' => 'done', 'placed_at' => $at, 'created_at' => $at])->saveQuietly();
                $id = $order->id;
            } catch (ValidationException $e) {
                $problem = collect($e->errors())->flatten()->first();
            } catch (\Throwable $e) {
                report($e);
                $problem = 'Couldn’t be saved.';
            }
            \App\Models\OfflineOp::record($r->id, $uid, 'kiosk', null, $id, $problem);
            $done[] = $uid;
        }
        return response()->json(['done' => $done]);
    }

    /** Back from card payment (or cancelled). */
    public function done(Request $request, string $token, string $order, Payments $payments)
    {
        $r = $this->venue($token);
        $o = Order::where('token', $order)->where('restaurant_id', $r->id)->where('type', 'kiosk')->firstOrFail();
        if ($request->filled('session_id') && $o->status === 'pending_payment' && $o->stripe_session === $request->query('session_id') && $payments->enabled($r)) {
            try {
                $payments->markOrderPaid($payments->stripe($r)->checkout->sessions->retrieve($o->stripe_session));
                $o->refresh();
            } catch (\Throwable) {
            }
        }
        return response()->view('public.kiosk-done', ['r' => $r, 'o' => $o, 'token' => $token, 'cancelled' => $o->status === 'pending_payment'])
            ->header('X-Robots-Tag', 'noindex')->header('Referrer-Policy', 'no-referrer');
    }

    /** Card payment abandoned: send the order through to pay at the counter instead. */
    public function counter(string $token, string $order)
    {
        $r = $this->venue($token);
        $o = Order::where('token', $order)->where('restaurant_id', $r->id)->where('type', 'kiosk')->where('status', 'pending_payment')->firstOrFail();
        $o->forceFill(['status' => 'new', 'pay' => 'later', 'placed_at' => now()])->save();
        app(Notifier::class)->orderPlaced($o);
        app(Inventory::class)->orderPlaced($o->load('items'));
        return redirect()->route('public.kiosk.done', [$token, $o->token]);
    }

    /** A TV screen showing order numbers: being prepared and ready to collect. */
    public function screen(Request $request, string $token)
    {
        $r = $this->venue($token);
        $wall = $r->wallNow();
        $since = now()->subSeconds((int) $wall->startOfDay()->diffInSeconds($wall, true));
        $list = Order::where('restaurant_id', $r->id)->whereIn('type', ['kiosk', 'collection'])->whereIn('status', ['new', 'preparing', 'ready'])
            ->where('placed_at', '>=', $since)->orderBy('placed_at')->get(['number', 'status', 'ready_at']);
        $data = [
            'preparing' => $list->whereIn('status', ['new', 'preparing'])->pluck('number')->values(),
            'ready' => $list->where('status', 'ready')->sortByDesc('ready_at')->pluck('number')->values(),
        ];
        if ($request->wantsJson()) {
            return response()->json($data);
        }
        return response()->view('public.kiosk-screen', ['r' => $r, 'token' => $token, 'data' => $data, 'logo' => DesignKit::logoUrl($r)])->header('X-Robots-Tag', 'noindex');
    }
}
