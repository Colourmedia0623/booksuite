<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Money paid to an owner for a period's stays. */
class StayOwnerPayout extends Model
{
    protected $guarded = ['id', 'restaurant_id'];

    protected function casts(): array
    {
        return ['period_from' => 'date', 'period_to' => 'date', 'paid_on' => 'date'];
    }

    public function owner() { return $this->belongsTo(StayOwner::class, 'stay_owner_id'); }
}
