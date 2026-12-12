<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CheckItem extends Model
{
    protected $guarded = ['id'];

    public const COURSES = [1 => 'Starters', 2 => 'Mains', 3 => 'Desserts', 9 => 'Drinks'];

    protected function casts(): array
    {
        return ['options' => 'array', 'sent_at' => 'datetime'];
    }

    public function check() { return $this->belongsTo(Check::class); }

    /** Course for a dish: set on the dish, or guessed from its section name. */
    public static function courseFor(MenuItem $item): int
    {
        if (in_array((int) $item->course, [1, 2, 3, 9], true)) {
            return (int) $item->course;
        }
        $s = strtolower((string) $item->section?->name);
        return match (true) {
            (bool) preg_match('/drink|wine|beer|ale|lager|cider|cocktail|spirit|gin|whisk|bar|coffee|tea|soft|juice|bottle|draught|fizz|champagne|prosecco/', $s) => 9,
            (bool) preg_match('/start|small|nibble|snack|bread|soup|appet|sharing/', $s) => 1,
            (bool) preg_match('/dessert|pudding|sweet|cheese|ice cream|cake/', $s) => 3,
            default => 2,
        };
    }
}
