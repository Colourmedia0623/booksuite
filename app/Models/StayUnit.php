<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** An actual room, cottage, pod or pitch. */
class StayUnit extends Model
{
    protected static function booted(): void
    {
        $mark = fn (StayUnit $u) => \App\Support\ChannexDirty::type($u->restaurant_id, $u->stay_type_id, 'avail');
        static::saved(function (StayUnit $u) use ($mark) {
            if ($u->wasRecentlyCreated || $u->wasChanged(['active', 'housekeeping', 'stay_type_id'])) {
                $mark($u);
            }
        });
        static::deleted($mark);
    }

    public const BEDS = ['king' => ['King-size bed', 'King-size beds'], 'double' => ['Double bed', 'Double beds'], 'single' => ['Single bed', 'Single beds'], 'sofa' => ['Sofa bed', 'Sofa beds'], 'bunk' => ['Bunk bed', 'Bunk beds']];
    public const HOUSEKEEPING = ['clean' => 'Clean', 'dirty' => 'To clean', 'inspect' => 'To check', 'out' => 'Out of order'];

    protected $guarded = ['id', 'restaurant_id', 'ical_token'];

    protected function casts(): array
    {
        return ['ical_imports' => 'array', 'photos' => 'array', 'features' => 'array', 'beds' => 'array', 'family' => 'boolean', 'cot' => 'boolean', 'dogs' => 'boolean', 'active' => 'boolean', 'ical_synced_at' => 'datetime'];
    }

    public function type() { return $this->belongsTo(StayType::class, 'stay_type_id'); }
    public function blocks() { return $this->hasMany(StayBlock::class); }
    public function stays() { return $this->hasMany(Stay::class); }

    /** How many this room sleeps (its own number, or the room type's). */
    public function sleepsUpTo(): int
    {
        return (int) ($this->sleeps ?: $this->type?->sleeps ?: 2);
    }

    /** Whether dogs may stay in this room (its own setting, or the room type's). */
    public function dogsWelcome(): bool
    {
        return $this->dogs ?? (bool) $this->type?->pets;
    }

    /** e.g. "1 king-size bed, 2 single beds" (or the room type's beds text). */
    public function bedsText(): ?string
    {
        $out = [];
        foreach (self::BEDS as $k => [$one, $many]) {
            $n = (int) (($this->beds ?? [])[$k] ?? 0);
            if ($n > 0) {
                $out[] = $n . ' ' . mb_strtolower($n === 1 ? $one : $many);
            }
        }
        return $out ? implode(', ', $out) : $this->type?->beds;
    }

    /** Can this room take this party? */
    public function fits(int $guests, int $dogs = 0, bool $cot = false): bool
    {
        return $guests <= $this->sleepsUpTo() && (! $dogs || $this->dogsWelcome()) && (! $cot || $this->cot);
    }

    /** Short labels for guests: Family room, Cot available, Dogs welcome. */
    public function badges(): array
    {
        return array_values(array_filter([$this->family ? 'Family room' : null, $this->cot ? 'Cot available' : null, $this->dogsWelcome() ? 'Dogs welcome' : 'No dogs']));
    }

    /** Web addresses of this room's photos. */
    public function photoUrls(): array
    {
        return array_map(fn ($p) => \Illuminate\Support\Facades\Storage::disk('public')->url($p), (array) $this->photos);
    }

    public function icalUrl(): string
    {
        return route('public.ical', $this->ical_token);
    }
}
