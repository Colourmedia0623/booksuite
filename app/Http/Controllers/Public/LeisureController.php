<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Guest;
use App\Models\Restaurant;
use App\Models\SpaService;
use App\Services\Memberships;
use App\Services\Notifier;
use App\Services\SpaDiary;
use App\Support\Leisure;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Booking the spa, golf, courts and other activities online: the same page as table booking (photo on the left,
 * what / who / when, a week of dates, times, notes and a Reserve bar), then a checkout step.
 */
class LeisureController extends Controller
{
    public function __construct(private SpaDiary $diary) {}

    /** Areas taking bookings online. */
    private function areas(Restaurant $r): array
    {
        abort_unless($r->allows('leisure'), 404);
        $off = (array) ($r->setting('leisure_offline') ?: []);
        return array_values(array_filter(Leisure::enabled($r), fn ($k) => ! in_array($k, $off, true)));
    }

    private function services(Restaurant $r, string $area)
    {
        return $r->spaServices()->where('area', $area)->where('active', true)->orderBy('category')->orderBy('sort')->orderBy('name')->get();
    }

    public function page(Request $request, Restaurant $restaurant, ?string $area = null)
    {
        $areas = $this->areas($restaurant);
        abort_if(! $areas, 404);
        $A = Leisure::area($restaurant, in_array($area, $areas, true) ? $area : $areas[0]);
        $services = $this->services($restaurant, $A['key']);
        $photos = (array) ($restaurant->setting('leisure_photos') ?: []);
        $photo = $photos[$A['key']] ?? $restaurant->setting('stays_hero');
        $today = $restaurant->wallNow()->startOfDay();
        $ahead = app(Memberships::class)->bookAhead($restaurant, null, $A['key']);
        // Back from paying on this page: check the payment with Stripe, then show the booking as done.
        $paid = null;
        if ($request->filled('paid') && $request->filled('session_id')) {
            $a = \App\Models\SpaAppointment::where('restaurant_id', $restaurant->id)->where('token', (string) $request->query('paid'))->first();
            if ($a && ! $a->paid && $a->stripe_session === $request->query('session_id')) {
                try {
                    app(\App\Services\Payments::class)->markLeisurePaid(app(\App\Services\Payments::class)->stripe($restaurant)->checkout->sessions->retrieve($a->stripe_session));
                } catch (\Throwable $e) {
                    report($e);
                }
                $a->refresh();
            }
            $paid = $a ? $a->load('service', 'staff') : null;
        }
        return view('public.leisure', ['r' => $restaurant, 'A' => $A, 'areas' => $areas, 'services' => $services, 'paid' => $paid,
            'photo' => $photo ? \Illuminate\Support\Facades\Storage::disk('public')->url($photo) : null,
            'min' => $today->format('Y-m-d'), 'max' => $today->addDays($ahead)->format('Y-m-d'),
            'start' => $services->firstWhere('id', (int) $request->query('service')) ?? $services->first(),
            'members' => $restaurant->allows('members'), 'embed' => (bool) $request->query('embed')]);
    }

    /** Free times for one thing on one day, and the next day with any if there are none. */
    public function slots(Request $request, Restaurant $restaurant)
    {
        $areas = $this->areas($restaurant);
        $s = $restaurant->spaServices()->where('active', true)->whereIn('area', $areas)->findOrFail($request->integer('service'));
        $people = max(1, min(max(1, (int) $s->max_people), $request->integer('people') ?: 1));
        $today = $restaurant->wallNow()->startOfDay();
        $last = $today->addDays(app(Memberships::class)->bookAhead($restaurant, null, $s->area));
        try { $day = CarbonImmutable::createFromFormat('!Y-m-d', (string) $request->query('date'), 'UTC'); } catch (\Throwable) { $day = $today; }
        $day = $day->lt($today) ? $today : $day;
        $slots = $day->gt($last) ? [] : $this->diary->slots($restaurant, $s, $day->format('Y-m-d'), $people);
        $out = ['slots' => $slots, 'minutes' => (int) $s->duration_min, 'price' => (int) $s->price_pence * ($s->per_person ? $people : 1)];
        if (! $slots) {
            for ($d = $day->addDay(); $d->lte($last); $d = $d->addDay()) {
                if ($this->diary->slots($restaurant, $s, $d->format('Y-m-d'), $people)) {
                    $out['next'] = $d->format('Y-m-d');
                    break;
                }
            }
            $out['message'] = $s->members_only ? 'This is for members. Sign in to your account to book it.' : 'Nothing free that day.';
        }
        // Free times are public: a venue's website on its own domain reads them to draw its booking page.
        return response()->json($out)->header('Cache-Control', 'no-store')->header('Access-Control-Allow-Origin', '*');
    }

