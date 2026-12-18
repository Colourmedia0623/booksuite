<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\Stay;
use App\Models\StayBlock;
use App\Models\StayType;
use App\Models\StayUnit;
use App\Services\Payments;
use App\Services\StayEngine;
use App\Services\StayMail;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Rooms & stays for staff: the calendar, each stay, arrivals and departures, housekeeping and reports. */
class StaysController extends Controller
{
    public function __construct(private StayEngine $engine) {}

    /** The calendar: units down the side, days across, stays as bars. */
    public function index(Request $request, Restaurant $restaurant)
    {
        $today = $restaurant->wallNow()->startOfDay();
        $from = $this->date($request->query('from')) ?? $today->subDay();
        $days = in_array((int) $request->query('days'), [7, 14, 21, 30], true) ? (int) $request->query('days') : 14;
        $to = $from->addDays($days);
        $types = $restaurant->stayTypes()->with(['units' => fn ($q) => $q->where('active', true)])->get();
        $unitIds = $types->flatMap->units->pluck('id');
        $stays = Stay::whereIn('stay_unit_id', $unitIds)->whereNotIn('status', ['cancelled', 'expired'])
            ->where('arrival', '<', $to->format('Y-m-d'))->where('departure', '>', $from->format('Y-m-d'))->get()->groupBy('stay_unit_id');
        $blocks = StayBlock::whereIn('stay_unit_id', $unitIds)->where('date_from', '<', $to->format('Y-m-d'))->where('date_to', '>', $from->format('Y-m-d'))->get()->groupBy('stay_unit_id');
        // Each room type, each night: rooms free and the price for one night.
        $summary = [];
        foreach ($types as $t) {
            for ($i = 0; $i < $days; $i++) {
                $d = $from->addDays($i);
                $ds = $d->format('Y-m-d');
                $taken = $t->units->filter(fn ($u) => $stays->get($u->id, collect())->contains(fn ($s) => $s->arrival->format('Y-m-d') <= $ds && $s->departure->format('Y-m-d') > $ds)
                    || $blocks->get($u->id, collect())->contains(fn ($b) => \Carbon\CarbonImmutable::parse($b->date_from)->format('Y-m-d') <= $ds && \Carbon\CarbonImmutable::parse($b->date_to)->format('Y-m-d') > $ds))->count();
                $q = $this->engine->quote($t, $d, $d->addDay(), $t->included, 0, [], false, 0, ['auto' => false]);
                $summary[$t->id][$i] = ['free' => max(0, $t->units->count() - $taken), 'price' => $q['room']];
            }
        }
        $unplaced = Stay::where('restaurant_id', $restaurant->id)->whereNull('stay_unit_id')->whereIn('status', Stay::HOLDING)->where('departure', '>', $today->format('Y-m-d'))->get();
        return view('app.stays.index', ['types' => $types, 'stays' => $stays, 'blocks' => $blocks, 'from' => $from, 'days' => $days, 'today' => $today,
            'day' => $this->engine->day($restaurant, $today), 'unplaced' => $unplaced, 'summary' => $summary]);
    }

    /** Dragged on the calendar: to another room, or other dates (same number of nights, same price). */
    public function move(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate(['stay' => 'required|integer', 'unit' => 'required|integer', 'arrival' => 'required|date_format:Y-m-d']);
        $s = Stay::where('restaurant_id', $restaurant->id)->whereIn('status', ['confirmed', 'awaiting_payment', 'checked_in'])->findOrFail($d['stay']);
        $unit = $restaurant->stayUnits()->where('active', true)->findOrFail($d['unit']);
        $arrival = CarbonImmutable::createFromFormat('!Y-m-d', $d['arrival'], 'UTC');
        if ($s->status === 'checked_in') {
            $arrival = $s->arrival; // Someone already here can change room, not dates.
        }
        $departure = $arrival->addDays($s->nightCount());
        if (! $this->engine->unitFree($unit, $arrival, $departure, $s->id)) {
            return response()->json(['message' => $unit->name . ' isn’t free for ' . $arrival->format(\App\Support\Region::fmt('D j M')) . ' to ' . $departure->format(\App\Support\Region::fmt('D j M')) . '.'], 422);
        }
        if ($unit->stay_type_id !== $s->stay_type_id && $unit->type->sleeps < $s->guests()) {
            return response()->json(['message' => $unit->name . ' only sleeps ' . $unit->type->sleeps . '.'], 422);
        }
        // Same price; the nights move with the stay so reports count the right dates.
        $nights = array_values(array_map(fn ($n, $i) => ['date' => $arrival->addDays($i)->format('Y-m-d')] + $n, (array) $s->nights, array_keys((array) $s->nights)));
        $s->update(['stay_unit_id' => $unit->id, 'stay_type_id' => $unit->stay_type_id, 'arrival' => $arrival->format('Y-m-d'), 'departure' => $departure->format('Y-m-d'), 'nights' => $nights]);
        return response()->json(['ok' => true]);
    }

