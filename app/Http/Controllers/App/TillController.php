<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Check;
use App\Models\CheckItem;
use App\Models\MenuItem;
use App\Models\PosAudit;
use App\Models\PosStaff;
use App\Models\Restaurant;
use App\Services\Till;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * The till. The device is signed in to BookSuite as the restaurant; each person then
 * unlocks it with their own PIN, and it locks itself after a few idle minutes.
 */
class TillController extends Controller
{
    public function __construct(private Till $till) {}

    public function page(Restaurant $restaurant)
    {
        return view('app.till', ['hasStaff' => $restaurant->posStaff()->where('active', true)->exists(), 'demo' => \App\Support\TillDemo::isDemoUser(auth()->user())]);
    }

    /** What receipts and kitchen tickets need, printed from the till in the browser. */
    private function printing(Restaurant $r): array
    {
        $t = $this->till->onTill;
        $set = (array) ($t?->settings ?? []);
        return [
            'receipt' => $set['receipt'] ?? 'ask',   // ask | auto | off
            'kitchen' => (bool) ($set['kitchen'] ?? false),
            'width' => (int) ($set['width'] ?? 80),
            'name' => $r->name, 'address' => trim(implode(', ', array_filter([$r->address, $r->town, $r->postcode]))),
            'phone' => $r->phone, 'vat' => $r->vatRegistered() ? $r->setting('vat_number') : null, 'vatLines' => $r->vatRegistered() && $r->setting('receipt_vat') !== false, 'serviceOptional' => (bool) $r->setting('service_optional'),
            'footer' => $r->setting('receipt_footer'), 'till' => $t?->name,
            // Printers: this till's receipt printer (or one shared by every till), and the kitchen and bar printers.
            'devices' => (function () use ($r, $t) {
                $all = \App\Models\Device::where('restaurant_id', $r->id)->get();
                $receipt = ($t ? $all->where('kind', 'receipt')->firstWhere('till_id', $t->id) : null) ?? $all->where('kind', 'receipt')->firstWhere('till_id', null);
                return ['receipt' => $receipt?->forTill(), 'kitchen' => $all->firstWhere('kind', 'kitchen')?->forTill(), 'bar' => $all->firstWhere('kind', 'bar')?->forTill()];
            })(),
        ];
    }

    /** Which till this device is: chosen on the device, sent with every call. */
    private function deviceTill(Request $request, Restaurant $r): \App\Models\Till
    {
        $id = (int) $request->header('X-Till');
        return ($id ? $r->tills()->where('active', true)->find($id) : null) ?? $r->mainTill();
    }

    /** Who's using the till right now, or null if it's locked. */
    private function staff(Request $request, Restaurant $r, bool $required = true): ?PosStaff
    {
        $this->till->onTill = $this->deviceTill($request, $r);
        $key = 'pos.' . $r->id;
        $s = $request->session()->get($key);
        $idle = (int) $r->setting('pos_lock_minutes');
        $staff = null;
        if ($s && (! $idle || now()->timestamp - ($s['seen'] ?? 0) <= $idle * 60)) {
            $staff = PosStaff::where('restaurant_id', $r->id)->where('active', true)->find($s['id']);
        }
        if ($staff) {
            $request->session()->put($key, ['id' => $staff->id, 'seen' => now()->timestamp]);
        } else {
            $request->session()->forget($key);
            if ($required) {
                abort(response()->json(['locked' => true, 'message' => 'The till is locked. Enter your PIN.'], 423));
            }
        }
        return $staff;
    }

