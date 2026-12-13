<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A booked treatment: who, what, which therapist and room, when. */
class SpaAppointment extends Model
{
    public const STATUSES = ['booked' => 'Booked', 'arrived' => 'Arrived', 'completed' => 'Completed', 'cancelled' => 'Cancelled', 'no_show' => 'No-show'];
    public const LIVE = ['booked', 'arrived', 'completed'];

    protected $guarded = ['id', 'restaurant_id'];

    protected function casts(): array
    {
        return ['starts_at' => 'immutable_datetime', 'ends_at' => 'immutable_datetime', 'clear_at' => 'immutable_datetime', 'paid' => 'boolean', 'to_room' => 'boolean'];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function service() { return $this->belongsTo(SpaService::class, 'spa_service_id'); }
    public function staff() { return $this->belongsTo(SpaResource::class, 'staff_id'); }
    public function room() { return $this->belongsTo(SpaResource::class, 'room_id'); }
    public function stay() { return $this->belongsTo(Stay::class); }
    public function guest() { return $this->belongsTo(Guest::class); }
}
