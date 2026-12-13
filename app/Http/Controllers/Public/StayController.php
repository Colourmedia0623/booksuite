<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\Stay;
use App\Models\StayType;
use App\Models\StayUnit;
use App\Services\Payments;
use App\Services\StayCalendar;
use App\Services\StayDining;
use App\Services\StayEngine;
use App\Services\StayMail;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Guests booking rooms, cottages, pods and pitches, and managing their stay. */
class StayController extends Controller
{
    public function __construct(private StayEngine $engine, private StayDining $dining) {}

    public function search(Request $request, Restaurant $restaurant)
    {
        $open = $this->open($restaurant);
        [$arrival, $departure, $adults, $children] = $this->criteria($request, $restaurant);
        $code = $this->code($request);
        $searched = $open && $request->has('arrival') && $arrival && $departure;
        $found = $searched ? $this->engine->search($restaurant, $arrival, $departure, $adults, $children, $code)->keyBy(fn ($x) => $x['type']->id) : collect();
        $types = $open ? $restaurant->stayTypes()->where('active', true)->with(['units' => fn ($q) => $q->where('active', true)])->get() : collect();
        $only = $types->firstWhere('id', (int) $request->query('type'));
        // Every room type as a card: bookable ones with their price, the rest marked unavailable for these dates.
        $cards = $types->filter(fn ($t) => ! $only || $t->id === $only->id)->map(fn ($t) => [
            'type' => $t, 'hit' => $found->get($t->id), 'units' => $t->units->each(fn ($u) => $u->setRelation('type', $t)),
            'from' => min($t->price_pence, $t->weekend_pence ?: $t->price_pence),
        ])->sortBy(fn ($c) => $searched && ! $c['hit'] ? 1 : 0)->values();
        $embed = $this->embed($request);
        return $this->framed(response()->view('public.stay.search', ['r' => $restaurant, 'open' => $open, 'arrival' => $arrival, 'departure' => $departure, 'adults' => $adults, 'children' => $children,
            'searched' => $searched, 'cards' => $cards, 'only' => $only, 'types' => $types, 'ahead' => (int) $restaurant->setting('stays_ahead_days'),
            // The start page ("What are you looking for?") when nothing's been chosen yet.
            'landing' => $open && ! $searched && ! $request->hasAny(['browse', 'type', 'arrival']),
            'browse' => (string) $request->query('browse'),
            'packages' => $open ? $restaurant->stayPackages()->where('active', true)->get()->filter(fn ($p) => ! $p->stay_to || $p->stay_to->gte($restaurant->wallNow()->startOfDay()))->values() : collect(), 'today' => $restaurant->wallNow()->startOfDay(), 'embed' => $embed, 'code' => $code,
            'offers' => $open ? $restaurant->stayPromos()->where('active', true)->whereNull('code')->get()->filter(fn ($p) => ! $p->book_until || $p->book_until->gte($restaurant->wallNow()->startOfDay())) : collect()]), $embed);
    }

    /** Nightly prices and sold-out nights for the date picker: a month (or two) at a time. */
    public function calendar(Request $request, Restaurant $restaurant)
    {
        abort_unless($this->open($restaurant), 404);
        $today = $restaurant->wallNow()->startOfDay();
        try {
            $from = CarbonImmutable::createFromFormat('!Y-m-d', (string) $request->query('month', $today->format('Y-m')) . '-01', 'UTC');
        } catch (\Throwable) {
            $from = CarbonImmutable::createFromFormat('!Y-m-d', $today->format('Y-m') . '-01', 'UTC');
        }
        $months = max(1, min(2, (int) $request->query('months', 2)));
        $to = $from->addMonths($months);
        $last = CarbonImmutable::createFromFormat('!Y-m-d', $today->addDays((int) $restaurant->setting('stays_ahead_days') + 1)->format('Y-m-d'), 'UTC');
        $start = max($from, CarbonImmutable::createFromFormat('!Y-m-d', $today->format('Y-m-d'), 'UTC'));
        $end = min($to, $last);
        $type = $request->query('type') ? $restaurant->stayTypes()->where('active', true)->find((int) $request->query('type')) : null;
        $days = $start->lt($end) ? $this->engine->calendar($restaurant, $start, $end, max(1, min(30, (int) $request->query('adults', 2))), max(0, min(30, (int) $request->query('children', 0))), $type) : [];
        $out = [];
        foreach ($days as $d => $p) {
            $out[$d] = $p === null ? null : preg_replace('/\.00$/', '', \App\Support\Region::money($p, $restaurant));
        }
        return response()->json(['days' => $out])->header('Cache-Control', 'no-store');
    }

