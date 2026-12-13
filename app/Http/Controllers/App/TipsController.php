<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\Tip;
use App\Models\TipShare;
use App\Services\TipShares;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Tips and service charge: settings, what's come in, and sharing it out to the staff on the rota. */
class TipsController extends Controller
{
    public const POLICY = "How we share tips and service charge\n\nEvery penny of tips and service charge goes to our team. We don't keep any of it and we don't take card fees out of it.\n\nWhat's covered: tips left by card (on a card machine, with the bill on a guest's phone, on online orders and on our tip page) and any service charge on bills. Cash tips handed straight to a team member are theirs to keep.\n\nHow it's shared: each day's tips and service charge are shared between everyone who worked that day, in proportion to the hours they worked, as shown on the rota. A tip a guest gives to a named person goes to that person in full.\n\nWhen it's paid: with wages, no later than the end of the month after the month the tip was paid.\n\nRecords: we keep a record of all tips and how they were shared for at least three years. You can ask to see the record of your own tips at any time.\n\nQuestions or concerns: speak to the manager. We review this policy with the team at least every three years.";

    public function index(Request $request, Restaurant $restaurant, TipShares $calc)
    {
        $wall = $restaurant->wallNow();
        $weekFrom = $wall->startOfWeek(\App\Support\Region::weekStart($restaurant))->format('Y-m-d');
        $week = $calc->calculate($restaurant, $weekFrom, $wall->format('Y-m-d'), 'hours');
        $lastFrom = $wall->startOfWeek(\App\Support\Region::weekStart($restaurant))->subWeek();
        return view('app.tips', [
            's' => $restaurant->allSettings(), 'stripeReady' => $restaurant->takesOrderPayments(), 'week' => $week,
            'tips' => Tip::where('restaurant_id', $restaurant->id)->where('status', 'paid')->latest('paid_at')->limit(30)->get(),
            'shares' => TipShare::where('restaurant_id', $restaurant->id)->latest('date_from')->limit(20)->get(),
            'defaultFrom' => $lastFrom->format('Y-m-d'), 'defaultTo' => $lastFrom->addDays(6)->format('Y-m-d'),
            'policyTemplate' => self::POLICY,
        ]);
    }

    public function settings(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate([
            'tips_on' => 'nullable|boolean', 'tips_staff' => 'nullable|boolean',
            'tips_presets' => 'nullable|string|max:40', 'tips_amounts' => 'nullable|string|max:40', 'tips_thanks' => 'nullable|string|max:200',
            'tips_policy' => 'nullable|string|max:6000',
            'service_on' => 'nullable|boolean', 'service_percent' => 'nullable|numeric|min:0|max:25', 'service_min_party' => 'nullable|integer|min:0|max:50', 'service_optional' => 'nullable|boolean',
        ]);
        $restaurant->settings = array_merge($restaurant->settings ?? [], [
            'tips_on' => (bool) ($d['tips_on'] ?? false), 'tips_staff' => (bool) ($d['tips_staff'] ?? false),
            'tips_presets' => (string) ($d['tips_presets'] ?? '10, 12.5, 15'), 'tips_amounts' => (string) ($d['tips_amounts'] ?? '2, 5, 10'),
            'tips_thanks' => trim((string) ($d['tips_thanks'] ?? '')), 'tips_policy' => trim((string) ($d['tips_policy'] ?? '')),
            'service_on' => (bool) ($d['service_on'] ?? false), 'service_percent' => round((float) ($d['service_percent'] ?? 12.5), 2),
            'service_min_party' => (int) ($d['service_min_party'] ?? 0), 'service_optional' => (bool) ($d['service_optional'] ?? false),
        ]);
        $restaurant->save();
        return back()->with('ok', 'Tips and service charge saved.');
    }

    private function range(Request $request): array
    {
        $d = $request->validate(['from' => 'required|date', 'to' => 'required|date|after_or_equal:from', 'method' => 'required|in:hours,equal']);
        if (CarbonImmutable::parse($d['from'])->diffInDays(CarbonImmutable::parse($d['to'])) > 62) {
            throw ValidationException::withMessages(['to' => 'Share out up to two months at a time.']);
        }
        return $d;
    }

    public function preview(Request $request, Restaurant $restaurant, TipShares $calc)
    {
        $d = $this->range($request);
        return view('app.tips-share', ['d' => $d, 'calc' => $calc->calculate($restaurant, $d['from'], $d['to'], $d['method']), 'share' => null,
            'overlap' => $this->overlap($restaurant, $d['from'], $d['to'])]);
    }

    private function overlap(Restaurant $r, string $from, string $to): ?TipShare
    {
        return TipShare::where('restaurant_id', $r->id)->where('date_from', '<=', $to)->where('date_to', '>=', $from)->first();
    }

    public function store(Request $request, Restaurant $restaurant, TipShares $calc)
    {
        $d = $this->range($request);
        if ($o = $this->overlap($restaurant, $d['from'], $d['to'])) {
            throw ValidationException::withMessages(['from' => 'These dates overlap a share-out you’ve already saved (' . $o->date_from->format(\App\Support\Region::fmt('j M')) . '–' . $o->date_to->format(\App\Support\Region::fmt('j M')) . '). Each day can only be shared out once.']);
        }
        $c = $calc->calculate($restaurant, $d['from'], $d['to'], $d['method']);
        $share = new TipShare(['date_from' => $d['from'], 'date_to' => $d['to'], 'method' => $d['method'], 'tips_pence' => $c['totals']['tips'],
            'named_pence' => $c['totals']['named'], 'service_pence' => $c['totals']['service'], 'lines' => $c['people'], 'note' => $request->input('note') ? mb_substr(strip_tags($request->input('note')), 0, 300) : null,
            'created_by' => $request->user()->id]);
        $share->restaurant_id = $restaurant->id;
        $share->save();
        return redirect()->route('app.tips.share', [$restaurant, $share])->with('ok', 'Share-out saved. Pay these amounts with wages, and keep this record.');
    }

    public function show(Restaurant $restaurant, TipShare $share, TipShares $calc)
    {
        abort_unless($share->restaurant_id === $restaurant->id, 404);
        return view('app.tips-share', ['d' => ['from' => $share->date_from->format('Y-m-d'), 'to' => $share->date_to->format('Y-m-d'), 'method' => $share->method],
            'calc' => $calc->calculate($restaurant, $share->date_from->format('Y-m-d'), $share->date_to->format('Y-m-d'), $share->method), 'share' => $share, 'overlap' => null]);
    }

    public function csv(Restaurant $restaurant, TipShare $share)
    {
        abort_unless($share->restaurant_id === $restaurant->id, 404);
        $rows = [['Name', 'Days worked', 'Hours', 'Share of pot (' . \App\Support\Region::currency($restaurant) . ')', 'Tips to them by name (' . \App\Support\Region::currency($restaurant) . ')', 'Total (' . \App\Support\Region::currency($restaurant) . ')']];
        foreach ($share->lines as $l) {
            $rows[] = [$l['name'], $l['days'], $l['hours'], number_format($l['share'] / 100, 2, '.', ''), number_format($l['named'] / 100, 2, '.', ''), number_format($l['total'] / 100, 2, '.', '')];
        }
        $out = fopen('php://temp', 'r+');
        foreach ($rows as $row) { fputcsv($out, $row); }
        rewind($out);
        return response(stream_get_contents($out), 200, ['Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename="tips-' . $share->date_from->format('Y-m-d') . '-to-' . $share->date_to->format('Y-m-d') . '.csv"']);
    }
}
