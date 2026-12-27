<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One night's own settings for a type: a price, the shortest stay starting that night, no arrivals or departures, or closed. */
class StayDayRate extends Model
{
    protected static function booted(): void
    {
        $mark = function (StayDayRate $x) {
            $t = StayType::find($x->stay_type_id);
            if ($t) {
                \App\Support\ChannexDirty::mark($t->restaurant_id, $t->id, $x->date, $x->date, 'rates');
            }
        };
        static::saved($mark);
        static::deleted($mark);
    }

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['date' => 'date', 'no_arrival' => 'boolean', 'no_departure' => 'boolean', 'closed' => 'boolean'];
    }

    public function type() { return $this->belongsTo(StayType::class, 'stay_type_id'); }
}
