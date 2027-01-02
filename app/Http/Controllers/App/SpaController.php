<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\SpaAppointment;
use App\Models\SpaResource;
use App\Models\SpaService;
use App\Services\SpaDiary;
use App\Support\Leisure;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Spa & treatments: the day calendar (by therapist, room or facility) and setting up treatments. */
class SpaController extends Controller
{
    public function __construct(private SpaDiary $diary) {}

    public function index(Request $request, Restaurant $restaurant)
    {
        $today = $restaurant->wallNow()->format('Y-m-d');
        $day = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('day')) ? $request->query('day') : $today;
        $view = array_key_exists($request->query('view'), SpaResource::KINDS) ? $request->query('view') : 'staff';
        $cat = (string) $request->query('cat');
        $A = Leisure::current($restaurant);
        // Only offer the views this area has columns for (a tennis club may have courts but no indoor courts).
        $kinds = $restaurant->spaResources()->where('area', $A['key'])->where('active', true)->pluck('kind')->unique()->all();
        $views = array_values(array_filter(['staff', 'room', 'facility'], fn ($k) => in_array($k, $kinds, true)));
        if ($views && ! in_array($view, $views, true)) {
            $view = $views[0];
        }
        $all = $restaurant->spaResources()->where('area', $A['key'])->where('kind', $view)->where('active', true)->orderBy('site')->orderBy('sort')->orderBy('name')->get();
        $sites = $all->pluck('site')->filter()->unique()->values();
        $site = $sites->contains($request->query('site')) ? $request->query('site') : null;
        $cols = $site ? $all->where('site', $site)->values() : $all;
        $appts = $restaurant->spaAppointments()->where('area', $A['key'])->with('service', 'staff', 'room', 'stay.unit')
            ->whereDate('starts_at', $day)->whereIn('status', ['booked', 'arrived', 'completed', 'no_show'])
            ->when($cat !== '', fn ($q) => $q->whereHas('service', fn ($s) => $s->where('category', $cat)))
            ->orderBy('starts_at')->get();
        $services = $restaurant->spaServices()->where('area', $A['key'])->where('active', true)->with('resources')->orderBy('category')->orderBy('sort')->orderBy('name')->get();
        [$open, $close] = $A['hours'];
        $inHouse = $restaurant->stays()->whereIn('status', ['checked_in', 'confirmed'])->where('arrival', '<=', $day)->where('departure', '>=', $day)->with('unit')->orderBy('name')->get();
        return view('app.spa.index', compact('day', 'today', 'view', 'views', 'cat', 'cols', 'appts', 'services', 'open', 'close', 'inHouse', 'A', 'sites', 'site') + [
            'categories' => $services->pluck('category')->filter()->unique()->values(),
            'counts' => ['booked' => $appts->whereIn('status', ['booked', 'arrived'])->count(), 'revenue' => $appts->whereIn('status', ['booked', 'arrived', 'completed'])->sum('price_pence')],
        ]);
    }

    /** The spa at a glance: today, who's in now and next, how busy everyone is, and the days ahead. */
    public function dashboard(Request $request, Restaurant $restaurant)
    {
        $now = $restaurant->wallNow();
        $today = $now->format('Y-m-d');
        $A = Leisure::current($restaurant);
        [$open, $close] = $A['hours'];
        $mins = fn ($hm) => (int) substr($hm, 0, 2) * 60 + (int) substr($hm, 3, 2);
        $dayMins = max(1, $mins($close) - $mins($open));
        $res = $restaurant->spaResources()->where('area', $A['key'])->where('active', true)->orderBy('sort')->orderBy('name')->get();
        $staff = $res->where('kind', 'staff');
        $rooms = $res->where('kind', 'room');
        $all = $restaurant->spaAppointments()->where('area', $A['key'])->with('service', 'staff', 'room', 'stay.unit')->whereDate('starts_at', $today)->orderBy('starts_at')->get();
        $live = $all->whereIn('status', ['booked', 'arrived', 'completed']);
        $busy = fn ($list, $col, $ids) => $list->whereIn($col, $ids)->sum(fn ($a) => $a->starts_at->diffInMinutes($a->ends_at));
        $util = fn ($list, $col, $set) => $set->count() ? (int) round($busy($list, $col, $set->pluck('id')) / ($set->count() * $dayMins) * 100) : 0;
        $tabs = [
            'next' => $all->whereIn('status', ['booked', 'arrived'])->filter(fn ($a) => $a->starts_at->gt($now)),
            'now' => $all->whereIn('status', ['booked', 'arrived'])->filter(fn ($a) => $a->starts_at->lte($now) && $a->ends_at->gt($now)),
            'arrived' => $all->where('status', 'arrived'),
            'done' => $all->where('status', 'completed'),
            'close' => $all->whereIn('status', ['booked', 'arrived'])->filter(fn ($a) => $a->ends_at->lte($now)),
            'noshow' => $all->where('status', 'no_show'),
            'cancelled' => $all->where('status', 'cancelled'),
        ];
        $tab = array_key_exists($request->query('tab'), $tabs) ? $request->query('tab') : 'next';
        // Late: booked, start time passed, not arrived.
        $late = $all->where('status', 'booked')->filter(fn ($a) => $a->starts_at->lt($now) && $a->ends_at->gt($now));
        // The next 14 days.
        $span = in_array((int) $request->query('span'), [7, 14, 30], true) ? (int) $request->query('span') : 14;
        $from = \Carbon\CarbonImmutable::createFromFormat('!Y-m-d', $today, 'UTC');
        $ahead = $restaurant->spaAppointments()->where('area', $A['key'])->whereIn('status', ['booked', 'arrived', 'completed'])
            ->where('starts_at', '>=', $from)->where('starts_at', '<', $from->addDays($span))->get(['starts_at', 'ends_at', 'staff_id', 'price_pence']);
        $forecast = [];
        for ($i = 0; $i < $span; $i++) {
            $d = $from->addDays($i);
            $day = $ahead->filter(fn ($a) => $a->starts_at->format('Y-m-d') === $d->format('Y-m-d'));
            $forecast[] = ['date' => $d, 'count' => $day->count(), 'revenue' => (int) $day->sum('price_pence'), 'util' => $util($day, 'staff_id', $staff)];
        }
        $top = $restaurant->spaAppointments()->where('area', $A['key'])->whereIn('status', ['booked', 'arrived', 'completed'])->where('starts_at', '>=', $from->subDays(30))->where('starts_at', '<', $from->addDays(30))
            ->selectRaw('spa_service_id, count(*) as n, sum(price_pence) as revenue')->groupBy('spa_service_id')->orderByDesc('n')->limit(6)->with('service')->get();
        return view('app.spa.dashboard', [
            'A' => $A, 'now' => $now, 'open' => $open, 'close' => $close, 'openMin' => $mins($open), 'dayMins' => $dayMins,
            'staff' => $staff, 'rooms' => $rooms, 'facilities' => $res->where('kind', 'facility'), 'all' => $all, 'live' => $live, 'late' => $late,
            'tabs' => $tabs, 'tab' => $tab, 'span' => $span, 'forecast' => $forecast, 'top' => $top,
            'stats' => [
                'treatments' => $live->count(), 'revenue' => (int) $live->sum('price_pence'), 'paid' => (int) $live->where('paid', true)->sum('price_pence'),
                'staffUtil' => $util($live, 'staff_id', $staff), 'roomUtil' => $util($live, 'room_id', $rooms->count() ? $rooms : $res->where('kind', 'facility')),
                'guests' => $live->pluck('name')->unique()->count(), 'inHouse' => $live->whereNotNull('stay_id')->count(), 'medical' => $live->whereNotNull('medical')->where('medical', '!=', '')->count(),
            ],
        ]);
    }

    public function store(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate([
            'spa_service_id' => 'required|integer', 'start' => 'required|date_format:Y-m-d H:i', 'staff_id' => 'nullable|integer', 'room_id' => 'nullable|integer',
            'name' => 'nullable|required_without:stay_id|string|max:120', 'email' => 'nullable|email|max:190', 'phone' => 'nullable|string|max:40',
            'stay_id' => 'nullable|integer', 'to_room' => 'nullable|boolean', 'paid' => 'nullable|boolean', 'price' => 'nullable|numeric|min:0|max:10000',
            'notes' => 'nullable|string|max:1000', 'medical' => 'nullable|string|max:500', 'people' => 'nullable|integer|min:1|max:50',
        ]);
        $s = $restaurant->spaServices()->findOrFail((int) $d['spa_service_id']);
        $a = $this->diary->book($restaurant, $s, $d);
        return redirect()->route('app.spa', [$restaurant, 'day' => $a->starts_at->format('Y-m-d'), 'view' => $request->input('view', 'staff'), 'area' => $a->area])->with('ok', $s->name . ' booked for ' . $a->name . ' at ' . $a->starts_at->format('H:i') . '.');
    }

    /** Dragged to another time or column, or pasted as a copy. Answers JSON for the calendar. */
    public function move(Request $request, Restaurant $restaurant, SpaAppointment $appointment)
    {
        abort_unless($appointment->restaurant_id === $restaurant->id, 404);
        $d = $request->validate(['start' => 'required|date_format:Y-m-d H:i', 'column' => 'nullable|integer', 'view' => 'nullable|in:staff,room,facility', 'copy' => 'nullable|boolean', 'all' => 'nullable|boolean']);
        $view = $d['view'] ?? 'staff';
        $toCol = fn ($a) => $view === 'staff' ? ['staff_id' => $d['column'] ?? $a->staff_id, 'room_id' => $a->room_id] : ['staff_id' => $a->staff_id, 'room_id' => $d['column'] ?? $a->room_id];
        try {
            if ($request->boolean('copy')) {
                // A copy (or the whole order, keeping the gaps between its treatments) at the new time.
                $list = $request->boolean('all') && $appointment->order_ref ? $restaurant->spaAppointments()->where('order_ref', $appointment->order_ref)->whereIn('status', SpaAppointment::LIVE)->orderBy('starts_at')->get() : collect([$appointment]);
                $shift = CarbonImmutable::createFromFormat('!Y-m-d H:i', $d['start'], 'UTC')->diffInMinutes($appointment->starts_at, false) * -1;
                $order = strtoupper(Str::random(8));
                foreach ($list as $a) {
                    $this->diary->book($restaurant, $a->service, ['start' => $a->starts_at->addMinutes((int) $shift)->format('Y-m-d H:i'), 'name' => $a->name, 'email' => $a->email, 'phone' => $a->phone,
                        'stay_id' => $a->stay_id, 'to_room' => $a->to_room, 'notes' => $a->notes, 'medical' => $a->medical, 'order_ref' => $list->count() > 1 ? $order : null, 'price' => $a->price_pence / 100, 'people' => $a->people]
                        + ($a->id === $appointment->id ? $toCol($a) : ['staff_id' => $a->staff_id, 'room_id' => $a->room_id]));
                }
                return response()->json(['ok' => true]);
            }
            $this->diary->book($restaurant, $appointment->service, ['start' => $d['start']] + $toCol($appointment), $appointment);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['ok' => false, 'message' => collect($e->errors())->flatten()->first()], 422);
        }
        return response()->json(['ok' => true]);
    }

    public function update(Request $request, Restaurant $restaurant, SpaAppointment $appointment)
    {
        abort_unless($appointment->restaurant_id === $restaurant->id, 404);
        $d = $request->validate(['do' => 'required|in:booked,arrived,completed,cancelled,no_show,paid,unpaid,save',
            'name' => 'nullable|string|max:120', 'email' => 'nullable|email|max:190', 'phone' => 'nullable|string|max:40', 'notes' => 'nullable|string|max:1000', 'medical' => 'nullable|string|max:500']);
        if ($d['do'] === 'save') {
            $appointment->update(array_intersect_key($d, array_flip(['name', 'email', 'phone', 'notes', 'medical'])));
        } elseif (in_array($d['do'], ['paid', 'unpaid'], true)) {
            $appointment->update(['paid' => $d['do'] === 'paid']);
        } else {
            $this->diary->status($appointment, $d['do']);
        }
        return back()->with('ok', $appointment->name . ': ' . strtolower(SpaAppointment::STATUSES[$appointment->fresh()->status] ?? 'saved') . '.');
    }

    public function setup(Restaurant $restaurant)
    {
        $A = Leisure::current($restaurant);
        return view('app.spa.setup', [
            'A' => $A, 'areas' => Leisure::enabled($restaurant),
            'stock' => $restaurant->allows('stock') ? $restaurant->stockItems()->where('active', true)->orderByRaw("FIELD(category, 'spa', 'beauty') DESC")->orderBy('name')->get() : collect(),
            'services' => $restaurant->spaServices()->where('area', $A['key'])->with('resources', 'products.stock')->orderBy('category')->orderBy('sort')->orderBy('name')->get(),
            'resources' => $restaurant->spaResources()->where('area', $A['key'])->orderBy('kind')->orderBy('sort')->orderBy('name')->get(),
            'hours' => $A['hours'],
        ]);
    }

    public function saveService(Request $request, Restaurant $restaurant, ?SpaService $service = null)
    {
        abort_if($service && $service->restaurant_id !== $restaurant->id, 404);
        $d = $request->validate(['name' => 'required|string|max:100', 'category' => 'nullable|string|max:60', 'description' => 'nullable|string|max:2000',
            'duration_min' => 'required|integer|min:5|max:600', 'buffer_min' => 'nullable|integer|min:0|max:120', 'price' => 'required|numeric|min:0|max:10000',
            'needs' => 'required|in:staff_room,staff,facility', 'colour' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'], 'resources' => 'nullable|array', 'resources.*' => 'integer',
            'interval_min' => 'nullable|integer|min:5|max:240', 'max_people' => 'nullable|integer|min:1|max:50', 'per_person' => 'nullable|boolean',
            'photo' => 'nullable|image|max:10240']);
        $area = $service?->area ?? Leisure::current($restaurant)['key'];
        $fields = ['area' => $area, 'interval_min' => (int) ($d['interval_min'] ?? 15), 'max_people' => (int) ($d['max_people'] ?? 1), 'per_person' => $request->boolean('per_person'), 'members_only' => $request->boolean('members_only'), 'name' => $d['name'], 'category' => $d['category'] ?? null, 'description' => $d['description'] ?? null, 'duration_min' => $d['duration_min'],
            'buffer_min' => (int) ($d['buffer_min'] ?? 0), 'price_pence' => (int) round($d['price'] * 100), 'needs' => $d['needs'], 'colour' => $d['colour'] ?? null, 'active' => $request->boolean('active', true), 'on_till' => $request->boolean('on_till')];
        if ($request->hasFile('photo')) {
            $fields['photo'] = $request->file('photo')->storeAs('leisure/' . $restaurant->id, Str::random(20) . '.' . $request->file('photo')->extension(), 'public');
        } elseif ($request->boolean('remove_photo')) {
            $fields['photo'] = null;
        }
        $service = $service ? tap($service)->update($fields) : $restaurant->spaServices()->create($fields);
        $service->resources()->sync($restaurant->spaResources()->where('area', $area)->whereIn('id', (array) ($d['resources'] ?? []))->pluck('id'));
        return back()->with('ok', $service->name . ' saved.');
    }

    /** The day's treatments to print: the whole day, or a page per therapist. */
    public function print(Request $request, Restaurant $restaurant)
    {
        $day = $restaurant->wallNow()->startOfDay();
        try { $day = $request->query('day') ? \Carbon\CarbonImmutable::createFromFormat('!Y-m-d', $request->query('day'), 'UTC') : $day; } catch (\Throwable) {}
        $A = Leisure::current($restaurant);
        $all = $restaurant->spaAppointments()->where('area', $A['key'])->with('service', 'staff', 'room', 'stay.unit')->whereBetween('starts_at', [$day->startOfDay(), $day->endOfDay()])
            ->whereIn('status', SpaAppointment::LIVE)->orderBy('starts_at')->get();
        $pages = $request->query('by') === 'staff'
            ? $all->groupBy(fn ($a) => $a->staff?->name ?? 'Facilities (no therapist)')->sortKeys()->all()
            : ['' => $all];
        return view('app.spa.print', ['A' => $A, 'day' => $day, 'pages' => $pages ?: ['' => collect()]]);
    }

    /** The products a treatment uses: how much of each, and which are charged to the guest. */
    public function saveProducts(Request $request, Restaurant $restaurant, SpaService $service)
    {
        abort_unless($service->restaurant_id === $restaurant->id, 404);
        $d = $request->validate(['lines' => 'nullable|array|max:30', 'lines.*.stock_item_id' => 'nullable|integer', 'lines.*.qty' => 'nullable|numeric|min:0|max:100000',
            'lines.*.charge' => 'nullable|boolean', 'lines.*.price' => 'nullable|numeric|min:0|max:10000']);
        $ids = $restaurant->stockItems()->pluck('id')->all();
        \Illuminate\Support\Facades\DB::transaction(function () use ($service, $d, $ids) {
            $service->products()->delete();
            foreach ($d['lines'] ?? [] as $l) {
                if (empty($l['stock_item_id']) || ! in_array((int) $l['stock_item_id'], $ids, true) || (float) ($l['qty'] ?? 0) <= 0) {
                    continue;
                }
                $charge = (bool) ($l['charge'] ?? false);
                $service->products()->create(['stock_item_id' => (int) $l['stock_item_id'], 'qty' => (float) $l['qty'], 'charge' => $charge,
                    'price_pence' => $charge ? (int) round(((float) ($l['price'] ?? 0)) * 100) : 0]);
            }
        });
        return back()->with('ok', 'Products for ' . $service->name . ' saved.');
    }

    public function saveResource(Request $request, Restaurant $restaurant, ?SpaResource $resource = null)
    {
        abort_if($resource && $resource->restaurant_id !== $restaurant->id, 404);
        $d = $request->validate(['kind' => 'required|in:staff,room,facility', 'name' => 'required|string|max:80', 'subtitle' => 'nullable|string|max:80', 'capacity' => 'nullable|integer|min:1|max:50', 'sort' => 'nullable|integer|min:0|max:999', 'site' => 'nullable|string|max:60']);
        if ($d['kind'] === 'staff') {
            // Therapists live on the staff list: here only their order in the calendar changes.
            abort_unless($resource && $resource->kind === 'staff', 404);
            $up = ['sort' => (int) ($d['sort'] ?? 0)];
            // Their photo for the website's team page.
            if ($request->hasFile('photo')) {
                $request->validate(['photo' => 'image|max:10240']);
                $up['photo'] = $request->file('photo')->storeAs('leisure/' . $restaurant->id, Str::random(20) . '.' . $request->file('photo')->extension(), 'public');
            } elseif ($request->boolean('remove_photo')) {
                $up['photo'] = null;
            }
            $resource->update($up);
            return back()->with('ok', 'Order saved.');
        }
        $fields = ['site' => trim((string) ($d['site'] ?? '')) ?: null, 'kind' => $d['kind'], 'name' => $d['name'], 'subtitle' => $d['subtitle'] ?? null, 'capacity' => (int) ($d['capacity'] ?? 1), 'sort' => (int) ($d['sort'] ?? 0), 'active' => $request->boolean('active', true)];
        $resource ? $resource->update($fields) : $restaurant->spaResources()->create($fields + ['area' => Leisure::current($restaurant)['key']]);
        return back()->with('ok', $d['name'] . ' saved.');
    }

    public function hours(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate(['spa_open' => 'required|date_format:H:i', 'spa_close' => 'required|date_format:H:i|after:spa_open', 'area' => 'nullable|string',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:8192']);
        $area = in_array($d['area'] ?? 'spa', Leisure::enabled($restaurant), true) ? ($d['area'] ?? 'spa') : 'spa';
        $set = $restaurant->settings ?? [];
        // Its photo on the online booking page, and whether guests can book it online.
        if ($request->hasFile('photo')) {
            $set['leisure_photos'] = array_merge((array) ($set['leisure_photos'] ?? []), [$area => $request->file('photo')->storeAs('leisure/' . $restaurant->id, Str::random(20) . '.' . $request->file('photo')->extension(), 'public')]);
        } elseif ($request->boolean('remove_photo')) {
            $p = (array) ($set['leisure_photos'] ?? []); unset($p[$area]); $set['leisure_photos'] = $p;
        }
        $off = array_values(array_diff((array) ($set['leisure_offline'] ?? []), [$area]));
        if (! $request->boolean('online')) { $off[] = $area; }
        $set['leisure_offline'] = $off;
        // Pay online when booking, or pay on arrival.
        $arr = array_values(array_diff((array) ($set['leisure_arrival'] ?? []), [$area]));
        if ($request->input('pay') === 'arrival') { $arr[] = $area; }
        $set['leisure_arrival'] = $arr;
        if ($area === 'spa') {
            $set = array_merge($set, ['spa_open' => $d['spa_open'], 'spa_close' => $d['spa_close']]);
        } else {
            $set['leisure_hours'] = array_merge((array) ($set['leisure_hours'] ?? []), [$area => [$d['spa_open'], $d['spa_close']]]);
        }
        $restaurant->settings = $set;
        $restaurant->save();
        return back()->with('ok', 'Opening hours saved.');
    }

    /** Which areas run on the calendar (spa, golf, tennis…), with a starter set-up for any switched on for the first time. */
    public function areas(Request $request, Restaurant $restaurant)
    {
        $on = array_values(array_intersect(array_keys(Leisure::AREAS), (array) $request->input('areas', []), \App\Support\Modules::areas($restaurant)));
        if (! $on) {
            return back()->withErrors(['areas' => 'Keep at least one area switched on.']);
        }
        $before = Leisure::enabled($restaurant);
        $restaurant->settings = array_merge($restaurant->settings ?? [], ['leisure_areas' => $on]);
        $restaurant->save();
        foreach (array_diff($on, $before) as $new) {
            \App\Support\LeisureStarter::make($restaurant, $new);
        }
        return redirect()->route('app.spa.setup', [$restaurant, 'area' => array_values(array_diff($on, $before))[0] ?? $on[0]])->with('ok', 'Areas saved.');
    }
}