    public function book(Request $request, Restaurant $restaurant)
    {
        $areas = $this->areas($restaurant);
        if ($request->filled('website')) {
            return response()->json(['ok' => true]); // a bot
        }
        $d = $request->validate(['service' => 'required|integer', 'start' => 'required|date_format:Y-m-d H:i', 'people' => 'nullable|integer|min:1|max:50', 'staff_id' => 'nullable|integer',
            'name' => 'required|string|max:120', 'email' => 'required|email|max:190', 'phone' => 'required|string|max:40', 'notes' => 'nullable|string|max:1000', 'medical' => 'nullable|string|max:500', 'marketing' => 'nullable|boolean']);
        $s = $restaurant->spaServices()->where('active', true)->whereIn('area', $areas)->findOrFail((int) $d['service']);
        // Paying online: the payer's full address too.
        $addr = (int) $s->price_pence > 0 && \App\Support\Leisure::paysOnline($restaurant, $s->area)
            ? $request->validate(\App\Support\BillingAddress::rules(), \App\Support\BillingAddress::messages($restaurant)) : [];
        $at = CarbonImmutable::createFromFormat('!Y-m-d H:i', $d['start'], 'UTC');
        $people = max(1, min(max(1, (int) $s->max_people), (int) ($d['people'] ?? 1)));
        $ok = collect($this->diary->slots($restaurant, $s, $at->format('Y-m-d'), $people))->firstWhere('time', $at->format('H:i'));
        if (! $ok) {
            throw ValidationException::withMessages(['start' => 'Sorry, that time has just gone. Please choose another.']);
        }
        $staff = $s->needs === 'facility' ? null : (collect($ok['staff'])->firstWhere('id', (int) ($d['staff_id'] ?? 0)) ?? ($ok['staff'][0] ?? null));
        $g = Guest::match($restaurant, $d['name'], $d['email'], $d['phone']);
        if ($request->boolean('marketing') && ! $g->marketing_opt_in) {
            $g->update(['marketing_opt_in' => true]);
        }
        $a = $this->diary->book($restaurant, $s, ['start' => $d['start'], 'staff_id' => $staff['id'] ?? null, 'people' => $people, 'name' => $d['name'], 'email' => $d['email'],
            'phone' => $d['phone'], 'guest_id' => $g->id, 'notes' => $d['notes'] ?? null, 'medical' => $d['medical'] ?? null], null, 'online');
        if ($addr) { $a->forceFill(\App\Support\BillingAddress::twoColumns($addr))->save(); }
        $a->load('service', 'staff', 'room');
        // Paid online, on this page: the time is held while they pay, and the emails go once it's paid.
        if ($a->price_pence > 0 && ! $a->paid && \App\Support\Leisure::paysOnline($restaurant, $s->area)) {
            $el = app(\App\Services\Payments::class)->leisureElements($a, route('public.leisure', [$restaurant, $s->area]));
            if ($el) {
                return response()->json(['pay' => $el + ['amount' => \App\Models\Booking::money((int) $a->price_pence, $restaurant)]]);
            }
        }
        \App\Support\LeisureMail::booked($a);
        $f = \App\Support\Region::fmt('l j F');
        return response()->json(['ok' => true, 'ref' => $a->ref, 'title' => 'You’re booked in',
            'text' => $s->name . ($a->people > 1 ? ' for ' . $a->people : '') . ' on ' . $a->starts_at->format($f) . ' at ' . $a->starts_at->format('H:i') . ($a->staff ? ' with ' . $a->staff->name : '') . '. We’ve emailed you the details.'
                . ($a->price_pence ? ' Pay when you arrive.' : '')]);
    }

    private function basketKey(Restaurant $r): string
    {
        return 'spa_basket.' . $r->id;
    }

