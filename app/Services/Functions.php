<?php

namespace App\Services;

use App\Models\FunctionBooking;
use App\Models\FunctionExtra;
use App\Models\FunctionItem;
use App\Models\FunctionPackage;
use App\Models\FunctionPayment;
use App\Models\FunctionSpace;
use App\Models\Restaurant;
use App\Support\Region;
use Illuminate\Support\Str;

/** Weddings, conferences and functions: building the proposal, the payment schedule, and the client accepting and paying. */
class Functions
{
    public function __construct(private Payments $payments, private Notifier $notify) {}

    public function create(Restaurant $r, array $d): FunctionBooking
    {
        $f = new FunctionBooking($d);
        $f->restaurant_id = $r->id;
        $f->token = Str::random(40);
        do {
            $f->ref = 'F' . strtoupper(Str::random(5));
        } while (FunctionBooking::where('restaurant_id', $r->id)->where('ref', $f->ref)->exists());
        $f->save();
        return $f;
    }

    /** How many of something: everyone for per-person items, otherwise one. */
    public function defaultQty(FunctionBooking $f, string $unit, ?float $qty = null): float
    {
        if ($qty !== null && $qty > 0) {
            return $qty;
        }
        return $unit === 'person' ? max(1, (int) $f->guests) : 1;
    }

    public function addExtra(FunctionBooking $f, FunctionExtra $x, ?float $qty = null, ?string $time = null): FunctionItem
    {
        abort_unless($x->restaurant_id === $f->restaurant_id, 404);
        return $f->items()->create(['function_extra_id' => $x->id, 'kind' => $x->kind, 'name' => $x->name, 'time' => $time ?: $x->time,
            'qty' => $this->defaultQty($f, $x->unit, $qty), 'unit' => $x->unit, 'unit_pence' => (int) $x->price_pence, 'vat_rate' => (float) $x->vat_rate,
            'sort' => $this->sortFor($x->kind)]);
    }

    /** Room hire: a day, a half day or an evening. */
    public function addRoom(FunctionBooking $f, FunctionSpace $s, string $which): FunctionItem
    {
        abort_unless($s->restaurant_id === $f->restaurant_id, 404);
        $price = ['day' => $s->day_pence, 'half' => $s->half_day_pence, 'evening' => $s->evening_pence][$which] ?? $s->day_pence;
        $label = ['day' => 'full day', 'half' => 'half day', 'evening' => 'evening'][$which] ?? 'full day';
        return $f->items()->create(['kind' => 'room', 'name' => $s->name . ' hire, ' . $label, 'qty' => 1, 'unit' => 'item', 'unit_pence' => (int) $price,
            'vat_rate' => $this->standardVat($f->restaurant), 'sort' => 0]);
    }

    /** A package's items, each for everyone (or a fixed number); a per-head package is one line at its price. */
    public function addPackage(FunctionBooking $f, FunctionPackage $p): void
    {
        abort_unless($p->restaurant_id === $f->restaurant_id, 404);
        if ($p->per_person_pence) {
            $names = FunctionExtra::whereIn('id', collect((array) $p->items)->pluck('extra_id'))->orderBy('time')->pluck('name')->map(fn ($n, $i) => $i ? lcfirst($n) : $n)->implode(', ');
            $f->items()->create(['kind' => 'package', 'name' => $p->name, 'notes' => $names ? 'Includes ' . $names : null, 'qty' => max(1, (int) $f->guests), 'unit' => 'person',
                'unit_pence' => (int) $p->per_person_pence, 'vat_rate' => $this->standardVat($f->restaurant), 'sort' => 1]);
            return;
        }
        foreach ((array) $p->items as $line) {
            $x = FunctionExtra::where('restaurant_id', $f->restaurant_id)->find($line['extra_id'] ?? 0);
            if ($x) {
                $this->addExtra($f, $x, ($line['qty_per'] ?? 'person') === 'fixed' ? (float) ($line['qty'] ?? 1) : null);
            }
        }
    }

    /** Per-person lines follow a change in the number of guests. */
    public function guestsChanged(FunctionBooking $f, int $was): void
    {
        foreach ($f->items as $i) {
            if ($i->unit === 'person' && (int) $i->qty === $was) {
                $i->update(['qty' => max(1, (int) $f->guests)]);
            }
        }
    }

    private function sortFor(string $kind): int
    {
        return ['room' => 0, 'package' => 1, 'refreshment' => 2, 'meal' => 3, 'drink' => 4, 'equipment' => 5, 'service' => 6][$kind] ?? 7;
    }

    private function standardVat(Restaurant $r): float
    {
        return (float) max(array_map('floatval', array_keys(Region::of($r)['rates'])));
    }