    public function show(Request $request, Restaurant $restaurant, StayType $type)
    {
        abort_unless($type->restaurant_id === $restaurant->id && $type->active && $this->open($restaurant), 404);
        [$arrival, $departure, $adults, $children] = $this->criteria($request, $restaurant);
        if (! $arrival || ! $departure) {
            return redirect()->route('public.stay.search', [$restaurant] + ($this->embed($request) ? ['embed' => 1] : []));
        }
        $code = $this->code($request);
        $package = $request->query('package') ? $restaurant->stayPackages()->where('active', true)->find((int) $request->query('package')) : null;
        $quote = $this->engine->quote($type, $arrival, $departure, $adults, $children, [], false, 0, ['code' => $code, 'package' => $package]);
        // The free rooms that take this many guests: to choose from (if allowed) and to know whether a cot can be offered.
        $fitting = $this->engine->freeUnits($type, $arrival, $departure)->each(fn ($u) => $u->setRelation('type', $type))->filter(fn ($u) => $u->fits($adults + $children))->values();
        $free = $fitting->count();
        $plain = $package ? $this->engine->quote($type, $arrival, $departure, $adults, $children, [], false, 0, ['code' => $code]) : $quote;
        return $this->framed(response()->view('public.stay.book', ['rooms' => $type->choose_room ? $fitting : collect(), 'cotOk' => $fitting->contains('cot', true), 'plain' => $plain,
            'gallery' => array_merge((array) $type->photos, $type->units()->where('active', true)->get()->flatMap(fn ($u) => (array) $u->photos)->all()),'r' => $restaurant, 't' => $type, 'arrival' => $arrival, 'departure' => $departure, 'adults' => $adults, 'children' => $children,
            'quote' => $quote, 'free' => $free, 'extras' => $this->bookableExtras($restaurant), 'deposit' => $this->engine->deposit($restaurant, $quote),
            'payMode' => $this->payMode($restaurant), 'dining' => $this->dining->offersTables($restaurant), 'days' => $this->dayList($arrival, $departure),
            'petFee' => (int) $restaurant->setting('stays_pet_fee'), 'opts' => $restaurant->stayRequestOptions(), 'embed' => $this->embed($request),
            'code' => $code, 'package' => $package, 'packages' => $this->engine->packagesFor($type, $arrival, $departure, $adults, $children, $code)]), $this->embed($request));
    }

