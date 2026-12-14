<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\StayOwner;
use App\Models\StayOwnerPayout;
use App\Support\OwnerStatement;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** Property owners, for an agency: their details, commission, private link, statements and payouts. */
class StayOwnersController extends Controller
{
    public function index(Restaurant $restaurant)
    {
        $owners = $restaurant->stayOwners()->withCount('types')->get();
        return view('app.stays.owners', ['owners' => $owners, 'unowned' => $restaurant->stayTypes()->whereNull('stay_owner_id')->count()]);
    }

    public function save(Request $request, Restaurant $restaurant, ?StayOwner $owner = null)
    {
        abort_unless(! $owner || $owner->restaurant_id === $restaurant->id, 404);
        $d = $request->validate(['name' => 'required|string|max:120', 'email' => 'nullable|email|max:190', 'phone' => 'nullable|string|max:40', 'address' => 'nullable|string|max:255',
            'commission_pct' => 'nullable|numeric|min:0|max:100', 'notes' => 'nullable|string|max:3000']);
        $owner ??= new StayOwner();
        $owner->fill($d + ['can_block' => $request->boolean('can_block')]);
        $owner->commission_pct = isset($d['commission_pct']) && $d['commission_pct'] !== '' ? $d['commission_pct'] : null;
        if (! $owner->exists) {
            $owner->restaurant_id = $restaurant->id;
        }
        $owner->save();
        return redirect()->route('app.stays.owner', [$restaurant, $owner])->with('ok', $owner->name . ' saved.');
    }

    public function show(Request $request, Restaurant $restaurant, StayOwner $owner)
    {
        abort_unless($owner->restaurant_id === $restaurant->id, 404);
        [$from, $to] = $this->period($request, $restaurant);
        return view('app.stays.owner', ['o' => $owner, 'from' => $from, 'to' => $to, 's' => OwnerStatement::for($owner, $from, $to),
            'types' => $owner->types()->get(), 'free' => $restaurant->stayTypes()->whereNull('stay_owner_id')->get(['id', 'name'])]);
    }

    /** The statement as a spreadsheet file. */
    public function csv(Request $request, Restaurant $restaurant, StayOwner $owner)
    {
        abort_unless($owner->restaurant_id === $restaurant->id, 404);
        [$from, $to] = $this->period($request, $restaurant);
        $st = OwnerStatement::for($owner, $from, $to);
        $money = fn ($p) => number_format($p / 100, 2, '.', '');
        $out = fopen('php://temp', 'r+');
        fputcsv($out, ['Ref', 'Property', 'Guest', 'Arrival', 'Departure', 'Nights', 'Accommodation', 'Commission', 'Owner']);
        foreach ($st['rows'] as $x) {
            fputcsv($out, [$x['stay']->ref, $x['property'], $x['stay']->name, $x['stay']->arrival->format('Y-m-d'), $x['stay']->departure->format('Y-m-d'), $x['nights'], $money($x['room']), $money($x['commission']), $money($x['owner'])]);
        }
        fputcsv($out, ['Total', '', '', '', '', '', $money($st['room']), $money($st['commission']), $money($st['owner'])]);
        rewind($out);
        $name = 'statement-' . \Illuminate\Support\Str::slug($owner->name) . '-' . $from->format('Y-m') . '.csv';
        return response(stream_get_contents($out), 200, ['Content-Type' => 'text/csv; charset=utf-8', 'Content-Disposition' => 'attachment; filename="' . $name . '"']);
    }

    public function delete(Restaurant $restaurant, StayOwner $owner)
    {
        abort_unless($owner->restaurant_id === $restaurant->id, 404);
        $owner->delete();
        return redirect()->route('app.stays.owners', $restaurant)->with('ok', 'Owner removed. Their properties are still here, now without an owner.');
    }

    /** A new private link for the owner: the old one stops working. */
    public function link(Restaurant $restaurant, StayOwner $owner)
    {
        abort_unless($owner->restaurant_id === $restaurant->id, 404);
        $owner->newLink();
        return back()->with('ok', 'New link made. The old one no longer works.');
    }

    /** Give a property to this owner. */
    public function attach(Request $request, Restaurant $restaurant, StayOwner $owner)
    {
        abort_unless($owner->restaurant_id === $restaurant->id, 404);
        $t = $restaurant->stayTypes()->findOrFail((int) $request->input('type'));
        $t->stay_owner_id = $owner->id;
        $t->save();
        return back()->with('ok', $t->name . ' is now ' . $owner->name . '’s.');
    }

    public function payout(Request $request, Restaurant $restaurant, StayOwner $owner)
    {
        abort_unless($owner->restaurant_id === $restaurant->id, 404);
        $d = $request->validate(['period_from' => 'required|date', 'period_to' => 'required|date|after_or_equal:period_from', 'amount' => 'required|numeric|min:-1000000|max:1000000',
            'paid_on' => 'nullable|date', 'note' => 'nullable|string|max:200']);
        $p = new StayOwnerPayout(['stay_owner_id' => $owner->id, 'period_from' => $d['period_from'], 'period_to' => $d['period_to'], 'amount_pence' => (int) round($d['amount'] * 100),
            'paid_on' => $d['paid_on'] ?? null, 'note' => $d['note'] ?? null]);
        $p->restaurant_id = $restaurant->id;
        $p->save();
        return back()->with('ok', 'Payout recorded.');
    }

    public function unpayout(Restaurant $restaurant, StayOwnerPayout $payout)
    {
        abort_unless($payout->restaurant_id === $restaurant->id, 404);
        $payout->delete();
        return back()->with('ok', 'Payout removed.');
    }

    /** The agency's standard commission. */
    public function settings(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate(['owners_commission' => 'required|numeric|min:0|max:100']);
        $restaurant->settings = array_merge($restaurant->settings ?? [], ['owners_commission' => (float) $d['owners_commission']]);
        $restaurant->save();
        return back()->with('ok', 'Standard commission saved.');
    }

    /** The statement period: a month (?month=2026-12), or a from/to range. */
    public static function period(Request $request, Restaurant $restaurant): array
    {
        try {
            if ($request->query('from') && $request->query('to')) {
                return [CarbonImmutable::createFromFormat('!Y-m-d', (string) $request->query('from'), 'UTC'), CarbonImmutable::createFromFormat('!Y-m-d', (string) $request->query('to'), 'UTC')];
            }
            $m = CarbonImmutable::createFromFormat('!Y-m-d', (string) $request->query('month', $restaurant->wallNow()->format('Y-m')) . '-01', 'UTC');
        } catch (\Throwable) {
            $m = CarbonImmutable::createFromFormat('!Y-m-d', $restaurant->wallNow()->format('Y-m') . '-01', 'UTC');
        }
        return [$m, $m->endOfMonth()->startOfDay()];
    }
}