    // ---- Checks ----------------------------------------------------------

    /** Other functions in the same room that day whose times overlap. */
    public function clashes(FunctionBooking $f)
    {
        if (! $f->function_space_id) {
            return collect();
        }
        return FunctionBooking::where('restaurant_id', $f->restaurant_id)->where('function_space_id', $f->function_space_id)->whereDate('date', $f->date)
            ->whereIn('status', FunctionBooking::LIVE)->whereKeyNot($f->id)->get()
            ->filter(fn ($o) => ! $f->starts || ! $o->starts || ! $f->ends || ! $o->ends || ($o->starts < $f->ends && $o->ends > $f->starts))->values();
    }

    public function capacityWarning(FunctionBooking $f): ?string
    {
        $s = $f->space;
        $most = $s?->holds($f->layout);
        return $s && $most && $f->guests > $most ? $s->name . ' holds ' . $most . ($f->layout ? ' ' . strtolower(FunctionSpace::LAYOUTS[$f->layout] ?? '') . ' style' : '') . ', and you have ' . $f->guests . '.' : null;
    }

    // ---- Payment schedule -----------------------------------------------

    /** The ready-made schedule for this kind of event: rows of {label, type: percent|fixed|rest, value, when: booking|before|after, days}. */
    public function template(FunctionBooking $f): array
    {
        $r = $f->restaurant;
        $all = (array) ($r->setting('functions_schedules') ?: []);
        $rows = $all[$f->type] ?? $all['default'] ?? null;
        if ($rows) {
            return $rows;
        }
        // Before schedules could be set up: a deposit now and the balance some days before.
        return [
            ['label' => 'Deposit', 'type' => 'percent', 'value' => (int) ($r->setting('functions_deposit') ?? 25), 'when' => 'booking', 'days' => 0],
            ['label' => 'Balance', 'type' => 'rest', 'value' => 0, 'when' => 'before', 'days' => (int) ($r->setting('functions_balance_days') ?? 28)],
        ];
    }

    /**
     * Makes the unpaid instalments from a schedule, replacing any unpaid ones. What's already been paid counts
     * towards the earliest instalments first, so a client who paid early simply owes less later.
     */
    public function schedule(FunctionBooking $f, ?int $depositPercent = null, ?int $balanceDays = null, ?array $rows = null): void
    {
        $r = $f->restaurant;
        if ($rows === null) {
            $rows = $depositPercent !== null || $balanceDays !== null
                ? [['label' => 'Deposit', 'type' => 'percent', 'value' => (int) ($depositPercent ?? 25), 'when' => 'booking', 'days' => 0],
                   ['label' => 'Balance', 'type' => 'rest', 'value' => 0, 'when' => 'before', 'days' => (int) ($balanceDays ?? 28)]]
                : $this->template($f);
        }
        FunctionPayment::where('function_booking_id', $f->id)->whereNull('paid_at')->delete();
        $f->load('items', 'payments');
        $total = $f->total();
        $paid = $f->paid();
        if ($total - $paid <= 0) {
            return;
        }
        $today = $r->wallNow()->startOfDay();
        $made = $f->created_at ? \Carbon\CarbonImmutable::parse($f->created_at)->startOfDay() : $today;
        $cum = 0;
        $n = count($rows);
        foreach (array_values($rows) as $k => $row) {
            $last = $k === $n - 1 || ($row['type'] ?? '') === 'rest';
            $part = $last ? $total - $cum : (($row['type'] ?? 'percent') === 'fixed' ? (int) round(((float) $row['value']) * 100) : (int) round($total * ((float) $row['value']) / 100));
            $from = $cum;
            $cum = min($total, $cum + max(0, $part));
            $amount = $cum - max($paid, $from);
            $due = match ($row['when'] ?? 'booking') {
                'before' => $f->date->subDays((int) ($row['days'] ?? 0)),
                'after' => $made->addDays((int) ($row['days'] ?? 0)),
                default => $today,
            };
            $due = $due->lt($today) ? $today : ($due->gt($f->date) ? $f->date : $due);
            if ($amount > 0) {
                $f->payments()->create(['label' => mb_substr((string) ($row['label'] ?? 'Instalment'), 0, 60) ?: 'Instalment', 'kind' => 'scheduled', 'due_on' => $due, 'amount_pence' => $amount]);
            }
            if ($last || $cum >= $total) {
                break;
            }
        }
    }

