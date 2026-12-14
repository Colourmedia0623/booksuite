<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\Stay;
use App\Models\StayBlock;
use App\Models\StayDayRate;
use App\Models\StayOwner;
use App\Models\StayOwnerPayout;
use App\Services\Payments;
use App\Services\StayMail;
use App\Support\OwnerStatement;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * Holiday lets money and diary: guests' deposits and balances, damage deposits, payouts to owners,
 * reports, and a whole year's calendar of what's booked and what's free.
 */
class LetsMoneyController extends Controller
{
    private function today(Restaurant $r): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $r->wallNow()->format('Y-m-d'), 'UTC');
    }

    /* ---------- Guests: deposits, balances, damage deposits ---------- */

    public function payments(Request $request, Restaurant $restaurant)
    {
        $today = $this->today($restaurant);
        $ids = LetsController::properties($restaurant)->pluck('id');
        $show = in_array($request->query('show'), ['due', 'overdue', 'held', 'paid', 'all'], true) ? $request->query('show') : 'due';
        $q = Stay::whereIn('stay_type_id', $ids)->with(['charges', 'type'])->whereIn('status', ['confirmed', 'checked_in', 'checked_out']);
        $all = (clone $q)->where('departure', '>=', $today->subDays(60)->format('Y-m-d'))->orderBy('arrival')->get();
        $list = match ($show) {
            'overdue' => $all->filter(fn ($s) => $s->payState($today) === 'overdue'),
            'due' => $all->filter(fn ($s) => in_array($s->payState($today), ['due', 'overdue', 'on_arrival'], true) && $s->departure->gte($today)),
            'held' => $all->filter(fn ($s) => $s->damage_status === 'held'),
            'paid' => $all->filter(fn ($s) => $s->payState($today) === 'paid'),
            default => $all,
        };
        $sum = fn ($c) => (int) $c->sum(fn ($s) => max(0, $s->balance()));
        return view('app.lets.payments', ['list' => $list->values(), 'show' => $show, 'today' => $today, 'totals' => [
            'due' => $sum($all->filter(fn ($s) => $s->payState($today) === 'due')),
            'overdue' => $sum($all->filter(fn ($s) => $s->payState($today) === 'overdue')),
            'held' => (int) $all->where('damage_status', 'held')->sum('damage_held_pence'),
            'counts' => ['overdue' => $all->filter(fn ($s) => $s->payState($today) === 'overdue')->count(), 'held' => $all->where('damage_status', 'held')->count()],
        ]]);
    }

    public function payment(Request $request, Restaurant $restaurant, Stay $stay, Payments $payments, StayMail $mail)
    {
        abort_unless($stay->restaurant_id === $restaurant->id, 404);
        $do = $request->input('do');
        if ($do === 'pay') {
            $d = $request->validate(['amount' => 'required|numeric|min:0.01|max:1000000', 'method' => 'required|in:bank,card,cash,cheque', 'note' => 'nullable|string|max:120']);
            $what = ['bank' => 'Bank transfer', 'card' => 'Card', 'cash' => 'Cash', 'cheque' => 'Cheque'][$d['method']];
            $stay->charges()->create(['kind' => 'payment', 'description' => $what . (! empty($d['note']) ? ': ' . $d['note'] : ''), 'amount_pence' => (int) round($d['amount'] * 100), 'method' => $d['method']]);
            $stay->forceFill(['paid_pence' => $stay->fresh()->load('charges')->paid()])->save();
            return back()->with('ok', 'Payment recorded for ' . $stay->name . '.');
        }
        if ($do === 'deposit_paid') {
            $d = $request->validate(['method' => 'required|in:bank,card,cash,cheque']);
            $stay->forceFill(['damage_held_pence' => $stay->damage_pence, 'damage_status' => 'held'])->save();
            return back()->with('ok', 'Damage deposit recorded as held.');
        }
        if ($do === 'remind') {
            abort_unless($stay->email, 422);
            $stay->forceFill(['balance_reminded_at' => now()])->save();
            $mail->balanceDue($stay->load('restaurant'));
            return back()->with('ok', 'Reminder sent to ' . $stay->email . '.');
        }
        if ($do === 'return') {
            abort_unless($stay->damage_status === 'held', 422);
            $d = $request->validate(['keep' => 'nullable|numeric|min:0|max:' . ($stay->damage_held_pence / 100), 'note' => 'nullable|string|max:255', 'tell' => 'nullable|boolean']);
            $keep = (int) round(((float) ($d['keep'] ?? 0)) * 100);
            if ($keep > 0 && trim((string) ($d['note'] ?? '')) === '') {
                return back()->withErrors(['note' => 'Say why some of the deposit is kept: the guest is told.']);
            }
            $back = $stay->damage_held_pence - $keep;
            $refunded = true;
            if ($back > 0 && $stay->damage_pi) {
                $refunded = $payments->refundStay(new \App\Models\StayCharge(['stripe_pi' => $stay->damage_pi, 'stay_id' => $stay->id]), $back);
            }
            if (! $refunded) {
                return back()->withErrors(['keep' => 'The card refund didn’t go through. Try again, or return it another way and record it.']);
            }
            $stay->forceFill(['damage_kept_pence' => $keep, 'damage_note' => $d['note'] ?? null, 'damage_status' => $keep <= 0 ? 'returned' : ($back <= 0 ? 'kept' : 'part')])->save();
            if ($keep > 0) {
                $stay->charges()->create(['kind' => 'charge', 'description' => 'Damage: ' . ($d['note'] ?? 'kept from the deposit'), 'amount_pence' => $keep, 'method' => null]);
                $stay->charges()->create(['kind' => 'payment', 'description' => 'Taken from the damage deposit', 'amount_pence' => $keep, 'method' => 'deposit']);
            }
            if ($request->boolean('tell') && $stay->email) {
                $mail->depositReturned($stay->fresh()->load('restaurant'));
            }
            return back()->with('ok', $back > 0 ? 'Returned ' . \App\Support\Region::money($back, $restaurant) . ($stay->damage_pi ? ' to the guest’s card.' : '. Remember to pay it back to them.') : 'Deposit kept.');
        }
        abort(422);
    }

    /* ---------- Owners: payout runs ---------- */

    public function payouts(Request $request, Restaurant $restaurant)
    {
        [$from, $to] = StayOwnersController::period($request, $restaurant);
        $rows = $restaurant->stayOwners()->get()->map(function (StayOwner $o) use ($from, $to) {
            $st = OwnerStatement::for($o, $from, $to);
            return ['o' => $o, 'stays' => $st['rows']->count(), 'room' => $st['room'], 'commission' => $st['commission'], 'owner' => $st['owner'], 'paid' => $st['paid'], 'due' => max(0, $st['owner'] - $st['paid'])];
        });
        if ($request->query('csv')) {
            $out = fopen('php://temp', 'r+');
            fputcsv($out, ['Owner', 'Pay to', 'Reference', 'Stays', 'Accommodation', 'Commission', 'Owner share', 'Paid', 'To pay']);
            $ref = 'Lettings ' . $from->format('M Y');
            foreach ($rows as $x) {
                fputcsv($out, [$x['o']->name, $x['o']->pay_details, $ref, $x['stays'], number_format($x['room'] / 100, 2, '.', ''), number_format($x['commission'] / 100, 2, '.', ''), number_format($x['owner'] / 100, 2, '.', ''), number_format($x['paid'] / 100, 2, '.', ''), number_format($x['due'] / 100, 2, '.', '')]);
            }
            rewind($out);
            return response(stream_get_contents($out), 200, ['Content-Type' => 'text/csv; charset=utf-8', 'Content-Disposition' => 'attachment; filename="owner-payouts-' . $from->format('Y-m') . '.csv"']);
        }
        return view('app.lets.payouts', ['rows' => $rows, 'from' => $from, 'to' => $to]);
    }

    /** Record payments to the owners ticked, for what they're owed this period. */
    public function pay(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate(['from' => 'required|date_format:Y-m-d', 'to' => 'required|date_format:Y-m-d', 'owners' => 'required|array|min:1', 'owners.*' => 'integer',
            'paid_on' => 'required|date', 'reference' => 'nullable|string|max:60'], ['owners.required' => 'Tick the owners you’re paying.']);
        $from = CarbonImmutable::createFromFormat('!Y-m-d', $d['from'], 'UTC');
        $to = CarbonImmutable::createFromFormat('!Y-m-d', $d['to'], 'UTC');
        $n = 0; $total = 0;
        foreach ($restaurant->stayOwners()->whereIn('id', array_map('intval', $d['owners']))->get() as $o) {
            $st = OwnerStatement::for($o, $from, $to);
            $due = $st['owner'] - $st['paid'];
            if ($due <= 0) continue;
            $p = new StayOwnerPayout(['stay_owner_id' => $o->id, 'period_from' => $d['from'], 'period_to' => $d['to'], 'amount_pence' => $due, 'paid_on' => $d['paid_on'], 'reference' => $d['reference'] ?? null, 'note' => 'Payout run']);
            $p->restaurant_id = $restaurant->id;
            $p->save();
            $n++; $total += $due;
        }
        return back()->with('ok', $n ? $n . ' owner payment' . ($n === 1 ? '' : 's') . ' recorded, ' . \App\Support\Region::money($total, $restaurant) . ' in all.' : 'Nothing was owed to the owners ticked.');
    }

    /* ---------- Reports ---------- */

    public function reports(Request $request, Restaurant $restaurant)
    {
        $today = $this->today($restaurant);
        try {
            $from = CarbonImmutable::createFromFormat('!Y-m-d', (string) $request->query('from', $today->startOfMonth()->format('Y-m-d')), 'UTC');
            $to = CarbonImmutable::createFromFormat('!Y-m-d', (string) $request->query('to', $today->endOfMonth()->format('Y-m-d')), 'UTC');
        } catch (\Throwable) {
            $from = $today->startOfMonth(); $to = $today->endOfMonth()->startOfDay();
        }
        if ($to->lt($from)) { [$from, $to] = [$to, $from]; }
        $props = LetsController::properties($restaurant);
        $days = $from->diffInDays($to) + 1;
        $stays = Stay::whereIn('stay_type_id', $props->pluck('id'))->whereIn('status', ['confirmed', 'checked_in', 'checked_out'])
            ->where('arrival', '<=', $to->format('Y-m-d'))->where('departure', '>', $from->format('Y-m-d'))->with('charges')->get();
        $rows = $props->map(function ($t) use ($stays, $from, $to, $days) {
            $mine = $stays->where('stay_type_id', $t->id);
            $nights = 0; $rev = 0;
            foreach ($mine as $s) {
                // Only the nights inside the period, and their share of the price.
                $a = $s->arrival->max($from); $b = $s->departure->min($to->addDay());
                $in = max(0, (int) $a->diffInDays($b));
                $nights += $in;
                $rev += $s->nightCount() ? (int) round($s->room_pence * $in / $s->nightCount()) : 0;
            }
            $units = max(1, $t->units->where('active', true)->count());
            $commission = (int) round($rev * $t->commission() / 100);
            return ['t' => $t, 'bookings' => $mine->count(), 'nights' => $nights, 'occupancy' => round($nights / ($days * $units) * 100), 'revenue' => $rev, 'commission' => $t->owner ? $commission : 0,
                'owner' => $t->owner ? $rev - $commission : 0, 'adr' => $nights ? (int) round($rev / $nights) : 0,
                'balance' => (int) $mine->sum(fn ($s) => max(0, $s->balance())), 'held' => (int) $mine->where('damage_status', 'held')->sum('damage_held_pence')];
        });
        $byOwner = $rows->groupBy(fn ($x) => $x['t']->owner?->name ?? 'Your own')->map(fn ($g) => ['properties' => $g->count(), 'nights' => $g->sum('nights'), 'revenue' => $g->sum('revenue'), 'commission' => $g->sum('commission'), 'owner' => $g->sum('owner')]);
        if ($request->query('csv')) {
            $out = fopen('php://temp', 'r+');
            fputcsv($out, ['Property', 'Owner', 'Bookings', 'Nights let', 'Occupancy %', 'Accommodation', 'Average a night', 'Commission', 'Owner share', 'Balances to pay', 'Damage deposits held']);
            $f = fn ($p) => number_format($p / 100, 2, '.', '');
            foreach ($rows as $x) {
                fputcsv($out, [$x['t']->name, $x['t']->owner?->name, $x['bookings'], $x['nights'], $x['occupancy'], $f($x['revenue']), $f($x['adr']), $f($x['commission']), $f($x['owner']), $f($x['balance']), $f($x['held'])]);
            }
            rewind($out);
            return response(stream_get_contents($out), 200, ['Content-Type' => 'text/csv; charset=utf-8', 'Content-Disposition' => 'attachment; filename="holiday-lets-' . $from->format('Y-m-d') . '-' . $to->format('Y-m-d') . '.csv"']);
        }
        return view('app.lets.reports', ['rows' => $rows, 'byOwner' => $byOwner, 'from' => $from, 'to' => $to, 'days' => $days, 'today' => $today]);
    }

    /* ---------- A whole year: what's booked and what's free ---------- */

    public static function yearGrid(\Illuminate\Support\Collection $props, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $ids = $props->pluck('id');
        $unitIds = $props->flatMap(fn ($t) => $t->units->where('active', true)->pluck('id'));
        $unitType = [];
        foreach ($props as $t) { foreach ($t->units as $u) { $unitType[$u->id] = $t->id; } }
        $grid = [];
        foreach (Stay::whereIn('stay_unit_id', $unitIds)->whereIn('status', array_merge(Stay::HOLDING, ['checked_out']))->where('arrival', '<', $to->format('Y-m-d'))->where('departure', '>', $from->format('Y-m-d'))->get(['id', 'stay_unit_id', 'arrival', 'departure', 'name', 'status']) as $s) {
            $t = $unitType[$s->stay_unit_id] ?? null;
            for ($d = $s->arrival; $d->lt($s->departure); $d = $d->addDay()) { $grid[$t][$d->format('Y-m-d')][] = 'b'; }
        }
        foreach (StayBlock::whereIn('stay_unit_id', $unitIds)->where('date_from', '<', $to->format('Y-m-d'))->where('date_to', '>', $from->format('Y-m-d'))->get() as $b) {
            $t = $unitType[$b->stay_unit_id] ?? null;
            for ($d = CarbonImmutable::parse($b->date_from); $d->lt(CarbonImmutable::parse($b->date_to)); $d = $d->addDay()) { $grid[$t][$d->format('Y-m-d')][] = $b->source === 'owner' ? 'o' : 'x'; }
        }
        foreach (StayDayRate::whereIn('stay_type_id', $ids)->where('closed', true)->whereBetween('date', [$from->format('Y-m-d'), $to->format('Y-m-d')])->get() as $c) {
            $grid[$c->stay_type_id][$c->date->format('Y-m-d')][] = 'c';
        }
        // Each night: free, booked (all units), part booked, owner's, blocked or closed.
        $out = [];
        foreach ($props as $t) {
            $units = max(1, $t->units->where('active', true)->count());
            foreach ($grid[$t->id] ?? [] as $day => $marks) {
                $b = count(array_filter($marks, fn ($m) => $m === 'b'));
                $out[$t->id][$day] = in_array('c', $marks, true) ? 'closed' : (in_array('o', $marks, true) ? 'owner' : (in_array('x', $marks, true) && $b === 0 ? 'blocked' : ($b >= $units ? 'booked' : ($b > 0 ? 'part' : 'free'))));
            }
        }
        return $out;
    }

    public function year(Request $request, Restaurant $restaurant)
    {
        $today = $this->today($restaurant);
        $y = max(2020, min(2100, (int) $request->query('year', $today->year)));
        $from = CarbonImmutable::create($y, 1, 1, 0, 0, 0, 'UTC');
        $to = $from->addYear();
        $props = LetsController::properties($restaurant);
        $only = $request->query('property') ? $props->firstWhere('id', (int) $request->query('property')) : null;
        return view('app.lets.year', ['props' => $only ? collect([$only]) : $props, 'all' => $props, 'only' => $only, 'y' => $y, 'from' => $from, 'to' => $to, 'today' => $today,
            'grid' => self::yearGrid($only ? collect([$only]) : $props, $from, $to)]);
    }
}