    public function create(Request $request, Restaurant $restaurant)
    {
        $today = $restaurant->wallNow()->startOfDay();
        $unit = $request->query('unit') ? $restaurant->stayUnits()->find($request->query('unit')) : null;
        return view('app.stays.new', ['types' => $restaurant->stayTypes()->where('active', true)->with('units')->get(), 'unit' => $unit,
            'arrival' => $this->date($request->query('date')) ?? $today, 'extras' => $restaurant->stayExtras()->where('active', true)->get(),
            'petFee' => (int) $restaurant->setting('stays_pet_fee'), 'opts' => $restaurant->stayRequestOptions(), 'dining' => (bool) $restaurant->setting('stays_dining')]);
    }

    public function store(Request $request, Restaurant $restaurant, StayMail $mail)
    {
        $d = $request->validate([
            'stay_type_id' => 'required|integer', 'stay_unit_id' => 'nullable|integer',
            'arrival' => 'required|date_format:Y-m-d', 'nights' => 'required|integer|min:1|max:120',
            'adults' => 'required|integer|min:1|max:40', 'children' => 'nullable|integer|min:0|max:40',
            'name' => 'required|string|max:120', 'email' => 'nullable|email|max:190', 'phone' => 'nullable|string|max:40',
            'source' => 'required|in:phone,walkin,email,other', 'price' => 'nullable|numeric|min:0|max:100000',
            'requests' => 'nullable|string|max:1000', 'notes' => 'nullable|string|max:2000', 'eta' => 'nullable|string|max:20',
            'extras' => 'nullable|array', 'extras.*' => 'integer|min:0|max:20', 'breakfast' => 'nullable|boolean', 'confirm_email' => 'nullable|boolean',
            'extra_notes' => 'nullable|array', 'extra_notes.*' => 'nullable|string|max:300',
            'pets' => 'nullable|integer|min:0|max:3', 'pet_names' => 'nullable|string|max:120', 'dietary' => 'nullable|string|max:300',
            'special' => 'nullable|array|max:20', 'special.*' => 'string|max:60',
            'code' => 'nullable|string|max:30',
            'dine' => 'nullable|boolean', 'dine_day' => 'nullable|integer|min:0|max:13', 'dine_time' => 'nullable|required_if:dine,1|date_format:H:i', 'dine_party' => 'nullable|integer|min:1|max:40',
        ]);
        $type = $restaurant->stayTypes()->findOrFail($d['stay_type_id']);
        $unit = ! empty($d['stay_unit_id']) ? $type->units()->find($d['stay_unit_id']) : null;
        $arrival = CarbonImmutable::createFromFormat('!Y-m-d', $d['arrival'], 'UTC');
        $departure = $arrival->addDays((int) $d['nights']);
        $quote = $this->engine->quote($type, $arrival, $departure, (int) $d['adults'], (int) ($d['children'] ?? 0), (array) ($d['extras'] ?? []), $request->boolean('breakfast'), (int) ($d['pets'] ?? 0), ['code' => $d['code'] ?? null]);
        if ($quote['offer']['error']) {
            return back()->withErrors(['code' => $quote['offer']['error']])->withInput();
        }
        foreach ($quote['extras'] as $k => $l) {
            $note = trim(strip_tags((string) ($d['extra_notes'][$l['id']] ?? '')));
            if ($note !== '' && is_int($l['id'])) {
                $quote['extras'][$k]['note'] = mb_substr($note, 0, 300);
            }
        }
        // Staff can book outside the rules (a one-night stay in a two-night week), and set their own price.
        if (isset($d['price']) && $d['price'] !== null && $d['price'] !== '') {
            $quote['room'] = (int) round($d['price'] * 100);
            $quote['total'] = $quote['room'] + $quote['extras_total'];
        }
        try {
            $s = $this->engine->book($type, $arrival, $departure, $d + ['children' => (int) ($d['children'] ?? 0)], $quote, $d['source'], $unit, 'arrival');
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }
        $tableNote = '';
        if ($request->boolean('dine')) {
            $day = $arrival->addDays(min((int) ($d['dine_day'] ?? 0), (int) $d['nights']));
            try {
                $b = app(\App\Services\StayDining::class)->bookTable($s->load('restaurant', 'unit', 'type'), $day->format('Y-m-d'), $d['dine_time'], (int) ($d['dine_party'] ?? $s->guests()), true, $request->user()->id);
                $tableNote = ' Table booked for ' . $b->party . ' on ' . $b->starts_at->format(\App\Support\Region::fmt('D j M')) . ' at ' . \App\Support\Region::time($b->starts_at) . '.';
            } catch (\App\Services\BookingException $e) {
                $tableNote = ' The table couldn’t be booked: ' . $e->getMessage();
            }
        }
        if ($request->boolean('confirm_email') && $s->email) {
            $mail->confirmed($s);
        }
        return redirect()->route('app.stays.show', [$restaurant, $s])->with('ok', 'Stay booked for ' . $s->name . '.' . $tableNote);
    }