    /**
     * The treatments waiting in the guest's booking (the website's spa basket), each with its service and price:
     * [i, service, at, people, staff (name or null), price]. Ones whose service has gone are left out.
     */
    public function basket(Restaurant $r): array
    {
        $areas = $this->areas($r);
        $out = [];
        foreach ((array) session($this->basketKey($r), []) as $i => $b) {
            $s = $r->spaServices()->where('active', true)->whereIn('area', $areas)->find((int) ($b['service'] ?? 0));
            if (! $s) {
                continue;
            }
            $people = max(1, (int) ($b['people'] ?? 1));
            $out[] = ['i' => $i, 'service' => $s, 'at' => CarbonImmutable::createFromFormat('!Y-m-d H:i', $b['start'], 'UTC'), 'people' => $people,
                'staff' => $b['staff_name'] ?? null, 'staff_id' => $b['staff_id'] ?? null, 'price' => (int) $s->price_pence * ($s->per_person ? $people : 1)];
        }
        return $out;
    }

    /** "Add to booking": one treatment at one time goes into the guest's booking, to book with others in one go. */
    public function addToBasket(Request $request, Restaurant $restaurant)
    {
        $areas = $this->areas($restaurant);
        $d = $request->validate(['service' => 'required|integer', 'start' => 'required|date_format:Y-m-d H:i', 'people' => 'nullable|integer|min:1|max:50', 'staff_id' => 'nullable|integer']);
        $s = $restaurant->spaServices()->where('active', true)->whereIn('area', $areas)->findOrFail((int) $d['service']);
        $at = CarbonImmutable::createFromFormat('!Y-m-d H:i', $d['start'], 'UTC');
        $people = max(1, min(max(1, (int) $s->max_people), (int) ($d['people'] ?? 1)));
        $ok = collect($this->diary->slots($restaurant, $s, $at->format('Y-m-d'), $people))->firstWhere('time', $at->format('H:i'));
        if (! $ok) {
            throw ValidationException::withMessages(['start' => 'Sorry, that time has just gone. Please choose another.']);
        }
        $list = (array) session($this->basketKey($restaurant), []);
        if (count($list) >= 8) {
            throw ValidationException::withMessages(['start' => 'You can book up to 8 treatments at once online.']);
        }
        $staff = $s->needs === 'facility' || empty($d['staff_id']) ? null : collect($ok['staff'] ?? [])->firstWhere('id', (int) $d['staff_id']);
        $list[] = ['service' => $s->id, 'start' => $d['start'], 'people' => $people, 'staff_id' => $staff['id'] ?? null, 'staff_name' => $staff['name'] ?? null];
        session([$this->basketKey($restaurant) => $list]);
        $items = $this->basket($restaurant);
        return response()->json(['ok' => true, 'count' => count($items), 'total' => \App\Models\Booking::money(array_sum(array_column($items, 'price')), $restaurant),
            'added' => $s->name . ' · ' . $at->format(\App\Support\Region::fmt('D j M')) . ' at ' . $at->format('H:i') . ($people > 1 ? ' · ' . $people . ' people' : '') . ($staff ? ' · with ' . $staff['name'] : '')]);
    }

    public function removeFromBasket(Request $request, Restaurant $restaurant)
    {
        $list = (array) session($this->basketKey($restaurant), []);
        unset($list[(int) $request->input('spa_remove')]);
        session([$this->basketKey($restaurant) => array_values($list)]);
        return back();
    }

