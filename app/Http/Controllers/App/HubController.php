<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Event;
use App\Models\Guest;
use App\Models\Restaurant;
use App\Models\Voucher;
use App\Services\Availability;
use App\Services\Bookings;
use App\Services\SpaDiary;
use App\Services\StayEngine;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The booking hub: staff book anything for one customer from one screen (rooms, spa, a table, vouchers, event
 * tickets) into one basket, then check out once.
 */
class HubController extends Controller
{
    public const TABS = ['rooms' => ['Rooms', 'bed', 'stays'], 'spa' => ['Spa & leisure', 'leaf', 'spa'], 'dining' => ['Dining', 'utensils', null],
        'vouchers' => ['Vouchers', 'gift', 'vouchers'], 'events' => ['Events', 'sparkle', 'events'], 'checkout' => ['Checkout', 'card', null]];

    public function __construct(private StayEngine $engine, private SpaDiary $spa) {}

    private function key(Restaurant $r): string
    {
        return 'hub.' . $r->id;
    }

    private function state(Restaurant $r): array
    {
        return (array) session($this->key($r), []) + ['customer' => null, 'items' => []];
    }

    private function save(Restaurant $r, array $s): void
    {
        session([$this->key($r) => $s]);
    }

    public function index(Request $request, Restaurant $restaurant)
    {
        $tabs = array_filter(self::TABS, fn ($t) => ! $t[2] || $restaurant->allows($t[2]));
        $tab = array_key_exists($request->query('tab'), $tabs) ? $request->query('tab') : array_key_first($tabs);
        $state = $this->state($restaurant);
        $today = $restaurant->wallNow()->format('Y-m-d');
        $data = ['tabs' => $tabs, 'tab' => $tab, 'state' => $state, 'today' => $today, 'total' => collect($state['items'])->sum('total')];

        if ($tab === 'rooms') {
            $arrival = $this->date($request->query('arrival')) ?? CarbonImmutable::createFromFormat('!Y-m-d', $today, 'UTC');
            $departure = $this->date($request->query('departure'));
            $departure = $departure && $departure->gt($arrival) ? $departure : $arrival->addDay();
            $adults = max(1, min(12, (int) $request->query('adults', 2)));
            $children = max(0, min(8, (int) $request->query('children', 0)));
            $code = trim((string) $request->query('code')) ?: null;
            $types = $restaurant->stayTypes()->where('active', true)->orderBy('sort')->get();
            $rows = $types->map(function ($t) use ($arrival, $departure, $adults, $children, $code) {
                $q = $this->engine->quote($t, $arrival, $departure, $adults, $children, [], false, 0, ['code' => $code]);
                return ['type' => $t, 'free' => $this->engine->freeUnits($t, $arrival, $departure)->count(), 'quote' => $q];
            });
            $chosen = $rows->firstWhere(fn ($x) => $x['type']->id === (int) $request->query('type'));
            $rates = [];
            if ($chosen) {
                $rates[] = ['package' => null, 'name' => 'Room only', 'quote' => $chosen['quote']];
                foreach ($this->engine->packagesFor($chosen['type'], $arrival, $departure, $adults, $children, $code) as $p) {
                    $rates[] = ['package' => $p['package'], 'name' => $p['package']->name, 'quote' => $p['quote']];
                }
            }
            $data += compact('arrival', 'departure', 'adults', 'children', 'code', 'rows', 'chosen', 'rates');
        } elseif ($tab === 'spa') {
            $day = $this->date($request->query('day'))?->format('Y-m-d') ?? $today;
            $on = \App\Support\Leisure::enabled($restaurant);
            $services = $restaurant->spaServices()->where('active', true)->whereIn('area', $on)->orderByRaw('FIELD(area, ' . implode(',', array_map(fn ($k) => "'" . $k . "'", $on)) . ')')->orderBy('category')->orderBy('sort')->get();
            $svc = $services->firstWhere('id', (int) $request->query('service')) ?? $services->first();
            $people = max(1, min((int) ($svc?->max_people ?: 1), (int) $request->query('people', 1)));
            $data += ['day' => $day, 'services' => $services, 'svc' => $svc, 'people' => $people, 'slots' => $svc ? $this->spa->slots($restaurant, $svc, $day, $people) : []];
        } elseif ($tab === 'dining') {
            $day = $this->date($request->query('day'))?->format('Y-m-d') ?? $today;
            $party = max(1, min(30, (int) $request->query('party', 2)));
            $data += ['day' => $day, 'party' => $party, 'slots' => (new Availability($restaurant))->slots($day, $party)];
        } elseif ($tab === 'events') {
            $data += ['events' => Event::where('restaurant_id', $restaurant->id)->where('published', true)->where('starts_at', '>', $restaurant->wallNow())->orderBy('starts_at')->limit(20)->get()];
        }
        return view('app.hub', $data);
    }