    public function show(Restaurant $restaurant, Stay $stay)
    {
        $this->mine($restaurant, $stay);
        $stay->load('type', 'unit', 'charges', 'guest', 'tableBookings', 'orders');
        $free = $restaurant->stayUnits()->where('active', true)->get()->filter(fn ($u) => $u->id === $stay->stay_unit_id || $this->engine->unitFree($u, $stay->arrival, $stay->departure, $stay->id));
        return view('app.stays.show', ['s' => $stay, 'free' => $free, 'days' => app(\App\Services\StayDining::class)->days($stay), 'stripeReady' => $restaurant->connect_ready && app(Payments::class)->enabled($stay->restaurant),
            'clash' => $stay->unit ? StayBlock::where('stay_unit_id', $stay->unit->id)->where('source', 'like', 'ical:%')->where('date_from', '<', $stay->departure->format('Y-m-d'))->where('date_to', '>', $stay->arrival->format('Y-m-d'))->first() : null]);
    }

    /** Change who, when and where. A change of dates is priced again unless staff keep the price. */
    public function update(Request $request, Restaurant $restaurant, Stay $stay)
    {
        $this->mine($restaurant, $stay);
        $d = $request->validate([
            'name' => 'required|string|max:120', 'email' => 'nullable|email|max:190', 'phone' => 'nullable|string|max:40',
            'adults' => 'required|integer|min:1|max:40', 'children' => 'nullable|integer|min:0|max:40', 'eta' => 'nullable|string|max:20',
            'arrival' => 'required|date_format:Y-m-d', 'nights' => 'required|integer|min:1|max:120', 'stay_unit_id' => 'nullable|integer',
            'requests' => 'nullable|string|max:1000', 'notes' => 'nullable|string|max:2000', 'keep_price' => 'nullable|boolean',
            'pets' => 'nullable|integer|min:0|max:3', 'pet_names' => 'nullable|string|max:120', 'dietary' => 'nullable|string|max:300',
            'special' => 'nullable|array|max:20', 'special.*' => 'string|max:60',
        ]);
        $arrival = CarbonImmutable::createFromFormat('!Y-m-d', $d['arrival'], 'UTC');
        $departure = $arrival->addDays((int) $d['nights']);
        $unit = ! empty($d['stay_unit_id']) ? $restaurant->stayUnits()->find($d['stay_unit_id']) : $stay->unit;
        $moved = ! $stay->arrival->equalTo($arrival) || ! $stay->departure->equalTo($departure) || $unit?->id !== $stay->stay_unit_id;
        if ($moved && $unit && $stay->holds() && ! $this->engine->unitFree($unit, $arrival, $departure, $stay->id)) {
            return back()->withErrors(['stay_unit_id' => $unit->name . ' isn’t free for those dates.'])->withInput();
        }
        $data = collect($d)->only(['name', 'email', 'phone', 'adults', 'eta', 'requests', 'notes', 'pet_names', 'dietary'])->all() + ['children' => (int) ($d['children'] ?? 0),
            'pets' => (int) ($d['pets'] ?? 0), 'special' => array_values((array) ($d['special'] ?? [])) ?: null];
        $data['arrival'] = $arrival->format('Y-m-d');
        $data['departure'] = $departure->format('Y-m-d');
        if ($unit) {
            $data['stay_unit_id'] = $unit->id;
            $data['stay_type_id'] = $unit->stay_type_id;
        }
        $datesChanged = ! $stay->arrival->equalTo($arrival) || ! $stay->departure->equalTo($departure) || ($unit && $unit->stay_type_id !== $stay->stay_type_id);
        if ($datesChanged && ! $request->boolean('keep_price')) {
            $type = $unit ? $unit->type : $stay->type;
            $q = $this->engine->quote($type, $arrival, $departure, (int) $d['adults'], (int) ($d['children'] ?? 0));
            $data['room_pence'] = $q['room'];
            $data['nights'] = $q['nights'];
            $data['total_pence'] = $q['room'] + $stay->extras_pence;
        }
        $stay->update($data);
        return back()->with('ok', 'Saved.');
    }

