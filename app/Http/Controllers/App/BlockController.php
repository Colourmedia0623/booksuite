<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Models\TableBlock;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Taking tables out of use for a time. */
class BlockController extends Controller
{
    public function store(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate([
            'tables' => 'required|array|min:1|max:300',
            'tables.*' => 'integer',
            'date' => 'required|date_format:Y-m-d',
            'all_day' => 'nullable|boolean',
            'from' => 'nullable|required_unless:all_day,1|date_format:H:i',
            'until' => 'nullable|required_unless:all_day,1|date_format:H:i',
            'note' => 'nullable|string|max:120',
            'repeat' => 'nullable|in:none,daily,weekly',
            'times' => 'nullable|integer|min:1|max:52',
        ], ['tables.required' => 'Tick at least one table to block.', 'from.required_unless' => 'Give a start time, or tick All day.', 'until.required_unless' => 'Give an end time, or tick All day.']);
        $ids = $restaurant->tables()->whereIn('id', $d['tables'])->pluck('id');
        if ($ids->isEmpty()) {
            return back()->withErrors(['block' => 'Those tables no longer exist.']);
        }
        $day = CarbonImmutable::createFromFormat('!Y-m-d', $d['date'], 'UTC');
        if (! empty($d['all_day'])) {
            [$start, $end] = [$day, $day->addDay()->subMinute()];
        } else {
            $start = CarbonImmutable::createFromFormat('Y-m-d H:i', $d['date'] . ' ' . $d['from'], 'UTC');
            $end = CarbonImmutable::createFromFormat('Y-m-d H:i', $d['date'] . ' ' . $d['until'], 'UTC');
            if ($end->lte($start)) {
                $end = $end->addDay(); // e.g. 22:00 until 01:00
            }
        }
        $repeat = $d['repeat'] ?? 'none';
        $times = $repeat === 'none' ? 1 : (int) ($d['times'] ?? 1);
        $series = $times > 1 ? Str::random(12) : null;
        $made = 0;
        for ($i = 0; $i < $times; $i++) {
            $shift = $repeat === 'weekly' ? $i * 7 : $i;
            foreach ($ids as $id) {
                $b = new TableBlock(['table_id' => $id, 'starts_at' => $start->addDays($shift), 'ends_at' => $end->addDays($shift), 'note' => trim(strip_tags((string) ($d['note'] ?? ''))), 'series' => $series, 'by' => $request->user()->name]);
                $b->restaurant_id = $restaurant->id;
                $b->save();
                $made++;
            }
        }
        $clash = (new \App\Services\Availability($restaurant))->holding($start, $end)->filter(fn ($b) => $b->id && array_intersect($ids->all(), $b->tableIds()))->count();
        $msg = $ids->count() === 1 ? '1 table blocked' : $ids->count() . ' tables blocked';
        $msg .= $times > 1 ? ', ' . $times . ($repeat === 'weekly' ? ' weeks' : ' days') . '.' : '.';
        if ($clash) {
            $msg .= ' Note: ' . $clash . ($clash === 1 ? ' booking is' : ' bookings are') . ' already on those tables then. Move them if needed.';
        }
        return redirect()->route('app.diary', [$restaurant, 'day' => $day->format('Y-m-d')])->with('ok', $msg);
    }

    public function destroy(Request $request, Restaurant $restaurant, TableBlock $block)
    {
        abort_unless($block->restaurant_id === $restaurant->id, 404);
        if ($request->boolean('series') && $block->series) {
            $n = $restaurant->tableBlocks()->where('series', $block->series)->where('starts_at', '>=', $block->starts_at)->delete();
            return back()->with('ok', $n . ' blocks removed.');
        }
        $block->delete();
        return back()->with('ok', 'Block removed. ' . ($block->table?->name ?? 'The table') . ' can be booked again.');
    }
}