    public function unlock(Request $request, Restaurant $restaurant)
    {
        $key = 'pin:' . $restaurant->id . ':' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 8)) {
            return response()->json(['message' => 'Too many tries. Wait a minute and try again.'], 429);
        }
        $staff = PosStaff::byPin($restaurant, (string) $request->input('pin'));
        if (! $staff) {
            RateLimiter::hit($key, 60);
            return response()->json(['message' => 'That PIN isn’t right.'], 422);
        }
        RateLimiter::clear($key);
        $request->session()->put('pos.' . $restaurant->id, ['id' => $staff->id, 'seen' => now()->timestamp]);
        $this->till->audit($restaurant, $staff, 'unlock');
        return $this->state($request, $restaurant);
    }

    public function lock(Request $request, Restaurant $restaurant)
    {
        $request->session()->forget('pos.' . $restaurant->id);
        return response()->json(['locked' => true]);
    }

    public function state(Request $request, Restaurant $restaurant)
    {
        $staff = $this->staff($request, $restaurant, false);
        if (! $staff) {
            return response()->json(['locked' => true, 'hasStaff' => $restaurant->posStaff()->where('active', true)->exists()]);
        }
        $open = $restaurant->checks()->where('status', 'open')->with(['items', 'payments'])->get();
        $byTable = $open->whereNotNull('table_id')->keyBy('table_id');
        $sells = ((array) ($this->till->onTill?->settings ?? []))['sells'] ?? null; // what this till sells (null: everything)
        $menus = $restaurant->menus()->where('is_set', false)->when($sells, fn ($q) => $q->whereIn('id', $sells['menus'] ?: [0]))->with('sections.items')->get();
        // Products show on the till by collection, like the shop; anything in none goes under "Other products".
        $menus->where('kind', 'products')->each(function ($m) use ($restaurant) {
            $all = $m->sections->flatMap->items;
            $secs = $restaurant->collections()->with('products')->get()->map(function ($c) use ($all) {
                $s = new \App\Models\MenuSection(['name' => $c->name]);
                $s->id = 900000000 + $c->id;
                $s->setRelation('items', $all->whereIn('id', $c->products->pluck('id'))->sortBy(fn ($i) => $c->products->search(fn ($p) => $p->id === $i->id))->values());
                return $s;
            });
            $placed = $secs->flatMap->items->pluck('id');
            if ($rest = $all->whereNotIn('id', $placed)->values()) {
                $o = new \App\Models\MenuSection(['name' => 'Other products']);
                $o->id = $m->sections->first()?->id ?? 0;
                $o->setRelation('items', $rest);
                $secs->push($o);
            }
            $m->setRelation('sections', $secs);
        });
        // In the shop a hamper is an ordinary sale: the basket rings up at its own price and each thing put in it is
        // scanned or tapped on its own. The online "choose your basket, then fill it" list isn't offered on the till.
        $menus->flatMap->sections->flatMap->items->each(function ($i) {
            $keep = $i->tillGroups();
            if (count($keep) !== count((array) $i->options)) { $i->setAttribute('options', array_values(array_intersect_key((array) $i->options, array_flip($keep))) ?: null); }
        });
        return response()->json([
            'locked' => false,
            'staff' => ['id' => $staff->id, 'name' => $staff->name, 'manager' => $staff->isManager()],
            'lockMinutes' => (int) $restaurant->setting('pos_lock_minutes'),
            'tills' => $restaurant->tills()->where('active', true)->get()->whenEmpty(fn () => collect([$restaurant->mainTill()]))->map(fn ($t) => ['id' => $t->id, 'name' => $t->name])->values(),
            'till' => $this->till->onTill?->id,
            'card' => (function () use ($restaurant) {
                $cm = app(\App\Services\CardMachines\CardMachines::class);
                $reader = $restaurant->setting('card_provider') ? $cm->readerFor($restaurant, $this->till->onTill) : null;
                return $reader ? ['reader' => $reader->name, 'provider' => $reader->provider,
                    'simulate' => $reader->provider === 'stripe' && app(\App\Services\CardMachines\StripeTerminal::class)->testMode($restaurant)] : null;
            })(),
            'printing' => $this->printing($restaurant),
            'tax' => (function () use ($restaurant) {
                $g = \App\Support\Region::of($restaurant);
                return ['name' => $g['tax'], 'rates' => collect($g['rates'])->map(fn ($l, $k) => [(string) $k, $l])->values(), 'default' => (string) $g['rate'], 'standard' => (string) max(array_map('floatval', array_keys($g['rates'])))];
            })(),
            'rooms' => $restaurant->allows('stays') && $restaurant->stayUnits()->exists(),
            'loyalty' => $restaurant->allows('loyalty') ? app(\App\Services\Loyalty::class)->scheme($restaurant)['name'] : null,
            'screen' => (function () {
                $set = (array) ($this->till->onTill?->settings ?? []);
                return ['favourites' => array_values((array) ($set['favourites'] ?? [])), 'itemImages' => (bool) ($set['item_images'] ?? true), 'layout' => in_array($set['layout'] ?? 'buttons', ['tabs', 'buttons', 'side'], true) ? ($set['layout'] ?? 'buttons') : 'buttons', 'images' => (bool) ($set['images'] ?? true), 'start' => ($set['start'] ?? 'sale') === 'tables' ? 'tables' : 'sale'];
            })(),
            // What the till needs to keep working if the internet drops.
            'offline' => [
                'serviceOn' => (bool) $restaurant->setting('service_on'), 'servicePercent' => (float) $restaurant->setting('service_percent'),
                'serviceMin' => (int) $restaurant->setting('service_min_party'), 'posService' => (float) $restaurant->setting('pos_service_percent'),
                'staffDiscount' => (bool) $restaurant->setting('pos_staff_discount'),
                'staff' => $restaurant->posStaff()->where('active', true)->where('till', true)
                    ->when(\App\Support\TillDemo::isDemoUser(request()->user()), fn ($q) => $q->where('name', \App\Support\TillDemo::STAFF))->get()->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'manager' => $p->isManager()])->values(),
            ],
            'tables' => $restaurant->tables()->with('area')->orderBy('sort')->orderBy('name')->get()->map(fn ($t) => [
                'id' => $t->id, 'name' => $t->name, 'area' => $t->area?->name, 'seats' => $t->max_covers,
                'check' => ($c = $byTable[$t->id] ?? null) ? ['id' => $c->id, 'total' => $c->total(), 'covers' => $c->covers, 'held' => $c->items->where('status', 'held')->count(), 'mins' => (int) $c->created_at->diffInMinutes(now(), true)] : null,
            ])->values(),
            'tabs' => $open->whereNull('table_id')->map(fn ($c) => ['id' => $c->id, 'label' => $c->label(), 'total' => $c->total()])->values(),
            'menus' => $menus->map(fn ($m) => ['id' => $m->id, 'name' => $m->name, 'colour' => $m->tile_colour, 'sections' => $m->sections->map(fn ($s) => [
                'id' => $s->id, 'name' => $s->name, 'colour' => $s->tile_colour,
                'items' => $s->items->whereNotNull('price_pence')->map(fn ($i) => ['id' => $i->id, 'code' => $i->barcode, 'vcodes' => collect($i->variants ?? [])->filter(fn ($v) => ! empty($v['barcode']))->mapWithKeys(fn ($v, $k) => [strtolower($v['barcode']) => $k])->all() ?: null, 'name' => $i->name, 'colour' => $i->tile_colour, 'price' => (int) $i->price_pence, 'available' => (bool) $i->available, 'options' => $i->options ?? [], 'allergens' => $i->allergens ?? [], 'course' => CheckItem::courseFor($i->setRelation('section', $s)), 'vat' => (float) $i->vat_rate, 'photo' => $i->photo ? \Illuminate\Support\Facades\Storage::disk('public')->url($i->photo) : null])->values(),
            ])->filter(fn ($s) => $s['items']->isNotEmpty())->values()])->filter(fn ($m) => $m['sections']->isNotEmpty())->values(),
            'spa' => $sells && empty($sells['spa']) ? null : $this->spaState($restaurant),
            'products' => $restaurant->stockItems()->where('active', true)->where('sell_on_till', true)->whereNotNull('sell_price_pence')->when($sells, fn ($q) => $q->whereIn('category', $sells['cats'] ?: ['-']))->orderBy('category')->orderBy('name')->get()
                ->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'colour' => $p->tile_colour, 'code' => $p->code, 'kind' => $p->category, 'vat' => (float) $p->sell_vat, 'price' => (int) $p->sell_price_pence, 'category' => \App\Models\StockItem::CATEGORIES[$p->category] ?? 'Other', 'left' => $p->track ? $p->show($p->on_hand) : null, 'out' => $p->track && $p->on_hand < ($p->sell_qty ?: $p->pack_size)])->values(),
        ]);
    }

    /** Every open bill in full, kept on the device in case the internet drops. */
    public function openChecks(Request $request, Restaurant $restaurant)
    {
        $this->staff($request, $restaurant);
        $checks = $restaurant->checks()->where('status', 'open')->with(['items', 'payments', 'table', 'booking.guest'])->get();
        return response()->json(['checks' => $checks->map(fn ($c) => $this->checkJson($c))->values()]);
    }

    /** Changes made while offline, played back in order. Staff were checked by PIN on the device. */
    public function sync(Request $request, Restaurant $restaurant, \App\Services\TillSync $sync)
    {
        $request->validate(['ops' => 'required|array|max:2000', 'ops.*.uid' => 'required|string|max:60', 'ops.*.op' => 'required|string|max:12']);
        return response()->json($sync->run($restaurant, $request->input('ops')));
    }

    public function openCheck(Request $request, Restaurant $restaurant)
    {
        $staff = $this->staff($request, $restaurant);
        $d = $request->validate(['table_id' => 'nullable|integer', 'covers' => 'nullable|integer|min:0|max:200', 'name' => 'nullable|string|max:80']);
        $table = ! empty($d['table_id']) ? $restaurant->tables()->findOrFail($d['table_id']) : null;
        $c = $this->till->open($restaurant, $staff, $table, (int) ($d['covers'] ?? 0), $d['name'] ?? null);
        return $this->check($request, $restaurant, $c);
    }

    public function check(Request $request, Restaurant $restaurant, Check $check)
    {
        $this->staff($request, $restaurant);
        abort_unless($check->restaurant_id === $restaurant->id, 404);
        $check->load(['items', 'payments', 'table', 'booking.guest']);
        return response()->json(['check' => $this->checkJson($check)]);
    }

    private function checkJson(Check $c): array
    {
        $g = $c->booking?->guest;
        return [
            'id' => $c->id, 'number' => $c->number, 'label' => $c->label(), 'table_id' => $c->table_id, 'name' => $c->name, 'covers' => $c->covers, 'status' => $c->status, 'opened' => $c->created_at?->toIso8601String(),
            'guest' => $g ? ['allergies' => $g->allergies, 'notes' => $g->notes, 'visits' => $g->visits, 'tags' => $g->tags] : null,
            'items' => $c->items->map(fn ($i) => ['id' => $i->id, 'name' => $i->name, 'qty' => $i->qty, 'unit' => $i->unit_pence, 'course' => $i->course, 'options' => $i->options, 'notes' => $i->notes, 'seat' => $i->seat, 'status' => $i->status, 'void_reason' => $i->void_reason, 'vat' => (float) $i->vat_rate])->values(),
            'subtotal' => $c->subtotal(), 'discount' => $c->discount(), 'discount_note' => $c->discount_note, 'service_percent' => $c->service_percent, 'service' => $c->service(),
            'total' => $c->total(), 'paid' => $c->paid(), 'due' => $c->due(), 'vat' => $c->vat(),
            'payments' => $c->payments->map(fn ($p) => ['id' => $p->id, 'method' => $p->method, 'amount' => $p->amount_pence, 'tip' => $p->tip_pence, 'status' => $p->status])->values(),
            'loyalty' => $c->restaurant->allows('loyalty') ? app(\App\Services\Loyalty::class)->forTill($c) : null,
        ];
    }

    private function fresh(Request $request, Restaurant $r, Check $c)
    {
        return $this->check($request, $r, $c->fresh());
    }

    /** Cash or the card machine, with any tip the guest added. Amounts arrive in pence. */
    public function pay(Request $request, Restaurant $restaurant, Check $check)
    {
        $staff = $this->staff($request, $restaurant);
        $this->mine($restaurant, $check);
        $d = $request->validate(['method' => 'required|in:cash,card', 'amount' => 'required|integer|min:0|max:10000000', 'tip' => 'nullable|integer|min:0|max:1000000', 'tendered' => 'nullable|integer|min:0|max:10000000']);
        $this->till->pay($check, $staff, $d['method'], (int) $d['amount'], (int) ($d['tip'] ?? 0), $d['method'] === 'cash' ? ($d['tendered'] ?? null) : null);
        return $this->fresh($request, $restaurant, $check);
    }

    // ---- Charge to a room ----------------------------------------------

    /** Guests staying now (and arriving today) that a bill can be charged to. */
    public function rooms(Request $request, Restaurant $restaurant)
    {
        $this->staff($request, $restaurant);
        abort_unless($restaurant->allows('stays'), 404);
        $today = $restaurant->wallNow()->format('Y-m-d');
        $stays = \App\Models\Stay::where('restaurant_id', $restaurant->id)->whereIn('status', ['checked_in', 'confirmed'])
            ->where('arrival', '<=', $today)->where('departure', '>=', $today)->with('unit')->get()
            ->sortBy(fn ($s) => $s->unit?->name ?? 'zzz', SORT_NATURAL);
        return response()->json(['rooms' => $stays->map(fn ($s) => ['id' => $s->id, 'room' => $s->unit?->name ?? '—', 'name' => $s->name, 'in' => $s->status === 'checked_in', 'leaving' => $s->departure->format('Y-m-d') === $today])->values()]);
    }

    /** Puts what's left on the bill onto a guest's room bill, to pay when they check out. */
    public function chargeRoom(Request $request, Restaurant $restaurant, Check $check)
    {
        $staff = $this->staff($request, $restaurant);
        $this->mine($restaurant, $check);
        abort_unless($restaurant->allows('stays'), 404);
        $d = $request->validate(['stay' => 'required|integer', 'tip' => 'nullable|integer|min:0|max:1000000']);
        $stay = \App\Models\Stay::where('restaurant_id', $restaurant->id)->whereIn('status', ['checked_in', 'confirmed'])->findOrFail($d['stay']);
        $check->loadMissing('items', 'payments');
        $amount = $check->due();
        $tip = (int) ($d['tip'] ?? 0);
        \Illuminate\Support\Facades\DB::transaction(function () use ($check, $staff, $amount, $tip, $stay) {
            $this->till->pay($check, $staff, 'room', $amount, $tip);
            $stay->charges()->create(['kind' => 'charge', 'description' => mb_substr(trim(($check->label() ?: 'Bill') . ' · ' . ($check->items->count() === 1 ? $check->items->first()->name : $check->items->sum('qty') . ' items')) . ($tip ? ' (incl. tip)' : ''), 0, 160),
                'amount_pence' => $amount + $tip, 'check_id' => $check->id, 'method' => 'room']);
        });
        return $this->fresh($request, $restaurant, $check);
    }

    // ---- Card machines --------------------------------------------------

    /** Sends the amount (and tip) to this till's card machine. The till then checks how it's going. */
    public function cardStart(Request $request, Restaurant $restaurant, Check $check, \App\Services\CardMachines\CardMachines $cm)
    {
        $staff = $this->staff($request, $restaurant);
        $this->mine($restaurant, $check);
        $d = $request->validate(['amount' => 'required|integer|min:1|max:10000000', 'tip' => 'nullable|integer|min:0|max:1000000']);
        $check->loadMissing('items', 'payments');
        abort_if($check->status !== 'open', 422, 'This bill is already closed.');
        $amount = min((int) $d['amount'], $check->due());
        $reader = $cm->readerFor($restaurant, $this->till->onTill);
        if (! $reader) {
            return response()->json(['message' => 'No card machine is linked to this till. A manager can link one in Settings → Card machines.'], 422);
        }
        try {
            $a = $cm->start($check, $staff, $reader, $amount, (int) ($d['tip'] ?? 0), $this->till->onTill);
        } catch (\App\Services\CardMachines\CardMachineException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
        return response()->json(['attempt' => $a->id, 'reader' => $reader->name, 'total' => $a->total()]);
    }

    public function cardStatus(Request $request, Restaurant $restaurant, \App\Models\CardAttempt $attempt, \App\Services\CardMachines\CardMachines $cm)
    {
        $this->staff($request, $restaurant);
        abort_unless($attempt->restaurant_id === $restaurant->id, 404);
        $attempt = $cm->refresh($attempt);
        $out = ['status' => $attempt->status, 'message' => $attempt->failure];
        if ($attempt->status === 'succeeded') {
            $out += $this->fresh($request, $restaurant, Check::find($attempt->check_id))->getData(true);
        }
        return response()->json($out);
    }

    public function cardCancel(Request $request, Restaurant $restaurant, \App\Models\CardAttempt $attempt, \App\Services\CardMachines\CardMachines $cm)
    {
        $this->staff($request, $restaurant);
        abort_unless($attempt->restaurant_id === $restaurant->id, 404);
        $attempt = $cm->cancel($attempt);
        $out = ['status' => $attempt->status, 'message' => $attempt->failure];
        if ($attempt->status === 'succeeded') {
            $out += $this->fresh($request, $restaurant, Check::find($attempt->check_id))->getData(true);
        }
        return response()->json($out);
    }

    /** Dojo: the card machine asks staff to check the guest's signature. */
    public function cardSignature(Request $request, Restaurant $restaurant, \App\Models\CardAttempt $attempt)
    {
        $this->staff($request, $restaurant);
        abort_unless($attempt->restaurant_id === $restaurant->id && $attempt->provider === 'dojo', 404);
        app(\App\Services\CardMachines\Dojo::class)->signature($attempt, $request->boolean('accepted'));
        $attempt->update(['status' => 'pending', 'failure' => null]);
        return response()->json(['status' => 'pending']);
    }

    /** Stripe test mode only: tap a test card on a simulated reader. */
    public function cardSimulate(Request $request, Restaurant $restaurant, \App\Models\CardAttempt $attempt)
    {
        $this->staff($request, $restaurant);
        abort_unless($attempt->restaurant_id === $restaurant->id && $attempt->provider === 'stripe', 404);
        app(\App\Services\CardMachines\StripeTerminal::class)->simulate($attempt);
        return response()->json(['ok' => true]);
    }

    /** A link (shown as a QR code) for the guest to pay this bill, and tip, on their phone. */
    public function payLink(Request $request, Restaurant $restaurant, Check $check)
    {
        $this->staff($request, $restaurant);
        $this->mine($restaurant, $check);
        abort_unless($restaurant->takesOrderPayments(), 422, 'Connect Stripe first, in Settings → Deposits.');
        return response()->json(['url' => $check->payUrl(), 'due' => $check->load('items', 'payments')->due()]);
    }

    private function mine(Restaurant $r, Check $c): void
    {
        abort_unless($c->restaurant_id === $r->id, 404);
    }

    public function addItem(Request $request, Restaurant $restaurant, Check $check)
    {
        $staff = $this->staff($request, $restaurant);
        $this->mine($restaurant, $check);
        $d = $request->validate(['item_id' => 'required|integer', 'qty' => 'nullable|integer|min:1|max:99', 'opts' => 'nullable|array', 'notes' => 'nullable|string|max:200', 'seat' => 'nullable|integer|min:1|max:99', 'course' => 'nullable|integer']);
        $item = MenuItem::with('section')->where('restaurant_id', $restaurant->id)->findOrFail($d['item_id']);
        $this->till->add($check, $staff, $item, (int) ($d['qty'] ?? 1), $d['opts'] ?? [], $d['notes'] ?? null, $d['seat'] ?? null, isset($d['course']) ? (int) $d['course'] : null);
        return $this->fresh($request, $restaurant, $check);
    }

    public function addProduct(Request $request, Restaurant $restaurant, Check $check)
    {
        $staff = $this->staff($request, $restaurant);
        $this->mine($restaurant, $check);
        $p = $restaurant->stockItems()->findOrFail($request->integer('product_id'));
        $this->till->addProduct($check, $staff, $p, max(1, $request->integer('qty') ?: 1));
        return $this->fresh($request, $restaurant, $check);
    }

    /** A spa treatment: one of today's bookings being paid for, or a treatment sold over the counter. */
    public function addSpa(Request $request, Restaurant $restaurant, Check $check)
    {
        $staff = $this->staff($request, $restaurant);
        $this->mine($restaurant, $check);
        abort_unless($restaurant->allows('leisure'), 403);
        $d = $request->validate(['service_id' => 'nullable|integer', 'appointment_id' => 'nullable|integer|required_without:service_id']);
        $a = ! empty($d['appointment_id']) ? $restaurant->spaAppointments()->findOrFail($d['appointment_id']) : null;
        $s = $a ? null : $restaurant->spaServices()->findOrFail($d['service_id']);
        $this->till->addSpa($check, $staff, $s, $a);
        return $this->fresh($request, $restaurant, $check);
    }

    /** Treatments to sell, and today's bookings still to pay, when the spa bolt-on is on. */
    private function spaState(Restaurant $r): ?array
    {
        if (! $r->allows('leisure') || ! $r->spaServices()->exists()) {
            return null;
        }
        $on = CheckItem::whereNotNull('spa_appointment_id')->where('status', '!=', 'void')->whereHas('check', fn ($q) => $q->where('restaurant_id', $r->id)->where('status', 'open'))->pluck('spa_appointment_id')->all();
        $today = $r->wallNow()->startOfDay();
        $many = count(\App\Support\Leisure::enabled($r)) > 1;
        return [
            'name' => $many ? 'Spa & leisure' : \App\Support\Leisure::AREAS[\App\Support\Leisure::enabled($r)[0]][0],
            'services' => $r->spaServices()->where('active', true)->where('on_till', true)->orderBy('sort')->orderBy('name')->get()
                ->map(fn ($s) => ['id' => $s->id, 'name' => $s->name, 'price' => (int) $s->price_pence, 'category' => ($many ? \App\Support\Leisure::AREAS[$s->area][0] . ' · ' : '') . ($s->category ?: 'Treatments'), 'length' => $s->length(), 'colour' => $s->colourOrDefault()])->values(),
            'today' => $r->spaAppointments()->with('service')->whereBetween('starts_at', [$today, $today->endOfDay()])
                ->whereIn('status', \App\Models\SpaAppointment::LIVE)->where('paid', false)->where('to_room', false)->orderBy('starts_at')->get()
                ->map(fn ($a) => ['id' => $a->id, 'name' => $a->name, 'time' => $a->starts_at->format('H:i'), 'service' => $a->service?->name . ($a->people > 1 ? ' · ' . $a->people . ' people' : ''), 'price' => (int) $a->price_pence, 'onBill' => in_array($a->id, $on, true), 'medical' => $a->medical, 'colour' => $a->service?->colourOrDefault()])->values(),
        ];
    }

    public function addCustom(Request $request, Restaurant $restaurant, Check $check)
    {
        $staff = $this->staff($request, $restaurant);
        $this->mine($restaurant, $check);
        $d = $request->validate(['name' => 'required|string|max:120', 'price' => 'required|numeric|min:0|max:10000', 'vat' => 'nullable|numeric|min:0|max:99', 'pin' => 'nullable|string|max:6']);
        $this->till->addCustom($check, $staff, $d['name'], (int) round($d['price'] * 100), (float) ($d['vat'] ?? \App\Support\Region::of($restaurant)['rate']), $d['pin'] ?? null);
        return $this->fresh($request, $restaurant, $check);
    }

    public function send(Request $request, Restaurant $restaurant, Check $check)
    {
        $staff = $this->staff($request, $restaurant);
        $this->mine($restaurant, $check);
        $n = $this->till->send($check, $staff, $request->integer('course') ?: null);
        $res = $this->fresh($request, $restaurant, $check);
        return $res->setData(array_merge($res->getData(true), ['sent' => $n]));
    }

    public function more(Request $request, Restaurant $restaurant, CheckItem $item)
    {
        $staff = $this->staff($request, $restaurant);
        $this->mine($restaurant, $item->check);
        $new = $this->till->more($item, $staff, 1);
        return response()->json($this->fresh($request, $restaurant, $item->check->fresh())->getData(true) + ['line' => $new->id]);
    }

    public function less(Request $request, Restaurant $restaurant, CheckItem $item)
    {
        $staff = $this->staff($request, $restaurant);
        $this->mine($restaurant, $item->check);
        $this->till->less($item, $staff, $request->input('reason'), $request->input('pin'));
        return $this->fresh($request, $restaurant, $item->check->fresh());
    }

    public function qty(Request $request, Restaurant $restaurant, CheckItem $item)
    {
        $this->staff($request, $restaurant);
        $this->mine($restaurant, $item->check);
        $q = max(0, min(99, $request->integer('qty')));
        if ($item->status !== 'held') {
            throw ValidationException::withMessages(['qty' => 'This has gone to the kitchen. Void it instead.']);
        }
        $q ? $item->update(['qty' => $q]) : $item->delete();
        return $this->fresh($request, $restaurant, $item->check);
    }

    public function void(Request $request, Restaurant $restaurant, CheckItem $item)
    {
        $staff = $this->staff($request, $restaurant);
        $this->mine($restaurant, $item->check);
        $this->till->void($item, $staff, $request->input('reason'), $request->input('pin'));
        return $this->fresh($request, $restaurant, $item->check);
    }

    /** "No sale": open the cash drawer without a sale. Managers, or with a manager's PIN; always written in the audit. */
    public function noSale(Request $request, Restaurant $restaurant)
    {
        $staff = $this->staff($request, $restaurant);
        $d = $request->validate(['pin' => 'nullable|string|max:6', 'reason' => 'nullable|string|max:120']);
        $ok = $this->till->approver($restaurant, $staff, $d['pin'] ?? null);
        $this->till->audit($restaurant, $staff, 'no_sale', null, array_filter(['reason' => $d['reason'] ?? null, 'till' => $this->till->onTill?->name]), $ok === $staff ? null : $ok);
        return response()->json(['ok' => true]);
    }

    /** The drawer opened for a cash payment or change: written in the audit too. */
    public function drawerOpened(Request $request, Restaurant $restaurant)
    {
        $staff = $this->staff($request, $restaurant);
        $this->till->audit($restaurant, $staff, 'drawer', null, array_filter(['till' => $this->till->onTill?->name, 'why' => mb_substr((string) $request->input('why'), 0, 40)]));
        return response()->json(['ok' => true]);
    }

    public function discount(Request $request, Restaurant $restaurant, Check $check)
    {
        $staff = $this->staff($request, $restaurant);
        $this->mine($restaurant, $check);
        $d = $request->validate(['percent' => 'nullable|integer|min:0|max:100', 'amount' => 'nullable|numeric|min:0|max:100000', 'note' => 'nullable|string|max:120', 'pin' => 'nullable|string|max:6']);
        $this->till->discount($check, $staff, isset($d['percent']) ? (int) $d['percent'] : null, isset($d['amount']) ? (int) round($d['amount'] * 100) : null, $d['note'] ?? null, $d['pin'] ?? null);
        return $this->fresh($request, $restaurant, $check);
    }

    // ---- Loyalty ----------------------------------------------------------

    /**
     * Scan or type a card number to put the card on the bill straight away, or search by name, email or
     * phone and get a list to choose from ({id} then attaches that card).
     */
    public function loyaltyFind(Request $request, Restaurant $restaurant, Check $check, \App\Services\Loyalty $loyalty)
    {
        $this->staff($request, $restaurant);
        $this->mine($restaurant, $check);
        abort_unless($restaurant->allows('loyalty'), 404);
        $d = $request->validate(['q' => 'nullable|string|max:120', 'id' => 'nullable|integer']);
        if (! empty($d['id'])) {
            $card = \App\Models\LoyaltyCard::where('restaurant_id', $restaurant->id)->findOrFail($d['id']);
        } else {
            $found = $loyalty->find($restaurant, (string) ($d['q'] ?? ''));
            if (count($found) !== 1 || \App\Models\LoyaltyCard::clean((string) ($d['q'] ?? '')) !== $found[0]->code) {
                return response()->json(['matches' => collect($found)->map(fn ($c) => ['id' => $c->id, 'code' => $c->shownCode(), 'holder' => $c->holder(),
                    'contact' => $c->guest ? \Illuminate\Support\Str::mask((string) ($c->guest->email ?: $c->guest->phone), '*', 3, -4) : null])->values()]);
            }
            $card = $found[0];
        }
        $loyalty->attach($check, $card);
        return $this->fresh($request, $restaurant, $check);
    }

    public function loyaltyRedeem(Request $request, Restaurant $restaurant, Check $check, \App\Services\Loyalty $loyalty)
    {
        $staff = $this->staff($request, $restaurant);
        $this->mine($restaurant, $check);
        abort_unless($restaurant->allows('loyalty'), 404);
        $d = $request->validate(['key' => 'required|string|max:20']);
        $loyalty->redeem($check, $d['key'], $staff);
        return $this->fresh($request, $restaurant, $check);
    }

    public function loyaltyRemove(Request $request, Restaurant $restaurant, Check $check, \App\Services\Loyalty $loyalty)
    {
        $this->staff($request, $restaurant);
        $this->mine($restaurant, $check);
        if ($check->status !== 'open') {
            throw \Illuminate\Validation\ValidationException::withMessages(['check' => 'This bill is already closed.']);
        }
        $loyalty->detach($check);
        return $this->fresh($request, $restaurant, $check);
    }

    public function service(Request $request, Restaurant $restaurant, Check $check)
    {
        $staff = $this->staff($request, $restaurant);
        $this->mine($restaurant, $check);
        $this->till->service($check, $staff, (float) $request->input('percent', 0));
        return $this->fresh($request, $restaurant, $check);
    }

    public function details(Request $request, Restaurant $restaurant, Check $check)
    {
        $this->staff($request, $restaurant);
        $this->mine($restaurant, $check);
        $d = $request->validate(['covers' => 'nullable|integer|min:0|max:200', 'name' => 'nullable|string|max:80']);
        $check->update(array_filter(['covers' => $d['covers'] ?? null, 'name' => $d['name'] ?? null], fn ($v) => $v !== null));
        return $this->fresh($request, $restaurant, $check);
    }

    /**
     * Managers set up the till's tiles: a colour for a menu, category, dish or product, and the
     * favourites shown first on this till ("i12" a dish, "p7" a product, "s3" a category, "m2" a menu).
     */
    public function tiles(Request $request, Restaurant $restaurant)
    {
        $staff = $this->staff($request, $restaurant);
        abort_unless($staff->isManager(), 403, 'Only a manager can change the tiles.');
        $d = $request->validate(['kind' => 'required|in:menu,section,item,product', 'id' => 'required|integer',
            'colour' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'], 'favourite' => 'nullable|boolean']);
        $model = match ($d['kind']) {
            'menu' => $restaurant->menus()->findOrFail($d['id']),
            'section' => \App\Models\MenuSection::whereIn('menu_id', $restaurant->menus()->pluck('id'))->findOrFail($d['id']),
            'item' => \App\Models\MenuItem::where('restaurant_id', $restaurant->id)->findOrFail($d['id']),
            'product' => $restaurant->stockItems()->findOrFail($d['id']),
        };
        if ($request->has('colour')) {
            $model->forceFill(['tile_colour' => $d['colour'] ? strtolower($d['colour']) : null])->save();
        }
        if ($request->has('favourite') && ($t = $this->till->onTill)) {
            $key = ['item' => 'i', 'product' => 'p', 'section' => 's', 'menu' => 'm'][$d['kind']] . $d['id'];
            $set = (array) $t->settings;
            $fav = array_values(array_diff((array) ($set['favourites'] ?? []), [$key]));
            if ($request->boolean('favourite')) {
                $fav[] = $key;
            }
            $set['favourites'] = array_slice($fav, 0, 40);
            $t->update(['settings' => $set]);
        }
        return response()->json(['ok' => true]);
    }

    /** Puts this bill onto another open bill: a table's or a bar tab. */
    public function merge(Request $request, Restaurant $restaurant, Check $check)
    {
        $staff = $this->staff($request, $restaurant);
        $this->mine($restaurant, $check);
        $into = $restaurant->checks()->where('status', 'open')->findOrFail($request->integer('into'));
        $into = $this->till->merge($check, $into, $staff);
        return $this->fresh($request, $restaurant, $into);
    }

    /** Split by item: the chosen items go on a separate bill to pay now. */
    public function split(Request $request, Restaurant $restaurant, Check $check)
    {
        $staff = $this->staff($request, $restaurant);
        $this->mine($restaurant, $check);
        $d = $request->validate(['items' => 'required|array|max:200', 'items.*' => 'integer|min:0|max:999']);
        $new = $this->till->splitOff($check, $d['items'], $staff);
        return $this->fresh($request, $restaurant, $new);
    }

    public function move(Request $request, Restaurant $restaurant, Check $check)
    {
        $staff = $this->staff($request, $restaurant);
        $this->mine($restaurant, $check);
        $to = $request->filled('table_id') ? $restaurant->tables()->findOrFail($request->integer('table_id')) : null;
        $this->till->move($check, $staff, $to);
        return $this->fresh($request, $restaurant, $check);
    }

    public function voidCheck(Request $request, Restaurant $restaurant, Check $check)
    {
        $staff = $this->staff($request, $restaurant);
        $this->mine($restaurant, $check);
        $this->till->voidCheck($check, $staff, $request->input('reason'), $request->input('pin'));
        return response()->json(['closed' => true]);
    }

    /** Staff PINs: managers of the restaurant's BookSuite account set these up. */
    public function staffIndex(Restaurant $restaurant)
    {
        return view('app.till-staff', ['staff' => $restaurant->posStaff()->orderByDesc('active')->orderBy('name')->get(), 's' => $restaurant->allSettings()]);
    }

    public function staffSave(Request $request, Restaurant $restaurant, ?PosStaff $staff = null)
    {
        $d = $request->validate(['name' => 'required|string|max:60', 'pin' => ($staff ? 'nullable' : 'required') . '|digits_between:4,6', 'role' => 'required|in:staff,manager', 'active' => 'nullable|boolean']);
        if (! empty($d['pin'])) {
            $clash = PosStaff::byPin($restaurant, $d['pin']);
            if ($clash && $clash->id !== $staff?->id) {
                return back()->withErrors(['pin' => 'Someone else already uses that PIN. Choose another.'])->withInput();
            }
        }
        $staff ??= new PosStaff();
        if ($staff->exists) {
            abort_unless($staff->restaurant_id === $restaurant->id, 404);
        } else {
            $staff->restaurant_id = $restaurant->id;
        }
        $staff->fill(['name' => $d['name'], 'role' => $d['role'], 'active' => $staff->exists ? (bool) ($d['active'] ?? false) : true]);
        if (! empty($d['pin'])) {
            $staff->setPin($d['pin']);
            $staff->till = true;
        }
        $staff->save();
        return back()->with('ok', $staff->name . ' saved.');
    }

    public function tillSettings(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate(['pos_lock_minutes' => 'required|integer|min:0|max:60', 'pos_service_percent' => 'nullable|numeric|min:0|max:25', 'pos_staff_discount' => 'nullable|boolean']);
        $restaurant->settings = array_merge($restaurant->settings ?? [], ['pos_lock_minutes' => (int) $d['pos_lock_minutes'], 'pos_service_percent' => (float) ($d['pos_service_percent'] ?? $restaurant->setting('pos_service_percent')), 'pos_staff_discount' => (bool) ($d['pos_staff_discount'] ?? false)]);
        $restaurant->save();
        return back()->with('ok', 'Till settings saved.');
    }

    public function audit(Request $request, Restaurant $restaurant)
    {
        $list = PosAudit::where('restaurant_id', $restaurant->id)->with(['staff', 'approver'])
            ->when($request->query('action'), fn ($q, $a) => $q->where('action', $a))
            ->latest('created_at')->paginate(50)->withQueryString();
        return view('app.till-audit', ['list' => $list]);
    }
}
