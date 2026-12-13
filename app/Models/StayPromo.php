<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A promo code, or (with no code) a special offer that applies by itself. */
class StayPromo extends Model
{
    public const KINDS = ['percent' => '% off the room', 'amount' => 'Amount off the room', 'free_night' => 'Free night (stay X, pay X−1)'];

    protected $guarded = ['id', 'restaurant_id'];

    protected function casts(): array
    {
        return ['type_ids' => 'array', 'stay_from' => 'immutable_date', 'stay_to' => 'immutable_date', 'book_until' => 'immutable_date', 'active' => 'boolean', 'value' => 'float'];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }

    /** "15% off", "£20 off", "Stay 3, pay 2". */
    public function summary(): string
    {
        return match ($this->kind) {
            'percent' => rtrim(rtrim(number_format($this->value, 2), '0'), '.') . '% off',
            'amount' => \App\Support\Region::money((int) round($this->value * 100), $this->restaurant) . ' off',
            'free_night' => 'Stay ' . (int) $this->value . ', pay ' . ((int) $this->value - 1),
            default => '',
        };
    }
}