    public function status(Request $request, Restaurant $restaurant, Stay $stay, Payments $payments, StayMail $mail)
    {
        $this->mine($restaurant, $stay);
        $do = $request->validate(['do' => 'required|in:check_in,check_out,undo_check_in,cancel,no_show,reinstate'])['do'];
        $stay->load('charges');
        switch ($do) {
            case 'check_in':
                $stay->update(['status' => 'checked_in', 'checked_in_at' => now()]);
                app(\App\Services\StayStock::class)->take($stay, $request->user()->name);
                return back()->with('ok', $stay->name . ' is checked in.');
            case 'undo_check_in':
                $stay->update(['status' => 'confirmed', 'checked_in_at' => null]);
                app(\App\Services\StayStock::class)->giveBack($stay, $request->user()->name);
                return back()->with('ok', 'Check-in undone.');
            case 'check_out':
                if ($stay->balance() > 0 && ! $request->boolean('anyway')) {
                    return back()->withErrors(['stay' => 'There’s ' . \App\Models\Booking::money($stay->balance()) . ' still to pay. Take payment first, or check out anyway.'])->with('checkout_anyway', true);
                }
                $stay->update(['status' => 'checked_out', 'checked_out_at' => now()]);
                $stay->unit?->update(['housekeeping' => 'dirty']);
                try {
                    app(\App\Services\Loyalty::class)->stayOut($stay);
                } catch (\Throwable $e) {
                    report($e);
                }
                return back()->with('ok', $stay->name . ' is checked out. ' . ($stay->unit ? $stay->unit->name . ' is marked to clean.' : ''));
            case 'cancel':
            case 'no_show':
                $refund = $request->boolean('refund');
                if ($refund) {
                    $done = $stay->charges->where('kind', 'refund')->pluck('stripe_pi')->filter()->all();
                    foreach ($stay->charges->where('kind', 'payment')->where('method', 'stripe')->whereNotIn('stripe_pi', $done) as $c) {
                        if ($payments->refundStay($c, $c->amount_pence)) {
                            $stay->charges()->create(['kind' => 'refund', 'description' => 'Refunded', 'amount_pence' => $c->amount_pence, 'method' => 'stripe', 'stripe_pi' => $c->stripe_pi, 'user_id' => $request->user()->id]);
                        }
                    }
                }
                $stay->update(['status' => $do === 'cancel' ? 'cancelled' : 'no_show', 'cancelled_at' => now(), 'cancel_reason' => $request->input('reason') ?: ($do === 'cancel' ? 'Cancelled by the venue' : 'Didn’t arrive')]);
                if ($do === 'cancel' && $request->boolean('tell_guest')) {
                    $mail->cancelled($stay->fresh(), false);
                }
                return back()->with('ok', $do === 'cancel' ? 'Stay cancelled.' : 'Marked as a no-show.');
            case 'reinstate':
                if ($stay->unit && ! $this->engine->unitFree($stay->unit, $stay->arrival, $stay->departure, $stay->id)) {
                    return back()->withErrors(['stay' => $stay->unit->name . ' has been booked since. Move the stay to another room first.']);
                }
                $stay->update(['status' => 'confirmed', 'cancelled_at' => null, 'cancel_reason' => null]);
                return back()->with('ok', 'Stay reinstated.');
        }
        return back();
    }

