<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\Stay;
use App\Models\StayJob;
use App\Models\StayUnit;
use App\Services\StayCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * Running holiday lets day to day: the listing sites each property's calendar is shared with, the changeover
 * schedule for cleaners, and jobs reported at the properties.
 */
class LetsOpsController extends Controller
{
    /** Listing sites: each property's calendar link, the sites' calendars brought in, and when they last synced. */
    public function channels(Restaurant $restaurant)
    {
        $types = $restaurant->stayTypes()->orderBy('sort')->orderBy('name')->with(['units' => fn ($q) => $q->orderBy('sort')->orderBy('id')])->get();
        return view('app.lets.channels', ['types' => $types, 'channex' => \App\Support\Channex::on($restaurant), 'channexReady' => \App\Support\Channex::ready()]);
    }

    public function channelsSave(Request $request, Restaurant $restaurant, StayUnit $unit, StayCalendar $cal)
    {
        abort_unless($unit->restaurant_id === $restaurant->id, 404);
        $d = $request->validate(['imports' => 'nullable|array|max:6', 'imports.*.name' => 'nullable|string|max:50', 'imports.*.url' => 'nullable|url|max:600']);
        $imports = collect($d['imports'] ?? [])->filter(fn ($x) => ! empty($x['url']) && preg_match('#^https://#i', $x['url']))
            ->map(fn ($x) => ['name' => trim($x['name'] ?? ''), 'url' => trim($x['url'])])->values()->all();
        $unit->update(['ical_imports' => $imports]);
        $problem = $imports ? $cal->import($unit->fresh()) : null;
        return back()->with('ok', $unit->name . ': ' . ($imports ? ($problem ? 'saved, with a problem: ' . $problem : 'saved and synced.') : 'saved.'));
    }

    /** Changeovers: who leaves and who arrives, day by day, for the cleaners. */
    public function changeovers(Request $request, Restaurant $restaurant)
    {
        $today = CarbonImmutable::createFromFormat('!Y-m-d', $restaurant->wallNow()->format('Y-m-d'), 'UTC');
        $from = $request->filled('from') && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('from')) ? CarbonImmutable::createFromFormat('!Y-m-d', $request->query('from'), 'UTC') : $today;
        $days = max(1, min(31, (int) $request->query('days', 14)));
        return view('app.lets.changeovers', ['today' => $today, 'from' => $from, 'days' => $days, 'plan' => self::plan($restaurant, $from, $days), 'print' => $request->boolean('print')]);
    }

    /**
     * The changeover plan: [date => [unit_id => ['unit', 'type', 'out' => stay|null, 'in' => stay|null]]], only days with something on.
     * Used by the page, the printout and the cleaners' morning email.
     */
    public static function plan(Restaurant $r, CarbonImmutable $from, int $days): array
    {
        $to = $from->addDays($days);
        $stays = Stay::where('restaurant_id', $r->id)->whereIn('status', array_merge(Stay::HOLDING, ['checked_out']))
            ->where(fn ($q) => $q->whereBetween('arrival', [$from->format('Y-m-d'), $to->subDay()->format('Y-m-d')])->orWhereBetween('departure', [$from->format('Y-m-d'), $to->subDay()->format('Y-m-d')]))
            ->with('type', 'unit')->orderBy('arrival')->get();
        $plan = [];
        foreach ($stays as $s) {
            $uid = $s->stay_unit_id ?: 't' . $s->stay_type_id;
            foreach (['out' => $s->departure, 'in' => $s->arrival] as $k => $day) {
                if ($day->gte($from) && $day->lt($to)) {
                    $plan[$day->format('Y-m-d')][$uid] ??= ['unit' => $s->unit, 'type' => $s->type, 'out' => null, 'in' => null];
                    $plan[$day->format('Y-m-d')][$uid][$k] = $s;
                }
            }
        }
        ksort($plan);
        return $plan;
    }

    /** Jobs at the properties: reported by owners or staff, and done. */
    public function jobs(Request $request, Restaurant $restaurant)
    {
        $show = $request->query('show') === 'done' ? 'done' : 'open';
        $jobs = StayJob::where('restaurant_id', $restaurant->id)->when($show === 'done', fn ($q) => $q->where('status', 'done'), fn ($q) => $q->where('status', '!=', 'done'))
            ->with('type', 'owner')->orderByRaw("FIELD(urgency, 'now', 'soon', 'when')")->latest()->limit(200)->get();
        return view('app.lets.jobs', ['jobs' => $jobs, 'show' => $show, 'types' => $restaurant->stayTypes()->orderBy('name')->get(['id', 'name'])]);
    }

    public function jobAdd(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate(['type' => 'nullable|integer', 'title' => 'required|string|max:120', 'body' => 'nullable|string|max:3000', 'urgency' => 'required|in:now,soon,when']);
        $j = new StayJob(['stay_type_id' => $d['type'] ? $restaurant->stayTypes()->findOrFail((int) $d['type'])->id : null, 'title' => $d['title'], 'body' => $d['body'] ?? null, 'urgency' => $d['urgency']]);
        $j->restaurant_id = $restaurant->id;
        $j->save();
        return back()->with('ok', __('Job added.'));
    }

    public function jobSave(Request $request, Restaurant $restaurant, StayJob $job)
    {
        abort_unless($job->restaurant_id === $restaurant->id, 404);
        $d = $request->validate(['status' => 'nullable|in:open,doing,done', 'reply' => 'nullable|string|max:2000']);
        if (isset($d['status'])) {
            $job->status = $d['status'];
            $job->done_at = $d['status'] === 'done' ? now() : null;
        }
        if ($request->has('reply')) {
            $job->reply = trim((string) $d['reply']) ?: null;
        }
        $job->save();
        return back()->with('ok', __('Saved.'));
    }
}
