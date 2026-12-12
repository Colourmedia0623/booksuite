<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Area;
use App\Models\Restaurant;
use App\Models\Table;
use App\Models\TableCombo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FloorController extends Controller
{
    /** Live floor plan: who is at which table now, who is due next. */
    public function live(Request $request, Restaurant $restaurant)
    {
        return view('app.floor', [
            'areas' => $restaurant->areas()->with('tables')->get(),
            'loose' => $restaurant->tables()->whereNull('area_id')->get(),
            'day' => $restaurant->wallNow()->format('Y-m-d'),
        ]);
    }

    public function edit(Restaurant $restaurant)
    {
        return view('app.floor-edit', [
            'areas' => $restaurant->areas()->with('tables')->get(),
            'allTables' => $restaurant->tables()->get(),
            'combos' => $restaurant->combos()->get(),
        ]);
    }

    /**
     * Saves the whole layout from the editor:
     * {areas: [{id?, key, name, width, height}], tables: [{id?, area, name, min, max, online, shape, x, y, w, h, rotation}]}
     */
    public function save(Request $request, Restaurant $restaurant)
    {
        $data = $request->validate([
            'areas' => 'required|array|min:1|max:20',
            'areas.*.id' => 'nullable|integer',
            'areas.*.key' => 'required|string|max:40',
            'areas.*.name' => 'required|string|max:60',
            'areas.*.width' => 'nullable|integer|min:400|max:4000',
            'areas.*.height' => 'nullable|integer|min:300|max:4000',
            'tables' => 'array|max:300',
            'tables.*.id' => 'nullable|integer',
            'tables.*.area' => 'required|string|max:40',
            'tables.*.name' => 'required|string|max:40',
            'tables.*.min' => 'required|integer|min:1|max:99',
            'tables.*.max' => 'required|integer|min:1|max:99',
            'tables.*.online' => 'boolean',
            'tables.*.shape' => 'in:rect,round,oval,booth',
            'presets' => 'nullable|array|max:30',
            'presets.*.label' => 'required|string|max:40',
            'presets.*.shape' => 'required|in:rect,round,oval,booth',
            'presets.*.w' => 'required|integer|min:30|max:800',
            'presets.*.h' => 'required|integer|min:30|max:800',
            'presets.*.min' => 'required|integer|min:1|max:99',
            'presets.*.max' => 'required|integer|min:1|max:99',
            'tables.*.x' => 'integer|min:0|max:4000',
            'tables.*.y' => 'integer|min:0|max:4000',
            'tables.*.w' => 'integer|min:30|max:800',
            'tables.*.h' => 'integer|min:30|max:800',
            'tables.*.rotation' => 'integer|min:-360|max:360',
        ]);
        $max = $restaurant->limit('tables');
        if ($max !== null && count($data['tables'] ?? []) > $max) {
            return response()->json(['message' => 'Your plan allows up to ' . $max . ' tables. Move to Growth for unlimited tables.'], 422);
        }
        if (array_key_exists('presets', $data)) {
            $restaurant->settings = array_merge($restaurant->settings ?? [], ['table_types' => array_map(fn ($p) => [
                'label' => strip_tags($p['label']), 'shape' => $p['shape'], 'w' => (int) $p['w'], 'h' => (int) $p['h'], 'min' => (int) min($p['min'], $p['max']), 'max' => (int) max($p['min'], $p['max']),
            ], array_values($data['presets'] ?? []))]);
            $restaurant->save();
        }
        DB::transaction(function () use ($data, $restaurant) {
            $areaIds = [];
            foreach ($data['areas'] as $i => $a) {
                $area = ! empty($a['id']) ? $restaurant->areas()->find($a['id']) : null;
                $area ??= new Area(['restaurant_id' => $restaurant->id]);
                $area->restaurant_id = $restaurant->id;
                $area->fill(['name' => $a['name'], 'sort' => $i, 'width' => $a['width'] ?? 1000, 'height' => $a['height'] ?? 640])->save();
                $areaIds[$a['key']] = $area->id;
            }
            $restaurant->areas()->whereNotIn('id', array_values($areaIds))->delete();
            $keep = [];
            foreach ($data['tables'] ?? [] as $i => $t) {
                $table = ! empty($t['id']) ? $restaurant->tables()->find($t['id']) : null;
                $table ??= new Table();
                $table->restaurant_id = $restaurant->id;
                $table->area_id = $areaIds[$t['area']] ?? null;
                $table->fill([
                    'name' => $t['name'], 'min_covers' => min($t['min'], $t['max']), 'max_covers' => max($t['min'], $t['max']),
                    'online' => (bool) ($t['online'] ?? true), 'shape' => $t['shape'] ?? 'rect',
                    'x' => $t['x'] ?? 40, 'y' => $t['y'] ?? 40, 'w' => $t['w'] ?? 80, 'h' => $t['h'] ?? 80, 'rotation' => $t['rotation'] ?? 0, 'sort' => $i,
                ])->save();
                $keep[] = $table->id;
            }
            // Removed tables: bookings keep their history but lose the table.
            $restaurant->tables()->whereNotIn('id', $keep)->delete();
            // Joined-table sets that used a removed table no longer make sense.
            foreach ($restaurant->combos()->get() as $c) {
                if (array_diff($c->ids(), $keep)) {
                    $c->delete();
                }
            }
        });
        return response()->json(['ok' => true, 'message' => 'Floor plan saved.']);
    }

    /** Adds a set of tables that can be pushed together. */
    public function addCombo(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate([
            'tables' => 'required|array|min:2|max:12',
            'tables.*' => 'integer',
            'min' => 'required|integer|min:1|max:99',
            'max' => 'required|integer|min:1|max:200',
            'online' => 'nullable|boolean',
        ], ['tables.min' => 'Tick at least two tables to join.']);
        $ids = $restaurant->tables()->whereIn('id', $d['tables'])->orderBy('sort')->pluck('id')->map(fn ($i) => (int) $i)->all();
        if (count($ids) < 2) {
            return back()->withErrors(['tables' => 'Tick at least two tables to join.']);
        }
        sort($ids);
        foreach ($restaurant->combos()->get() as $c) {
            $have = $c->ids();
            sort($have);
            if ($have === $ids) {
                return back()->withErrors(['tables' => 'Those tables are already set up as a join.']);
            }
        }
        $c = new TableCombo(['table_ids' => $ids, 'min_covers' => min($d['min'], $d['max']), 'max_covers' => max($d['min'], $d['max']), 'online' => $request->boolean('online')]);
        $c->restaurant_id = $restaurant->id;
        $c->save();
        return back()->with('ok', 'Joined tables added: ' . $c->names($restaurant->tables()->get()) . '.');
    }

    public function deleteCombo(Restaurant $restaurant, TableCombo $combo)
    {
        abort_unless($combo->restaurant_id === $restaurant->id, 404);
        $combo->delete();
        return back()->with('ok', 'Joined tables removed.');
    }
}
