<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One night's own settings for a type: a price, the shortest stay starting that night, no arrivals or departures, or closed. */
class StayDayRate extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['date' => 'date', 'no_arrival' => 'boolean', 'no_departure' => 'boolean', 'closed' => 'boolean'];
    }

    public function type() { return $this->belongsTo(StayType::class, 'stay_type_id'); }
}
