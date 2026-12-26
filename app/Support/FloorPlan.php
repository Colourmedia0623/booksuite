<?php

namespace App\Support;

/** An event's floor plan: the room's size in metres, and tables and fixtures placed in it. */
class FloorPlan
{
    /**
     * type => [label, width m, depth m, seats, round, for]. "for": w weddings, c conferences, a any event; the
     * planner shows the ones that fit the booking first.
     */
    public const TYPES = [
        'round' => ['Round table', 1.8, 1.8, 10, true, 'a'],
        'square' => ['Square table', 1.2, 1.2, 4, false, 'a'],
        'rect' => ['Oblong table', 1.8, 0.9, 6, false, 'a'],
        'long' => ['Long banquet table', 3.6, 0.9, 12, false, 'a'],
        'top' => ['Top table', 6.0, 0.9, 10, false, 'w'],
        'chairs' => ['Row of chairs', 5.0, 0.5, 10, false, 'c'],
        'classroom' => ['Classroom table', 1.8, 0.6, 3, false, 'c'],
        'board' => ['Boardroom table', 6.0, 1.5, 16, false, 'c'],
        'lectern' => ['Lectern', 0.6, 0.6, 0, false, 'c'],
        'screen' => ['Screen', 3.0, 0.3, 0, false, 'c'],
        'flip' => ['Flip chart', 0.7, 0.5, 0, false, 'c'],
        'reg' => ['Registration desk', 2.4, 0.8, 0, false, 'c'],
        'coffee' => ['Coffee and breaks', 2.4, 0.8, 0, false, 'c'],
        'standx' => ['Exhibition stand', 3.0, 2.0, 0, false, 'c'],
        'poseur' => ['Poseur table', 0.8, 0.8, 0, true, 'a'],
        'dance' => ['Dance floor', 5.0, 5.0, 0, false, 'w'],
        'bar' => ['Bar', 4.0, 1.0, 0, false, 'a'],
        'stage' => ['Stage or band', 4.0, 3.0, 0, false, 'a'],
        'dj' => ['DJ', 2.0, 1.0, 0, false, 'w'],
        'cake' => ['Cake table', 1.0, 1.0, 0, true, 'w'],
        'gifts' => ['Gifts and cards', 1.2, 0.6, 0, false, 'w'],
        'aisle' => ['Aisle and ceremony', 2.0, 8.0, 0, false, 'w'],
        'door' => ['Door', 1.5, 0.3, 0, false, 'a'],
        'other' => ['Something else', 1.5, 1.5, 0, false, 'a'],
    ];

    /** The types for a booking: those for its kind of event first (conference, wedding), then the rest. */
    public static function typesFor(string $eventType): array
    {
        $want = $eventType === 'conference' ? 'c' : ($eventType === 'wedding' ? 'w' : null);
        if (! $want) { return self::TYPES; }
        $first = array_filter(self::TYPES, fn ($t) => $t[5] === $want || $t[5] === 'a');
        return $first + array_diff_key(self::TYPES, $first);
    }

    public static function clean(array $in): array
    {
        $w = max(2, min(200, round((float) ($in['w'] ?? 20), 1)));
        $l = max(2, min(200, round((float) ($in['l'] ?? 15), 1)));
        $items = [];
        $seen = [];
        foreach (array_slice((array) ($in['items'] ?? []), 0, 200) as $x) {
            $type = array_key_exists($x['type'] ?? '', self::TYPES) ? $x['type'] : 'other';
            $k = preg_replace('/[^a-z0-9]/i', '', (string) ($x['k'] ?? '')) ?: 't' . (count($items) + 1);
            $k = substr($k, 0, 20);
            while (isset($seen[$k])) { $k = substr($k, 0, 16) . random_int(10, 99); }
            $seen[$k] = true;
            [$label, $dw, $dh, $ds] = self::TYPES[$type];
            $items[] = [
                'k' => $k, 'type' => $type, 'name' => trim(mb_substr(strip_tags((string) ($x['name'] ?? '')), 0, 40)) ?: $label,
                'seats' => max(0, min(40, (int) ($x['seats'] ?? $ds))),
                'x' => max(0, min($w, round((float) ($x['x'] ?? $w / 2), 2))), 'y' => max(0, min($l, round((float) ($x['y'] ?? $l / 2), 2))),
                'w' => max(0.3, min(30, round((float) ($x['w'] ?? $dw), 2))), 'h' => max(0.3, min(30, round((float) ($x['h'] ?? $dh), 2))),
                'rot' => ((int) ($x['rot'] ?? 0)) % 360,
            ];
        }
        return ['w' => $w, 'l' => $l, 'items' => $items];
    }
}
