<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Restaurant;
use Illuminate\Support\Facades\DB;

/** The business at a glance: sign-ups, trials, paying venues, monthly revenue and accounts that need a nudge. */
class DashboardController extends Controller
{
    public function __invoke()
    {
        $plans = config('booksuite.plans');
        // Which plan and billing period each Stripe price belongs to.
        $priceMap = [];
        foreach ($plans as $key => $p) {
            foreach (array_filter($p['prices'] ?? []) as $period => $id) {
                $priceMap[$id] = ['plan' => $key, 'monthly' => $period === 'year' ? round($p['year'] / 12, 2) : (float) $p['month']];
            }
        }
        $subs = DB::table('subscriptions')->where('type', 'default')
            ->whereIn('stripe_status', ['active', 'trialing', 'past_due'])
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))->get();
        $mrr = 0.0;
        $byPlan = array_fill_keys(array_keys($plans), 0);
        foreach ($subs as $s) {
            $m = $priceMap[$s->stripe_price] ?? ['plan' => 'growth', 'monthly' => (float) $plans['growth']['month']];
            $mrr += $m['monthly'] * max(1, (int) $s->quantity);
            $byPlan[$m['plan']] = ($byPlan[$m['plan']] ?? 0) + 1;
        }
        $payingIds = $subs->pluck('restaurant_id')->unique();
        $lastBooking = Booking::select('restaurant_id', DB::raw('MAX(created_at) as last_at'))->groupBy('restaurant_id')->pluck('last_at', 'restaurant_id');

        $trials = Restaurant::whereNotNull('trial_ends_at')->where('trial_ends_at', '>', now())->whereNotIn('id', $payingIds)->where('comped', false)
            ->withCount('bookings')->orderBy('trial_ends_at')->get();

        $risk = collect();
        foreach ($subs->where('stripe_status', 'past_due') as $s) {
            $risk->push(['r' => Restaurant::find($s->restaurant_id), 'why' => 'Payment failed']);
        }
        foreach (DB::table('subscriptions')->where('type', 'default')->whereNotNull('ends_at')->where('ends_at', '>', now())->get() as $s) {
            $risk->push(['r' => Restaurant::find($s->restaurant_id), 'why' => 'Cancelled, ends ' . \Carbon\Carbon::parse($s->ends_at)->format('j M')]);
        }
        foreach (Restaurant::whereIn('id', $payingIds)->orWhere('comped', true)->get() as $r) {
            $last = $lastBooking[$r->id] ?? null;
            if (! $last || \Carbon\Carbon::parse($last)->lt(now()->subDays(14))) {
                $risk->push(['r' => $r, 'why' => $last ? 'No bookings for ' . \Carbon\Carbon::parse($last)->diffInDays(now(), true) . ' days' : 'No bookings yet']);
            }
        }
        foreach ($trials->filter(fn ($r) => $r->trial_ends_at->lt(now()->addDays(7)) && $r->bookings_count < 3) as $r) {
            $risk->push(['r' => $r, 'why' => 'Trial ends ' . $r->trial_ends_at->format('j M') . ', only ' . $r->bookings_count . ' bookings']);
        }
        $risk = $risk->filter(fn ($x) => $x['r'])->unique(fn ($x) => $x['r']->id . $x['why'])->values();

        // Sign-ups per week for the last 12 weeks.
        $weeks = collect(range(11, 0))->map(function ($i) {
            $from = now()->startOfWeek()->subWeeks($i);
            return ['label' => $from->format('j M'), 'n' => Restaurant::whereBetween('created_at', [$from, $from->copy()->addWeek()])->count()];
        });

        return view('admin.dashboard', [
            'mrr' => $mrr,
            'paying' => $payingIds->count(),
            'byPlan' => $byPlan,
            'plans' => $plans,
            'comped' => Restaurant::where('comped', true)->count(),
            'gdg' => Restaurant::where('source', 'gdg')->count(),
            'trials' => $trials,
            'lapsed' => Restaurant::where('comped', false)->whereNotIn('id', $payingIds)->where(fn ($q) => $q->whereNull('trial_ends_at')->orWhere('trial_ends_at', '<=', now()))->count(),
            'signups7' => Restaurant::where('created_at', '>=', now()->subDays(7))->count(),
            'signups30' => Restaurant::where('created_at', '>=', now()->subDays(30))->count(),
            'total' => Restaurant::count(),
            'live' => Restaurant::where('online_enabled', true)->count(),
            'bookings30' => Booking::where('created_at', '>=', now()->subDays(30))->count(),
            'weeks' => $weeks,
            'risk' => $risk,
            'recent' => Restaurant::latest()->limit(8)->withCount('bookings')->get(),
        ]);
    }
}
