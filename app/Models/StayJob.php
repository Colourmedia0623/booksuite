<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A job at a property (a repair, a check), reported by its owner or by staff, and tracked until it's done. */
class StayJob extends Model
{
    public const URGENCY = ['now' => 'Urgent', 'soon' => 'Soon', 'when' => 'When convenient'];
    public const STATUS = ['open' => 'Reported', 'doing' => 'In hand', 'done' => 'Done'];

    protected $guarded = ['id', 'restaurant_id'];

    protected function casts(): array
    {
        return ['done_at' => 'datetime'];
    }

    public function type() { return $this->belongsTo(StayType::class, 'stay_type_id'); }
    public function owner() { return $this->belongsTo(StayOwner::class, 'stay_owner_id'); }
}
