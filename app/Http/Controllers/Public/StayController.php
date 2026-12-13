<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\Stay;
use App\Models\StayType;
use App\Models\StayUnit;
use App\Services\Payments;
use App\Services\StayCalendar;
use App\Services\StayEngine;
use App\Services\StayMail;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Guests booking rooms, cottages, pods and pitches, and managing their stay. */
class StayController extends Controller
{
    public function __construct(private StayEngine $engine) {}

    public function search(Request $request, Restaurant $restaurant)
    {
        $open = $this->open($restaurant);
        [$arrival, $departure, $adults, $children] = $this->criteria($request, $restaurant);
        $results = $open && $request->has('arrival') && $arrival && $departure ? $this->engine->search($restaurant, $arrival, $departure, $adults, $children) : null;
        return view('public.stay.search', ['r' => $restaurant, 'open' => $open, 'arrival' => $arrival, 'departure' => $departure, 'adults' => $adults, 'children' => $children,
            'results' => $results, 'types' => $open ? $restaurant->stayTypes()->where('active', true)->get() : collect(), 'today' => $restaurant->wallNow()->startOfDay()]);
    }

    public function show(Request $request, Restaurant $restaurant, StayType $type)
    {
        abort_unless($type->restaurant_id === $restaurant->id && $type->active && $this->open($restaurant), 404);
        [$arrival, $departure, $adults, $children] = $this->criteria($request, $restaurant);
        if (! $arrival || ! $departure) {
            return redirect()->route('public.stay.search', $restaurant);
        }
        $quote = $this->engine->quote($type, $arrival, $departure, $adults, $children);
        $free = $this->engine->freeUnits($type, $arrival, $departure)->count();
        return view('public.stay.book', ['r' => $restaurant, 't' => $type, 'arrival' => $arrival, 'departure' => $departure, 'adults' => $adults, 'children' => $children,
            'quote' => $quote, 'free' => $free, 'extras' => $restaurant->stayExtras()->where('active', true)->get(), 'deposit' => $this->engine->deposit($restaurant, $quote),
            'payMode' => $this->payMode($restaurant)]);
    }

    public function book(Request $request, Restaurant $restaurant, StayType $type, Payments $payments, StayMail $mail)
    {
        abort_unless($type->restaurant_id === $restaurant->id && $type->active && $this->open($restaurant), 404);
        $d = $request->validate([
            'arrival' => 'required|date_format:Y-m-d', 'nights' => 'required|integer|min:1|max:60',
            'adults' => 'required|integer|min:1|max:30', 'children' => 'nullable|integer|min:0|max:30',
            'name' => 'required|string|max:120', 'email' => 'required|email|max:190', 'phone' => 'required|string|max:40',
            'eta' => 'nullable|string|max:20', 'requests' => 'nullable|string|max:1000',
            'extras' => 'nullable|array', 'extras.*' => 'integer|min:0|max:20', 'breakfast' => 'nullable|boolean', 'terms' => 'accepted',
        ], ['terms.accepted' => 'Please agree to the booking terms.']);
        $arrival = CarbonImmutable::createFromFormat('!Y-m-d', $d['arrival'], 'UTC');
        $departure = $arrival->addDays((int) $d['nights']);
        $this->bookable($restaurant, $arrival);
        $quote = $this->engine->quote($type, $arrival, $departure, (int) $d['adults'], (int) ($d['children'] ?? 0), (array) ($d['extras'] ?? []), $request->boolean('breakfast'));
        if ($quote['problem']) {
            throw ValidationException::withMessages(['arrival' => $quote['problem']]);
        }
        $mode = $this->payMode($restaurant);
        $stay = $this->engine->book($type, $arrival, $departure, $d + ['children' => (int) ($d['children'] ?? 0)], $quote, 'online', null, $mode);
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
        return view('public.stay.manage', ['s' => $s, 'r' => $s->restaurant, 'canPay' => $this->canPay($s)]);
    }

    public function action(Request $request, string $token, Payments $payments, StayMail $mail)
    {
        $s = Stay::where('token', $token)->with('restaurant', 'type', 'charges')->firstOrFail();
        $r = $s->restaurant;
        $do = (string) $request->input('do');
        if ($do === 'pay' && $this->canPay($s) && $s->balance() > 0) {
            return redirect()->away($payments->stayCheckout($s, $s->balance(), $s->paid() > 0 ? 'Balance' : 'Payment'));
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
            throw ValidationException::withMessages(['arrival' => 'Choose an arrival date between today and ' . $today->addDays((int) $r->setting('stays_ahead_days'))->format('j M Y') . '.']);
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
