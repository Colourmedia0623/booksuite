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
        return ['active' => 'boolean', 'on_till' => 'boolean', 'members_only' => 'boolean', 'per_person' => 'boolean'];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function products() { return $this->hasMany(SpaServiceProduct::class); }

    /** Cost of the products one treatment uses, in pence. */
    public function productCost(): float
    {
        return $this->products->sum(fn ($p) => $p->cost());
    }

    /** Products charged to the guest on top of the treatment price, in pence. */
    public function chargedPence(): int
    {
        return (int) $this->products->where('charge', true)->sum('price_pence');
    }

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
