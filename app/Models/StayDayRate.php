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
                // Saved from the Bed and breakfast tab: only that rate needs sending.
                \App\Support\ChannexDirty::mark($t->restaurant_id, $t->id, $x->date, $x->date, $x->editedRate === 'bb' ? 'bb' : 'rates');
            }
        };
        static::saved($mark);
        static::deleted($mark);
    }

    protected $guarded = ['id'];

    /** Which rate the change was made on ('bb' from the Bed and breakfast tab); not stored. */
    public ?string $editedRate = null;

    protected function casts(): array
    {
        return ['date' => 'date', 'no_arrival' => 'boolean', 'no_departure' => 'boolean', 'closed' => 'boolean', 'bb_no_arrival' => 'boolean', 'bb_no_departure' => 'boolean', 'bb_closed' => 'boolean'];
    }

    /** Nothing of its own left, for either rate: the row can go. */
    public function isEmpty(): bool
    {
        return $this->price_pence === null && ! $this->min_nights && ! $this->max_nights && ! $this->no_arrival && ! $this->no_departure && ! $this->closed
            && $this->bb_price_pence === null && ! $this->bb_min_nights && ! $this->bb_max_nights && $this->bb_no_arrival === null && $this->bb_no_departure === null && $this->bb_closed === null;
    }

    public function type() { return $this->belongsTo(StayType::class, 'stay_type_id'); }
}
