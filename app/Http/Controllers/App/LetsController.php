<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\Stay;
use App\Models\StayType;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** The Holiday lets module: its properties, the way into the rates calendar, and its settings. */
class LetsController extends Controller
{
    /** Holiday properties, not hotel rooms. */
    public static function properties(Restaurant $r)
    {
        return $r->stayTypes()->with(['owner', 'units'])->get()->filter(fn (StayType $t) => ! in_array($t->kind, ['room', 'dorm'], true))->values();
    }

    public function index(Restaurant $restaurant)
    {
        $props = self::properties($restaurant);
        $today = CarbonImmutable::createFromFormat('!Y-m-d', $restaurant->wallNow()->format('Y-m-d'), 'UTC');
        $ids = $props->pluck('id');
        $live = ['confirmed', 'checked_in', 'awaiting_payment'];
        $next = Stay::whereIn('stay_type_id', $ids)->whereIn('status', $live)->where('arrival', '>=', $today->format('Y-m-d'))->orderBy('arrival')->get()->groupBy('stay_type_id')->map->first();
        $now = Stay::whereIn('stay_type_id', $ids)->whereIn('status', ['confirmed', 'checked_in'])->where('arrival', '<=', $today->format('Y-m-d'))->where('departure', '>', $today->format('Y-m-d'))->pluck('stay_type_id')->all();
        $month = Stay::whereIn('stay_type_id', $ids)->whereIn('status', ['confirmed', 'checked_in', 'checked_out'])->where('departure', '>=', $today->startOfMonth()->format('Y-m-d'))->where('departure', '<=', $today->endOfMonth()->format('Y-m-d'));
        return view('app.lets.index', ['props' => $props, 'next' => $next, 'now' => $now, 'today' => $today,
            'stats' => [
                'arriving' => Stay::whereIn('stay_type_id', $ids)->whereIn('status', $live)->whereBetween('arrival', [$today->format('Y-m-d'), $today->addDays(6)->format('Y-m-d')])->count(),
                'ahead' => Stay::whereIn('stay_type_id', $ids)->whereIn('status', $live)->where('arrival', '>=', $today->format('Y-m-d'))->count(),
                'month' => (int) (clone $month)->sum('room_pence'),
                'commission' => (int) (clone $month)->sum('commission_pence'),
                'owners' => $restaurant->stayOwners()->count(),
            ]]);
    }

    /** The rates calendar opens on the first property. */
    public function rates(Restaurant $restaurant)
    {
        $first = self::properties($restaurant)->first();
        return $first ? redirect()->route('app.lets.ratecal', [$restaurant, $first]) : redirect()->route('app.lets.index', $restaurant)->with('ok', 'Add a property first.');
    }

    public function settings(Restaurant $restaurant)
    {
        return view('app.lets.settings');
    }

    public function saveSettings(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate(['owners_commission' => 'required|numeric|min:0|max:100', 'stays_index' => 'required|in:rooms,properties',
            'stays_ahead_days' => 'required|integer|min:30|max:1100', 'lets_balance_days' => 'required|integer|min:0|max:180', 'lets_reminder_days' => 'required|integer|min:0|max:60', 'stays_arrival_days' => 'nullable|integer|min:0|max:60',
            'lets_busy_pct' => 'nullable|integer|min:0|max:100', 'lets_busy_at' => 'nullable|integer|min:30|max:100', 'lets_gap_pct' => 'nullable|integer|min:0|max:80',
            'lets_levy' => 'nullable|numeric|min:0|max:50', 'lets_levy_name' => 'nullable|string|max:40', 'lets_levy_max_nights' => 'nullable|integer|min:1|max:60',
            'lets_cleaner_email' => 'nullable|string|max:400', 'lets_agreement' => 'nullable|string|max:8000']);
        $cleaners = collect(preg_split('/[\s,;]+/', (string) ($d['lets_cleaner_email'] ?? '')))->filter()->unique()->values();
        if ($cleaners->contains(fn ($e) => ! filter_var($e, FILTER_VALIDATE_EMAIL))) {
            return back()->withErrors(['lets_cleaner_email' => __('Check the cleaners’ email addresses.')])->withInput();
        }
        $restaurant->settings = array_merge($restaurant->settings ?? [], ['owners_commission' => (float) $d['owners_commission'], 'stays_index' => $d['stays_index'],
            'stays_ahead_days' => (int) $d['stays_ahead_days'], 'stays_on' => $request->boolean('stays_on'),
            'lets_balance_days' => (int) $d['lets_balance_days'], 'lets_reminder_days' => (int) $d['lets_reminder_days'],
            'stays_arrival_days' => (int) ($d['stays_arrival_days'] ?? 7), 'stays_review_ask' => $request->boolean('stays_review_ask'),
            'lets_busy_pct' => (int) ($d['lets_busy_pct'] ?? 0), 'lets_busy_at' => (int) ($d['lets_busy_at'] ?? 80), 'lets_gap_pct' => (int) ($d['lets_gap_pct'] ?? 0),
            'lets_levy_pence' => (int) round(((float) ($d['lets_levy'] ?? 0)) * 100), 'lets_levy_name' => trim((string) ($d['lets_levy_name'] ?? '')) ?: null,
            'lets_levy_children' => $request->boolean('lets_levy_children'), 'lets_levy_max_nights' => ($d['lets_levy_max_nights'] ?? null) ? (int) $d['lets_levy_max_nights'] : null,
            'lets_cleaner_email' => $cleaners->implode(', ') ?: null, 'lets_agreement' => trim((string) ($d['lets_agreement'] ?? '')) ?: null]);
        $restaurant->settings = array_merge($restaurant->settings ?? [], ['lets_saved' => true]);
        $restaurant->save();
        return back()->with('ok', 'Settings saved.');
    }
}