    /**
     * Books every treatment in the guest's booking (all or none), then takes one payment for them all when the
     * venue takes payment online, or sends the confirmations.
     */
    public function checkoutBasket(Request $request, Restaurant $restaurant)
    {
        if ($request->filled('website')) {
            return response()->json(['ok' => true]); // a bot
        }
        $d = $request->validate(['name' => 'required|string|max:120', 'email' => 'required|email|max:190', 'phone' => 'required|string|max:40',
            'notes' => 'nullable|string|max:1000', 'medical' => 'nullable|string|max:500', 'marketing' => 'nullable|boolean']);
        $items = $this->basket($restaurant);
        if (! $items) {
            throw ValidationException::withMessages(['name' => 'Your booking is empty. Choose a treatment first.']);
        }
        // Anything paid online: the payer's full address too.
        $addr = collect($items)->contains(fn ($it) => $it['price'] > 0 && Leisure::paysOnline($restaurant, $it['service']->area))
            ? $request->validate(\App\Support\BillingAddress::rules(), \App\Support\BillingAddress::messages($restaurant)) : [];
        $g = Guest::match($restaurant, $d['name'], $d['email'], $d['phone']);
        if ($request->boolean('marketing') && ! $g->marketing_opt_in) {
            $g->update(['marketing_opt_in' => true]);
        }
        $made = \Illuminate\Support\Facades\DB::transaction(fn () => $this->bookItems($restaurant, $items, $d + ['guest_id' => $g->id], $addr));
        session()->forget($this->basketKey($restaurant));
        $toPay = collect($made)->filter(fn ($a) => $a->price_pence > 0 && ! $a->paid && Leisure::paysOnline($restaurant, $a->service->area));
        if ($toPay->isNotEmpty()) {
            $el = app(\App\Services\Payments::class)->leisureElements($toPay->values(), route('public.leisure', [$restaurant, $toPay->first()->service->area]));
            if ($el) {
                collect($made)->diff($toPay)->each(fn ($a) => \App\Support\LeisureMail::booked($a));
                return response()->json(['pay' => $el + ['amount' => \App\Models\Booking::money((int) $toPay->sum('price_pence'), $restaurant)]]);
            }
        }
        foreach ($made as $a) {
            \App\Support\LeisureMail::booked($a);
        }
        $f = \App\Support\Region::fmt('D j M');
        return response()->json(['ok' => true, 'title' => 'You’re booked in', 'lines' => array_map(fn ($a) => $a->service->name . ($a->people > 1 ? ' for ' . $a->people : '') . ' · ' . $a->starts_at->format($f) . ' at ' . $a->starts_at->format('H:i') . ($a->staff ? ' with ' . $a->staff->name : ''), $made),
            'text' => 'We’ve emailed you the details.' . (collect($made)->sum('price_pence') > 0 && $toPay->isEmpty() ? ' Pay when you arrive.' : '')]);
    }

    /** Books each treatment in the list for this guest ($d: name, email, phone, guest_id, notes, medical), with their address when paying. */
    private function bookItems(Restaurant $restaurant, array $items, array $d, array $addr): array
    {
        $out = [];
        foreach ($items as $it) {
            $s = $it['service'];
            $ok = collect($this->diary->slots($restaurant, $s, $it['at']->format('Y-m-d'), $it['people']))->firstWhere('time', $it['at']->format('H:i'));
            if (! $ok) {
                throw ValidationException::withMessages(['name' => 'Sorry, ' . $s->name . ' at ' . $it['at']->format('H:i') . ' on ' . $it['at']->format(\App\Support\Region::fmt('D j M')) . ' has just gone. Please remove it and choose another time.']);
            }
            $staff = $s->needs === 'facility' ? null : (collect($ok['staff'])->firstWhere('id', (int) ($it['staff_id'] ?? 0)) ?? ($ok['staff'][0] ?? null));
            $a = $this->diary->book($restaurant, $s, ['start' => $it['at']->format('Y-m-d H:i'), 'staff_id' => $staff['id'] ?? null, 'people' => $it['people'], 'name' => $d['name'], 'email' => $d['email'],
                'phone' => $d['phone'], 'guest_id' => $d['guest_id'], 'notes' => $d['notes'] ?? null, 'medical' => $d['medical'] ?? null], null, 'online');
            if ($addr) { $a->forceFill(\App\Support\BillingAddress::twoColumns($addr))->save(); }
            $out[] = $a->load('service', 'staff', 'room');
        }
        return $out;
    }

    /** The treatments in the guest's booking that are paid online, for showing on the room checkout: [items, pence]. */
    public function basketPayNow(Restaurant $r): array
    {
        $items = $r->allows('leisure') ? $this->basket($r) : [];
        $pay = array_values(array_filter($items, fn ($it) => $it['price'] > 0 && Leisure::paysOnline($r, $it['service']->area)));
        return [$items, (int) array_sum(array_column($pay, 'price'))];
    }

    /**
     * The room checkout books the treatments waiting in the guest's booking too, so they're paid in one payment.
     * Returns the appointments (or none). Throws a ValidationException if a time has gone.
     */
    public function bookBasketFor(Restaurant $r, array $who, array $addr): array
    {
        $items = $r->allows('leisure') ? $this->basket($r) : [];
        if (! $items) {
            return [];
        }
        $made = $this->bookItems($r, $items, $who + ['notes' => null, 'medical' => null], $addr);
        session()->forget($this->basketKey($r));
        return $made;
    }

