<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Guest;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\Restaurant;
use App\Services\Memberships;
use App\Support\Leisure;
use Illuminate\Http\Request;

/** Members: who's in, renewals coming up, overdue payments, plans, and each member's account. */
class MembersController extends Controller
{
    public const TABS = ['active' => 'Active', 'renewing' => 'Renewing in 30 days', 'overdue' => 'Payment overdue', 'pending' => 'Not paid yet', 'lapsed' => 'Lapsed', 'cancelled' => 'Cancelled', 'all' => 'Everyone'];

    public function __construct(private Memberships $members) {}

    public function index(Request $request, Restaurant $restaurant)
    {
        $today = $restaurant->wallNow()->startOfDay();
        $tab = array_key_exists($request->query('tab'), self::TABS) ? $request->query('tab') : 'active';
        $base = fn () => Membership::where('restaurant_id', $restaurant->id)->with('plan', 'guest');
        $q = $base();
        match ($tab) {
            'active' => $q->whereIn('status', ['active', 'past_due']),
            'renewing' => $q->whereIn('status', ['active', 'past_due'])->whereBetween('renews_on', [$today, $today->addDays(30)]),
            'overdue' => $q->where('status', 'past_due'),
            'pending', 'lapsed', 'cancelled' => $q->where('status', $tab),
            default => null,
        };
        if ($s = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->where('number', 'like', "%$s%")->orWhereHas('guest', fn ($g) => $g->where('name', 'like', "%$s%")->orWhere('email', 'like', "%$s%")->orWhere('phone', 'like', "%$s%")));
        }
        $plan = (int) $request->query('plan');
        $list = $q->when($plan, fn ($x) => $x->where('membership_plan_id', $plan))->orderBy($tab === 'renewing' ? 'renews_on' : 'id', $tab === 'renewing' ? 'asc' : 'desc')->paginate(50)->withQueryString();
        $live = $base()->whereIn('status', ['active', 'past_due'])->get();
        $monthly = $live->sum(fn ($m) => $m->plan?->period === 'year' ? $m->price_pence / 12 : $m->price_pence);
        $counts = [];
        foreach (array_keys(self::TABS) as $k) {
            $c = $base();
            match ($k) {
                'active' => $c->whereIn('status', ['active', 'past_due']),
                'renewing' => $c->whereIn('status', ['active', 'past_due'])->whereBetween('renews_on', [$today, $today->addDays(30)]),
                'overdue' => $c->where('status', 'past_due'),
                'pending', 'lapsed', 'cancelled' => $c->where('status', $k),
                default => null,
            };
            $counts[$k] = $c->count();
        }
        return view('app.members.index', ['tab' => $tab, 'list' => $list, 'counts' => $counts, 'plans' => $restaurant->membershipPlans()->get(), 'plan' => $plan,
            'stats' => ['members' => $live->count(), 'monthly' => (int) round($monthly), 'joined' => $base()->where('starts_on', '>=', $today->subDays(30))->count(),
                'left' => $base()->whereIn('status', ['lapsed', 'cancelled'])->where('updated_at', '>=', now()->subDays(30))->count()]]);
    }

    public function show(Restaurant $restaurant, Membership $membership)
    {
        abort_unless($membership->restaurant_id === $restaurant->id, 404);
        $membership->load('plan', 'guest', 'payments');
        $g = $membership->guest;
        $visits = \App\Models\SpaAppointment::where('restaurant_id', $restaurant->id)->where(fn ($q) => $q->where('guest_id', $g->id)->orWhere('membership_id', $membership->id))->with('service')->orderByDesc('starts_at')->limit(20)->get();
        $history = $g->memberships()->where('restaurant_id', $restaurant->id)->whereKeyNot($membership->id)->with('plan', 'payments')->get();
        $tables = $g->bookings()->where('restaurant_id', $restaurant->id)->limit(15)->get();
        $stays = $restaurant->allows('stays') ? $g->stays()->where('restaurant_id', $restaurant->id)->with('unit')->limit(10)->get() : collect();
        $since = collect([$g->created_at, $g->memberships()->min('starts_on') ? \Carbon\Carbon::parse($g->memberships()->min('starts_on')) : null, $tables->last()?->starts_at])->filter()->min();
        return view('app.members.show', ['m' => $membership, 'g' => $g, 'visits' => $visits, 'history' => $history, 'tables' => $tables, 'stays' => $stays, 'since' => $since,
            'allPayments' => \App\Models\MembershipPayment::whereIn('membership_id', $g->memberships()->where('restaurant_id', $restaurant->id)->pluck('id'))->with('membership.plan')->orderByDesc('id')->get(),
            'plans' => $restaurant->membershipPlans()->where('active', true)->get(),
            'online' => $restaurant->connect_ready && app(\App\Services\Payments::class)->enabled($restaurant)]);
    }

    /** Add a member: someone who's booked before, or someone new. */
    public function store(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate(['name' => 'required|string|max:120', 'email' => 'required|email|max:190', 'phone' => 'nullable|string|max:40',
            'plan_id' => 'required|integer', 'pay' => 'required|in:card,link,staff', 'paid_now' => 'nullable|boolean', 'amount' => 'nullable|numeric|min:0|max:100000',
            'method' => 'nullable|in:card,cash,bank,other', 'send_link' => 'nullable|boolean']);
        $plan = $restaurant->membershipPlans()->findOrFail((int) $d['plan_id']);
        $g = Guest::match($restaurant, $d['name'], $d['email'], $d['phone'] ?? null);
        $paid = $request->boolean('paid_now') ? ['amount' => (int) round(((float) ($d['amount'] ?? (($plan->price_pence + $plan->joining_pence) / 100))) * 100), 'method' => $d['method'] ?? 'card', 'note' => 'Joined at reception'] : null;
        $m = $this->members->join($restaurant, $g, $plan, $d['pay'], $paid, auth()->id());
        if (! $paid && $request->boolean('send_link') && in_array($d['pay'], ['card', 'link'], true)) {
            $this->sendLink($restaurant, $m);
        }
        return redirect()->route('app.members.show', [$restaurant, $m])->with('ok', $g->name . ' added' . ($paid ? ' and active.' : ($request->boolean('send_link') ? '. We’ve emailed them a link to pay.' : '. Waiting for their first payment.')));
    }

    /** Emails the member a link to their account to pay (join, or renew). */
    private function sendLink(Restaurant $r, Membership $m): void
    {
        app(\App\Services\Notifier::class)->mail($m->guest->email, ($m->status === 'pending' ? 'Finish joining ' : 'Renew your ') . $m->plan->name . ' at ' . $r->name, 'mail.member', ['r' => $r, 'm' => $m, 'kind' => 'renew'], $r->setting('notify_email') ?: $r->email);
    }

    public function update(Request $request, Restaurant $restaurant, Membership $membership)
    {
        abort_unless($membership->restaurant_id === $restaurant->id, 404);
        $do = $request->input('do');
        if ($do === 'payment') {
            $d = $request->validate(['amount' => 'required|numeric|min:0|max:100000', 'method' => 'required|in:card,cash,bank,other', 'note' => 'nullable|string|max:200']);
            $this->members->recordPayment($membership->load('plan', 'restaurant', 'guest'), (int) round($d['amount'] * 100), $d['method'], $d['note'] ?? 'Paid at reception', auth()->id());
            return back()->with('ok', 'Payment recorded. Paid up until ' . $membership->fresh()->renews_on->format(\App\Support\Region::fmt('j M Y')) . '.');
        }
        if ($do === 'link') {
            $this->sendLink($restaurant, $membership->load('plan', 'guest'));
            return back()->with('ok', 'Link emailed to ' . $membership->guest->email . '.');
        }
        if ($do === 'cancel') {
            $this->members->cancel($membership, $request->boolean('now'));
            return back()->with('ok', 'Membership cancelled' . ($request->boolean('now') ? '.' : ': it won’t renew.'));
        }
        if ($do === 'restart') {
            $membership->update(['auto_renew' => true, 'cancelled_at' => null, 'status' => in_array($membership->status, ['lapsed', 'cancelled'], true) ? 'pending' : $membership->status]);
            return back()->with('ok', 'Membership set to renew again.');
        }
        $d = $request->validate(['plan_id' => 'required|integer', 'pay_method' => 'required|in:card,link,staff', 'price' => 'required|numeric|min:0|max:100000', 'renews_on' => 'nullable|date', 'notes' => 'nullable|string|max:2000']);
        $plan = $restaurant->membershipPlans()->findOrFail((int) $d['plan_id']);
        $membership->update(['membership_plan_id' => $plan->id, 'pay_method' => $d['pay_method'], 'price_pence' => (int) round($d['price'] * 100), 'notes' => $d['notes'] ?? null]
            + (! empty($d['renews_on']) ? ['renews_on' => $d['renews_on']] : []));
        return back()->with('ok', 'Saved.');
    }

    // ---- Plans -----------------------------------------------------------

    public function plans(Restaurant $restaurant)
    {
        return view('app.members.plans', ['plans' => $restaurant->membershipPlans()->withCount(['memberships as live' => fn ($q) => $q->whereIn('status', ['active', 'past_due'])])->get(),
            'areas' => $restaurant->allows('leisure') ? Leisure::enabled($restaurant) : [],
            'services' => $restaurant->allows('leisure') ? $restaurant->spaServices()->where('active', true)->whereIn('area', Leisure::enabled($restaurant))->orderBy('area')->orderBy('name')->get() : collect()]);
    }

    public function savePlan(Request $request, Restaurant $restaurant, ?MembershipPlan $plan = null)
    {
        abort_if($plan && $plan->restaurant_id !== $restaurant->id, 404);
        $d = $request->validate(['name' => 'required|string|max:100', 'description' => 'nullable|string|max:2000', 'period' => 'required|in:month,year', 'price' => 'required|numeric|min:0|max:100000',
            'joining' => 'nullable|numeric|min:0|max:100000', 'discount_percent' => 'nullable|integer|min:0|max:100', 'dining_discount' => 'nullable|integer|min:0|max:100',
            'book_ahead_days' => 'nullable|integer|min:1|max:365', 'max_members' => 'nullable|integer|min:1|max:100000', 'areas' => 'nullable|array', 'areas.*' => 'string', 'free' => 'nullable|array', 'free.*' => 'integer', 'sort' => 'nullable|integer|min:0|max:999']);
        $fields = ['name' => $d['name'], 'description' => $d['description'] ?? null, 'period' => $d['period'], 'price_pence' => (int) round($d['price'] * 100),
            'joining_pence' => (int) round(((float) ($d['joining'] ?? 0)) * 100), 'discount_percent' => (int) ($d['discount_percent'] ?? 0), 'dining_discount' => (int) ($d['dining_discount'] ?? 0),
            'book_ahead_days' => $d['book_ahead_days'] ?? null, 'max_members' => $d['max_members'] ?? null, 'sort' => (int) ($d['sort'] ?? 0),
            'areas' => array_values(array_intersect(array_keys(Leisure::AREAS), (array) ($d['areas'] ?? []))),
            'free_services' => array_values(array_map('intval', $restaurant->spaServices()->whereIn('id', (array) ($d['free'] ?? []))->pluck('id')->all())),
            'public' => $request->boolean('public'), 'active' => $request->boolean('active', true)];
        $plan ? $plan->update($fields) : $restaurant->membershipPlans()->create($fields);
        return back()->with('ok', $d['name'] . ' saved.');
    }
}
