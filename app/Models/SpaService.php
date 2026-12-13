<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A treatment or session: a massage, a facial, a thermal suite visit. */
class SpaService extends Model
{
    public const NEEDS = ['staff_room' => 'A therapist and a treatment room', 'staff' => 'A therapist only', 'facility' => 'A facility (no therapist)'];
    public const COLOURS = ['#dcebd9', '#d9e4f0', '#e2dcec', '#f3e3cf', '#f2d9dc', '#d6ece9', '#ebe6cf'];

    protected $guarded = ['id', 'restaurant_id'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'on_till' => 'boolean'];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function resources() { return $this->belongsToMany(SpaResource::class, 'spa_service_resource'); }

    public function colourOrDefault(): string
    {
        return $this->colour ?: self::COLOURS[$this->id % count(self::COLOURS)];
    }

    public function length(): string
    {
        $h = intdiv($this->duration_min, 60);
        $m = $this->duration_min % 60;
        return trim(($h ? $h . ' hr ' : '') . ($m ? $m . ' min' : ''));
    }
}