    /**
     * Times on a day when several services fit one after another (a cut, then colour, then a blow dry): each start
     * time with the service times and who does each. With a stylist chosen, only times they're free for all of
     * them; otherwise the same person for all where one is free, else whoever is free for each.
     */
    public function chainSlots(Request $request, Restaurant $restaurant)
    {
        $areas = $this->areas($restaurant);
        $ids = array_slice(array_values(array_filter(array_map('intval', (array) $request->query('services')))), 0, 8);
        $svcs = $restaurant->spaServices()->where('active', true)->whereIn('area', $areas)->whereIn('id', $ids)->get()->keyBy('id');
        $list = collect($ids)->map(fn ($id) => $svcs->get($id))->filter()->values();
        abort_if($list->isEmpty(), 422);
        $today = $restaurant->wallNow()->startOfDay();
        try { $day = CarbonImmutable::createFromFormat('!Y-m-d', (string) $request->query('date'), 'UTC'); } catch (\Throwable) { $day = $today; }
        $day = $day->lt($today) ? $today : $day;
        $want = (int) $request->query('staff');
        $find = function (CarbonImmutable $d) use ($restaurant, $list, $want) {
            $date = $d->format('Y-m-d');
            $slots = $list->map(fn ($s) => collect($this->diary->slots($restaurant, $s, $date, 1))->keyBy('time'));
            $out = [];
            foreach ($slots[0] as $time => $first) {
                $at = CarbonImmutable::createFromFormat('!Y-m-d H:i', $date . ' ' . $time, 'UTC');
                $steps = [];
                $ok = true;
                $common = null;
                foreach ($list as $k => $s) {
                    $t = $at->format('H:i');
                    $slot = $slots[$k]->get($t);
                    if (! $slot) { $ok = false; break; }
                    $staff = collect($slot['staff'] ?? []);
                    if ($s->needs !== 'facility') {
                        if ($want) { $staff = $staff->where('id', $want); }
                        if ($staff->isEmpty()) { $ok = false; break; }
                        $ids = $staff->pluck('id')->all();
                        $common = $common === null ? $ids : array_values(array_intersect($common, $ids));
                    }
                    $steps[] = ['service' => $s->id, 'name' => $s->name, 'start' => $date . ' ' . $t, 'time' => $t, 'staff' => $staff->values()->all()];
                    $at = $at->addMinutes((int) $s->duration_min);
                }
                if (! $ok) { continue; }
                // One person for all of them when one is free throughout; else the first free for each.
                foreach ($steps as &$st) {
                    $pick = $common ? collect($st['staff'])->firstWhere('id', $common[0]) : ($st['staff'][0] ?? null);
                    $st['staff_id'] = $pick['id'] ?? null;
                    $st['with'] = $pick['name'] ?? null;
                    unset($st['staff']);
                }
                unset($st);
                $out[] = ['time' => $time, 'ends' => $at->format('H:i'), 'steps' => $steps];
            }
            return $out;
        };
        $times = $find($day);
        $res = ['times' => $times, 'date' => $day->format('Y-m-d'), 'total' => \App\Models\Booking::money((int) $list->sum('price_pence'), $restaurant), 'minutes' => (int) $list->sum('duration_min')];
        if (! $times) {
            $last = $today->addDays(app(Memberships::class)->bookAhead($restaurant, null, $list[0]->area));
            for ($d = $day->addDay(); $d->lte($last) && $d->lte($day->addDays(60)); $d = $d->addDay()) {
                if ($find($d)) { $res['next'] = $d->format('Y-m-d'); break; }
            }
        }
        return response()->json($res)->header('Cache-Control', 'no-store')->header('Access-Control-Allow-Origin', '*');
    }

    /** Several treatments at once (one after another, from a chosen start): each goes into the guest's booking. */
    public function addManyToBasket(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate(['steps' => 'required|array|min:1|max:8', 'steps.*.service' => 'required|integer', 'steps.*.start' => 'required|date_format:Y-m-d H:i', 'steps.*.staff_id' => 'nullable|integer']);
        $added = 0;
        $last = null;
        foreach ($d['steps'] as $st) {
            $sub = Request::create('/', 'POST', ['service' => $st['service'], 'start' => $st['start'], 'people' => 1, 'staff_id' => $st['staff_id'] ?? null]);
            $last = $this->addToBasket($sub, $restaurant);
            $added++;
        }
        return $last;
    }
}
