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
        return ['active' => 'boolean', 'stock_qty' => 'float', 'pets_only' => 'boolean'];
    }

    /** Whether this extra goes with a place: dog extras only with places that take dogs. */
    public function fits(?StayType $t): bool { return ! $this->pets_only || ($t && $t->pets); }

    public function stockItem() { return $this->belongsTo(StockItem::class); }

    /** How many of the extra a stay uses: a bottle per stay, or one breakfast per guest per night. */
    public function units(int $nights, int $guests, int $qty = 1): int
    {
        return match ($this->per) { 'night' => $nights, 'guest' => $guests, 'guest_night' => $guests * $nights, default => 1 } * max(1, $qty);
    }

    /** Stock (in the stock item's own units) used by one of the extra. */
    public function stockPer(): float
    {
        $s = $this->stockItem;
        return $this->stock_qty ?: ($s ? ($s->sell_qty ?: $s->pack_size ?: 1) : 1);
    }

    public function priceFor(int $nights, int $guests, int $qty = 1): int
    {
        $n = match ($this->per) { 'night' => $nights, 'guest' => $guests, 'guest_night' => $guests * $nights, default => 1 };
        return $this->price_pence * $n * max(1, $qty);
    }
}
