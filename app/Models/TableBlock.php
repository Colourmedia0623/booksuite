<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A table taken out of use for a time: a private event, repairs, kept for walk-ins. */
class TableBlock extends Model
{
    protected $guarded = ['id', 'restaurant_id'];

    protected function casts(): array
    {
        return ['starts_at' => 'immutable_datetime', 'ends_at' => 'immutable_datetime'];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function table() { return $this->belongsTo(Table::class); }

    /** Stands in for a booking when working out which tables are free. */
    public function asBooking(): Booking
    {
        $b = new Booking();
        $b->forceFill(['id' => null, 'restaurant_id' => $this->restaurant_id, 'table_id' => $this->table_id, 'starts_at' => $this->starts_at, 'ends_at' => $this->ends_at,
            'status' => 'confirmed', 'party' => 0, 'name' => 'Blocked' . ($this->note ? ': ' . $this->note : '')]);
        return $b;
    }

    public function label(): string
    {
        $allDay = $this->starts_at->format('H:i') === '00:00' && $this->ends_at->diffInMinutes($this->starts_at, true) >= 1439;
        return $allDay ? 'All day' : $this->starts_at->format('H:i') . '–' . $this->ends_at->format('H:i');
    }
}
