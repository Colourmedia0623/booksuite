<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\PosStaff;
use App\Models\Restaurant;
use App\Models\StaffAbsence;
use Illuminate\Http\Request;

/** The team: contact details, availability and time off. Managers only, as this is personal information. */
class StaffController extends Controller
{
    public function index(Restaurant $restaurant)
    {
        $all = PosStaff::where('restaurant_id', $restaurant->id)->with('therapist')->orderByDesc('active')->orderBy('name')->get();
        $area = array_key_exists((string) request('area'), PosStaff::AREAS) ? request('area') : null;
        $staff = $area ? $all->where('area', $area) : $all;
        $off = StaffAbsence::where('restaurant_id', $restaurant->id)->where('date_to', '>=', $restaurant->wallNow()->format('Y-m-d'))->orderBy('date_from')->get()->groupBy('staff_id');
        return view('app.staff', ['staff' => $staff, 'all' => $all, 'area' => $area, 'off' => $off, 'areas' => $this->areas($restaurant)]);
    }

    /** The departments this business has: hotel ones with rooms, spa with the spa. */
    private function areas(Restaurant $r): array
    {
        return array_filter(PosStaff::AREAS, fn ($k) => match ($k) {
            'hotel', 'housekeeping' => $r->allows('stays'),
            'spa' => $r->allows('leisure') && in_array('spa', \App\Support\Leisure::enabled($r), true),
            'golf', 'tennis', 'archery', 'club', 'activities', 'salon', 'wellness' => $r->allows('leisure') && in_array($k, \App\Support\Leisure::enabled($r), true),
            default => true,
        }, ARRAY_FILTER_USE_KEY);
    }

    private function details(Request $request): array
    {
        $d = $request->validate([
            'name' => 'required|string|max:60', 'job' => 'nullable|string|max:40', 'area' => 'nullable|in:' . implode(',', array_keys(PosStaff::AREAS)), 'phone' => 'nullable|string|max:40', 'email' => 'nullable|email|max:190',
            'emergency_name' => 'nullable|string|max:120', 'emergency_phone' => 'nullable|string|max:40', 'start_date' => 'nullable|date',
            'hourly' => 'nullable|numeric|min:0|max:500', 'notes' => 'nullable|string|max:2000', 'in_tips' => 'nullable|boolean', 'active' => 'nullable|boolean',
            'avail' => 'nullable|array', 'avail.*.mode' => 'nullable|in:any,between,off', 'avail.*.from' => 'nullable|date_format:H:i', 'avail.*.to' => 'nullable|date_format:H:i',
        ]);
        $avail = [];
        foreach (PosStaff::DAYS as $n => $_) {
            $a = $d['avail'][$n] ?? [];
            if (($a['mode'] ?? 'any') === 'off') { $avail[$n] = ['off' => true]; }
            elseif (($a['mode'] ?? 'any') === 'between' && ! empty($a['from']) && ! empty($a['to'])) { $avail[$n] = ['from' => $a['from'], 'to' => $a['to']]; }
        }
        return [
            'name' => trim($d['name']), 'job' => ($d['job'] ?? null) ? trim($d['job']) : null, 'area' => $d['area'] ?? null, 'phone' => $d['phone'] ?? null, 'email' => $d['email'] ?? null,
            'emergency_name' => $d['emergency_name'] ?? null, 'emergency_phone' => $d['emergency_phone'] ?? null, 'start_date' => $d['start_date'] ?? null,
            'hourly_pence' => isset($d['hourly']) && $d['hourly'] !== '' ? (int) round($d['hourly'] * 100) : null, 'notes' => $d['notes'] ?? null,
            'in_tips' => (bool) ($d['in_tips'] ?? false), 'availability' => $avail ?: null,
        ] + ($request->has('active_set') ? ['active' => (bool) ($d['active'] ?? false)] : []);
    }

    public function store(Request $request, Restaurant $restaurant)
    {
        $p = new PosStaff();
        $p->forceFill($this->details($request) + ['role' => 'staff', 'active' => true, 'till' => false]);
        $p->restaurant_id = $restaurant->id;
        $p->pin_hash = '';
        $p->save();
        if ($restaurant->allows('leisure') && $request->boolean('therapist')) {
            $p->syncTherapist(true);
        }
        return redirect()->route('app.staff.show', [$restaurant, $p])->with('ok', $p->name . ' added. Add their availability, and give them a till PIN in Till → Staff if they’ll use the till.');
    }

    public function show(Restaurant $restaurant, PosStaff $staff)
    {
        abort_unless($staff->restaurant_id === $restaurant->id, 404);
        return view('app.staff-edit', ['p' => $staff->load('therapist'), 'areas' => $this->areas($restaurant), 'off' => $staff->absences()->orderByDesc('date_from')->limit(40)->get()]);
    }

    public function update(Request $request, Restaurant $restaurant, PosStaff $staff)
    {
        abort_unless($staff->restaurant_id === $restaurant->id, 404);
        $staff->forceFill($this->details($request))->save();
        if ($restaurant->allows('leisure') && ($request->has('therapist_set') || $staff->therapist)) {
            $staff->syncTherapist($request->has('therapist_set') ? $request->boolean('therapist') : $staff->isTherapist());
        }
        return back()->with('ok', 'Saved.');
    }

    public function addOff(Request $request, Restaurant $restaurant, PosStaff $staff)
    {
        abort_unless($staff->restaurant_id === $restaurant->id, 404);
        $d = $request->validate(['date_from' => 'required|date', 'date_to' => 'nullable|date|after_or_equal:date_from', 'reason' => 'required|in:' . implode(',', array_keys(StaffAbsence::REASONS)), 'note' => 'nullable|string|max:120']);
        $a = new StaffAbsence(['staff_id' => $staff->id, 'date_from' => $d['date_from'], 'date_to' => $d['date_to'] ?? $d['date_from'], 'reason' => $d['reason'], 'note' => $d['note'] ?? null]);
        $a->restaurant_id = $restaurant->id;
        $a->save();
        return back()->with('ok', 'Time off added. It shows on the rota.');
    }

    public function deleteOff(Restaurant $restaurant, StaffAbsence $absence)
    {
        abort_unless($absence->restaurant_id === $restaurant->id, 404);
        $absence->delete();
        return back()->with('ok', 'Time off removed.');
    }
}