    public function book(Request $request, Restaurant $restaurant, StayType $type, Payments $payments, StayMail $mail)
    {
        abort_unless($type->restaurant_id === $restaurant->id && $type->active && $this->open($restaurant), 404);
        $d = $request->validate([
            'arrival' => 'required|date_format:Y-m-d', 'nights' => 'required|integer|min:1|max:60',
            'adults' => 'required|integer|min:1|max:30', 'children' => 'nullable|integer|min:0|max:30',
            'name' => 'nullable|required_without:first_name|string|max:120', 'first_name' => 'nullable|required_without:name|string|max:60', 'last_name' => 'nullable|string|max:60',
            'email' => 'required|email|max:190', 'phone' => 'required|string|max:40', 'address' => 'nullable|string|max:300', 'country' => 'nullable|string|size:2',
            'someone_else' => 'nullable|boolean', 'staying_name' => 'nullable|required_if:someone_else,1|string|max:120', 'news' => 'nullable|boolean',
            'eta' => 'nullable|string|max:20', 'requests' => 'nullable|string|max:1000',
            'extras' => 'nullable|array', 'extras.*' => 'nullable', 'extras.*.qty' => 'nullable|integer|min:0|max:20', 'extras.*.days' => 'nullable|array|max:60', 'extras.*.days.*' => 'date_format:Y-m-d',
            'breakfast' => 'nullable|boolean', 'terms' => 'accepted',
            'extra_notes' => 'nullable|array', 'extra_notes.*' => 'nullable|string|max:300',
            'pets' => 'nullable|integer|min:0|max:3', 'pet_names' => 'nullable|string|max:120', 'dietary' => 'nullable|string|max:300',
            'special' => 'nullable|array|max:20', 'special.*' => ['string', \Illuminate\Validation\Rule::in($restaurant->stayRequestOptions())],
            'code' => 'nullable|string|max:30', 'package' => 'nullable|integer', 'unit' => 'nullable|integer', 'cot' => 'nullable|boolean',
            'dine' => 'nullable|boolean', 'dine_date' => 'nullable|required_if:dine,1|date_format:Y-m-d', 'dine_time' => 'nullable|required_if:dine,1|date_format:H:i', 'dine_party' => 'nullable|integer|min:1|max:30',
        ], ['terms.accepted' => 'Please agree to the booking terms.', 'dine_time.required_if' => 'Choose a time for your table, or untick “Book a table”.']);
        $arrival = CarbonImmutable::createFromFormat('!Y-m-d', $d['arrival'], 'UTC');
        $departure = $arrival->addDays((int) $d['nights']);
        $this->bookable($restaurant, $arrival);
        $package = ! empty($d['package']) ? $restaurant->stayPackages()->where('active', true)->find((int) $d['package']) : null;
        $okExtras = $this->bookableExtras($restaurant)->where('sold_out', false)->pluck('id')->all();
        foreach ((array) ($d['extras'] ?? []) as $xid => $want) {
            $qty = is_array($want) ? (int) ($want['qty'] ?? 0) : (int) $want;
            if ($qty > 0 && ! in_array((int) $xid, $okExtras, true)) {
                throw ValidationException::withMessages(['extras' => 'Sorry, one of the extras you chose has just sold out.']);
            }
        }
        $quote = $this->engine->quote($type, $arrival, $departure, (int) $d['adults'], (int) ($d['children'] ?? 0), (array) ($d['extras'] ?? []), $request->boolean('breakfast'), (int) ($d['pets'] ?? 0),
            ['code' => $d['code'] ?? null, 'package' => $package]);
        if ($quote['problem']) {
            throw ValidationException::withMessages(['arrival' => $quote['problem']]);
        }
        if ($quote['offer']['error']) {
            throw ValidationException::withMessages(['code' => $quote['offer']['error']]);
        }
        $quote['extras'] = $this->withNotes($quote['extras'], (array) ($d['extra_notes'] ?? []));
        $d['name'] = trim((string) ($d['name'] ?? '')) ?: trim(($d['first_name'] ?? '') . ' ' . ($d['last_name'] ?? ''));
        $mode = $this->payMode($restaurant);
        // A non-refundable rate is paid in full when booking (when online payment is set up).
        if ($package && $package->nonrefundable && $restaurant->connect_ready && app(Payments::class)->enabled()) {
            $mode = 'full';
        }
        $d['cot'] = $request->boolean('cot');
        if ($d['cot']) {
            $d['special'] = array_values(array_unique(array_merge((array) ($d['special'] ?? []), ['Cot needed'])));
        }
        // The room the guest picked, if this type lets them choose.
        $unit = null;
        if ($type->choose_room && ! empty($d['unit'])) {
            $unit = $type->units()->where('active', true)->find((int) $d['unit']);
            $guests = (int) $d['adults'] + (int) ($d['children'] ?? 0);
            if (! $unit || ! $unit->fits($guests, (int) ($d['pets'] ?? 0), $d['cot'])) {
                throw ValidationException::withMessages(['unit' => ($unit ? $unit->name : 'That room') . ' can’t take ' . (! $unit ? 'this booking' : ($d['cot'] && ! $unit->cot ? 'a cot' : ((int) ($d['pets'] ?? 0) && ! $unit->dogsWelcome() ? 'dogs' : $guests . ' guests'))) . '. Please choose another room.']);
            }
        }
        $stay = $this->engine->book($type, $arrival, $departure, $d + ['children' => (int) ($d['children'] ?? 0)], $quote, 'online', $unit, $mode);
        $stay->forceFill(['address' => $d['address'] ?? null, 'country' => isset($d['country']) && strtoupper($d['country']) !== 'ZZ' ? strtoupper($d['country']) : null,
            'staying_name' => $request->boolean('someone_else') ? ($d['staying_name'] ?? null) : null])->save();
        if ($request->boolean('news') && $stay->guest) {
            $stay->guest->forceFill(['marketing_opt_in' => true])->save();
        }
        // A table in the restaurant, booked along with the room. If the time has gone, the room is still booked and we say so.
        if ($request->boolean('dine') && $this->dining->offersTables($restaurant)) {
            try {
                $this->dining->bookTable($stay->load('restaurant', 'unit', 'type'), $d['dine_date'], $d['dine_time'], (int) ($d['dine_party'] ?? ($d['adults'] + ($d['children'] ?? 0))));
            } catch (\App\Services\BookingException $e) {
                $stay->update(['notes' => trim(($stay->notes ? $stay->notes . "\n" : '') . 'Asked for a table on ' . $d['dine_date'] . ' at ' . $d['dine_time'] . ', but it wasn’t free online.')]);
                session()->flash('table_problem', 'We couldn’t book your table for ' . CarbonImmutable::parse($d['dine_date'])->format(\App\Support\Region::fmt('D j M')) . ' at ' . $d['dine_time'] . ': ' . $e->getMessage() . ' You can choose another time below.');
            }
        }
        if ($mode === 'guarantee') {
            return redirect()->away($payments->stayGuarantee($stay));
        }
        if ($stay->deposit_pence > 0) {
            return redirect()->away($payments->stayCheckout($stay, $stay->deposit_pence, $mode === 'full' ? 'Stay paid in full' : 'Deposit'));
        }
        $mail->confirmed($stay);
        return redirect()->to($stay->manageUrl() . '?booked=1');
    }

