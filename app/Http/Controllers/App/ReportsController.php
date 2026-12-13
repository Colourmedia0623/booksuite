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

    /** Money: takings by how they were paid, sales by department, VAT, and what's still owed. */
    public function money(Request $request, Restaurant $restaurant, \App\Services\MoneyReport $report)
    {
        [$from, $to, $range] = $this->period($request, $restaurant);
        $data = $report->build($restaurant, $from, $to);
        if ($request->query('csv')) {
            $rows = [['Section', 'Line', 'Amount']];
            foreach ($data['takings'] as $src => $ms) { foreach ($ms as $m => $p) { $rows[] = ['Takings: ' . $src, $m, $p / 100]; } }
            foreach ($data['dept'] as $d => $p) { $rows[] = ['Sales', $d, $p / 100]; }
            foreach ($data['vat'] as $rate => $v) { $rows[] = ['VAT ' . $rate . '%', 'Sales incl. VAT', $v['gross'] / 100]; $rows[] = ['VAT ' . $rate . '%', 'VAT', $v['vat'] / 100]; }
            $rows[] = ['Till', 'Tips', $data['tips'] / 100];
            $rows[] = ['Till', 'Discounts', $data['discounts'] / 100];
            foreach ($data['owed'] as $k => $p) { $rows[] = ['Still owed', $k, $p / 100]; }
            $out = fopen('php://temp', 'r+');
            foreach ($rows as $row) { fputcsv($out, $row); }
            rewind($out);
            return response(stream_get_contents($out), 200, ['Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename="money-' . $from->format('Y-m-d') . '-to-' . $to->format('Y-m-d') . '.csv"']);
        }
        return view('app.reports-money', ['from' => $from, 'to' => $to, 'range' => $range, 'm' => $data]);
    }

    /** Printable lists: the spa day, arrivals, departures, who's in and housekeeping. */
    public function lists(Request $request, Restaurant $restaurant)
    {
        $day = $restaurant->wallNow()->startOfDay();
        try { $day = $request->query('day') ? \Carbon\CarbonImmutable::createFromFormat('!Y-m-d', $request->query('day'), 'UTC') : $day; } catch (\Throwable) {}
        return view('app.reports-lists', ['day' => $day]);
    }

    public const PERIODS = ['today' => 'Today', 'yesterday' => 'Yesterday', 'week' => 'This week', 'lastweek' => 'Last week', 'month' => 'This month', 'lastmonth' => 'Last month', 'year' => 'This year'];

    private function period(Request $request, Restaurant $r): array
    {
        $t = $r->wallNow()->startOfDay();
        $ws = \App\Support\Region::weekStart($r);
        $weekStart = $t->subDays(($t->dayOfWeekIso - $ws + 7) % 7);
        $range = array_key_exists((string) $request->query('range'), self::PERIODS) ? $request->query('range') : ($request->query('from') ? null : 'month');
        [$from, $to] = match ($range) {
            'today' => [$t, $t], 'yesterday' => [$t->subDay(), $t->subDay()],
            'week' => [$weekStart, $t], 'lastweek' => [$weekStart->subWeek(), $weekStart->subDay()],
            'month' => [$t->startOfMonth(), $t], 'lastmonth' => [$t->subMonthNoOverflow()->startOfMonth(), $t->startOfMonth()->subDay()],
            'year' => [$t->startOfYear(), $t],
            default => [null, null],
        };
        if (! $from) {
            try {
                $from = \Carbon\CarbonImmutable::createFromFormat('!Y-m-d', (string) $request->query('from'), 'UTC');
                $to = \Carbon\CarbonImmutable::createFromFormat('!Y-m-d', (string) ($request->query('to') ?: $request->query('from')), 'UTC');
            } catch (\Throwable) {
                [$from, $to, $range] = [$t->startOfMonth(), $t, 'month'];
            }
            if ($from->gt($to)) { [$from, $to] = [$to, $from]; }
            if ($from->diffInDays($to) > 400) { $from = $to->subDays(400); }
        }
        return [$from, $to, $range];
    }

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
