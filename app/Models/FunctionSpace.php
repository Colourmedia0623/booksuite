<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A room for functions: how many it holds in each layout, and what it costs to hire. */
class FunctionSpace extends Model
{
    public const LAYOUTS = ['theatre' => 'Theatre', 'classroom' => 'Classroom', 'boardroom' => 'Boardroom', 'ushape' => 'U-shape',
        'banquet' => 'Banquet (round tables)', 'cabaret' => 'Cabaret', 'reception' => 'Standing reception'];

    protected $guarded = ['id', 'restaurant_id'];

    protected function casts(): array
    {
        return ['layouts' => 'array', 'active' => 'boolean', 'floors' => 'array', 'width_m' => 'float', 'length_m' => 'float'];
    }

    public function holds(?string $layout): ?int
    {
        $l = (array) $this->layouts;
        return $layout && isset($l[$layout]) ? (int) $l[$layout] : (count($l) ? (int) max($l) : null);
    }

    public function layoutsText(): string
    {
        return collect((array) $this->layouts)->filter()->map(fn ($n, $k) => (self::LAYOUTS[$k] ?? $k) . ' ' . $n)->implode(' · ');
    }
}