    /** The bill: add a charge, record a payment taken here, or charge the guest's saved card. */
    public function charge(Request $request, Restaurant $restaurant, Stay $stay, Payments $payments)
    {
        $this->mine($restaurant, $stay);
        $d = $request->validate(['kind' => 'required|in:charge,payment,card_on_file,refund_line', 'description' => 'nullable|string|max:160',
            'amount' => 'required|numeric|min:0.01|max:100000', 'method' => 'nullable|in:card,cash,bank']);
        $pence = (int) round($d['amount'] * 100);
        if ($d['kind'] === 'charge') {
            $stay->charges()->create(['kind' => 'charge', 'description' => ($d['description'] ?? null) ?: 'Charge', 'amount_pence' => $pence, 'user_id' => $request->user()->id]);
            return back()->with('ok', 'Added to the bill.');
        }
        if ($d['kind'] === 'card_on_file') {
            try {
                $payments->chargeSavedCard($stay, $pence, ($d['description'] ?? null) ?: 'Payment');
            } catch (\RuntimeException $e) {
                return back()->withErrors(['amount' => $e->getMessage()]);
            }
            return back()->with('ok', 'Charged ' . \App\Models\Booking::money($pence) . ' to the saved card.');
        }
        if ($d['kind'] === 'refund_line') {
            $stay->charges()->create(['kind' => 'refund', 'description' => ($d['description'] ?? null) ?: 'Refund', 'amount_pence' => $pence, 'method' => $d['method'] ?? 'cash', 'user_id' => $request->user()->id]);
            return back()->with('ok', 'Refund recorded.');
        }
        $label = ['card' => 'Card', 'cash' => 'Cash', 'bank' => 'Bank transfer'][$d['method'] ?? 'card'];
        $stay->charges()->create(['kind' => 'payment', 'description' => ($d['description'] ?? null) ?: $label, 'amount_pence' => $pence, 'method' => $d['method'] ?? 'card', 'user_id' => $request->user()->id]);
        $stay->update(['paid_pence' => $stay->fresh()->load('charges')->paid()]);
        return back()->with('ok', 'Payment recorded.');
    }

    /** Books a table in the restaurant for someone staying (staff can choose any time). */
    public function table(Request $request, Restaurant $restaurant, Stay $stay, \App\Services\StayDining $dining)
    {
        $this->mine($restaurant, $stay);
        $d = $request->validate(['date' => 'required|date_format:Y-m-d', 'time' => 'required|date_format:H:i', 'party' => 'required|integer|min:1|max:40']);
        try {
            $b = $dining->bookTable($stay->load('restaurant', 'unit', 'type'), $d['date'], $d['time'], (int) $d['party'], true, $request->user()->id);
        } catch (\App\Services\BookingException $e) {
            return back()->withErrors(['time' => $e->getMessage()]);
        }
        return back()->with('ok', 'Table booked for ' . $b->party . ' on ' . $b->starts_at->format(\App\Support\Region::fmt('D j M')) . ' at ' . $b->starts_at->format('H:i') . ($b->table_id ? ' (' . $b->table?->name . ')' : ', no table chosen yet: set one in the calendar') . '.');
    }

    public function removeCharge(Restaurant $restaurant, Stay $stay, \App\Models\StayCharge $charge)
    {
        $this->mine($restaurant, $stay);
        abort_unless($charge->stay_id === $stay->id && ! $charge->stripe_pi && ! $charge->check_id, 403, 'Online payments and till bills can’t be removed here.');
        $charge->delete();
        $stay->update(['paid_pence' => $stay->fresh()->load('charges')->paid()]);
        return back()->with('ok', 'Removed.');
    }

