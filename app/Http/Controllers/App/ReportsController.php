<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Restaurant;
use Illuminate\Http\Request;

/** Covers, no-shows, where bookings come from and the busiest times. */
class ReportsController extends Controller
{
    public const RANGES = [7 => 'Last 7 days', 30 => 'Last 30 days', 90 => 'Last 90 days', 365 => 'Last 12 months'];

    public function index(Request $request, Restaurant $restaurant)
    {
        $days = (int) $request->query('days', 30);
        $days = array_key_exists($days, self::RANGES) ? $days : 30;
        $to = $restaurant->wallNow()->startOfDay()->addDay();
        $from = $to->subDays($days);
        $all = Booking::where('restaurant_id', $restaurant->id)->where('starts_at', '>=', $from)->where('starts_at', '<', $to)->get();
        $prev = Booking::where('restaurant_id', $restaurant->id)->where('starts_at', '>=', $from->subDays($days))->where('starts_at', '<', $from)
            ->whereIn('status', ['confirmed', 'arrived', 'seated', 'completed'])->sum('party');

        $real = $all->whereIn('status', ['confirmed', 'arrived', 'seated', 'completed', 'no_show']);
        $came = $all->whereIn('status', ['arrived', 'seated', 'completed', 'confirmed']);
        $noShows = $all->where('status', 'no_show');
        $cancelled = $all->where('status', 'cancelled');

        $sources = [];
        foreach (Booking::SOURCES as $key => $label) {
            $n = $real->where('source', $key)->count();
            if ($n) {
                $sources[] = ['label' => $label, 'n' => $n, 'covers' => $real->where('source', $key)->sum('party')];
            }
        }
        $weekdays = [];
        foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $i => $name) {
            $weekdays[] = ['label' => $name, 'covers' => $came->filter(fn ($b) => $b->starts_at->isoWeekday() === $i + 1)->sum('party')];
        }
        $hours = [];
        foreach ($came->groupBy(fn ($b) => $b->starts_at->format('H')) as $h => $list) {
            $hours[(int) $h] = $list->sum('party');
        }
        ksort($hours);
        $hours = collect($hours)->map(fn ($c, $h) => ['label' => sprintf('%02d:00', $h), 'covers' => $c])->values()->all();
        $parties = $came->groupBy(fn ($b) => $b->party >= 7 ? '7+' : (string) $b->party)->map->count()->sortKeys();

        return view('app.reports', [
            'days' => $days,
            'ranges' => self::RANGES,
            'from' => $from,
            'to' => $to->subDay(),
            'stats' => [
                'bookings' => $real->count(),
                'covers' => $came->sum('party'),
                'prevCovers' => (int) $prev,
                'avgParty' => $came->count() ? round($came->sum('party') / $came->count(), 1) : 0,
                'noShowRate' => $real->count() ? round($noShows->count() / $real->count() * 100, 1) : 0,
                'noShows' => $noShows->count(),
                'cancelled' => $cancelled->count(),
                'online' => $real->whereIn('source', \App\Models\Booking::ONLINE)->count(),
                'deposits' => $all->where('paid', 'paid')->sum('deposit_pence') + $all->where('paid', 'kept')->sum('deposit_pence'),
            ],
            'sources' => $sources,
            'weekdays' => $weekdays,
            'hours' => $hours,
            'parties' => $parties,
        ]);
    }
}
