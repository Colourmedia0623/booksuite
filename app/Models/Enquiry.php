<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A large-group enquiry from the booking page, answered by staff. */
class Enquiry extends Model
{
    protected $guarded = ['id', 'restaurant_id'];

    public const STATUSES = ['new' => 'New', 'replied' => 'Replied', 'booked' => 'Booked', 'lost' => 'Not going ahead'];

    protected function casts(): array
    {
        return ['date' => 'date', 'replies' => 'array', 'wants' => 'array'];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function booking() { return $this->belongsTo(Booking::class); }
    public function functionBooking() { return $this->hasOne(FunctionBooking::class); }
    public function statusLabel(): string { return self::STATUSES[$this->status] ?? $this->status; }
}
