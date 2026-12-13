<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Group;
use App\Services\StayEngine;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** Book a room across a group's properties: one search, every hotel, inn and cottage in the group. */
class GroupStayController extends Controller
{
    public function search(Request $request, string $slug, StayEngine $engine)
    {
        $group = Group::where('slug', $slug)->firstOrFail();
        $props = $group->stayProperties();
        abort_if($props->isEmpty(), 404);
        $first = $props->first();
        $today = $first->wallNow()->startOfDay();
        $arrival = null;
        try {
            $arrival = $request->query('arrival') ? CarbonImmutable::createFromFormat('!Y-m-d', (string) $request->query('arrival'), 'UTC') : null;
        } catch (\Throwable) {
        }
        if ($arrival && $arrival->lt($today)) {
            $arrival = null;
        }
        $nights = max(1, min(28, (int) $request->query('nights', 2)));
        $adults = max(1, min(12, (int) $request->query('adults', 2)));
        $children = max(0, min(8, (int) $request->query('children', 0)));
        $town = (string) $request->query('town', '');
        $code = strtoupper(trim((string) $request->query('code', ''))) ?: null;
        $sort = $request->query('sort') === 'name' ? 'name' : 'price';
        $embed = $request->boolean('embed');
        $results = null;
        if ($arrival) {
            $departure = $arrival->addDays($nights);
            $results = $props->filter(fn ($r) => $town === '' || $r->town === $town)->map(function ($r) use ($engine, $arrival, $departure, $adults, $children, $code) {
                $ahead = $r->wallNow()->startOfDay()->addDays((int) $r->setting('stays_ahead_days'));
                $rooms = $arrival->gt($ahead) ? collect() : $engine->search($r, $arrival, $departure, $adults, $children, $code)->filter(fn ($x) => ! $x['quote']['problem'])->values();
                return ['r' => $r, 'rooms' => $rooms, 'from' => $rooms->min(fn ($x) => $x['quote']['total'])];
            });
            $results = $results->sortBy(fn ($x) => [$x['rooms']->isEmpty() ? 1 : 0, $sort === 'name' ? $x['r']->name : ($x['from'] ?? PHP_INT_MAX)])->values();
        }
        $resp = response()->view('public.stay.group', [
            'group' => $group, 'props' => $props, 'towns' => $props->pluck('town')->filter()->unique()->sort()->values(), 'results' => $results,
            'arrival' => $arrival, 'nights' => $nights, 'adults' => $adults, 'children' => $children, 'town' => $town, 'code' => $code, 'sort' => $sort, 'embed' => $embed, 'today' => $today,
            'r' => $first,
        ]);
        return $embed ? $resp->header('Content-Security-Policy', 'frame-ancestors *')->header('X-Frame-Options', '') : $resp;
    }
}
