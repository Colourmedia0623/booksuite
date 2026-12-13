<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** What guests book: "Double room", "Shepherd's hut", "Hardstanding pitch with hook-up". */
class StayType extends Model
{
    public const KINDS = ['room' => 'Room or suite', 'apartment' => 'Apartment or flat', 'cottage' => 'Cottage or whole place', 'house' => 'House or villa', 'lodge' => 'Lodge or chalet',
        'caravan' => 'Caravan or holiday home', 'pod' => 'Pod, hut or cabin', 'tent' => 'Bell tent or yurt', 'pitch' => 'Pitch', 'dorm' => 'Bunk or dorm bed'];
    /** What guests choose between on the booking page. */
    public const GROUPS = ['room' => 'Rooms & suites', 'apartment' => 'Apartments', 'cottage' => 'Cottages', 'house' => 'Houses & villas', 'lodge' => 'Lodges & chalets',
        'caravan' => 'Caravans & holiday homes', 'pod' => 'Pods & cabins', 'tent' => 'Glamping tents', 'pitch' => 'Pitches', 'dorm' => 'Bunkhouse'];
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
        return ['room' => 'room', 'apartment' => 'apartment', 'cottage' => 'cottage', 'house' => 'property', 'lodge' => 'lodge', 'caravan' => 'holiday home',
            'pod' => 'unit', 'pitch' => 'pitch', 'tent' => 'tent', 'dorm' => 'bed'][$this->kind] ?? 'room';
    }

    /** Dogs are welcome in this type, or in at least one of its rooms. */
    public function dogsSomewhere(): bool
    {
        return $this->pets || $this->units()->where('active', true)->where('dogs', true)->exists();
    }
}
