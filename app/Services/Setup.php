<?php

namespace App\Services;

use App\Models\Restaurant;

/** A sensible starting point for a new restaurant: one room, a few tables, dinner service. */
class Setup
{
    public function starter(Restaurant $r): void
    {
        $area = $r->areas()->create(['name' => 'Main room', 'sort' => 0]);
        $layout = [
            ['T1', 1, 2, 'round', 60, 60, 70, 70], ['T2', 1, 2, 'round', 170, 60, 70, 70], ['T3', 1, 2, 'round', 280, 60, 70, 70],
            ['T4', 2, 4, 'rect', 60, 200, 110, 80], ['T5', 2, 4, 'rect', 220, 200, 110, 80],
            ['T6', 4, 6, 'rect', 60, 340, 170, 90], ['T7', 6, 8, 'rect', 280, 340, 200, 100],
        ];
        foreach ($layout as $i => [$name, $min, $max, $shape, $x, $y, $w, $h]) {
            $t = $r->tables()->make(['name' => $name, 'min_covers' => $min, 'max_covers' => $max, 'shape' => $shape, 'x' => $x, 'y' => $y, 'w' => $w, 'h' => $h, 'sort' => $i, 'online' => true]);
            $t->area_id = $area->id;
            $t->save();
        }
        foreach (range(2, 7) as $day) { // Tuesday–Sunday
            $r->periods()->create(['weekday' => $day, 'name' => 'Lunch', 'first_booking' => '12:00', 'last_booking' => '14:00']);
            $r->periods()->create(['weekday' => $day, 'name' => 'Dinner', 'first_booking' => '17:30', 'last_booking' => '21:00']);
        }
    }
}
