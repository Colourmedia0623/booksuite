<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** What guests book: "Double room", "Shepherd's hut", "Hardstanding pitch with hook-up". */
class StayType extends Model
{
    public const KINDS = ['room' => 'Room', 'cottage' => 'Cottage or whole place', 'pod' => 'Pod, hut or cabin', 'pitch' => 'Pitch', 'tent' => 'Bell tent or yurt'];
    public const AMENITIES = ['ensuite' => 'En-suite', 'wifi' => 'Wi-Fi', 'parking' => 'Parking', 'tv' => 'TV', 'kitchen' => 'Kitchen', 'hottub' => 'Hot tub', 'view' => 'View', 'accessible' => 'Step-free', 'electric' => 'Electric hook-up', 'firepit' => 'Fire pit', 'bath' => 'Bath', 'kettle' => 'Tea and coffee'];

    protected $guarded = ['id', 'restaurant_id'];

    protected function casts(): array
    {
        return ['arrival_days' => 'array', 'amenities' => 'array', 'photos' => 'array', 'pets' => 'boolean', 'choose_room' => 'boolean', 'active' => 'boolean'];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function units() { return $this->hasMany(StayUnit::class)->orderBy('sort')->orderBy('name'); }
    public function rates() { return $this->hasMany(StayRate::class)->orderBy('date_from'); }

    public function noun(): string
    {
        return ['room' => 'room', 'cottage' => 'property', 'pod' => 'unit', 'pitch' => 'pitch', 'tent' => 'tent'][$this->kind] ?? 'room';
    }

    /** Dogs are welcome in this type, or in at least one of its rooms. */
    public function dogsSomewhere(): bool
    {
        return $this->pets || $this->units()->where('active', true)->where('dogs', true)->exists();
    }
}