    public function manage(Request $request, string $token)
    {
        $s = Stay::where('token', $token)->with('restaurant', 'type', 'unit', 'charges')->firstOrFail();
        $s->load('tableBookings', 'orders');
        return view('public.stay.manage', ['s' => $s, 'r' => $s->restaurant, 'canPay' => $this->canPay($s),
            'dining' => $this->dining->offersTables($s->restaurant) && $s->holds() && $s->departure->gte($s->restaurant->wallNow()->startOfDay()),
            'days' => collect($this->dining->days($s))->filter(fn ($l, $d) => $d >= $s->restaurant->wallNow()->format('Y-m-d'))->all(),
            'roomService' => $this->dining->roomServiceOpen($s)]);
    }

    public function action(Request $request, string $token, Payments $payments, StayMail $mail)
    {
        $s = Stay::where('token', $token)->with('restaurant', 'type', 'charges')->firstOrFail();
        $r = $s->restaurant;
        $do = (string) $request->input('do');
        if ($do === 'pay' && $this->canPay($s) && $s->balance() > 0) {
            return redirect()->away($payments->stayCheckout($s, $s->balance(), $s->paid() > 0 ? 'Balance' : 'Payment'));
        }
        if ($do === 'table' && $s->holds()) {
            $t = $request->validate(['dine_date' => 'required|date_format:Y-m-d', 'dine_time' => 'required|date_format:H:i', 'dine_party' => 'required|integer|min:1|max:30'],
                ['dine_time.required' => 'Choose a time.']);
            try {
                $b = $this->dining->bookTable($s->load('unit', 'type'), $t['dine_date'], $t['dine_time'], (int) $t['dine_party']);
            } catch (\App\Services\BookingException $e) {
                return back()->withErrors(['dine_time' => $e->getMessage()])->withInput();
            }
            if ($r->email) {
                app(\App\Services\Notifier::class)->mail($r->email, 'Table booked by a room guest: ' . $s->name . ', ' . $b->starts_at->format(\App\Support\Region::fmt('D j M H:i')), 'mail.stay', ['s' => $s->fresh(), 'r' => $r, 'kind' => 'venue_table'], $s->email);
            }
            return redirect()->to($s->manageUrl())->with('ok', 'Your table is booked for ' . $b->party . ' on ' . $b->starts_at->format(\App\Support\Region::fmt('l j F')) . ' at ' . $b->starts_at->format('H:i') . '.');
        }
        if ($do === 'complete' && in_array($s->status, ['awaiting_payment', 'expired'], true)) {
            // Finishing a payment that was left: only if the room is still free.
            if ($s->status === 'expired' || ($s->hold_until && $s->hold_until->isPast())) {
                if (! $s->unit || ! $this->engine->unitFree($s->unit, $s->arrival, $s->departure, $s->id)) {
                    return back()->withErrors(['stay' => 'Sorry, those dates have been booked since. Please search again.']);
                }
                $s->update(['status' => 'awaiting_payment', 'hold_until' => now()->addMinutes(30)]);
            }
            if ($s->pay_mode === 'guarantee') {
                return redirect()->away($payments->stayGuarantee($s));
            }
            return redirect()->away($payments->stayCheckout($s, max(1, $s->deposit_pence ?: $s->balance()), $s->pay_mode === 'full' ? 'Stay paid in full' : 'Deposit'));
        }
        if ($do === 'cancel' && in_array($s->status, ['confirmed', 'awaiting_payment'], true) && $s->arrival->gte($r->wallNow()->startOfDay())) {
            $free = $s->canCancelFree() || $s->status === 'awaiting_payment';
            if ($free) {
                foreach ($s->charges->where('kind', 'payment')->where('method', 'stripe') as $c) {
                    if ($payments->refundStay($c, $c->amount_pence)) {
                        $s->charges()->create(['kind' => 'refund', 'description' => 'Refunded: cancelled in time', 'amount_pence' => $c->amount_pence, 'method' => 'stripe', 'stripe_pi' => $c->stripe_pi]);
                    }
                }
            }
            $s->update(['status' => 'cancelled', 'cancelled_at' => now(), 'cancel_reason' => $free ? 'Cancelled by the guest' : 'Cancelled by the guest, after the free cancellation date']);
            $s->unsetRelation('charges');
            $mail->cancelled($s->fresh(), true);
            if ($r->email) {
                app(\App\Services\Notifier::class)->mail($r->email, 'Stay cancelled: ' . $s->name . ', ' . $s->dates(), 'mail.stay', ['s' => $s->fresh(), 'r' => $r, 'kind' => 'venue'], $s->email);
            }
            return redirect()->to($s->manageUrl())->with('ok', 'Your stay is cancelled.');
        }
        return back();
    }

