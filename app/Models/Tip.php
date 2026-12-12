<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** A tip a guest left by card, for the team pot or a named member of staff. */
class Tip extends Model
{
    protected $guarded = ['id', 'restaurant_id', 'token'];

    public const SOURCES = ['qr' => 'QR code', 'email' => 'Thank-you email', 'order' => 'Order page', 'booking' => 'Booking page'];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(fn ($t) => $t->token ??= Str::random(40));
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function staff() { return $this->belongsTo(PosStaff::class, 'staff_id'); }
    public function amount(): string { return Booking::money($this->amount_pence); }
    public function forWho(): string { return $this->staff_name ?: 'The whole team'; }
}