    /**
     * The total changed (an add-on, more guests, a new price): the last unpaid instalment takes the difference,
     * so the schedule always adds up to the total.
     */
    public function rebalance(FunctionBooking $f): void
    {
        $f->load('items', 'payments');
        if ($f->payments->isEmpty()) {
            return;
        }
        $diff = $f->total() - (int) $f->payments->sum('amount_pence');
        $unpaid = $f->payments->whereNull('paid_at')->sortBy(fn ($p) => [$p->due_on?->format('Y-m-d') ?? '9999', $p->id])->values();
        while ($diff !== 0 && $unpaid->count()) {
            $p = $unpaid->pop();
            $new = $p->amount_pence + $diff;
            if ($new > 0) {
                $p->update(['amount_pence' => $new]);
                $diff = 0;
            } else {
                $diff = $new;
                $p->delete();
            }
        }
        if ($diff > 0) {
            $r = $f->restaurant;
            $today = $r->wallNow()->startOfDay();
            $due = $f->date->subDays((int) ($r->setting('functions_balance_days') ?? 28));
            $f->payments()->create(['label' => 'Balance', 'kind' => 'scheduled', 'due_on' => $due->lt($today) ? $today : $due, 'amount_pence' => $diff]);
        }
    }

    /** A payment of the client's own choosing comes off the earliest instalments still to pay. */
    public function allocate(FunctionBooking $f, int $pence): void
    {
        foreach ($f->payments()->whereNull('paid_at')->where('kind', 'scheduled')->reorder('due_on')->orderBy('id')->get() as $p) {
            if ($pence <= 0) {
                break;
            }
            $take = min($pence, $p->amount_pence);
            $pence -= $take;
            $take === $p->amount_pence ? $p->delete() : $p->update(['amount_pence' => $p->amount_pence - $take]);
        }
    }

    /** The months a client can spread what's left over: up to the date the balance is due, at most 24. */
    public function spreadMonths(FunctionBooking $f): int
    {
        $last = $f->payments->whereNull('paid_at')->max('due_on');
        if (! $last) {
            return 0;
        }
        $today = $f->restaurant->wallNow()->startOfDay();
        return max(0, min(24, (int) floor($today->diffInMonths(\Carbon\CarbonImmutable::parse($last), true)) + 1));
    }

    /** Spread everything still to pay into equal monthly instalments, the last on the date the balance was due. */
    public function spread(FunctionBooking $f, int $months): void
    {
        $f->load('items', 'payments');
        $most = $this->spreadMonths($f);
        abort_unless($months >= 2 && $months <= $most, 422, 'Choose between 2 and ' . $most . ' months.');
        $last = \Carbon\CarbonImmutable::parse($f->payments->whereNull('paid_at')->max('due_on'));
        $left = $f->due();
        FunctionPayment::where('function_booking_id', $f->id)->whereNull('paid_at')->delete();
        $each = intdiv($left, $months);
        $today = $f->restaurant->wallNow()->startOfDay();
        for ($i = 0; $i < $months; $i++) {
            $due = $last->subMonthsNoOverflow($months - 1 - $i);
            $f->payments()->create(['label' => 'Instalment ' . ($i + 1) . ' of ' . $months, 'kind' => 'scheduled', 'due_on' => $due->lt($today) ? $today : $due,
                'amount_pence' => $i === $months - 1 ? $left - $each * ($months - 1) : $each]);
        }
    }

    /** Minimum numbers: per-person lines are charged for at least this many. */
    public function applyMinimums(FunctionBooking $f): void
    {
        $min = (int) $f->min_guests;
        foreach ($f->items as $i) {
            if ($i->unit === 'person' && $min && $i->qty < $min) {
                $i->update(['qty' => $min]);
            }
        }
    }

    /** An add-on the client chose in their portal. */
    public function addAddon(FunctionBooking $f, FunctionExtra $x): FunctionItem
    {
        abort_unless($x->addon && $x->active && $x->restaurant_id === $f->restaurant_id && $x->offeredFor($f->type), 404);
        $i = $this->addExtra($f, $x);
        $i->update(['by_client' => true, 'qty' => $x->unit === 'person' ? max((int) $f->guests, (int) $f->min_guests, 1) : 1]);
        $this->rebalance($f);
        $this->tellVenue($f, 'Add-on chosen: ' . $x->name, $f->client_name . ' added ' . $x->name . ' (' . \App\Models\Booking::money($i->fresh()->line(), $f->restaurant) . ') in their portal.');
        return $i;
    }

    public function removeAddon(FunctionBooking $f, FunctionItem $i): void
    {
        abort_unless($i->by_client && (int) $i->function_booking_id === (int) $f->id, 404);
        $name = $i->name;
        $i->delete();
        $this->rebalance($f);
        $this->tellVenue($f, 'Add-on removed: ' . $name, $f->client_name . ' removed ' . $name . ' in their portal.');
    }

