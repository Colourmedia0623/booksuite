<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Someone on a wedding or event's guest list: their menu choice, dietary needs and seat. */
class FunctionGuest extends Model
{
    public const INVITE = ['day' => 'All day', 'evening' => 'Evening only'];
    public const RSVP = ['yes' => 'Coming', 'waiting' => 'Not replied', 'no' => 'Can’t come'];

    protected $guarded = ['id', 'function_booking_id'];

    protected function casts(): array
    {
        return ['child' => 'boolean', 'choices' => 'array'];
    }

    /** Their dish for one course of the wedding menu. */
    public function choice(string $course): ?string { return ($this->choices ?? [])[$course] ?? null; }

    public function booking() { return $this->belongsTo(FunctionBooking::class, 'function_booking_id'); }
}
