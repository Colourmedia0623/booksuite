<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A ticketed evening: supper club, tasting menu, quiz night. */
class Event extends Model
{
    protected $guarded = ['id', 'restaurant_id'];

    protected function casts(): array
    {
        return ['starts_at' => 'immutable_datetime', 'ends_at' => 'immutable_datetime', 'published' => 'boolean'];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function bookings() { return $this->hasMany(Booking::class); }
    public function menu() { return $this->belongsTo(Menu::class); }

    public function taken(?int $except = null): int
    {
        $now = $this->restaurant->wallNow();
        return (int) $this->bookings()->whereIn('status', Booking::HOLDING)
            ->when($except, fn ($q) => $q->where('id', '!=', $except))
            ->get()
            ->filter(fn (Booking $b) => $b->status !== 'awaiting_payment' || ($b->hold_until && $b->hold_until->gt($now)))
            ->sum('party');
    }

    public function left(): int
    {
        return max(0, $this->capacity - $this->taken());
    }

    /** Its own picture, or null (pages then use the venue's photo). */
    public function photoUrl(): ?string
    {
        return $this->photo ? \Illuminate\Support\Facades\Storage::disk('public')->url($this->photo) : null;
    }

    public function price(): string
    {
        return $this->price_pence ? Booking::money($this->price_pence) . ' per person' : 'Free';
    }
}