    /** A short email to the venue about something the client did in their portal. */
    public function tellVenue(FunctionBooking $f, string $subject, string $line): void
    {
        $r = $f->restaurant;
        if ($to = $r->setting('notify_email') ?: $r->email) {
            $this->notify->mail($to, $subject . ' · ' . $f->title, 'mail.function-update', ['r' => $r, 'f' => $f, 'line' => $line]);
        }
    }

    // ---- The client --------------------------------------------------------

    public function sendProposal(FunctionBooking $f, ?string $note = null): void
    {
        $f->update(['sent_at' => now(), 'status' => $f->status === 'enquiry' ? 'provisional' : $f->status]);
        $r = $f->restaurant;
        $this->notify->mail($f->email, 'Your ' . strtolower(FunctionBooking::TYPES[$f->type] ?? 'event') . ' at ' . $r->name . ': proposal', 'mail.proposal',
            ['r' => $r, 'f' => $f->fresh(['items', 'payments', 'space']), 'note' => $note], $r->setting('notify_email') ?: $r->email);
    }

    public function accept(FunctionBooking $f, string $name): void
    {
        if ($f->accepted_at) {
            return;
        }
        $f->update(['accepted_at' => now(), 'accepted_name' => $name, 'status' => 'confirmed']);
        if ($f->payments()->count() === 0) {
            $this->schedule($f);
        }
        $r = $f->restaurant;
        if ($to = $r->setting('notify_email') ?: $r->email) {
            $this->notify->mail($to, 'Accepted: ' . $f->title . ' on ' . $f->date->format(Region::fmt('j M Y')), 'mail.function-venue', ['r' => $r, 'f' => $f->fresh(['items', 'payments', 'space']), 'kind' => 'accepted']);
        }
    }

    /** Stripe Checkout for one instalment, paid to the venue's own Stripe account. */
    public function checkout(FunctionPayment $p): string
    {
        $f = $p->booking;
        $r = $f->restaurant;
        abort_unless($r->connect_ready && $this->payments->enabled() && ! $p->paid_at, 422);
        $back = $f->proposalUrl();
        $s = $this->payments->stripe()->checkout->sessions->create([
            'mode' => 'payment', 'customer_email' => $f->email,
            'line_items' => [['quantity' => 1, 'price_data' => ['currency' => Region::stripeCurrency($r), 'unit_amount' => $p->amount_pence,
                'product_data' => ['name' => $p->label . ': ' . $f->title . ', ' . $f->date->format(Region::fmt('j M Y'))]]]],
            'payment_intent_data' => ['transfer_data' => ['destination' => $r->connect_id], 'on_behalf_of' => $r->connect_id,
                'description' => $r->name . ' ' . $f->ref . ' ' . $p->label, 'metadata' => ['kind' => 'function_payment', 'payment_id' => $p->id]],
            'metadata' => ['kind' => 'function_payment', 'payment_id' => $p->id],
            'success_url' => $back . '?paid=1&session_id={CHECKOUT_SESSION_ID}', 'cancel_url' => $back,
        ]);
        $p->update(['stripe_session' => $s->id]);
        return $s->url;
    }

    /** The client pays an amount of their choosing towards what's left. */
    public function checkoutAmount(FunctionBooking $f, int $pence): string
    {
        $p = $f->payments()->create(['label' => 'Payment', 'kind' => 'extra', 'due_on' => null, 'amount_pence' => $pence]);
        return $this->checkout($p);
    }

    /** A finished Checkout. Safe to call twice. */
    public function markPaid(array|object $session): ?FunctionPayment
    {
        $s = (array) (is_object($session) && method_exists($session, 'toArray') ? $session->toArray() : $session);
        $p = FunctionPayment::with('booking.restaurant')->find((int) ($s['metadata']['payment_id'] ?? 0));
        if (! $p || $p->paid_at || ($s['id'] ?? null) !== $p->stripe_session || ($s['payment_status'] ?? '') !== 'paid') {
            return $p;
        }
        $p->update(['paid_at' => now(), 'method' => 'stripe']);
        $f = $p->booking;
        if ($p->kind === 'extra') {
            $this->allocate($f, (int) $p->amount_pence);
        }
        if (! in_array($f->status, ['confirmed', 'completed'], true)) {
            $f->update(['status' => 'confirmed']);
        }
        $r = $f->restaurant;
        if ($to = $r->setting('notify_email') ?: $r->email) {
            $this->notify->mail($to, 'Paid: ' . $p->label . ' for ' . $f->title, 'mail.function-venue', ['r' => $r, 'f' => $f->fresh(['items', 'payments', 'space']), 'kind' => 'paid', 'p' => $p]);
        }
        return $p->fresh();
    }
}
