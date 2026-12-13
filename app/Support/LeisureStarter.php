<?php

namespace App\Support;

use App\Models\Restaurant;

/** A starting set-up for an area switched on for the first time, to change as needed. Staff come from the staff list. */
class LeisureStarter
{
    /** area => [facilities [name, capacity, note], services [name, category, minutes, every, max people, per person, price, needs]] */
    private const SETS = [
        'golf' => [
            [['1st tee', 4, 'Up to 4 players a tee time', 'Main course'], ['10th tee', 4, 'Up to 4 players a tee time', 'Main course'], ['Simulator bay', 1, 'One group at a time', null]],
            [['18 holes', 'Green fees', 10, 10, 4, true, 4500, 'facility', '1st tee'], ['9 holes', 'Green fees', 10, 10, 4, true, 2500, 'facility', '10th tee'],
             ['Simulator (1 hour)', 'Simulator', 60, 30, 4, false, 4000, 'facility', 'Simulator bay'], ['Lesson with a pro (30 min)', 'Lessons', 30, 30, 1, false, 3500, 'staff', null]],
        ],
        'tennis' => [
            [['Court 1', 1, 'Hard court'], ['Court 2', 1, 'Hard court'], ['Padel court', 1, null]],
            [['Court hire (1 hour)', 'Courts', 60, 30, 4, false, 2000, 'facility', 'Court'], ['Padel (1 hour)', 'Courts', 60, 30, 4, false, 2800, 'facility', 'Padel court'],
             ['Coaching (1 hour)', 'Coaching', 60, 60, 4, false, 4500, 'staff', null]],
        ],
        'archery' => [
            [['Archery range', 12, 'Up to 12 at once'], ['Clay ground', 6, null]],
            [['Have-a-go archery (1 hour)', 'Archery', 60, 60, 8, true, 2500, 'facility', 'Archery range'], ['Clay shooting (1 hour)', 'Shooting', 60, 60, 6, true, 4500, 'facility', 'Clay ground'],
             ['Private lesson (1 hour)', 'Lessons', 60, 60, 2, false, 6000, 'staff', null]],
        ],
        'club' => [
            [['Pool', 20, 'Swim slots'], ['Gym', 15, null], ['Studio', 15, 'Classes']],
            [['Swim (1 hour)', 'Pool', 60, 60, 6, false, 0, 'facility', 'Pool'], ['Gym session', 'Gym', 60, 60, 2, false, 0, 'facility', 'Gym'],
             ['Yoga class', 'Classes', 60, 60, 4, true, 1200, 'facility', 'Studio'], ['Personal training', 'Gym', 60, 60, 1, false, 4500, 'staff', null]],
        ],
        'activities' => [
            [['Bikes', 10, 'Bikes to hire'], ['Paddleboards', 6, null], ['Fishing beat', 1, 'One party at a time']],
            [['Bike hire (half day)', 'Bikes', 240, 60, 6, true, 2000, 'facility', 'Bikes'], ['Paddleboarding (2 hours)', 'Water', 120, 60, 6, true, 3000, 'facility', 'Paddleboards'],
             ['Fishing (day)', 'Fishing', 480, 60, 3, false, 6000, 'facility', 'Fishing beat'], ['Guided walk', 'Guided', 120, 60, 12, true, 1500, 'staff', null]],
        ],
    ];

    public static function make(Restaurant $r, string $area): void
    {
        if (! isset(self::SETS[$area]) || $r->spaResources()->where('area', $area)->exists() || $r->spaServices()->where('area', $area)->exists()) {
            return;
        }
        [$facilities, $services] = self::SETS[$area];
        $made = [];
        foreach ($facilities as $i => $f) {
            [$name, $cap, $note] = $f;
            $made[$name] = $r->spaResources()->create(['site' => $f[3] ?? null, 'area' => $area, 'kind' => 'facility', 'name' => $name, 'capacity' => $cap, 'subtitle' => $note, 'sort' => $i, 'active' => true]);
        }
        foreach ($services as $i => [$name, $cat, $mins, $every, $max, $pp, $price, $needs, $where]) {
            $s = $r->spaServices()->create(['area' => $area, 'name' => $name, 'category' => $cat, 'duration_min' => $mins, 'interval_min' => $every, 'max_people' => $max,
                'per_person' => $pp, 'price_pence' => $price, 'needs' => $needs, 'active' => true, 'on_till' => true, 'sort' => $i]);
            $ids = $where ? collect($made)->filter(fn ($x, $n) => str_starts_with($n, $where))->pluck('id') : $r->spaResources()->where('area', $area)->where('kind', 'staff')->pluck('id');
            $s->resources()->sync($ids);
        }
    }
}