    /** One unit's calendar, for Airbnb, Booking.com and others to read. */
    public function ical(string $token, StayCalendar $cal)
    {
        $u = StayUnit::where('ical_token', $token)->with('type.restaurant')->firstOrFail();
        return response($cal->export($u), 200, ['Content-Type' => 'text/calendar; charset=utf-8', 'Cache-Control' => 'no-cache, max-age=0']);
    }

    // ------------------------------------------------------------------

    /** Active extras, each marked sold out if its stock is all held or gone. */
    private function bookableExtras(Restaurant $r)
    {
        $stock = app(\App\Services\StayStock::class);
        $held = $stock->reserved($r);
        return $r->stayExtras()->where('active', true)->with('stockItem')->get()->each(fn ($x) => $x->setAttribute('sold_out', ! $stock->available($x, $held)));
    }

    private function code(Request $request): ?string
    {
        $c = strtoupper(trim((string) $request->query('code', '')));
        return $c !== '' ? mb_substr($c, 0, 30) : null;
    }

    private function embed(Request $request): bool
    {
        return $request->boolean('embed');
    }

    /** Pages shown inside a restaurant's own website (the room booking widget) may be framed by any site. */
    private function framed($response, bool $embed)
    {
        return $embed ? $response->header('Content-Security-Policy', 'frame-ancestors *')->header('X-Frame-Options', '') : $response;
    }

