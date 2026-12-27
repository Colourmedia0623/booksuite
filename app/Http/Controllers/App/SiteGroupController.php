<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\CheckPayment;
use App\Models\Group;
use App\Models\Restaurant;
use App\Models\User;
use App\Services\Notifier;
use App\Services\Setup;
use App\Services\SiteCopier;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/** A group of restaurants: how every site is doing, adding sites, sharing menus, and the group's team. */
class SiteGroupController extends Controller
{
    /** Starts a group from restaurants this person owns. */
    public function create(Request $request)
    {
        $d = $request->validate(['name' => 'required|string|max:120', 'restaurants' => 'required|array|min:1', 'restaurants.*' => 'integer']);
        $user = $request->user();
        $sites = Restaurant::whereIn('id', $d['restaurants'])->get()->filter(fn ($r) => $user->can_($r, 'owner') && ! $r->group_id);
        if ($sites->isEmpty()) {
            return back()->withErrors(['restaurants' => 'Choose at least one restaurant you own that isn’t already in a group.']);
        }
        $g = Group::create(['name' => $d['name']]);
        $g->users()->attach($user->id, ['role' => 'owner']);
        Restaurant::whereIn('id', $sites->pluck('id'))->update(['group_id' => $g->id]);
        \App\Support\Addons::syncGroup($g->id);
        return redirect()->route('group.show', $g)->with('ok', $g->name . ' is set up with ' . $sites->count() . ' restaurant' . ($sites->count() === 1 ? '' : 's') . '.');
    }

    public function show(Request $request, Group $group)
    {
        $this->can($request, $group, 'manager');
        $day = $this->date($request->query('day')) ?? CarbonImmutable::now('Europe/London')->startOfDay();
        $rows = $group->restaurants->map(fn ($r) => ['r' => $r] + $this->figures($r, $day, $day));
        return view('group.show', ['group' => $group, 'rows' => $rows, 'day' => $day, 'totals' => $this->totals($rows), 'role' => $request->user()->groupRole($group)]);
    }

