<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Something guests can add: a dog, late check-out, flowers, a bottle of fizz, breakfast hampers. */
class StayExtra extends Model
{
    public const PER = ['stay' => 'per stay', 'night' => 'per night', 'guest' => 'per guest', 'guest_night' => 'per guest per night'];

    protected $guarded = ['id', 'restaurant_id'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function priceFor(int $nights, int $guests, int $qty = 1): int
    {
        $n = match ($this->per) { 'night' => $nights, 'guest' => $guests, 'guest_night' => $guests * $nights, default => 1 };
        return $this->price_pence * $n * max(1, $qty);
    }
}
