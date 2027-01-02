<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** What guests book: "Double room", "Shepherd's hut", "Hardstanding pitch with hook-up". */
class StayType extends Model
{
    protected static function booted(): void
    {
        $mark = fn (StayType $t) => \App\Support\ChannexDirty::type($t->restaurant_id, $t->id);
        static::saved(function (StayType $t) use ($mark) {
            if (! array_diff(array_keys($t->getChanges()), ['channex_room_type_id', 'channex_rate_plan_id', 'channex_bb_rate_plan_id', 'updated_at'])) {
                return;   // only the Channex links were saved
            }
            $mark($t);
        });
    }

    /** Breakfast is sold as an extra, at a price: the booking sites also get a Bed and breakfast rate. */
    public function sellsBb(): bool
    {
        return $this->breakfast === 'extra' && (int) $this->breakfast_pence > 0;
    }

    /** The Bed and breakfast price for a night, from the room-only price: breakfast for the guests the price covers. */
    public function bbPrice(int $roomPence): int
    {
        return $roomPence + (int) $this->breakfast_pence * min(max(1, (int) $this->included), max(1, (int) $this->sleeps));
    }

    public const KINDS = ['room' => 'Room or suite', 'apartment' => 'Apartment or flat', 'cottage' => 'Cottage or whole place', 'house' => 'House or villa', 'lodge' => 'Lodge or chalet',
        'caravan' => 'Caravan or holiday home', 'pod' => 'Pod, hut or cabin', 'tent' => 'Bell tent or yurt', 'pitch' => 'Pitch', 'dorm' => 'Bunk or dorm bed'];
    /** What guests choose between on the booking page. */
    public const GROUPS = ['room' => 'Rooms & suites', 'apartment' => 'Apartments', 'cottage' => 'Cottages', 'house' => 'Houses & villas', 'lodge' => 'Lodges & chalets',
        'caravan' => 'Caravans & holiday homes', 'pod' => 'Pods & cabins', 'tent' => 'Glamping tents', 'pitch' => 'Pitches', 'dorm' => 'Bunkhouse'];
    /** Facilities, in groups for the property page and the filters. The flat AMENITIES list stays for the existing code. */
    public const FACILITY_GROUPS = [
        'Setting' => ['countryside' => 'In the countryside', 'village' => 'In a village', 'town' => 'In a town', 'coast' => 'By the coast', 'seaview' => 'Sea views', 'view' => 'Great views', 'water' => 'Waterside', 'pub' => 'Pub within a mile', 'shop' => 'Shop nearby', 'beach' => 'Beach within a mile'],
        'Good for' => ['couples' => 'Couples', 'families' => 'Families', 'groups' => 'Big groups', 'romantic' => 'Romantic breaks', 'luxury' => 'Luxury', 'character' => 'Character and history', 'unique' => 'Something different', 'eco' => 'Eco-friendly', 'farm' => 'Farm stay', 'value' => 'Good value'],
        'Inside' => ['wifi' => 'Wi-Fi', 'tv' => 'TV', 'woodburner' => 'Wood-burning stove', 'fireplace' => 'Open fire', 'heating' => 'Central heating', 'aircon' => 'Air conditioning', 'games' => 'Games and books', 'gamesroom' => 'Games room', 'linen' => 'Bed linen and towels', 'kingbed' => 'King-size bed'],
        'Kitchen' => ['kitchen' => 'Kitchen', 'dishwasher' => 'Dishwasher', 'washer' => 'Washing machine', 'dryer' => 'Tumble dryer', 'kettle' => 'Tea and coffee', 'highchair' => 'Highchair', 'cot' => 'Travel cot'],
        'Bathrooms' => ['ensuite' => 'En-suite', 'bath' => 'Bath', 'shower' => 'Walk-in shower'],
        'Outside' => ['garden' => 'Garden', 'enclosed' => 'Enclosed garden', 'bbq' => 'Barbecue', 'firepit' => 'Fire pit', 'hottub' => 'Hot tub', 'sauna' => 'Sauna', 'pool' => 'Swimming pool', 'fishing' => 'Private fishing', 'stabling' => 'Stabling'],
        'Getting there' => ['parking' => 'Parking', 'evcharger' => 'EV charger', 'bikestore' => 'Secure bike store', 'electric' => 'Electric hook-up'],
        'Accessibility' => ['accessible' => 'Step-free', 'groundfloor' => 'Ground-floor bedroom', 'singlestorey' => 'All on one floor', 'wetroom' => 'Wet room', 'wheelchair' => 'Wheelchair accessible'],
    ];
    public const AMENITIES = ['ensuite' => 'En-suite', 'wifi' => 'Wi-Fi', 'parking' => 'Parking', 'tv' => 'TV', 'kitchen' => 'Kitchen', 'hottub' => 'Hot tub', 'view' => 'View', 'accessible' => 'Step-free', 'electric' => 'Electric hook-up', 'firepit' => 'Fire pit', 'bath' => 'Bath', 'kettle' => 'Tea and coffee',
        'woodburner' => 'Wood-burning stove', 'fireplace' => 'Open fire', 'heating' => 'Central heating', 'aircon' => 'Air conditioning', 'games' => 'Games and books', 'dishwasher' => 'Dishwasher', 'washer' => 'Washing machine', 'dryer' => 'Tumble dryer', 'highchair' => 'Highchair', 'cot' => 'Travel cot',
        'shower' => 'Walk-in shower', 'garden' => 'Garden', 'enclosed' => 'Enclosed garden', 'bbq' => 'Barbecue', 'pool' => 'Swimming pool', 'water' => 'Waterside', 'evcharger' => 'EV charger', 'groundfloor' => 'Ground-floor bedroom', 'pub' => 'Pub within a mile', 'shop' => 'Shop nearby',
        'countryside' => 'In the countryside', 'village' => 'In a village', 'town' => 'In a town', 'coast' => 'By the coast', 'seaview' => 'Sea views', 'beach' => 'Beach within a mile',
        'couples' => 'Couples', 'families' => 'Families', 'groups' => 'Big groups', 'romantic' => 'Romantic breaks', 'luxury' => 'Luxury', 'character' => 'Character and history', 'unique' => 'Something different', 'eco' => 'Eco-friendly', 'farm' => 'Farm stay', 'value' => 'Good value',
        'gamesroom' => 'Games room', 'linen' => 'Bed linen and towels', 'kingbed' => 'King-size bed', 'sauna' => 'Sauna', 'fishing' => 'Private fishing', 'stabling' => 'Stabling', 'bikestore' => 'Secure bike store',
        'singlestorey' => 'All on one floor', 'wetroom' => 'Wet room', 'wheelchair' => 'Wheelchair accessible'];