    /** Emails the guest their booking with a link to pay what's left. */
    public function sendLink(Restaurant $restaurant, Stay $stay, StayMail $mail)
    {
        $this->mine($restaurant, $stay);
        abort_unless($stay->email, 422, 'Add the guest’s email address first.');
        $mail->confirmed($stay);
        return back()->with('ok', 'Booking details and a link to pay sent to ' . $stay->email . '.');
    }

    /** What the guest's email looks like (nothing is sent). */
    public function emailPreview(Request $request, Restaurant $restaurant, Stay $stay)
    {
        abort_unless($stay->restaurant_id === $restaurant->id, 404);
        $kind = in_array($request->query('kind'), ['confirmed', 'reminder', 'cancelled', 'cancelled_by_you'], true) ? $request->query('kind') : 'confirmed';
        return response()->view('mail.stay-guest', ['s' => $stay, 'r' => $restaurant, 'kind' => $kind]);
    }

    public function folio(Restaurant $restaurant, Stay $stay)
    {
        $this->mine($restaurant, $stay);
        $stay->load('type', 'unit', 'charges');
        return view('app.stays.folio', ['s' => $stay]);
    }

    /** Close a unit for some dates (repairs, owners' use), or reopen it. */
    public function block(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate(['unit' => 'required|integer', 'from' => 'required|date_format:Y-m-d', 'nights' => 'required|integer|min:1|max:365', 'note' => 'nullable|string|max:120']);
        $u = $restaurant->stayUnits()->findOrFail($d['unit']);
        $from = CarbonImmutable::createFromFormat('!Y-m-d', $d['from'], 'UTC');
        StayBlock::create(['stay_unit_id' => $u->id, 'date_from' => $from->format('Y-m-d'), 'date_to' => $from->addDays((int) $d['nights'])->format('Y-m-d'), 'source' => 'manual', 'summary' => $d['note'] ?: 'Closed']);
        return back()->with('ok', $u->name . ' closed for ' . $d['nights'] . ' night' . ($d['nights'] == 1 ? '' : 's') . '.');
    }

    public function unblock(Restaurant $restaurant, StayBlock $block)
    {
        abort_unless($block->source === 'manual' && $block->unit && $block->unit->restaurant_id === $restaurant->id, 404);
        $block->delete();
        return back()->with('ok', 'Reopened.');
    }

    public function housekeeping(Restaurant $restaurant)
    {
        $today = $restaurant->wallNow()->startOfDay();
        $day = $this->engine->day($restaurant, $today);
        $units = $restaurant->stayUnits()->where('active', true)->with('type')->get()->sortBy(fn ($u) => [$u->type?->sort, $u->sort, $u->name])->values();
        return view('app.stays.housekeeping', ['units' => $units, 'day' => $day, 'today' => $today]);
    }

    public function setHousekeeping(Request $request, Restaurant $restaurant, StayUnit $unit)
    {
        abort_unless($unit->restaurant_id === $restaurant->id, 404);
        $unit->update(['housekeeping' => $request->validate(['housekeeping' => 'required|in:' . implode(',', array_keys(StayUnit::HOUSEKEEPING))])['housekeeping']]);
        return $request->wantsJson() ? response()->json(['ok' => true]) : back();
    }

    public function reports(Request $request, Restaurant $restaurant)
    {
        $today = $restaurant->wallNow()->startOfDay();
        $from = $this->date($request->query('from')) ?? $today->startOfMonth();
        $to = $this->date($request->query('to')) ?? $today->endOfMonth()->startOfDay();
        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }
        return view('app.stays.reports', ['from' => $from, 'to' => $to, 'st' => $this->engine->stats($restaurant, $from, $to),
            'sources' => Stay::where('restaurant_id', $restaurant->id)->whereIn('status', ['confirmed', 'checked_in', 'checked_out'])
                ->whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()])->selectRaw('source, count(*) as n, sum(total_pence) as total')->groupBy('source')->get()]);
    }

    // ------------------------------------------------------------------

    private function mine(Restaurant $r, Stay $s): void
    {
        abort_unless($s->restaurant_id === $r->id, 404);
    }

    private function date(?string $d): ?CarbonImmutable
    {
        try {
            return $d ? CarbonImmutable::createFromFormat('!Y-m-d', $d, 'UTC') : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
