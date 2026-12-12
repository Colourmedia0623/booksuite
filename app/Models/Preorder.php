<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One person's food choices for a booking with a set menu. */
class Preorder extends Model
{
    protected $guarded = ['id', 'booking_id'];

    protected function casts(): array
    {
        return ['choices' => 'array'];
    }

    public function booking() { return $this->belongsTo(Booking::class); }
}
