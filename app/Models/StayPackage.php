<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A room with extras at one price: dinner, bed & breakfast; a romantic break. */
class StayPackage extends Model
{
    protected $guarded = ['id', 'restaurant_id'];

    protected function casts(): array
    {
        return ['type_ids' => 'array', 'includes' => 'array', 'stay_from' => 'immutable_date', 'stay_to' => 'immutable_date', 'active' => 'boolean', 'nonrefundable' => 'boolean', 'breakfast' => 'boolean', 'discount' => 'float'];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
}