    protected $guarded = ['id', 'restaurant_id'];

    protected function casts(): array
    {
        return ['arrival_days' => 'array', 'depart_days' => 'array', 'breaks' => 'array', 'highlights' => 'array', 'sections' => 'array', 'nearby' => 'array', 'breaks_only' => 'boolean', 'gap_fill' => 'boolean', 'amenities' => 'array', 'photos' => 'array', 'guide' => 'array', 'key_safe' => 'boolean', 'pets' => 'boolean', 'smoking' => 'boolean', 'choose_room' => 'boolean', 'active' => 'boolean', 'lat' => 'float', 'lng' => 'float', 'commission_pct' => 'decimal:2', 'banner_until' => 'date', 'price_from' => 'boolean'];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function units() { return $this->hasMany(StayUnit::class)->orderBy('sort')->orderBy('name'); }
    public function rates() { return $this->hasMany(StayRate::class)->orderBy('date_from'); }
    public function dayRates() { return $this->hasMany(StayDayRate::class)->orderBy('date'); }
    public function owner() { return $this->belongsTo(StayOwner::class, 'stay_owner_id'); }

    public const DAYS = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];

    /** The agency's commission on this property, as a percentage (0 when it isn't an owner's). */
    public function commission(): float
    {
        if ($this->commission_pct !== null) return (float) $this->commission_pct;
        return $this->owner ? $this->owner->commission() : 0.0;
    }

    /** The set breaks as words: "Fri–Mon (3 nights), Mon–Fri (4 nights)". */
    public function breaksText(): string
    {
        return collect((array) $this->breaks)->map(function ($b) {
            $start = (int) ($b['start'] ?? 0); $n = (int) ($b['nights'] ?? 0);
            if (! $start || ! $n) return null;
            $end = (($start - 1 + $n) % 7) + 1;
            return ($b['name'] ?? '') !== '' ? $b['name'] . ' (' . mb_substr(self::DAYS[$start], 0, 3) . '–' . mb_substr(self::DAYS[$end], 0, 3) . ', ' . $n . ' nights)'
                : mb_substr(self::DAYS[$start], 0, 3) . '–' . mb_substr(self::DAYS[$end], 0, 3) . ' (' . $n . ' nights)';
        })->filter()->implode(', ');
    }

    /** Where it is, in a few words. */
    public function reviews() { return $this->hasMany(StayReview::class)->where('hidden', false)->latest('stayed_on')->latest('id'); }

    /** The offer banner shown across the photo, while it's still within its date. */
    public function bannerText(?\DateTimeInterface $today = null): ?string
    {
        $b = trim((string) $this->banner);
        if ($b === '') { return null; }
        if ($this->banner_until && $this->banner_until->format('Y-m-d') < ($today ?? now())->format('Y-m-d')) { return null; }
        return $b;
    }

    /** The lowest nightly price. */
    public function fromPence(): int
    {
        return min((int) $this->price_pence, (int) ($this->weekend_pence ?: $this->price_pence));
    }

    /** The price as the place shows it: [pence, 'night'|'week']. */
    public function shownPrice(): array
    {
        return $this->price_show === 'week' ? [(int) ($this->week_pence ?: $this->fromPence() * 7), 'week'] : [$this->fromPence(), 'night'];
    }

    /** "From £1,605 per week", "£145 a night" and so on. */
    public function priceText(bool $lower = false): string
    {
        [$p, $per] = $this->shownPrice();
        $m = preg_replace('/\.00$/', '', Booking::money($p));
        $t = $per === 'week' ? ($this->price_from !== false ? __('From :v1 per week', ['v1' => $m]) : __(':v1 per week', ['v1' => $m])) : ($this->price_from !== false ? __('From :v1 a night', ['v1' => $m]) : __(':v1 a night', ['v1' => $m]));
        return $lower ? lcfirst($t) : $t;
    }

    public function placeText(): string
    {
        return collect([$this->town, $this->area])->filter()->unique()->implode(', ');
    }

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
