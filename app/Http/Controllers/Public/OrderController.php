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
        abort_unless($restaurant->allows('shop'), 404);
        $shops = $restaurant->shops()->where('visible', true)->get();
        $s = $shop ? $shops->firstWhere('slug', $shop) : $shops->first();
        abort_if($shop && ! $s, 404);
        abort_if($orders->shop($restaurant, $s)->isEmpty(), 404);
        return $this->page($restaurant, 'collection', null, $orders, null, $request->boolean('embed'), $s ?: true);
    }

    /** A collection's own page: the shop showing just that collection, with its photo filling the left. */
    public function shopCollection(Request $request, Restaurant $restaurant, Orders $orders, string $shop, int $collection)
    {
        abort_unless($restaurant->allows('shop'), 404);
        $s = $restaurant->shops()->where('visible', true)->where('slug', $shop)->firstOrFail();
        $c = $restaurant->collections()->where('visible', true)->findOrFail($collection);
        $request->attributes->set('only_collection', (int) $c->id);
        view()->share('collectionPage', $c);
        view()->share('productMeta', ['title' => $c->name . ' · ' . $s->name . ' · ' . $restaurant->name, 'description' => mb_substr((string) $c->description, 0, 160), 'image' => $c->photoUrl()]);
        abort_if($orders->shop($restaurant, $s, (int) $c->id)->isEmpty(), 404);
        return $this->page($restaurant, 'collection', null, $orders, null, $request->boolean('embed'), $s);
    }

    /** A product's own link: the shop, opened on that product (the page's title and description are the product's). */
    public function shopProduct(Request $request, Restaurant $restaurant, Orders $orders, string $shop, int $product)
    {
        $s = $restaurant->shops()->where('visible', true)->where('slug', $shop)->firstOrFail();
        $item = \App\Models\MenuItem::where('restaurant_id', $restaurant->id)->whereIn('kind', ['product', 'hamper'])->findOrFail($product);
        view()->share('productMeta', ['title' => $item->name . ' · ' . $s->name . ' · ' . $restaurant->name, 'description' => mb_substr((string) $item->description, 0, 160), 'image' => $item->photoUrl()]);
        return $this->shop($request, $restaurant, $orders, $shop);
    }

    private function page(Restaurant $r, string $type, ?Table $table, Orders $orders, ?\App\Models\Stay $stay = null, bool $embed = false, \App\Models\Shop|bool $shop = false)
    {
        $shopModel = $shop instanceof \App\Models\Shop ? $shop : null;
        $shop = (bool) $shop;
        $modes = [];
        if (! in_array($type, ['table', 'room'], true)) {
            $cDays = (! $shopModel || $shopModel->collect_on) && $r->ordersOpen('collection') ? $r->orderDays('collection', $shopModel) : [];
            $dDays = (! $shopModel || $shopModel->delivery_on) && $r->ordersOpen('delivery') ? $r->orderDays('delivery', $shopModel) : [];
            if ($cDays) { $modes[] = 'collection'; }
            if ($dDays) { $modes[] = 'delivery'; }
            // A shop can also send orders by post, whenever it likes.
            if ($shopModel && $shopModel->post_on) { $modes[] = 'post'; }
        }
        $open = $type === 'table' ? $r->ordersOpen('table') : ($type === 'room' ? true : (bool) $modes);
        $slots = $type === 'collection' ? $r->collectionSlots() : [];
        $pay = $r->setting('order_pay');
        if (! $r->takesOrderPayments() || $type === 'room') {
            $pay = 'later';
        }
        return response()->view('public.order', [
            'r' => $r, 'type' => $type, 'table' => $table, 'stay' => $stay, 'open' => $open,
            'menus' => $open ? ($shop ? $orders->shop($r, $shopModel, request()->attributes->get('only_collection')) : $orders->menus($r, ! in_array($type, ['table', 'room'], true))) : collect(), 'slots' => $slots, 'pay' => $pay,
            'shop' => $shop, 'shopModel' => $shopModel,
            'me' => $type === 'collection' && ! $embed ? app(AccountController::class)->current(request(), $r) : null,
            'accounts' => $shop && ! $embed && AccountController::accountsOn($r),
            'modes' => $modes, 'deliverySlots' => [], 'cDays' => $cDays ?? [], 'dDays' => $dDays ?? [], 'shipDays' => in_array('post', $modes, true) ? ($shopModel ? $shopModel->dispatchDays() : $r->dispatchDays()) : [],
            'zones' => in_array('delivery', $modes, true) ? $r->deliveryZones() : [], 'embed' => $embed,
        ])->header('X-Robots-Tag', $type === 'table' ? 'noindex' : 'all');
    }

    /** Back from PayPal: take the payment, then on to the order's page (or the website page the guest came from). */
    public function paypalReturn(Request $request, string $token, \App\Services\PayPal $paypal)
    {
        $o = Order::where('token', $token)->with('restaurant')->firstOrFail();
        $id = (string) $request->query('token');
        $done = preg_match('/^[A-Z0-9]{5,40}$/', $id) ? $paypal->captureOrder($o, $id) : null;
        $back = $this->safeBack($o->restaurant, (string) $request->query('back')) ?? $o->url();
        return redirect()->to($back . (str_contains($back, '?') ? '&' : '?') . ($done ? 'paid=1' : 'cancelled=1'));
    }

    /** A page to come back to after paying: only the venue's own website or BookSuite address. */
    private function safeBack(Restaurant $r, string $url): ?string
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if ($host === '' || ! str_starts_with($url, 'https://')) { return null; }
        $ok = array_filter([parse_url((string) \App\Support\SiteBuilder::address($r), PHP_URL_HOST), parse_url((string) $r->ownAddress(), PHP_URL_HOST), parse_url((string) config('booksuite.app_url'), PHP_URL_HOST), parse_url((string) config('booksuite.site_url'), PHP_URL_HOST)]);
        return in_array($host, array_map('strtolower', $ok), true) ? mb_substr($url, 0, 500) : null;
    }

    /** From the reminder email: their unpaid shop order, back in the basket to finish. */
    public function resume(Restaurant $restaurant, string $token)
    {
        $o = Order::where('restaurant_id', $restaurant->id)->where('token', $token)->where('status', 'pending_payment')->with('items', 'shop')->first();
        if (! $o) { return redirect()->route('public.shop', $restaurant); }
        $cart = $o->items->map(fn ($i) => ['id' => $i->menu_item_id, 'name' => $i->name, 'unit' => (int) $i->unit_pence, 'qty' => (int) $i->qty, 'opts' => [], 'labels' => (array) ($i->options ?? []), 'notes' => (string) ($i->notes ?? ''), 'ship_on' => $i->dispatch_on?->format('Y-m-d')])->all();
        // Choices are matched by name again by the basket's server-side pricing; keep the indexes when we can.
        foreach ($o->items as $k => $i) {
            $m = \App\Models\MenuItem::find($i->menu_item_id);
            foreach ((array) ($i->options ?? []) as $name) {
                foreach ((array) ($m?->options ?? []) as $gi => $grp) { foreach ($grp['choices'] ?? [] as $ci => $c) { if (($c['name'] ?? '') === $name) { $cart[$k]['opts'][] = [$gi, $ci]; continue 3; } } }
            }
        }
        $shop = $o->shop && $o->shop->visible ? $o->shop : null;
        $checkout = self::resumeCheckout($o, $cart);
        // "Edit" from the pay page: this unpaid order is replaced by the one they check out next (no reminder email for it).
        if (request()->boolean('edit')) { $o->forceFill(['status' => 'cancelled'])->save(); }
        return response()->view('public.account.again', ['r' => $restaurant, 'cart' => $cart, 'key' => 'bs-cart-' . $restaurant->id . '-shop' . ($shop ? '-' . $shop->id : ''), 'to' => $shop ? $shop->url() : route('public.shop', $restaurant), 'missing' => [], 'checkout' => $checkout]);
    }

    /**
     * The checkout as they left it, in the basket's own saved shape: how it's coming, who's ordering, where each item
     * goes (several addresses come back as the same list, each item on its own address), the shipping picked and billing.
     */
    public static function resumeCheckout(Order $o, array &$cart): array
    {
        $split = function (string $name): array { $p = preg_split('/\s+/', trim($name), 2); return [$p[0] ?? '', $p[1] ?? '']; };
        $drop = function (array $s) use ($split): array {
            [$f, $l] = $split((string) ($s['name'] ?? ''));
            $d = ['first' => (string) ($s['first'] ?? $f), 'last' => (string) ($s['last'] ?? $l), 'line1' => (string) ($s['line1'] ?? ($s['address'] ?? '')), 'line2' => (string) ($s['line2'] ?? ''),
                'town' => (string) ($s['town'] ?? ''), 'county' => (string) ($s['county'] ?? ''), 'postcode' => (string) ($s['postcode'] ?? '')];
            $d['name'] = trim($d['first'] . ' ' . $d['last']);
            $d['address'] = (string) ($s['address'] ?? trim($d['line1'] . ', ' . $d['line2'], ', '));
            return $d;
        };
        $form = ['type' => $o->type, 'name' => (string) $o->name, 'phone' => (string) $o->phone, 'email' => (string) $o->email, 'notes' => (string) ($o->notes ?? '')];
        $drops = []; $multi = false; $ship = [];
        if ($o->type === 'post') {
            // Every distinct address on the items, in the order they first appear.
            $keyOf = fn (array $s) => mb_strtolower(implode('|', [$s['name'] ?? '', $s['address'] ?? '', $s['postcode'] ?? '']));
            $seen = [];
            foreach ($o->items->values() as $k => $i) {
                $s = (array) ($i->ship_to ?? []); unset($s['service']);
                if (! $s) { continue; }
                $key = $keyOf($s);
                if (! isset($seen[$key])) { $seen[$key] = count($drops); $drops[] = $drop($s); }
                if (isset($cart[$k])) { $cart[$k]['to'] = $seen[$key]; }
            }
            $multi = count($drops) > 1;
            $one = $drops[0] ?? $drop(['name' => $o->name, 'address' => $o->address, 'town' => $o->town, 'postcode' => $o->postcode]);
            if (! $multi) { foreach ($cart as $k => $l) { $cart[$k]['to'] = 0; } }
            $form['multi_pick'] = $multi ? '1' : '0';
            foreach (['first', 'last', 'line1', 'line2', 'town', 'county', 'postcode'] as $f) { $form['post_' . $f] = $one[$f]; }
            // The shipping option chosen for each address, matched to the address by its postcode.
            foreach ((array) ($o->shipping ?? []) as $g) {
                $pc = strtoupper(str_replace(' ', '', (string) ($g['postcode'] ?? '')));
                foreach ($drops ?: [$one] as $dk => $dd) { if (strtoupper(str_replace(' ', '', $dd['postcode'])) === $pc && ! empty($g['id'])) { $ship[$dk] = (int) $g['id']; break; } }
            }
            if (! $multi) { $drops = []; }
        } elseif ($o->type === 'delivery') {
            $form['address'] = (string) $o->address; $form['postcode'] = (string) $o->postcode;
        }
        // Billing: the same as where it went, or its own address.
        $b = (array) ($o->billing ?? []);
        $to = $drops[0] ?? null;
        $same = ! $b || ($o->type === 'post' && ! $multi && strcasecmp((string) ($b['postcode'] ?? ''), (string) ($form['post_postcode'] ?? '')) === 0 && strcasecmp((string) ($b['address'] ?? ''), (string) ($o->address ?? '')) === 0);
        $form['bill_same'] = $same;
        if (! $same) {
            $bb = $drop($b);
            foreach (['first', 'last', 'line1', 'line2', 'town', 'county', 'postcode'] as $f) { $form['bill_' . $f] = $bb[$f]; }
        }
        return ['form' => array_filter($form, fn ($v) => $v !== null), 'drops' => $drops, 'multi' => $multi, 'ship' => (object) $ship];
    }

    /** "Email me when it's back" on a sold-out product. */
    public function stockAlert(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate(['product' => 'required|integer', 'email' => 'required|email|max:190']);
        $p = \App\Models\MenuItem::where('restaurant_id', $restaurant->id)->whereIn('kind', ['product', 'hamper'])->findOrFail($d['product']);
        \App\Models\StockAlert::updateOrCreate(['menu_item_id' => $p->id, 'email' => strtolower($d['email'])], ['restaurant_id' => $restaurant->id, 'sent_at' => null]);
        return response()->json(['ok' => true, 'message' => 'Thanks. We’ll email you when ' . $p->name . ' is back.']);
    }

    /** Stars and a few words for something they bought, from their order page. Shown once the business approves it. */
    public function review(Request $request, string $token)
    {
        $o = Order::where('token', $token)->where('paid', 'paid')->with('items', 'restaurant')->firstOrFail();
        $d = $request->validate(['product' => 'required|integer', 'rating' => 'required|integer|min:1|max:5', 'text' => 'nullable|string|max:1000', 'name' => 'nullable|string|max:80']);
        abort_unless($o->items->contains('menu_item_id', (int) $d['product']), 404);
        \App\Models\ProductReview::updateOrCreate(['order_id' => $o->id, 'menu_item_id' => (int) $d['product']], [
            'restaurant_id' => $o->restaurant_id, 'name' => mb_substr(trim((string) ($d['name'] ?? '')) ?: \Illuminate\Support\Str::before((string) $o->name, ' ') ?: 'A customer', 0, 80),
            'rating' => (int) $d['rating'], 'text' => ($d['text'] ?? '') ?: null, 'status' => 'pending']);
        return back()->with('ok', 'Thank you for your review. It’ll show once it’s been checked.');
    }

    /** The basket's live total: money off, postage and gift voucher, without placing anything. */
    public function quote(Request $request, Restaurant $restaurant, Orders $orders)
    {
        $d = $request->validate(['cart' => 'required|array|min:1|max:60', 'shop' => 'nullable|integer', 'type' => 'nullable|string|max:12', 'fee' => 'nullable|integer|min:0|max:100000',
            'code' => 'nullable|string|max:40', 'voucher' => 'nullable|string|max:40', 'card' => 'nullable|string|max:40', 'use_points' => 'nullable|boolean', 'email' => 'nullable|string|max:190',
            'multi' => 'nullable|boolean', 'postcode' => 'nullable|string|max:12', 'addresses' => 'nullable|array|max:20', 'addresses.*.postcode' => 'nullable|string|max:12',
            'addresses.*.county' => 'nullable|string|max:60', 'county' => 'nullable|string|max:60',
            'ship' => 'nullable|array', 'ship.*' => 'nullable|integer']);
        $shop = ! empty($d['shop']) ? $restaurant->shops()->where('visible', true)->find((int) $d['shop']) : null;
        try {
            [$qLines, $items] = $orders->price($restaurant, $d['cart'], false, true, true);
            $d['drop_spends'] = self::dropSpends($d, $qLines);
            $plan = self::shippingPlan($restaurant, $shop, $d, $qLines);
            if ($plan) { $d['shipping_total'] = $plan['total']; }
        } catch (ValidationException $e) {
            return response()->json(['errors' => $e->errors()], 422);
        }
        $q = app(\App\Services\Checkout::class)->quote($restaurant, $shop, $items, $d, $d['email'] ?? null, (string) ($d['type'] ?? 'collection'), (int) ($d['fee'] ?? 0));
        return response()->json([
            'lines' => array_map(fn ($l) => ['label' => $l[0], 'pence' => $l[1]], $q['lines']),
            'total' => $q['total'], 'due' => $q['due'], 'errors' => $q['errors'], 'post' => $q['post'],
            'shipping' => $plan ? array_map(fn ($g) => ['postcode' => $g['postcode'], 'zone' => $g['zone'], 'chosen' => $g['chosen']['id'] ?? null,
                'options' => array_map(fn ($o) => $o + ['label' => \App\Models\Booking::money($o['price'])], $g['options'])], $plan['groups']) : null,
            'code' => $q['discount']['code'] ?? null, 'voucher' => $q['voucher'] ? ['code' => $q['voucher']['code'], 'left' => $q['voucher']['left']] : null,
            'card' => $q['member'] ? ['code' => $q['member']['code'], 'points' => $q['member']['points'], 'can_spend' => $q['member']['can_spend'], 'spend_points' => $q['member']['spend_points'], 'spend_value' => $q['member']['spend_value']] : null,
        ]);
    }

    /**
     * The shop's shipping options, for each address the order goes to: what's on offer there, what they chose (or the
     * cheapest), and the total. Null when the shop doesn't use shipping options (then its single postage price applies).
     */
    private static function shippingPlan(Restaurant $r, ?\App\Models\Shop $shop, array $d, array $lines): ?array
    {
        $svc = app(\App\Services\Shipping::class);
        if (($d['type'] ?? '') !== 'post' || ! $svc->uses($r, $shop)) { return null; }
        $multi = ! empty($d['multi']);
        $groups = [];
        foreach (array_values($d['cart']) as $i => $row) {
            if (! isset($lines[$i])) { continue; }
            $k = $multi ? max(0, min(19, (int) ($row['to'] ?? 0))) : 0;
            $groups[$k][] = $lines[$i];
        }
        $plan = ['groups' => [], 'total' => 0, 'error' => null];
        foreach ($groups as $k => $ls) {
            $pc = (string) ($multi ? ($d['addresses'][$k]['postcode'] ?? '') : ($d['postcode'] ?? ''));
            $norm = \App\Support\Region::postcode($pc, $r);
            if (! $norm) { $plan['groups'][$k] = ['postcode' => $pc, 'options' => [], 'chosen' => null, 'zone' => null]; continue; }
            $county = (string) ($multi ? ($d['addresses'][$k]['county'] ?? '') : ($d['recipient']['county'] ?? ($d['county'] ?? '')));
            $opts = $svc->options($r, $shop, $norm, $ls, $county);
            $want = (int) (($d['ship'][$k] ?? 0));
            $chosen = collect($opts)->firstWhere('id', $want) ?? ($opts[0] ?? null);
            $zone = \App\Services\Shipping::zone($norm);
            if (! $opts && ! $plan['error']) { $plan['error'] = 'Sorry, we can’t send this to ' . $norm . ' (' . \App\Services\Shipping::zoneName($zone) . '). Please choose another address.'; }
            $plan['groups'][$k] = ['postcode' => $norm, 'options' => $opts, 'chosen' => $chosen, 'zone' => \App\Services\Shipping::zoneName($zone)];
            $plan['total'] += (int) ($chosen['price'] ?? 0);
        }
        return $plan;
    }

    /** An order going to several addresses: what's going to each one (for its postage). Index = address number. */
    private static function dropSpends(array $d, array $lines): array
    {
        if (empty($d['multi']) || ($d['type'] ?? '') !== 'post') { return []; }
        $out = [];
        foreach (array_values($d['cart']) as $i => $row) {
            if (! isset($lines[$i])) { continue; }
            $to = max(0, min(19, (int) ($row['to'] ?? 0)));
            $out[$to] = ($out[$to] ?? 0) + $lines[$i]['unit_pence'] * $lines[$i]['qty'];
        }
        ksort($out);
        return $out;
    }

    public function place(Request $request, Restaurant $restaurant, Orders $orders, Payments $payments)
    {
        $d = $request->validate([
            'type' => 'required|in:table,collection,delivery,room,post',
            'shop' => 'nullable|integer',
            'code' => 'nullable|string|max:40', 'voucher' => 'nullable|string|max:40', 'card' => 'nullable|string|max:40', 'use_points' => 'nullable|boolean',
            'town' => 'nullable|string|max:80',
            'address' => 'nullable|string|max:200',
            'postcode' => 'nullable|string|max:12',
            'table' => 'nullable|string|max:64',
            'multi' => 'nullable|boolean', 'addresses' => 'nullable|array|max:20', 'save_addresses' => 'nullable|boolean',
            'create_account' => 'nullable|boolean', 'account_password' => 'nullable|string|max:200',
            'billing' => 'nullable', 'billing.first' => 'nullable|string|max:60', 'billing.last' => 'nullable|string|max:60', 'billing.line1' => 'nullable|string|max:100',
            'billing.line2' => 'nullable|string|max:100', 'billing.town' => 'nullable|string|max:80', 'billing.county' => 'nullable|string|max:60', 'billing.postcode' => 'nullable|string|max:12',
            'ship' => 'nullable|array', 'ship.*' => 'nullable|integer',
            'recipient' => 'nullable|array', 'recipient.first' => 'nullable|string|max:60', 'recipient.last' => 'nullable|string|max:60', 'recipient.line1' => 'nullable|string|max:100',
            'recipient.line2' => 'nullable|string|max:100', 'recipient.county' => 'nullable|string|max:60',
            'addresses.*.name' => 'nullable|string|max:120', 'addresses.*.address' => 'nullable|string|max:200', 'addresses.*.town' => 'nullable|string|max:80', 'addresses.*.postcode' => 'nullable|string|max:12',
            'addresses.*.county' => 'nullable|string|max:60', 'addresses.*.first' => 'nullable|string|max:60', 'addresses.*.last' => 'nullable|string|max:60', 'addresses.*.line1' => 'nullable|string|max:100', 'addresses.*.line2' => 'nullable|string|max:100',
            'cart' => 'required|array|min:1|max:60',
            'name' => 'nullable|string|max:120',
            'phone' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:190',
            'time' => 'nullable|string|max:5', 'date' => 'nullable|date_format:Y-m-d',
            'notes' => 'nullable|string|max:500',
            'pay' => 'required|in:online,later,paypal',
            'tip_percent' => 'nullable|numeric|min:0|max:30',
        ]);
        $type = $d['type'];
        if ($type === 'room') {
            return $this->placeRoom($restaurant, $d, $orders);
        }
        // From one of the online shops: its own rules for collecting and posting.
        $shop = ! empty($d['shop']) ? $restaurant->shops()->where('visible', true)->find((int) $d['shop']) : null;
        // A step-by-step hamper shop still sells ready-made hampers, kits and single items on their own:
        // "basket first" is how the page leads a customer, not a rule on what an order may hold.
        if ($type === 'post') {
            abort_unless($shop && $shop->post_on, 403, 'This shop doesn’t send orders by post.');
        } else {
            abort_unless($restaurant->ordersOpen($type), 403, 'Ordering is closed just now.');
            // The shop's own switches: it may not offer collection or local delivery.
            if ($shop && (($type === 'collection' && ! $shop->collect_on) || ($type === 'delivery' && ! $shop->delivery_on))) {
                abort(403, 'This shop doesn’t offer ' . ($type === 'delivery' ? 'delivery' : 'collection') . '.');
            }
        }
        // An account made at checkout: checked before the order is taken, made once it is.
        $makeAccount = $request->boolean('create_account') && ! app(AccountController::class)->current($request, $restaurant) && AccountController::accountsOn($restaurant);
        if ($makeAccount) {
            if (empty($d['email'])) { throw ValidationException::withMessages(['email' => 'Add your email to create an account.']); }
            if (AccountController::taken($restaurant, (string) $d['email'])) {
                throw ValidationException::withMessages(['email' => 'There’s already an account with this email. Sign in to use it, or untick “Create an account”.']);
            }
            \Illuminate\Support\Facades\Validator::make(['password' => (string) ($d['account_password'] ?? '')], ['password' => ['required', \Illuminate\Validation\Rules\Password::min(8)->letters()->numbers()]],
                ['password.required' => 'Choose a password for your account.'])->validate();
        }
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
            $day = $d['date'] ?? $restaurant->wallNow()->format('Y-m-d');
            if (! in_array($d['time'] ?? '', $restaurant->orderDays('delivery', $shop)[$day] ?? [], true)) {
                throw ValidationException::withMessages(['time' => 'Please choose a delivery day and time.']);
            }
            $guest += ['collect_at' => $day . ' ' . $d['time'] . ':00', 'address' => trim(strip_tags($d['address'])), 'postcode' => $pc, 'zone' => $zone['name']];
        } elseif ($type === 'post') {
            if (empty($d['name']) || empty($d['email'])) {
                throw ValidationException::withMessages(['name' => 'Add your name and email, so we can send your receipt and tracking.']);
            }
            $pc = \App\Support\Region::postcode((string) ($d['postcode'] ?? ''), $restaurant);
            if (! $pc || trim((string) ($d['address'] ?? '')) === '' || trim((string) ($d['town'] ?? '')) === '') {
                throw ValidationException::withMessages(['address' => 'Please add the address to send it to: street, town and postcode.']);
            }
            $guest += ['address' => trim(strip_tags($d['address'])), 'town' => trim(strip_tags($d['town'])), 'postcode' => $pc];
            // Gifts to several people: every address in use needs a name, street, town and postcode.
            if (! empty($d['multi'])) {
                $drops = [];
                foreach (array_values($d['cart']) as $row) {
                    $to = max(0, min(19, (int) ($row['to'] ?? 0)));
                    if (isset($drops[$to])) { continue; }
                    $a = $d['addresses'][$to] ?? null; $apc = $a ? \App\Support\Region::postcode((string) ($a['postcode'] ?? ''), $restaurant) : null;
                    if (! $a || ! $apc || trim((string) ($a['address'] ?? '')) === '' || trim((string) ($a['town'] ?? '')) === '' || trim((string) ($a['name'] ?? '')) === '') {
                        throw ValidationException::withMessages(['address' => 'Please fill in address ' . ($to + 1) . ': first name, surname, house number or name, street, town and postcode.']);
                    }
                    $drops[$to] = ['name' => trim(strip_tags($a['name'])), 'address' => trim(strip_tags($a['address'])), 'town' => trim(strip_tags($a['town'])),
                        'county' => trim(strip_tags((string) ($a['county'] ?? ''))), 'postcode' => $apc];
                    foreach (['first', 'last', 'line1', 'line2'] as $part) { if (isset($a[$part])) { $drops[$to][$part] = trim(strip_tags((string) $a[$part])); } }
                }
                $multiDrops = count($drops) > 1 ? $drops : null;
                if (count($drops) === 1) { $oneDrop = reset($drops); }
            }
            // One address: who it's for, and the county, go with the items (the person ordering may be sending a gift).
            if (empty($multiDrops) && empty($oneDrop) && ! empty($d['recipient'])) {
                $rc = array_map(fn ($v) => trim(strip_tags((string) $v)), (array) $d['recipient']);
                $oneDrop = ['name' => trim(($rc['first'] ?? '') . ' ' . ($rc['last'] ?? '')), 'address' => $guest['address'], 'town' => $guest['town'], 'county' => $rc['county'] ?? '', 'postcode' => $pc]
                    + array_intersect_key($rc, array_flip(['first', 'last', 'line1', 'line2']));
            }
        } else {
            if (empty($d['name']) || (empty($d['phone']) && empty($d['email']))) {
                throw ValidationException::withMessages(['name' => 'Add your name and a mobile number or email, so we can tell you when it’s ready.']);
            }
            $day = $d['date'] ?? $restaurant->wallNow()->format('Y-m-d');
            if (! in_array($d['time'] ?? '', $restaurant->orderDays('collection', $shop)[$day] ?? [], true)) {
                throw ValidationException::withMessages(['time' => 'Please choose a collection day and time.']);
            }
            $guest['collect_at'] = $day . ' ' . $d['time'] . ':00';
        }
        // Paying now: by card into the venue's Stripe account, or with PayPal into its PayPal account.
        $card = $restaurant->takesOrderPayments();
        $pp = \App\Services\PayPal::ready($restaurant) && in_array($type, ['collection', 'delivery'], true);
        $mode = ($card || $pp) ? $restaurant->setting('order_pay') : 'later';
        $want = $d['pay'];
        if ($want === 'paypal' && ! $pp) { $want = 'online'; }
        if ($want === 'online' && ! $card) { $want = $pp ? 'paypal' : 'later'; }
        if ($mode === 'online' && $want === 'later') { $want = $card ? 'online' : 'paypal'; }
        $payNow = $mode === 'online' || ($mode === 'either' && $want !== 'later');
        // Sent by post: paid now by card, whatever the takeaway's own setting (nobody's coming in to pay).
        if ($type === 'post' && $restaurant->takesOrderPayments()) { $payNow = true; }
        // Paying now (card or PayPal): the payer's phone, email and full address, as on every payment.
        if ($payNow && in_array($type, ['collection', 'delivery', 'post'], true)) {
            $bl = array_map(fn ($v) => trim((string) $v), (array) ($d['billing'] ?? []));
            $billing = ($bl['line1'] ?? '') !== '' && ($bl['town'] ?? '') !== '' && ($bl['postcode'] ?? '') !== '';
            $msg = \App\Support\BillingAddress::messages($restaurant);
            if (trim((string) ($d['phone'] ?? '')) === '') { throw ValidationException::withMessages(['phone' => $msg['phone.required']]); }
            if (trim((string) ($d['email'] ?? '')) === '') { throw ValidationException::withMessages(['email' => $msg['email.required']]); }
            // "Same as the delivery address": that address (its street, town and postcode) is the billing address.
            $same = ($d['billing'] ?? null) === 'same' && in_array($type, ['delivery', 'post'], true);
            if (! $billing) {
                foreach ($same ? ['address', 'postcode'] : ['address', 'town', 'postcode'] as $k) {
                    if (trim((string) ($d[$k] ?? '')) === '') { throw ValidationException::withMessages([$k => $msg[$k . '.required']]); }
                }
                $ba = \App\Support\BillingAddress::columns($d);
                $guest += ['address' => $ba['address'], 'postcode' => $ba['postcode']];
                $guest['town'] = $guest['town'] ?? $ba['town'];
            }
        }
        [$lines, $total] = $orders->price($restaurant, $d['cart'], false, false, in_array($type, ['collection', 'delivery', 'post'], true));
        $itemsTotal = $total;
        // Each thing must be able to go this way (e.g. chilled food isn't sent by post).
        if (in_array($type, ['collection', 'delivery', 'post'], true)) {
            $ways = \App\Models\MenuItem::whereIn('id', collect($lines)->pluck('menu_item_id')->filter())->get()->filter(fn ($m) => $m->waysAllowed() !== null && ! in_array($type, $m->waysAllowed(), true));
            if ($ways->isNotEmpty()) {
                throw ValidationException::withMessages(['cart' => $ways->pluck('name')->implode(', ') . ' can’t be ' . ['collection' => 'collected', 'delivery' => 'delivered', 'post' => 'sent by post'][$type] . '. Please choose another way, or take ' . ($ways->count() === 1 ? 'it' : 'them') . ' out.']);
            }
        }
        // Dispatch dates (sent by post): each one a day we send on; not by post, none.
        $okDays = $type === 'post' ? ($shop ? $shop->dispatchDays() : $restaurant->dispatchDays()) : [];
        // "As soon as possible" is the first day we can send: written down, so staff see what goes out when.
        if ($type === 'post' && $okDays) { foreach ($lines as $li => $ln) { if (empty($ln['dispatch_on'])) { $lines[$li]['dispatch_on'] = $okDays[0]; } } }
        foreach ($lines as $li => $ln) {
            if (empty($ln['dispatch_on'])) { continue; }
            if (! in_array($ln['dispatch_on'], $okDays, true)) {
                if ($type !== 'post') { $lines[$li]['dispatch_on'] = null; continue; }
                throw ValidationException::withMessages(['cart' => 'We can’t send on ' . \Carbon\Carbon::parse($ln['dispatch_on'])->format('D j M') . '. Please choose another dispatch date.']);
            }
        }
        $dates = collect($lines)->pluck('dispatch_on')->filter();
        if ($dates->count()) { $guest['dispatch_on'] = $dates->min(); }
        $d['drop_spends'] = self::dropSpends($d, $lines);
        // The shop's shipping options: one chosen for each address.
        $shipPlan = self::shippingPlan($restaurant, $shop, $d, $lines);
        if ($shipPlan) {
            if ($shipPlan['error']) { throw ValidationException::withMessages(['address' => $shipPlan['error']]); }
            foreach ($shipPlan['groups'] as $k => $g) {
                if (! $g['chosen']) { throw ValidationException::withMessages(['address' => 'Please check the postcode for each address, so we can work out shipping.']); }
            }
            $d['shipping_total'] = $shipPlan['total'];
        }
        if (! empty($multiDrops)) {
            foreach (array_values($d['cart']) as $i => $row) {
                if (isset($lines[$i])) { $lines[$i]['ship_to'] = $multiDrops[max(0, min(19, (int) ($row['to'] ?? 0)))] ?? null; }
            }
        } else {
            $d['drop_spends'] = [];
            // Sent to someone else: each item says who it's for.
            if (! empty($oneDrop) && $oneDrop['name'] !== '' && strcasecmp($oneDrop['name'], (string) ($d['name'] ?? '')) !== 0) {
                foreach ($lines as $i => $l) { $lines[$i]['ship_to'] = $oneDrop; }
            }
        }
        if ($type === 'delivery') {
            if ($total < $zone['min']) {
                throw ValidationException::withMessages(['cart' => 'The minimum order for delivery to ' . $guest['postcode'] . ' is ' . \App\Models\Booking::money($zone['min']) . '.']);
            }
            $guest['fee'] = Restaurant::deliveryFee($zone, $total);
            $total += $guest['fee'];
        }
        // Money off, postage and gift voucher: worked out exactly as the basket showed them.
        $q = app(\App\Services\Checkout::class)->quote($restaurant, $shop, $itemsTotal, $d, $d['email'] ?? null, $type, (int) ($guest['fee'] ?? 0));
        if ($q['errors']) {
            throw ValidationException::withMessages([array_key_first($q['errors']) => reset($q['errors'])]);
        }
        $total = $q['total'];
        $guest += ['shop_id' => $shop?->id, 'discount_code_id' => $q['discount']['id'] ?? null, 'discount_pence' => (int) ($q['discount']['pence'] ?? 0),
            'loyalty_card_id' => $q['member']['card_id'] ?? null, 'member_pence' => (int) ($q['member']['pence'] ?? 0),
            'points_pence' => (int) ($q['points']['pence'] ?? 0), 'points_used' => (int) ($q['points']['points'] ?? 0),
            'voucher_id' => $q['voucher']['id'] ?? null, 'voucher_pence' => (int) ($q['voucher']['pence'] ?? 0), 'post_pence' => (int) $q['post']];
        // Paid in full by a gift voucher: nothing to pay by card.
        if ($q['due'] <= 0) {
            $payNow = false;
            $guest['paid_by_voucher'] = true;
        }
        if ($payNow && $restaurant->takesTips() && ! empty($d['tip_percent'])) {
            $guest['tip'] = (int) round($total * (float) $d['tip_percent'] / 100);
        }
        if ($shipPlan) {
            $guest['shipping'] = array_values(array_map(fn ($k, $g) => ['to' => $k, 'id' => $g['chosen']['id'], 'name' => $g['chosen']['name'], 'eta' => $g['chosen']['eta'], 'price' => $g['chosen']['price'], 'postcode' => $g['postcode']],
                array_keys($shipPlan['groups']), $shipPlan['groups']));
            foreach (array_values($d['cart']) as $i => $row) {
                $k = ! empty($d['multi']) ? max(0, min(19, (int) ($row['to'] ?? 0))) : 0;
                if (isset($lines[$i], $shipPlan['groups'][$k]['chosen']) && ! empty($lines[$i]['ship_to'])) { $lines[$i]['ship_to']['service'] = $shipPlan['groups'][$k]['chosen']['name']; }
            }
        }
        // Billing address: where it's going (one address), or the one they typed.
        if (in_array($type, ['post', 'delivery'], true) && ! empty($d['billing'])) {
            if ($d['billing'] === 'same' && empty($multiDrops)) {
                $guest['billing'] = ! empty($oneDrop) ? array_intersect_key($oneDrop, array_flip(['name', 'address', 'town', 'county', 'postcode', 'first', 'last', 'line1', 'line2']))
                    : ['name' => (string) ($d['name'] ?? ''), 'address' => (string) ($guest['address'] ?? ''), 'town' => (string) ($guest['town'] ?? ''), 'postcode' => (string) ($guest['postcode'] ?? '')];
            } elseif (is_array($d['billing'])) {
                $b = array_map(fn ($v) => trim(strip_tags((string) $v)), $d['billing']);
                $bpc = \App\Support\Region::postcode((string) ($b['postcode'] ?? ''), $restaurant);
                if (($b['first'] ?? '') === '' || ($b['last'] ?? '') === '' || ($b['line1'] ?? '') === '' || ($b['line2'] ?? '') === '' || ($b['town'] ?? '') === '' || ! $bpc) {
                    throw ValidationException::withMessages(['billing' => 'Please fill in the billing address: first name, surname, house number or name, street, town and postcode.']);
                }
                $guest['billing'] = ['name' => $b['first'] . ' ' . $b['last'], 'address' => \App\Models\GuestAddress::street($b['line1'], $b['line2']), 'town' => $b['town'], 'county' => $b['county'] ?? '', 'postcode' => $bpc,
                    'first' => $b['first'], 'last' => $b['last'], 'line1' => $b['line1'], 'line2' => $b['line2']];
            }
        }
        $o = $orders->place($restaurant, $type, $table, $guest, $lines, $total, $payNow);
        // Several addresses or gift messages: sub-orders, each packed and sent on its own.
        \App\Models\OrderParcel::split($o);
        if ($makeAccount) {
            $newAccount = app(AccountController::class)->fromCheckout($restaurant, (string) ($d['name'] ?? ''), (string) $d['email'], $d['phone'] ?? null, (string) $d['account_password'], $request->boolean('marketing'));
        }
        // Signed in (or just made an account): the addresses they sent to go into their address book (each only once).
        if (in_array($type, ['post', 'delivery'], true) && ($request->boolean('save_addresses') || ! empty($newAccount)) && ($me = ($newAccount ?? null) ?: app(AccountController::class)->current($request, $restaurant))) {
            $send = ! empty($multiDrops) ? array_values($multiDrops) : [! empty($oneDrop) ? $oneDrop : ['name' => $guest['name'] ?? $me->name, 'address' => $guest['address'] ?? '', 'town' => $guest['town'] ?? '', 'postcode' => $guest['postcode'] ?? '']];
            foreach ($send as $a) { $me->rememberAddress($a); }
        }
        // The website's one checkout: hand back the order, for its single payment (or as sent, when paid on collection).
        if ($request->attributes->get('bs_collect')) {
            return ['order' => $o, 'pay' => $payNow];
        }
        if ($payNow && $want === 'paypal' && $type !== 'post') {
            try {
                $back = (string) $request->header('X-BS-Back', '');
                return response()->json(['redirect' => app(\App\Services\PayPal::class)->orderCheckout($o->load('restaurant'), $this->safeBack($restaurant, $back) ?? $o->url())]);
            } catch (\Throwable $e) {
                report($e);
                $o->delete();
                throw ValidationException::withMessages(['pay' => 'PayPal isn’t working just now. Please try again, or choose another way to pay.']);
            }
        }
        if ($payNow) {
            try {
                // Shop orders pay on our own page, in the shop's look; others on Stripe's.
                if ($o->shop_id) { return response()->json(['redirect' => route('public.order.pay', $o->token)]); }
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
    /** Paying for a shop order on our own page: Stripe's payment fields inside the shop's design. */
    public function pay(string $token, Payments $payments)
    {
        $o = Order::where('token', $token)->with(['restaurant', 'items', 'shop', 'parcels'])->firstOrFail();
        if ($o->status !== 'pending_payment' || ! $payments->enabled($o->restaurant)) { return redirect($o->url()); }
        $el = $payments->orderElements($o);
        if (! $el || ! $el['secret'] || ! $el['pk']) {
            // Stripe wouldn't make one: their own page instead.
            try { return redirect()->away($payments->orderCheckout($o)); } catch (\Throwable $e) { report($e); return redirect($o->url()); }
        }
        $r = $o->restaurant;
        $D = \App\Support\DesignKit::resolve($r, 'booking'); $ds = $D['style'];
        $vars = '--bp-bg:' . $ds['bg'] . ';--bp-panel:' . $ds['panel'] . ';--bp-radius:' . $ds['radius'] . 'px;--bp-head:' . $ds['headFont'] . ';--bp-body:' . $ds['bodyFont'] . ';--brand:' . $ds['accent'] . ';--brand-soft:' . $ds['accent'] . '1f;--brand-ink:' . $ds['accentInk'] . ';--w-text:' . $ds['ink'] . ';';
        return response()->view('public.order-pay', ['o' => $o, 'r' => $r, 'el' => $el, 'D' => $D, 'ds' => $ds, 'vars' => $vars,
            'back' => $o->shop ? $o->shop->url() : route('public.order', $r),
            // Something wrong: the order goes back into their basket to change, and they check out again.
            'edit' => $o->shop_id ? route('public.shop.resume', [$r, $o->token, 'edit' => 1]) : null])
            ->header('X-Robots-Tag', 'noindex')->header('Referrer-Policy', 'no-referrer');
    }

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