    public function reports(Request $request, Group $group)
    {
        $this->can($request, $group, 'manager');
        $to = $this->date($request->query('to')) ?? CarbonImmutable::now('Europe/London')->startOfDay();
        $from = $this->date($request->query('from')) ?? $to->subDays(6);
        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }
        $to = $from->diffInDays($to) > 366 ? $from->addDays(366) : $to;
        $rows = $group->restaurants->map(fn ($r) => ['r' => $r] + $this->figures($r, $from, $to));
        if ($request->query('csv')) {
            $out = fopen('php://temp', 'w+');
            fputcsv($out, ['Restaurant', 'Town', 'Currency', 'Bookings', 'Covers booked', 'No-shows', 'Till takings', 'Bills', 'Online and kiosk orders', 'Order takings', 'Total takings', 'Per cover']);
            foreach ($rows as $x) {
                fputcsv($out, [$x['r']->name, $x['r']->town, \App\Support\Region::currency($x['r']), $x['bookings'], $x['covers'], $x['noshows'], $x['till'] / 100, $x['bills'], $x['orders'], $x['ordersPence'] / 100, $x['total'] / 100, $x['perCover'] !== null ? $x['perCover'] / 100 : '']);
            }
            rewind($out);
            $name = Str::slug($group->name) . '-' . $from->format('Y-m-d') . '-to-' . $to->format('Y-m-d') . '.csv';
            return response(stream_get_contents($out), 200, ['Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename="' . $name . '"']);
        }
        return view('group.reports', ['group' => $group, 'rows' => $rows, 'from' => $from, 'to' => $to, 'totals' => $this->totals($rows), 'role' => $request->user()->groupRole($group)]);
    }

    public function sites(Request $request, Group $group)
    {
        $this->can($request, $group, 'owner');
        $user = $request->user();
        $mine = $user->restaurants()->wherePivot('role', 'owner')->whereNull('group_id')->get();
        return view('group.sites', ['group' => $group, 'mine' => $mine, 'parts' => SiteCopier::PARTS, 'role' => $user->groupRole($group)]);
    }

    /** A new site, set up by copying from one already in the group. */
    public function addSite(Request $request, Group $group, SiteCopier $copier)
    {
        $this->can($request, $group, 'owner');
        $d = $request->validate(['name' => 'required|string|max:120', 'town' => 'nullable|string|max:80', 'from' => 'nullable|integer', 'parts' => 'array', 'parts.*' => 'in:' . implode(',', array_keys(SiteCopier::PARTS))]);
        $r = Restaurant::create(['name' => $d['name'], 'town' => $d['town'] ?? null, 'email' => $request->user()->email, 'trial_ends_at' => now()->addDays((int) config('booksuite.trial_days', 14))]);
        $r->group_id = $group->id;
        $r->save();
        $r->users()->attach($request->user()->id, ['role' => 'owner']);
        $from = ! empty($d['from']) ? $group->restaurants()->find($d['from']) : null;
        $parts = $d['parts'] ?? [];
        if (! $from || ! in_array('floor', $parts, true) || ! in_array('hours', $parts, true)) {
            app(Setup::class)->starter($r);
        }
        if ($from && $parts) {
            if (in_array('hours', $parts, true) && ! in_array('floor', $parts, true)) {
                $r->periods()->delete();
            }
            $copier->copy($from, $r->fresh(), $parts);
        }
        \App\Support\Addons::syncGroup($group->id);
        $payer = $r->fresh()->coveringVenue();
        return redirect()->route('group.sites', $group)->with('ok', $r->name . ' is added' . ($from && $parts ? ', copied from ' . $from->name : '') . '. '
            . ($payer ? 'It’s on ' . $payer->name . '’s Pro plan as an extra venue: £' . config('booksuite.extra_venue.month') . ' a month.' : 'It has its own free trial, then its own plan (or £' . config('booksuite.extra_venue.month') . ' a month as an extra venue on a Pro plan).'));
    }

    /** Brings a restaurant you own into the group, or takes one out. */
    public function attach(Request $request, Group $group)
    {
        $this->can($request, $group, 'owner');
        $r = Restaurant::findOrFail((int) $request->input('restaurant'));
        abort_unless($request->user()->can_($r, 'owner') && ! $r->group_id, 403);
        $r->update(['group_id' => $group->id]);
        \App\Support\Addons::syncGroup($group->id);
        return back()->with('ok', $r->name . ' is now part of ' . $group->name . '.');
    }

    public function detach(Request $request, Group $group, Restaurant $restaurant)
    {
        $this->can($request, $group, 'owner');
        abort_unless($restaurant->group_id === $group->id, 404);
        if (! $restaurant->users()->wherePivot('role', 'owner')->exists()) {
            // Keep someone in charge of it: the person taking it out becomes its owner.
            $restaurant->users()->syncWithoutDetaching([$request->user()->id => ['role' => 'owner']]);
        }
        $restaurant->update(['group_id' => null]);
        \App\Support\Addons::syncGroup($group->id);
        return back()->with('ok', $restaurant->name . ' is no longer part of the group. Its owners still have it.');
    }

    public function menus(Request $request, Group $group)
    {
        $this->can($request, $group, 'manager');
        $sites = $group->restaurants()->with('menus')->get();
        return view('group.menus', ['group' => $group, 'sites' => $sites, 'role' => $request->user()->groupRole($group)]);
    }

    public function copyMenu(Request $request, Group $group, SiteCopier $copier)
    {
        $this->can($request, $group, 'manager');
        $d = $request->validate(['menu' => 'required|integer', 'to' => 'required|array|min:1', 'to.*' => 'integer', 'mode' => 'required|in:add,replace']);
        $menu = \App\Models\Menu::whereIn('restaurant_id', $group->restaurants()->pluck('id'))->findOrFail($d['menu']);
        $targets = $group->restaurants()->whereIn('id', $d['to'])->where('id', '!=', $menu->restaurant_id)->get();
        foreach ($targets as $t) {
            $copier->menu($menu, $t, $d['mode'] === 'replace');
        }
        return back()->with('ok', '“' . $menu->name . '” ' . ($d['mode'] === 'replace' ? 'updated' : 'copied') . ' at ' . $targets->pluck('name')->implode(', ') . '.');
    }

    public function team(Request $request, Group $group)
    {
        $this->can($request, $group, 'manager');
        return view('group.team', ['group' => $group, 'people' => $group->users, 'role' => $request->user()->groupRole($group)]);
    }

    public function invite(Request $request, Group $group, Notifier $notify)
    {
        $this->can($request, $group, 'owner');
        $d = $request->validate(['name' => 'required|string|max:120', 'email' => 'required|email|max:190', 'role' => 'required|in:manager,owner']);
        $email = strtolower($d['email']);
        $user = User::where('email', $email)->first();
        $new = ! $user;
        if ($new) {
            $user = User::create(['name' => $d['name'], 'email' => $email, 'password' => Str::random(40)]);
        }
        $group->users()->syncWithoutDetaching([$user->id => ['role' => $d['role']]]);
        $link = $new ? route('password.reset', ['token' => Password::createToken($user), 'email' => $email]) : route('login');
        $first = $group->restaurants()->first();
        $notify->mail($email, "You’ve been added to {$group->name} on BookSuite", 'mail.invite', [
            'r' => $first ?? new Restaurant(['name' => $group->name]), 'by' => $request->user(), 'link' => $link, 'new' => $new, 'role' => $d['role'],
        ]);
        return back()->with('ok', $d['name'] . ' can now work in every restaurant in the group. We’ve emailed them ' . ($new ? 'a link to set their password.' : 'to let them know.'));
    }

    public function role(Request $request, Group $group, User $user)
    {
        $this->can($request, $group, 'owner');
        $role = $request->validate(['role' => 'required|in:manager,owner,remove'])['role'];
        $owners = $group->users()->wherePivot('role', 'owner')->count();
        if ($user->groupRole($group) === 'owner' && $role !== 'owner' && $owners < 2) {
            return back()->withErrors(['role' => 'A group must always have at least one owner.']);
        }
        if ($role === 'remove') {
            $group->users()->detach($user->id);
            return back()->with('ok', $user->name . ' has been taken off the group.');
        }
        $group->users()->updateExistingPivot($user->id, ['role' => $role]);
        return back()->with('ok', $user->name . ' is now a group ' . $role . '.');
    }

    public function rename(Request $request, Group $group)
    {
        $this->can($request, $group, 'owner');
        $group->update($request->validate(['name' => 'required|string|max:120']));
        return back()->with('ok', 'Saved.');
    }

    // ------------------------------------------------------------------

    private function can(Request $request, Group $group, string $need): void
    {
        $role = $request->user()->groupRole($group);
        abort_unless($role && ($need === 'manager' || $role === 'owner'), 403, 'You don’t have access to this group.');
    }

    private function date(?string $d): ?CarbonImmutable
    {
        try {
            return $d ? CarbonImmutable::createFromFormat('!Y-m-d', $d, 'UTC') : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** One restaurant over some days (inclusive). Bookings use wall-clock dates; money uses the restaurant's own day. */
    private function figures(Restaurant $r, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $wFrom = $from->startOfDay();
        $wTo = $to->endOfDay();
        $bookings = $r->bookings()->whereBetween('starts_at', [$wFrom, $wTo])->whereNotIn('status', ['cancelled', 'expired', 'pending'])->get(['status', 'party']);
        $tz = $r->timezone ?: 'Europe/London';
        $rFrom = CarbonImmutable::parse($from->format('Y-m-d') . ' 00:00:00', $tz)->utc();
        $rTo = CarbonImmutable::parse($to->format('Y-m-d') . ' 23:59:59', $tz)->utc();
        $pays = CheckPayment::where('status', 'done')->whereBetween('created_at', [$rFrom, $rTo])->whereHas('check', fn ($q) => $q->where('restaurant_id', $r->id));
        $till = (int) (clone $pays)->sum('amount_pence');
        $bills = (int) $r->checks()->where('status', 'paid')->whereBetween('closed_at', [$rFrom, $rTo])->count();
        $orders = $r->orders()->whereBetween('created_at', [$rFrom, $rTo])->whereNotIn('status', ['pending_payment', 'cancelled']);
        $ordersN = (clone $orders)->count();
        $ordersP = (int) (clone $orders)->sum('total_pence');
        $covers = (int) $bookings->where('status', '!=', 'no_show')->sum('party');
        $billCovers = (int) $r->checks()->where('status', 'paid')->whereBetween('closed_at', [$rFrom, $rTo])->sum('covers');
        $total = $till + $ordersP;
        $isToday = $from->equalTo($to) && $from->format('Y-m-d') === $r->wallNow()->format('Y-m-d');
        return [
            'bookings' => $bookings->where('status', '!=', 'no_show')->count(),
            'covers' => $covers,
            'noshows' => $bookings->where('status', 'no_show')->count(),
            'till' => $till, 'bills' => $bills, 'orders' => $ordersN, 'ordersPence' => $ordersP, 'total' => $total,
            'perCover' => ($billCovers ?: $covers) ? (int) round($till / max(1, $billCovers ?: $covers)) : null,
            'seated' => $isToday ? $r->bookings()->where('status', 'seated')->sum('party') : null,
            'openBills' => $isToday ? $r->checks()->where('status', 'open')->count() : null,
        ];
    }

    private function totals($rows): array
    {
        $t = [];
        foreach (['bookings', 'covers', 'noshows', 'till', 'bills', 'orders', 'ordersPence', 'total', 'seated', 'openBills'] as $k) {
            $t[$k] = (int) $rows->sum($k);
        }
        // Money can't be added across currencies: a group with sites in pounds and euros gets a total for each.
        $t['byCurrency'] = $rows->groupBy(fn ($x) => \App\Support\Region::currency($x['r']))->map(fn ($g) => [
            'r' => $g->first()['r'], 'till' => (int) $g->sum('till'), 'ordersPence' => (int) $g->sum('ordersPence'), 'total' => (int) $g->sum('total'),
        ])->all();
        return $t;
    }
}
