<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Dates a unit can't be booked: closed by staff, or booked elsewhere (Airbnb, Booking.com…) via calendar sync. */
class StayBlock extends Model
{
    protected static function booted(): void
    {
        $mark = function (StayBlock $b) {
            $u = $b->unit;
            if ($u) {
                \App\Support\ChannexDirty::mark($u->restaurant_id, $u->stay_type_id, $b->date_from, \Carbon\CarbonImmutable::parse($b->date_to)->subDay(), 'avail');
            }
        };
        static::saved($mark);
        static::deleted($mark);
    }

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['date_from' => 'date', 'date_to' => 'date'];
    }

    public function unit() { return $this->belongsTo(StayUnit::class, 'stay_unit_id'); }

    public function label(): string
    {
        if ($this->source === 'manual') {
            return $this->summary ?: 'Closed';
        }
        return ucfirst(substr($this->source, 5)) . ($this->summary && ! preg_match('/^(reserved|not available|blocked|closed|airbnb \(not available\))$/i', $this->summary) ? ': ' . $this->summary : '');
    }
}
