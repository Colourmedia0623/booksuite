<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A season's price for a type: applies to nights from date_from to date_to. */
class StayRate extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['date_from' => 'date', 'date_to' => 'date', 'arrival_days' => 'array', 'breaks_only' => 'boolean'];
    }

    public function type() { return $this->belongsTo(StayType::class, 'stay_type_id'); }
}