    private function dayList(CarbonImmutable $a, CarbonImmutable $d): array
    {
        $out = [];
        for ($x = $a; $x->lte($d); $x = $x->addDay()) {
            $out[$x->format('Y-m-d')] = $x->format(\App\Support\Region::fmt('D j M'));
        }
        return $out;
    }

    /** Adds what the guest wrote for an extra (a message for the flowers' card) to its line. */
    private function withNotes(array $lines, array $notes): array
    {
        foreach ($lines as $k => $l) {
            $n = trim(strip_tags((string) ($notes[$l['id']] ?? '')));
            if ($n !== '' && is_int($l['id'])) {
                $lines[$k]['note'] = mb_substr($n, 0, 300);
            }
        }
        return $lines;
    }

    private function open(Restaurant $r): bool
    {
        return $r->allows('stays') && $r->hasAccess() && (bool) $r->setting('stays_on') && $r->stayTypes()->where('active', true)->exists();
    }

    /** The payment the guest is asked for. Online payment needs Stripe; without it, they pay on arrival. */
    private function payMode(Restaurant $r): string
    {
        $m = $r->setting('stays_pay');
        $stripe = $r->connect_ready && app(Payments::class)->enabled();
        return in_array($m, ['deposit', 'full', 'guarantee'], true) && ! $stripe ? 'arrival' : $m;
    }

    private function canPay(Stay $s): bool
    {
        return in_array($s->status, ['confirmed', 'checked_in'], true) && $s->restaurant->connect_ready && app(Payments::class)->enabled();
    }

    private function bookable(Restaurant $r, CarbonImmutable $arrival): void
    {
        $today = $r->wallNow()->startOfDay();
        if ($arrival->lt($today) || $arrival->gt($today->addDays((int) $r->setting('stays_ahead_days')))) {
            throw ValidationException::withMessages(['arrival' => 'Choose an arrival date between today and ' . $today->addDays((int) $r->setting('stays_ahead_days'))->format(\App\Support\Region::fmt('j M Y')) . '.']);
        }
    }

    /** arrival (Y-m-d), nights, adults, children from the query string. */
    private function criteria(Request $request, Restaurant $r): array
    {
        $arrival = null;
        try {
            $arrival = $request->query('arrival') ? CarbonImmutable::createFromFormat('!Y-m-d', (string) $request->query('arrival'), 'UTC') : null;
        } catch (\Throwable) {
        }
        $today = $r->wallNow()->startOfDay();
        if ($arrival && $arrival->lt($today)) {
            $arrival = null;
        }
        $nights = max(1, min(60, (int) $request->query('nights', 2)));
        return [$arrival, $arrival?->addDays($nights), max(1, min(30, (int) $request->query('adults', 2))), max(0, min(30, (int) $request->query('children', 0)))];
    }
}