    /** Finds guests by name, email or phone for the customer box. */
    public function guests(Request $request, Restaurant $restaurant)
    {
        $q = trim((string) $request->query('q'));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }
        $list = Guest::where('restaurant_id', $restaurant->id)
            ->where(fn ($w) => $w->where('name', 'like', '%' . $q . '%')->orWhere('email', 'like', '%' . $q . '%')->orWhere('phone', 'like', '%' . preg_replace('/\D/', '', $q) . '%'))
            ->orderByDesc('updated_at')->limit(8)->get(['id', 'name', 'email', 'phone']);
        return response()->json($list);
    }

    public function customer(Request $request, Restaurant $restaurant)
    {
        $s = $this->state($restaurant);
        if ($request->boolean('clear')) {
            $s['customer'] = null;
        } elseif ($request->filled('guest_id')) {
            $g = Guest::where('restaurant_id', $restaurant->id)->findOrFail((int) $request->input('guest_id'));
            $s['customer'] = ['guest_id' => $g->id, 'name' => $g->name, 'email' => $g->email, 'phone' => $g->phone];
        } else {
            $d = $request->validate(['name' => 'required|string|max:120', 'email' => 'nullable|email|max:190', 'phone' => 'nullable|string|max:40']);
            $s['customer'] = $d + ['guest_id' => null];
        }
        $this->save($restaurant, $s);
        return back();
    }

    /** Adds one thing to the basket, checked and priced. */
    public function add(Request $request, Restaurant $restaurant)
    {
        $kind = $request->validate(['kind' => 'required|in:room,spa,table,voucher,event'])['kind'];
        $item = match ($kind) {
            'room' => $this->roomItem($request, $restaurant),
            'spa' => $this->spaItem($request, $restaurant),
            'table' => $this->tableItem($request, $restaurant),
            'voucher' => $this->voucherItem($request),
            'event' => $this->eventItem($request, $restaurant),
        };
        $s = $this->state($restaurant);
        $s['items'][] = $item;
        $this->save($restaurant, $s);
        return back()->with('ok', $item['title'] . ' added to the basket.');
    }

    public function remove(Restaurant $restaurant, int $i)
    {
        $s = $this->state($restaurant);
        unset($s['items'][$i]);
        $s['items'] = array_values($s['items']);
        $this->save($restaurant, $s);
        return back();
    }

    public function clear(Restaurant $restaurant)
    {
        $this->save($restaurant, ['customer' => $this->state($restaurant)['customer'], 'items' => []]);
        return back();
    }

    private function roomItem(Request $request, Restaurant $r): array
    {
        abort_unless($r->allows('stays'), 404);
        $d = $request->validate(['type_id' => 'required|integer', 'arrival' => 'required|date_format:Y-m-d', 'departure' => 'required|date_format:Y-m-d|after:arrival',
            'adults' => 'required|integer|min:1|max:12', 'children' => 'nullable|integer|min:0|max:8', 'package' => 'nullable|integer', 'code' => 'nullable|string|max:30']);
        $t = $r->stayTypes()->where('active', true)->findOrFail((int) $d['type_id']);
        $a = CarbonImmutable::createFromFormat('!Y-m-d', $d['arrival'], 'UTC');
        $b = CarbonImmutable::createFromFormat('!Y-m-d', $d['departure'], 'UTC');
        $pk = ! empty($d['package']) ? $r->stayPackages()->where('active', true)->find((int) $d['package']) : null;
        $q = $this->engine->quote($t, $a, $b, (int) $d['adults'], (int) ($d['children'] ?? 0), [], false, 0, ['code' => $d['code'] ?? null, 'package' => $pk]);
        if ($q['problem'] || ! $this->engine->freeUnits($t, $a, $b)->count()) {
            throw ValidationException::withMessages(['type_id' => $q['problem'] ?: $t->name . ' isn’t free for those dates.']);
        }
        $n = (int) $a->diffInDays($b);
        return ['kind' => 'room', 'data' => $d, 'title' => $t->name, 'total' => $q['total'],
            'lines' => [($pk?->name ?? 'Room only'), $a->format('D j M') . ' – ' . $b->format('D j M') . ' (' . $n . ' night' . ($n === 1 ? '' : 's') . ')', $d['adults'] . ' adult' . ((int) $d['adults'] === 1 ? '' : 's') . (! empty($d['children']) ? ', ' . $d['children'] . ' children' : '')]];
    }

    private function spaItem(Request $request, Restaurant $r): array
    {
        abort_unless($r->allows('leisure'), 404);
        $d = $request->validate(['service_id' => 'required|integer', 'start' => 'required|date_format:Y-m-d H:i', 'staff_id' => 'nullable|integer', 'guests' => 'nullable|integer|min:1|max:6', 'people' => 'nullable|integer|min:1|max:50']);
        $s = $r->spaServices()->where('active', true)->findOrFail((int) $d['service_id']);
        $people = $d['people'] = max(1, min((int) ($s->max_people ?: 1), (int) ($d['people'] ?? 1)));
        $at = CarbonImmutable::createFromFormat('!Y-m-d H:i', $d['start'], 'UTC');
        $ok = collect($this->spa->slots($r, $s, $at->format('Y-m-d'), $people))->firstWhere('time', $at->format('H:i'));
        if (! $ok || ($s->needs !== 'facility' && ! collect($ok['staff'])->contains('id', (int) ($d['staff_id'] ?? 0)))) {
            throw ValidationException::withMessages(['start' => 'That time isn’t free any more.']);
        }
        $staff = collect($ok['staff'])->firstWhere('id', (int) ($d['staff_id'] ?? 0));
        return ['kind' => 'spa', 'data' => $d, 'title' => $s->name . ($people > 1 ? ' × ' . $people : ''), 'total' => $s->price_pence * ($s->per_person ? $people : 1),
            'lines' => [$at->format('D j M, H:i') . ' (' . $s->length() . ')', $staff ? 'With ' . $staff['name'] : ($s->category ?: \App\Support\Leisure::AREAS[$s->area][0] ?? 'Spa')]];
    }

    private function tableItem(Request $request, Restaurant $r): array
    {
        $d = $request->validate(['date' => 'required|date_format:Y-m-d', 'time' => 'required|date_format:H:i', 'party' => 'required|integer|min:1|max:30']);
        return ['kind' => 'table', 'data' => $d, 'title' => 'Table for ' . $d['party'], 'total' => 0,
            'lines' => [CarbonImmutable::createFromFormat('!Y-m-d', $d['date'], 'UTC')->format('D j M') . ' at ' . $d['time']]];
    }

    private function voucherItem(Request $request): array
    {
        $d = $request->validate(['amount' => 'required|numeric|min:1|max:2000', 'title' => 'nullable|string|max:120', 'recipient_name' => 'nullable|string|max:120',
            'recipient_email' => 'nullable|email|max:190', 'message' => 'nullable|string|max:500']);
        return ['kind' => 'voucher', 'data' => $d, 'title' => ($d['title'] ?? null) ?: 'Gift voucher', 'total' => (int) round($d['amount'] * 100),
            'lines' => array_values(array_filter([! empty($d['recipient_name']) ? 'For ' . $d['recipient_name'] : null, ! empty($d['recipient_email']) ? 'Emailed to ' . $d['recipient_email'] : 'To print']))];
    }

    private function eventItem(Request $request, Restaurant $r): array
    {
        $d = $request->validate(['event_id' => 'required|integer', 'party' => 'required|integer|min:1|max:30']);
        $e = Event::where('restaurant_id', $r->id)->where('published', true)->findOrFail((int) $d['event_id']);
        if ($d['party'] > $e->left()) {
            throw ValidationException::withMessages(['party' => 'Only ' . $e->left() . ' places left.']);
        }
        return ['kind' => 'event', 'data' => $d, 'title' => $e->title, 'total' => $e->price_pence * (int) $d['party'],
            'lines' => [$e->starts_at->format('D j M, H:i'), $d['party'] . ' place' . ((int) $d['party'] === 1 ? '' : 's')]];
    }

    /**
     * Books everything in the basket for the customer. pay: card | cash (taken now, recorded as paid) or later
     * (rooms, treatments, tables and events paid on the day; vouchers must be paid now).
     */
    public function checkout(Request $request, Restaurant $restaurant, Bookings $bookings)
    {
        $s = $this->state($restaurant);
        $d = $request->validate(['name' => 'required|string|max:120', 'email' => 'nullable|email|max:190', 'phone' => 'nullable|string|max:40', 'pay' => 'required|in:card,cash,later', 'notes' => 'nullable|string|max:1000']);
        if (! $s['items']) {
            throw ValidationException::withMessages(['basket' => 'The basket is empty.']);
        }
        if ($d['pay'] === 'later' && collect($s['items'])->contains('kind', 'voucher')) {
            throw ValidationException::withMessages(['pay' => 'Gift vouchers are paid for now: choose card or cash.']);
        }
        $paid = $d['pay'] !== 'later';
        $method = $d['pay'];
        $user = $request->user()->id;
        $order = strtoupper(Str::random(8));
        $done = DB::transaction(function () use ($s, $d, $restaurant, $bookings, $paid, $method, $user, $order) {
            $out = [];
            $guest = $s['customer']['guest_id'] ?? null ? Guest::find($s['customer']['guest_id']) : Guest::match($restaurant, $d['name'], $d['email'] ?? null, $d['phone'] ?? null);
            foreach ($s['items'] as $it) {
                $x = $it['data'];
                if ($it['kind'] === 'room') {
                    $t = $restaurant->stayTypes()->findOrFail((int) $x['type_id']);
                    $a = CarbonImmutable::createFromFormat('!Y-m-d', $x['arrival'], 'UTC');
                    $b = CarbonImmutable::createFromFormat('!Y-m-d', $x['departure'], 'UTC');
                    $pk = ! empty($x['package']) ? $restaurant->stayPackages()->find((int) $x['package']) : null;
                    $q = $this->engine->quote($t, $a, $b, (int) $x['adults'], (int) ($x['children'] ?? 0), [], false, 0, ['code' => $x['code'] ?? null, 'package' => $pk]);
                    $stay = $this->engine->book($t, $a, $b, ['name' => $d['name'], 'email' => $d['email'] ?? null, 'phone' => $d['phone'] ?? null, 'adults' => (int) $x['adults'],
                        'children' => (int) ($x['children'] ?? 0), 'requests' => $d['notes'] ?? null, 'package' => $pk?->id, 'code' => $x['code'] ?? null], $q, 'staff', null, 'arrival');
                    $stay->forceFill(['basket' => $order])->save();
                    if ($paid) {
                        $stay->charges()->create(['kind' => 'payment', 'description' => 'Paid at booking (' . $method . ')', 'amount_pence' => $stay->total_pence, 'method' => $method, 'user_id' => $user]);
                        $stay->update(['paid_pence' => $stay->fresh()->load('charges')->paid()]);
                    }
                    $out[] = ['Room', $t->name . ', ref ' . $stay->ref, route('app.stays.show', [$restaurant, $stay])];
                } elseif ($it['kind'] === 'spa') {
                    $svc = $restaurant->spaServices()->findOrFail((int) $x['service_id']);
                    $ap = $this->spa->book($restaurant, $svc, ['start' => $x['start'], 'staff_id' => $x['staff_id'] ?? null, 'name' => $d['name'], 'email' => $d['email'] ?? null,
                        'phone' => $d['phone'] ?? null, 'paid' => $paid, 'order_ref' => $order, 'notes' => $d['notes'] ?? null, 'people' => $x['people'] ?? 1]);
                    $ap->update(['guest_id' => $guest?->id]);
                    $out[] = [\App\Support\Leisure::AREAS[$ap->area][0] ?? 'Spa', $svc->name . ' at ' . $ap->starts_at->format('D j M H:i'), route('app.spa', [$restaurant, 'day' => $ap->starts_at->format('Y-m-d'), 'area' => $ap->area])];
                } elseif ($it['kind'] === 'table') {
                    $bk = $bookings->create($restaurant, ['date' => $x['date'], 'time' => $x['time'], 'party' => (int) $x['party'], 'name' => $d['name'], 'email' => $d['email'] ?? null,
                        'phone' => $d['phone'] ?? null, 'notes' => $d['notes'] ?? null], 'phone', $user);
                    $out[] = ['Table', 'for ' . $x['party'] . ' on ' . $bk->starts_at->format('D j M H:i'), route('app.diary', [$restaurant, 'date' => $x['date']])];
                } elseif ($it['kind'] === 'event') {
                    $e = Event::where('restaurant_id', $restaurant->id)->lockForUpdate()->findOrFail((int) $x['event_id']);
                    if ((int) $x['party'] > $e->left()) {
                        throw ValidationException::withMessages(['party' => $e->title . ' has only ' . $e->left() . ' places left.']);
                    }
                    $bk = Booking::create(['restaurant_id' => $restaurant->id, 'guest_id' => $guest?->id, 'event_id' => $e->id, 'menu_id' => $e->menu_id,
                        'starts_at' => $e->starts_at, 'ends_at' => $e->ends_at, 'party' => (int) $x['party'], 'status' => 'confirmed', 'source' => 'phone',
                        'name' => $d['name'], 'email' => $d['email'] ?? null, 'phone' => $d['phone'] ?? null, 'token' => Str::random(48),
                        'deposit_pence' => $e->price_pence * (int) $x['party'], 'paid' => $paid && $e->price_pence ? 'paid' : '',
                        'staff_notes' => $paid && $e->price_pence ? 'Tickets paid at the desk (' . $method . ').' : null]);
                    $out[] = ['Event', $e->title . ' × ' . $x['party'], route('app.diary', [$restaurant, 'date' => $e->starts_at->format('Y-m-d')])];
                } elseif ($it['kind'] === 'voucher') {
                    $v = Voucher::start($restaurant);
                    $pence = (int) round($x['amount'] * 100);
                    $v->fill(['title' => $x['title'] ?? null, 'value_pence' => $pence, 'balance_pence' => $pence, 'status' => 'active', 'paid_by' => $method, 'paid_at' => now(),
                        'buyer_name' => $d['name'], 'buyer_email' => $d['email'] ?? null, 'recipient_name' => $x['recipient_name'] ?? null, 'recipient_email' => $x['recipient_email'] ?? null,
                        'message' => $x['message'] ?? null, 'expires_on' => now()->addMonths(max(6, (int) $restaurant->setting('voucher_months')))->toDateString(), 'created_by' => $user])->save();
                    $out[] = ['Voucher', $v->code . ' (' . $v->value() . ')', route('app.vouchers.show', [$restaurant, $v])];
                }
            }
            return $out;
        });
        // Confirmation emails go once everything is booked.
        foreach (\App\Models\Stay::where('basket', $order)->get() as $st) {
            try { app(\App\Services\StayMail::class)->confirmed($st); } catch (\Throwable $e) { report($e); }
        }
        foreach (Voucher::where('restaurant_id', $restaurant->id)->where('created_by', $user)->where('created_at', '>=', now()->subMinute())->get() as $v) {
            try { app(\App\Services\Notifier::class)->voucherIssued($v); } catch (\Throwable $e) { report($e); }
        }
        $this->save($restaurant, ['customer' => null, 'items' => []]);
        return redirect()->route('app.hub', [$restaurant, 'tab' => 'checkout'])->with('hub_done', $done)->with('ok', 'All booked for ' . $d['name'] . '.');
    }

    private function date(?string $v): ?CarbonImmutable
    {
        try {
            return $v && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? CarbonImmutable::createFromFormat('!Y-m-d', $v, 'UTC') : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
