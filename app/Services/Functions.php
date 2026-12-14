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

    /** Deposit now, then the balance some weeks before the day (as set up), replacing any unpaid instalments. */
    public function schedule(FunctionBooking $f, ?int $depositPercent = null, ?int $balanceDays = null): void
    {
        $r = $f->restaurant;
        $pc = $depositPercent ?? (int) ($r->setting('functions_deposit') ?? 25);
        $days = $balanceDays ?? (int) ($r->setting('functions_balance_days') ?? 28);
        $f->payments()->whereNull('paid_at')->delete();
        $f->load('items', 'payments');
        $left = $f->total() - $f->paid();
        if ($left <= 0) {
            return;
        }
        $today = $r->wallNow()->startOfDay();
        $balanceOn = $f->date->subDays($days);
        $deposit = $f->paid() ? 0 : (int) round($left * $pc / 100);
        if ($deposit > 0 && $deposit < $left && $balanceOn->gt($today)) {
            $f->payments()->create(['label' => 'Deposit', 'due_on' => $today, 'amount_pence' => $deposit]);
            $f->payments()->create(['label' => 'Balance', 'due_on' => $balanceOn, 'amount_pence' => $left - $deposit]);
        } else {
            $f->payments()->create(['label' => $f->paid() ? 'Balance' : 'Payment in full', 'due_on' => $balanceOn->gt($today) ? $balanceOn : $today, 'amount_pence' => $left]);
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
