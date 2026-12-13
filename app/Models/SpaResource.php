<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A therapist, a treatment room, or a facility (sauna, pool, thermal suite). */
class SpaResource extends Model
{
    public const KINDS = ['staff' => 'Therapists', 'room' => 'Treatment rooms', 'facility' => 'Facilities'];

    protected $guarded = ['id', 'restaurant_id'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function member() { return $this->belongsTo(PosStaff::class, 'pos_staff_id'); }
    public function services() { return $this->belongsToMany(SpaService::class, 'spa_service_resource'); }
}
