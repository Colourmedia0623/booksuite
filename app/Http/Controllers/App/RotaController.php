<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\PosStaff;
use App\Models\Restaurant;
use App\Models\Shift;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** The staff rota: a week of shifts. It also decides who shares in each day's tips. */
class RotaController extends Controller
{
    private function monday(?string $week, Restaurant $r): CarbonImmutable
    {
        try {
            $d = $week ? CarbonImmutable::parse($week) : $r->wallNow();
        } catch (\Throwable) {
            $d = $r->wallNow();
        }
        return $d->startOfWeek(\App\Support\Region::weekStart($r))->startOfDay();
    }

    public function index(Request $request, Restaurant $restaurant)
    {
        $mon = $this->monday($request->query('week'), $restaurant);
        $days = collect(range(0, 6))->map(fn ($i) => $mon->addDays($i));
        $staff = PosStaff::where('restaurant_id', $restaurant->id)->where('active', true)->orderByRaw("COALESCE(job, '') = ''")->orderBy('job')->orderBy('name')->get();
        $shifts = Shift::where('restaurant_id', $restaurant->id)->whereBetween('date', [$mon->format('Y-m-d'), $mon->addDays(6)->format('Y-m-d')])->orderBy('starts')->get()
            ->groupBy(fn ($s) => $s->staff_id . '|' . $s->date->format('Y-m-d'));
        $off = [];
        foreach (\App\Models\StaffAbsence::where('restaurant_id', $restaurant->id)->where('date_from', '<=', $mon->addDays(6)->format('Y-m-d'))->where('date_to', '>=', $mon->format('Y-m-d'))->get() as $a) {
            foreach ($days as $day) {
                if ($day->between($a->date_from, $a->date_to->endOfDay())) { $off[$a->staff_id . '|' . $day->format('Y-m-d')] = $a; }
            }
        }
        return view($request->query('print') ? 'app.rota-print' : 'app.rota', ['mon' => $mon, 'days' => $days, 'staff' => $staff, 'shifts' => $shifts, 'off' => $off]);
    }

    public function save(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate(['id' => 'nullable|integer', 'staff_id' => 'required|integer', 'date' => 'required|date', 'starts' => 'required|date_format:H:i',
            'ends' => 'required|date_format:H:i', 'break_minutes' => 'nullable|integer|min:0|max:240', 'note' => 'nullable|string|max:80']);
        abort_unless(PosStaff::where('restaurant_id', $restaurant->id)->whereKey($d['staff_id'])->exists(), 404);
        if ($d['starts'] === $d['ends']) {
            throw ValidationException::withMessages(['ends' => 'The shift needs to end at a different time to when it starts.']);
        }
        $shift = ! empty($d['id']) ? Shift::where('restaurant_id', $restaurant->id)->findOrFail($d['id']) : new Shift();
        $shift->restaurant_id = $restaurant->id;
        $shift->fill(['staff_id' => $d['staff_id'], 'date' => $d['date'], 'starts' => $d['starts'], 'ends' => $d['ends'], 'break_minutes' => (int) ($d['break_minutes'] ?? 0), 'note' => $d['note'] ?? null])->save();
        return $request->wantsJson() ? response()->json(['ok' => true, 'id' => $shift->id, 'label' => $shift->label(), 'hours' => $shift->hours()]) : back()->with('ok', 'Shift saved.');
    }

    public function delete(Request $request, Restaurant $restaurant)
    {
        Shift::where('restaurant_id', $restaurant->id)->whereKey((int) $request->input('id'))->delete();
        return $request->wantsJson() ? response()->json(['ok' => true]) : back();
    }

    /** Copy last week's shifts into this week, leaving any shifts already here alone. */
    public function copy(Request $request, Restaurant $restaurant)
    {
        $mon = $this->monday($request->input('week'), $restaurant);
        $prev = Shift::where('restaurant_id', $restaurant->id)->whereBetween('date', [$mon->subWeek()->format('Y-m-d'), $mon->subDay()->format('Y-m-d')])->get();
        $have = Shift::where('restaurant_id', $restaurant->id)->whereBetween('date', [$mon->format('Y-m-d'), $mon->addDays(6)->format('Y-m-d')])->get()
            ->map(fn ($s) => $s->staff_id . '|' . $s->date->format('Y-m-d'))->all();
        $n = 0;
        foreach ($prev as $s) {
            $date = $s->date->addWeek()->format('Y-m-d');
            if (in_array($s->staff_id . '|' . $date, $have, true)) { continue; }
            $copy = $s->replicate();
            $copy->date = $date;
            $copy->save();
            $n++;
        }
        return back()->with('ok', $n ? $n . ' shift' . ($n === 1 ? '' : 's') . ' copied from last week.' : 'Nothing to copy: last week has no shifts that aren’t already here.');
    }
}
