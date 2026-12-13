<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** An actual room, cottage, pod or pitch. */
class StayUnit extends Model
{
    public const HOUSEKEEPING = ['clean' => 'Clean', 'dirty' => 'To clean', 'inspect' => 'To check', 'out' => 'Out of order'];

    protected $guarded = ['id', 'restaurant_id', 'ical_token'];

    protected function casts(): array
    {
        return ['ical_imports' => 'array', 'active' => 'boolean', 'ical_synced_at' => 'datetime'];
    }

    public function type() { return $this->belongsTo(StayType::class, 'stay_type_id'); }
    public function blocks() { return $this->hasMany(StayBlock::class); }
    public function stays() { return $this->hasMany(Stay::class); }

    public function icalUrl(): string
    {
        return route('public.ical', $this->ical_token);
    }
}
