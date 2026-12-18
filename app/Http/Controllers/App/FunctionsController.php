<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Models\FunctionBooking;
use App\Models\FunctionExtra;
use App\Models\FunctionItem;
use App\Models\FunctionPackage;
use App\Models\FunctionPayment;
use App\Models\FunctionSpace;
use App\Models\Restaurant;
use App\Services\Functions;
use App\Support\Region;
use Illuminate\Http\Request;

/** Weddings, conferences and functions: the list, each function's proposal and payments, function sheets, and the set-up. */
class FunctionsController extends Controller
{
    public const TABS = ['upcoming' => 'Coming up', 'enquiry' => 'Enquiries', 'provisional' => 'Provisional', 'confirmed' => 'Confirmed', 'past' => 'Past', 'lost' => 'Lost & cancelled'];

    public function __construct(private Functions $fn) {}

    private function own(Restaurant $r, $m): void
    {
        abort_unless($m && (int) $m->restaurant_id === (int) $r->id, 404);
    }

    public function index(Request $request, Restaurant $restaurant)
    {
        $today = $restaurant->wallNow()->toDateString();
        $tab = array_key_exists($request->query('tab'), self::TABS) ? $request->query('tab') : 'upcoming';
        $scope = function ($q, $k) use ($today) {
            match ($k) {
                'upcoming' => $q->whereIn('status', FunctionBooking::LIVE)->whereDate('date', '>=', $today),
                'enquiry', 'provisional', 'confirmed' => $q->where('status', $k)->whereDate('date', '>=', $today),
                'past' => $q->whereIn('status', ['confirmed', 'completed'])->whereDate('date', '<', $today),
                'lost' => $q->whereIn('status', ['lost', 'cancelled']),
            };
            return $q;
        };
        // Weddings (its own module) and Conferencing each list their own kinds of event.
        $scope_ = $request->route('scope') === 'wedding' ? 'wedding' : 'other';
        $both = $restaurant->allows('weddings') && $restaurant->allows('functions');
        $base = fn () => FunctionBooking::where('restaurant_id', $restaurant->id)->when($both || $scope_ === 'wedding', fn ($q) => $scope_ === 'wedding' ? $q->where('type', 'wedding') : $q->where('type', '!=', 'wedding'));
        $q = $scope($base(), $tab)->with('space', 'items', 'payments');
        if ($t = $request->query('type')) {
            $q->where('type', $t);
        }
        if ($s = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->where('title', 'like', "%$s%")->orWhere('client_name', 'like', "%$s%")->orWhere('company', 'like', "%$s%")->orWhere('ref', 'like', "%$s%"));
        }
        $list = $q->orderBy('date', in_array($tab, ['past', 'lost'], true) ? 'desc' : 'asc')->orderBy('starts')->paginate(50)->withQueryString();
        $counts = collect(self::TABS)->map(fn ($l, $k) => $scope($base(), $k)->count());
        $confirmed = $base()->whereIn('status', ['confirmed', 'completed'])->with('items', 'payments')->whereDate('date', '>=', $today)->get();
        $owing = FunctionPayment::whereNull('paid_at')->whereHas('booking', fn ($b) => $b->where('restaurant_id', $restaurant->id)->whereIn('status', FunctionBooking::LIVE))
            ->whereDate('due_on', '<', $today)->sum('amount_pence');
        $enq = Enquiry::where('restaurant_id', $restaurant->id)->whereIn('status', ['new', 'replied'])->whereIn('kind', $scope_ === 'wedding' ? ['wedding'] : ($both ? ['conference', 'party'] : ['conference', 'wedding', 'party']))
            ->whereDoesntHave('functionBooking')->latest()->limit(10)->get();
        $from = $request->query('from') ? Enquiry::where('restaurant_id', $restaurant->id)->find((int) $request->query('from')) : null;
        return view('app.functions.index', ['scope' => $scope_, 'types' => $scope_ === 'wedding' ? ['wedding' => 'Wedding'] : array_diff_key($restaurant->eventTypes(), $both ? ['wedding' => 1] : []), 'tab' => $tab, 'list' => $list, 'counts' => $counts, 'enquiries' => $enq, 'from' => $from,
            'spaces' => $restaurant->functionSpaces()->where('active', true)->get(), 'packages' => $restaurant->functionPackages()->where('active', true)->get(),
            'stats' => ['coming' => $counts['upcoming'], 'value' => $confirmed->sum(fn ($f) => $f->total()), 'owing' => (int) $owing,
                'month' => $base()->whereIn('status', FunctionBooking::LIVE)->whereBetween('date', [$today, $restaurant->wallNow()->addDays(30)->toDateString()])->count()]]);
    }

    /** A new function, from scratch or from an enquiry. */
    public function store(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate(['type' => 'required|in:' . implode(',', array_keys($restaurant->eventTypes())), 'title' => 'nullable|string|max:150',
            'client_name' => 'required|string|max:120', 'company' => 'nullable|string|max:120', 'email' => 'required|email|max:190', 'phone' => 'nullable|string|max:40',
            'date' => 'required|date', 'starts' => 'nullable|date_format:H:i', 'ends' => 'nullable|date_format:H:i', 'guests' => 'required|integer|min:1|max:5000',
            'space_id' => 'nullable|integer', 'layout' => 'nullable|in:' . implode(',', array_keys(FunctionSpace::LAYOUTS)), 'package_id' => 'nullable|integer',
            'hire' => 'nullable|in:day,half,evening', 'enquiry_id' => 'nullable|integer', 'client_notes' => 'nullable|string|max:3000']);
        $space = ! empty($d['space_id']) ? $restaurant->functionSpaces()->find($d['space_id']) : null;
        $enq = ! empty($d['enquiry_id']) ? Enquiry::where('restaurant_id', $restaurant->id)->find($d['enquiry_id']) : null;
        $title = ($d['title'] ?? null) ?: (($d['company'] ?? null) ?: $d['client_name']) . ' ' . strtolower(explode(' ', FunctionBooking::TYPES[$d['type']])[0]);
        $f = $this->fn->create($restaurant, ['type' => $d['type'], 'title' => $title, 'client_name' => $d['client_name'], 'company' => $d['company'] ?? null,
            'email' => $d['email'], 'phone' => $d['phone'] ?? null, 'date' => $d['date'], 'starts' => $d['starts'] ?? null, 'ends' => $d['ends'] ?? null,
            'guests' => $d['guests'], 'function_space_id' => $space?->id, 'layout' => $d['layout'] ?? null, 'enquiry_id' => $enq?->id,
            'client_notes' => $d['client_notes'] ?? null, 'guest_id' => \App\Models\Guest::match($restaurant, $d['client_name'], $d['email'], $d['phone'] ?? null)->id]);
        if ($space && ($d['hire'] ?? null)) {
            $this->fn->addRoom($f, $space, $d['hire']);
        }
        if (! empty($d['package_id']) && ($p = $restaurant->functionPackages()->find($d['package_id']))) {
            $this->fn->addPackage($f, $p);
        }
        if ($enq) {
            $enq->update(['status' => 'replied']);
        }
        return redirect()->route('app.functions.show', [$restaurant, $f])->with('ok', 'Function created. Add what they need, then send the proposal.');
    }

    public function show(Restaurant $restaurant, FunctionBooking $function)
    {
        $this->own($restaurant, $function);
        $function->load('items', 'payments', 'space', 'enquiry');
        return view('app.functions.show', ['f' => $function, 'spaces' => $restaurant->functionSpaces()->get(),
            'extras' => $restaurant->functionExtras()->where('active', true)->get()->groupBy('kind'), 'packages' => $restaurant->functionPackages()->where('active', true)->get(),
            'clashes' => $this->fn->clashes($function), 'warning' => $this->fn->capacityWarning($function), 'spreadMost' => $this->fn->spreadMonths($function),
            'online' => $restaurant->connect_ready && app(\App\Services\Payments::class)->enabled($restaurant)]);
    }

    /** Everything on the function page posts here, with "do" saying what. */
    public function update(Request $request, Restaurant $restaurant, FunctionBooking $function)
    {
        $this->own($restaurant, $function);
        $f = $function->load('items', 'payments');
        switch ($request->input('do')) {
            case 'details':
                $d = $request->validate(['type' => 'required|in:' . implode(',', array_keys($restaurant->eventTypes() + [$f->type => 1])), 'title' => 'required|string|max:150',
                    'client_name' => 'required|string|max:120', 'company' => 'nullable|string|max:120', 'email' => 'required|email|max:190', 'phone' => 'nullable|string|max:40',
                    'date' => 'required|date', 'starts' => 'nullable|date_format:H:i', 'ends' => 'nullable|date_format:H:i', 'guests' => 'required|integer|min:1|max:5000',
                    'function_space_id' => 'nullable|integer', 'layout' => 'nullable|in:' . implode(',', array_keys(FunctionSpace::LAYOUTS)), 'hold_until' => 'nullable|date',
                    'client_notes' => 'nullable|string|max:3000', 'notes' => 'nullable|string|max:3000',
                    'min_spend' => 'nullable|numeric|min:0|max:1000000', 'min_guests' => 'nullable|integer|min:0|max:5000']);
                $d['min_spend_pence'] = isset($d['min_spend']) && $d['min_spend'] !== '' ? (int) round($d['min_spend'] * 100) : null;
                $d['min_guests'] = ! empty($d['min_guests']) ? (int) $d['min_guests'] : null;
                $d['portal_guests'] = $request->boolean('portal_guests');
                unset($d['min_spend']);
                if (! empty($d['function_space_id'])) {
                    $this->own($restaurant, FunctionSpace::find($d['function_space_id']));
                }
                $was = (int) $f->guests;
                $f->update($d + ['function_space_id' => null]);
                if ($was !== (int) $d['guests']) {
                    $this->fn->guestsChanged($f->fresh('items'), $was);
                }
                $this->fn->applyMinimums($f->fresh('items'));
                $this->fn->rebalance($f->fresh());
                return back()->with('ok', 'Saved.' . ($was !== (int) $d['guests'] ? ' Per-person items now for ' . $d['guests'] . '.' : ''));
            case 'status':
                $d = $request->validate(['status' => 'required|in:' . implode(',', array_keys(FunctionBooking::STATUSES))]);
                $f->update(['status' => $d['status']]);
                if ($f->enquiry && in_array($d['status'], ['confirmed', 'lost'], true)) {
                    $f->enquiry->update(['status' => $d['status'] === 'confirmed' ? 'booked' : 'lost']);
                }
                return back()->with('ok', 'Marked ' . strtolower($f->statusLabel()) . '.');
            case 'extra':
                $d = $request->validate(['extra_id' => 'required|integer', 'qty' => 'nullable|numeric|min:0.25|max:100000', 'time' => 'nullable|date_format:H:i']);
                $x = FunctionExtra::find($d['extra_id']);
                $this->own($restaurant, $x);
                $this->fn->addExtra($f, $x, isset($d['qty']) ? (float) $d['qty'] : null, $d['time'] ?? null);
                $this->fn->rebalance($f->fresh());
                return back()->with('ok', $x->name . ' added.')->withFragment('items');
            case 'room':
                $d = $request->validate(['space_id' => 'required|integer', 'hire' => 'required|in:day,half,evening']);
                $s = FunctionSpace::find($d['space_id']);
                $this->own($restaurant, $s);
                $this->fn->addRoom($f, $s, $d['hire']);
                if (! $f->function_space_id) {
                    $f->update(['function_space_id' => $s->id]);
                }
                $this->fn->rebalance($f->fresh());
                return back()->with('ok', 'Room hire added.')->withFragment('items');
            case 'package':
                $p = FunctionPackage::find((int) $request->input('package_id'));
                $this->own($restaurant, $p);
                $this->fn->addPackage($f, $p);
                $this->fn->rebalance($f->fresh());
                return back()->with('ok', $p->name . ' added.')->withFragment('items');
            case 'custom':
                $d = $request->validate(['kind' => 'required|in:room,meal,refreshment,drink,equipment,service', 'name' => 'required|string|max:150', 'qty' => 'required|numeric|min:0.25|max:100000',
                    'unit' => 'required|in:person,item,day,hour', 'price' => 'required|numeric|min:-100000|max:100000', 'time' => 'nullable|date_format:H:i']);
                $f->items()->create(['kind' => $d['kind'], 'name' => $d['name'], 'qty' => $d['qty'], 'unit' => $d['unit'], 'unit_pence' => (int) round($d['price'] * 100),
                    'time' => $d['time'] ?? null, 'vat_rate' => (float) max(array_map('floatval', array_keys(Region::of($restaurant)['rates']))), 'sort' => 7]);
                $this->fn->rebalance($f->fresh());
                return back()->with('ok', $d['name'] . ' added.')->withFragment('items');
            case 'items':
                $d = $request->validate(['items' => 'array', 'items.*.qty' => 'required|numeric|min:0|max:100000', 'items.*.price' => 'required|numeric|min:-100000|max:100000',
                    'items.*.time' => 'nullable|date_format:H:i', 'items.*.name' => 'required|string|max:150', 'items.*.notes' => 'nullable|string|max:300', 'items.*.internal_notes' => 'nullable|string|max:500']);
                foreach ((array) ($d['items'] ?? []) as $id => $row) {
                    $i = $f->items->firstWhere('id', (int) $id);
                    if (! $i) {
                        continue;
                    }
                    if ((float) $row['qty'] <= 0) {
                        $i->delete();
                        continue;
                    }
                    $i->update(['qty' => $row['qty'], 'unit_pence' => (int) round($row['price'] * 100), 'time' => $row['time'] ?? null, 'name' => $row['name'], 'notes' => $row['notes'] ?? null, 'internal_notes' => $row['internal_notes'] ?? null]);
                }
                $this->fn->rebalance($f->fresh());
                return back()->with('ok', 'Items saved.')->withFragment('items');
            case 'remove':
                $f->items()->whereKey((int) $request->input('item'))->delete();
                $this->fn->rebalance($f->fresh());
                return back()->with('ok', 'Removed.')->withFragment('items');
            case 'schedule':
                if ($request->input('use') === 'template') {
                    $this->fn->schedule($f);
                    return back()->with('ok', 'Payment schedule set from your ' . ($f->isWedding() ? 'wedding ' : '') . 'schedule.')->withFragment('pay');
                }
                if ($request->filled('months')) {
                    $this->fn->spread($f, (int) $request->input('months'));
                    return back()->with('ok', 'What’s left is now spread monthly.')->withFragment('pay');
                }
                $d = $request->validate(['deposit' => 'required|integer|min:0|max:100', 'balance_days' => 'required|integer|min:0|max:365']);
                $this->fn->schedule($f, (int) $d['deposit'], (int) $d['balance_days']);
                return back()->with('ok', 'Payment schedule set.')->withFragment('pay');
            case 'instalment':
                $d = $request->validate(['label' => 'required|string|max:60', 'due_on' => 'required|date', 'amount' => 'required|numeric|min:0.01|max:1000000']);
                $f->payments()->create(['label' => $d['label'], 'due_on' => $d['due_on'], 'amount_pence' => (int) round($d['amount'] * 100)]);
                return back()->with('ok', 'Instalment added.')->withFragment('pay');
            case 'paid':
                $p = $f->payments->firstWhere('id', (int) $request->input('payment'));
                abort_unless($p, 404);
                $p->update(['paid_at' => now(), 'method' => in_array($request->input('method'), ['card', 'cash', 'bank', 'other'], true) ? $request->input('method') : 'other']);
                if (in_array($f->status, ['enquiry', 'provisional'], true)) {
                    $f->update(['status' => 'confirmed']);
                }
                return back()->with('ok', $p->label . ' marked paid.')->withFragment('pay');
            case 'unpay':
                $p = $f->payments->firstWhere('id', (int) $request->input('payment'));
                abort_unless($p && $p->method !== 'stripe', 404);
                $request->boolean('delete') ? $p->delete() : $p->update(['paid_at' => null, 'method' => null]);
                return back()->with('ok', 'Done.')->withFragment('pay');
            case 'beo':
                $notes = collect((array) $request->input('beo'))->only(array_keys(FunctionBooking::TEAMS))->map(fn ($v) => trim(mb_substr((string) $v, 0, 3000)))->filter()->all();
                $f->update(['beo' => $notes]);
                return back()->with('ok', 'Notes for the teams saved.')->withFragment('beo');
            case 'timeline':
                $rows = collect((array) $request->input('timeline'))->map(fn ($x) => ['time' => substr(trim((string) ($x['time'] ?? '')), 0, 5), 'text' => trim(mb_substr((string) ($x['text'] ?? ''), 0, 300)), 'staff' => ! empty($x['staff'])])
                    ->filter(fn ($x) => $x['text'] !== '')->sortBy('time')->values()->all();
                $f->update(['timeline' => $rows]);
                return back()->with('ok', 'Run of the day saved.')->withFragment('timeline');
            case 'send':
                $this->fn->schedule($f);
                $this->fn->sendProposal($f->fresh(['items', 'payments']), trim((string) $request->input('note')) ?: null);
                return back()->with('ok', 'Proposal emailed to ' . $f->email . '.');
        }
        abort(400);
    }

    public function destroy(Restaurant $restaurant, FunctionBooking $function)
    {
        $this->own($restaurant, $function);
        abort_if($function->payments()->whereNotNull('paid_at')->exists(), 422, 'This function has payments. Mark it cancelled instead.');
        $function->delete();
        return redirect()->route('app.functions', $restaurant)->with('ok', 'Deleted.');
    }

    /** The function sheet for the kitchen, bar and set-up team. */
    public function sheet(Restaurant $restaurant, FunctionBooking $function)
    {
        $this->own($restaurant, $function);
        $team = array_key_exists((string) request('team'), FunctionBooking::TEAMS) ? request('team') : null;
        return view('app.functions.sheet', ['f' => $function->load('items', 'payments', 'space', 'guestList'), 'r' => $restaurant, 'team' => $team,
            'prices' => request()->boolean('prices') && auth()->user()->can_($restaurant, 'manager')]);
    }

    // ---- Floor plan and seating -------------------------------------------

    public function floor(Restaurant $restaurant, FunctionBooking $function)
    {
        $this->own($restaurant, $function);
        return view('app.functions.floor', ['f' => $function->load('space', 'guestList'), 'spaces' => $restaurant->functionSpaces()->get()]);
    }

    /** Saves the floor plan (JSON), or saves it to the room for next time, or loads one the room has. */
    public function saveFloor(Request $request, Restaurant $restaurant, FunctionBooking $function)
    {
        $this->own($restaurant, $function);
        if ($request->input('do') === 'load') {
            $s = $function->space;
            $saved = collect((array) $s?->floors)->firstWhere('name', (string) $request->input('name'));
            abort_unless($saved, 404);
            $function->update(['floor' => ['w' => $s->width_m ?: ($saved['w'] ?? 20), 'l' => $s->length_m ?: ($saved['l'] ?? 15), 'items' => $saved['items'] ?? []]]);
            return back()->with('ok', 'Loaded “' . $saved['name'] . '”.');
        }
        $floor = \App\Support\FloorPlan::clean((array) json_decode((string) $request->input('floor'), true));
        $function->update(['floor' => $floor]);
        // Guests on a table that's gone are unseated.
        $keys = array_column($floor['items'], 'k');
        $function->guestList()->whereNotNull('table_key')->whereNotIn('table_key', $keys ?: ['-'])->update(['table_key' => null, 'seat' => null]);
        if ($request->input('do') === 'save_room' && $function->space && ($name = trim(mb_substr((string) $request->input('name'), 0, 60)))) {
            $all = collect((array) $function->space->floors)->reject(fn ($x) => ($x['name'] ?? '') === $name)->push(['name' => $name, 'w' => $floor['w'], 'l' => $floor['l'], 'items' => $floor['items']])->values()->take(12)->all();
            $function->space->update(['floors' => $all, 'width_m' => $function->space->width_m ?: $floor['w'], 'length_m' => $function->space->length_m ?: $floor['l']]);
        }
        return $request->expectsJson() ? response()->json(['ok' => true]) : back()->with('ok', 'Floor plan saved.');
    }

    public function guests(Restaurant $restaurant, FunctionBooking $function)
    {
        $this->own($restaurant, $function);
        return view('app.functions.guests', ['f' => $function->load('guestList', 'space')]);
    }

    public function guestsCsv(Restaurant $restaurant, FunctionBooking $function)
    {
        $this->own($restaurant, $function);
        return \App\Support\GuestList::csv($function);
    }

    public function saveGuests(Request $request, Restaurant $restaurant, FunctionBooking $function)
    {
        $this->own($restaurant, $function);
        $msg = \App\Support\GuestList::apply($function, $request, true);
        return $request->expectsJson() ? response()->json(['ok' => true, 'msg' => $msg]) : back()->with('ok', $msg);
    }

    /** Every function on one day (or the week ahead), for printing. */
    /** Month calendar of conferences, weddings and functions. */
    public function calendar(Request $request, Restaurant $restaurant)
    {
        $m = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('month')) ? \Carbon\CarbonImmutable::parse($request->query('month') . '-01') : $restaurant->wallNow()->startOfMonth();
        $ws = \App\Support\Region::weekStart($restaurant);
        $start = $m->startOfMonth(); $start = $start->subDays(($start->dayOfWeekIso - $ws + 7) % 7);
        $end = $start->addDays(41);
        $wed = $request->route('scope') === 'wedding';
        $both = $restaurant->allows('weddings') && $restaurant->allows('functions');
        $list = \App\Models\FunctionBooking::where('restaurant_id', $restaurant->id)->whereNotIn('status', ['cancelled', 'lost'])
            ->when($wed || $both, fn ($q) => $wed ? $q->where('type', 'wedding') : $q->where('type', '!=', 'wedding'))
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])->with('space')->orderBy('date')->orderBy('starts')->get()
            ->groupBy(fn ($f) => $f->date->format('Y-m-d'));
        $spaces = \App\Models\FunctionSpace::where('restaurant_id', $restaurant->id)->where('active', true)->orderBy('sort')->get();
        return view('app.functions.calendar', ['scope' => $wed ? 'wedding' : 'other', 'restaurant' => $restaurant, 'month' => $m, 'start' => $start, 'byDay' => $list, 'spaces' => $spaces, 'today' => $restaurant->wallNow()->toDateString()]);
    }

    public function diary(Request $request, Restaurant $restaurant)
    {
        $from = $request->query('from') ? \Carbon\CarbonImmutable::parse($request->query('from')) : $restaurant->wallNow()->startOfDay();
        $days = max(1, min(31, (int) $request->query('days', 14)));
        $list = FunctionBooking::where('restaurant_id', $restaurant->id)->whereIn('status', FunctionBooking::LIVE)
            ->whereBetween('date', [$from->toDateString(), $from->addDays($days - 1)->toDateString()])->with('space', 'items')->orderBy('date')->orderBy('starts')->get();
        return view('app.functions.diary', ['list' => $list, 'from' => $from, 'days' => $days, 'spaces' => $restaurant->functionSpaces()->where('active', true)->get()]);
    }

    // ---- Set-up ----------------------------------------------------------

    public function setup(Restaurant $restaurant)
    {
        return view('app.functions.setup', ['spaces' => $restaurant->functionSpaces()->get(), 'extras' => $restaurant->functionExtras()->get(),
            'packages' => $restaurant->functionPackages()->get()]);
    }

    public function saveSpace(Request $request, Restaurant $restaurant, ?FunctionSpace $space = null)
    {
        $space && $this->own($restaurant, $space);
        if ($space && $request->input('do') === 'delete') {
            $space->delete();
            return back()->with('ok', 'Room removed.');
        }
        $d = $request->validate(['name' => 'required|string|max:100', 'description' => 'nullable|string|max:2000', 'layouts' => 'nullable|array', 'layouts.*' => 'nullable|integer|min:0|max:10000',
            'width_m' => 'nullable|numeric|min:2|max:200', 'length_m' => 'nullable|numeric|min:2|max:200', 'min_spend' => 'nullable|numeric|min:0|max:1000000',
            'day' => 'nullable|numeric|min:0|max:100000', 'half' => 'nullable|numeric|min:0|max:100000', 'evening' => 'nullable|numeric|min:0|max:100000', 'sort' => 'nullable|integer|min:0|max:999']);
        $fields = ['name' => $d['name'], 'description' => $d['description'] ?? null, 'sort' => (int) ($d['sort'] ?? 0), 'active' => $request->boolean('active', true),
            'layouts' => collect((array) ($d['layouts'] ?? []))->only(array_keys(FunctionSpace::LAYOUTS))->map(fn ($n) => (int) $n)->filter()->all(),
            'width_m' => $d['width_m'] ?? null, 'length_m' => $d['length_m'] ?? null, 'min_spend_pence' => (int) round(((float) ($d['min_spend'] ?? 0)) * 100),
            'day_pence' => (int) round(((float) ($d['day'] ?? 0)) * 100), 'half_day_pence' => (int) round(((float) ($d['half'] ?? 0)) * 100), 'evening_pence' => (int) round(((float) ($d['evening'] ?? 0)) * 100)];
        $space ? $space->update($fields) : $restaurant->functionSpaces()->create($fields);
        return back()->with('ok', $d['name'] . ' saved.')->withFragment('rooms');
    }

    public function saveExtra(Request $request, Restaurant $restaurant, ?FunctionExtra $extra = null)
    {
        $extra && $this->own($restaurant, $extra);
        if ($extra && $request->input('do') === 'delete') {
            $extra->delete();
            return back()->with('ok', 'Removed.')->withFragment('extras');
        }
        $d = $request->validate(['kind' => 'required|in:' . implode(',', array_keys(FunctionExtra::KINDS)), 'name' => 'required|string|max:120', 'description' => 'nullable|string|max:500',
            'unit' => 'required|in:' . implode(',', array_keys(FunctionExtra::UNITS)), 'price' => 'required|numeric|min:0|max:100000', 'vat_rate' => 'nullable|numeric|min:0|max:50',
            'time' => 'nullable|date_format:H:i', 'for' => 'nullable|in:all,wedding,other']);
        $fields = ['addon' => $request->boolean('addon'), 'for_types' => match ($d['for'] ?? 'all') { 'wedding' => 'wedding', 'other' => 'conference,party,dining,other', default => null },
            'kind' => $d['kind'], 'name' => $d['name'], 'description' => $d['description'] ?? null, 'unit' => $d['unit'], 'price_pence' => (int) round($d['price'] * 100),
            'vat_rate' => $d['vat_rate'] ?? 20, 'time' => $d['time'] ?? null, 'active' => $request->boolean('active', true)];
        $extra ? $extra->update($fields) : $restaurant->functionExtras()->create($fields);
        return back()->with('ok', $d['name'] . ' saved.')->withFragment('extras');
    }

    public function savePackage(Request $request, Restaurant $restaurant, ?FunctionPackage $package = null)
    {
        $package && $this->own($restaurant, $package);
        if ($package && $request->input('do') === 'delete') {
            $package->delete();
            return back()->with('ok', 'Package removed.')->withFragment('packages');
        }
        $d = $request->validate(['name' => 'required|string|max:120', 'type' => 'required|in:' . implode(',', array_keys(FunctionBooking::TYPES)), 'description' => 'nullable|string|max:2000',
            'extras' => 'nullable|array', 'extras.*' => 'integer', 'per_person' => 'nullable|numeric|min:0|max:100000']);
        $ids = $restaurant->functionExtras()->whereIn('id', (array) ($d['extras'] ?? []))->pluck('id');
        $fields = ['name' => $d['name'], 'type' => $d['type'], 'description' => $d['description'] ?? null, 'active' => $request->boolean('active', true),
            'items' => $ids->map(fn ($id) => ['extra_id' => (int) $id, 'qty_per' => 'person'])->values()->all(),
            'per_person_pence' => isset($d['per_person']) && $d['per_person'] !== '' && $d['per_person'] !== null ? (int) round($d['per_person'] * 100) : null];
        $package ? $package->update($fields) : $restaurant->functionPackages()->create($fields);
        return back()->with('ok', $d['name'] . ' saved.')->withFragment('packages');
    }

    public function settings(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate(['terms' => 'nullable|string|max:5000', 'lock_days' => 'nullable|integer|min:0|max:120', 'wedding_terms' => 'nullable|string|max:5000',
            'wedding_bg' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'], 'wedding_accent' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'], 'wedding_menu_id' => 'nullable|integer']);
        $menuId = ! empty($d['wedding_menu_id']) ? $restaurant->menus()->whereKey((int) $d['wedding_menu_id'])->value('id') : null;
        $restaurant->settings = array_merge($restaurant->settings ?? [], ['functions_terms' => $d['terms'] ?? null, 'wedding_terms' => $d['wedding_terms'] ?? null,
            'functions_lock_days' => (int) ($d['lock_days'] ?? 7), 'functions_reminders' => $request->boolean('reminders'), 'functions_spread' => $request->boolean('spread'),
            'wedding_bg' => $d['wedding_bg'] ?? null, 'wedding_accent' => $d['wedding_accent'] ?? null, 'wedding_menu_id' => $menuId]);
        $restaurant->save();
        return back()->with('ok', 'Saved.')->withFragment('terms');
    }

    /** Payment schedules: one for weddings, one for everything else. Rows of label, % or fixed amount, and when. */
    public function saveSchedule(Request $request, Restaurant $restaurant)
    {
        $all = (array) ($restaurant->setting('functions_schedules') ?: []);
        foreach (['default', 'wedding'] as $k) {
            if (! $request->has('rows_' . $k)) { continue; }
            $rows = collect((array) $request->input('rows_' . $k))->map(fn ($x) => [
                'label' => trim(mb_substr((string) ($x['label'] ?? ''), 0, 60)), 'type' => in_array($x['type'] ?? '', ['percent', 'fixed', 'rest'], true) ? $x['type'] : 'percent',
                'value' => max(0, min(1000000, (float) ($x['value'] ?? 0))), 'when' => in_array($x['when'] ?? '', ['booking', 'before', 'after'], true) ? $x['when'] : 'booking',
                'days' => max(0, min(1100, (int) ($x['days'] ?? 0)))])->filter(fn ($x) => $x['label'] !== '')->values();
            if ($rows->isEmpty()) { unset($all[$k]); continue; }
            // The last row always takes whatever's left.
            $rows = $rows->map(fn ($x, $i) => $i === $rows->count() - 1 ? ['type' => 'rest', 'value' => 0] + $x : $x)->all();
            $all[$k] = $rows;
        }
        // Recommended suppliers, shown to couples in their portal.
        if ($request->has('suppliers')) {
            $restaurant->settings = array_merge($restaurant->settings ?? [], ['wedding_suppliers' => collect((array) $request->input('suppliers'))->map(fn ($s) => [
                'cat' => array_key_exists($s['cat'] ?? '', \App\Support\WeddingPlan::CATEGORIES) ? $s['cat'] : 'other', 'name' => trim(mb_substr((string) ($s['name'] ?? ''), 0, 100)),
                'phone' => trim(mb_substr((string) ($s['phone'] ?? ''), 0, 40)), 'email' => trim(mb_substr((string) ($s['email'] ?? ''), 0, 190)),
                'url' => preg_match('#^https?://#', (string) ($s['url'] ?? '')) ? mb_substr($s['url'], 0, 300) : '', 'note' => trim(mb_substr((string) ($s['note'] ?? ''), 0, 300))])
                ->filter(fn ($s) => $s['name'] !== '')->values()->take(60)->all()]);
        }
        $restaurant->settings = array_merge($restaurant->settings ?? [], ['functions_schedules' => $all]);
        $restaurant->save();
        return back()->with('ok', 'Saved.')->withFragment($request->has('suppliers') ? 'suppliers' : 'schedule');
    }

    /** The photos the public enquiry form shows for a conference or a wedding. */
    public function photos(Request $request, Restaurant $restaurant)
    {
        $vid = 'nullable|file|mimetypes:video/mp4,video/webm,video/quicktime|max:40960';
        $request->validate(['dining' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:8192', 'conference' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:8192', 'wedding' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:8192',
            'video_dining' => $vid, 'video_conference' => $vid, 'video_wedding' => $vid],
            ['*.mimes' => 'Photos must be JPG, PNG or WebP images.', '*.mimetypes' => 'Videos must be MP4, WebM or MOV files.', 'video_*.max' => 'Each video must be under 40MB.']);
        // A video for each kind too: it plays silently on a loop in place of the photo.
        $v = (array) ($restaurant->setting('groups_videos') ?: []);
        foreach (['dining', 'conference', 'wedding'] as $k) {
            if (($request->boolean('remove_video_' . $k) || $request->hasFile('video_' . $k)) && ! empty($v[$k])) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($v[$k]);
                unset($v[$k]);
            }
            if ($request->hasFile('video_' . $k)) {
                $v[$k] = $request->file('video_' . $k)->store('functions/' . $restaurant->id, 'public');
            }
        }
        $restaurant->settings = array_merge($restaurant->settings ?? [], ['groups_videos' => $v]);
        $p = (array) ($restaurant->setting('groups_photos') ?: []);
        foreach (['dining', 'conference', 'wedding'] as $k) {
            if (($request->boolean('remove_' . $k) || $request->hasFile($k)) && ! empty($p[$k])) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($p[$k]);
                unset($p[$k]);
            }
            if ($request->hasFile($k)) {
                $p[$k] = $request->file($k)->store('functions/' . $restaurant->id, 'public');
            }
        }
        $restaurant->settings = array_merge($restaurant->settings ?? [], ['groups_photos' => $p]);
        $restaurant->save();
        return back()->with('ok', 'Photos saved.')->withFragment('photos');
    }
}
