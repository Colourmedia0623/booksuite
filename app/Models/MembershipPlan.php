<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A membership on offer: what it costs, how often, and what members get. */
class MembershipPlan extends Model
{
    public const PERIODS = ['month' => 'Monthly', 'year' => 'Yearly'];

    protected $guarded = ['id', 'restaurant_id'];

    protected function casts(): array
    {
        return ['areas' => 'array', 'free_services' => 'array', 'public' => 'boolean', 'active' => 'boolean'];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function memberships() { return $this->hasMany(Membership::class); }

    public function covers(string $area): bool
    {
        return in_array($area, (array) $this->areas, true);
    }

    public function priceText(): string
    {
        return Booking::money((int) $this->price_pence, $this->restaurant) . ($this->period === 'year' ? ' a year' : ' a month');
    }

    /** What members get, in plain words. */
    public function benefits(): array
    {
        $out = [];
        $names = collect((array) $this->areas)->map(fn ($k) => \App\Support\Leisure::AREAS[$k][0] ?? null)->filter()->implode(', ');
        if ($this->free_services) {
            $out[] = 'Included: ' . SpaService::whereIn('id', (array) $this->free_services)->orderBy('name')->pluck('name')->implode(', ');
        }
        if ($this->discount_percent) {
            $out[] = $this->discount_percent . '% off ' . ($names ?: 'bookings');
        }
        if ($this->dining_discount) {
            $out[] = $this->dining_discount . '% off food and drink';
        }
        if ($this->book_ahead_days) {
            $out[] = 'Book up to ' . $this->book_ahead_days . ' days ahead';
        }
        if (SpaService::where('restaurant_id', $this->restaurant_id)->where('members_only', true)->whereIn('area', (array) $this->areas)->exists()) {
            $out[] = 'Members-only times and sessions';
        }
        return $out;
    }

    public function isFull(): bool
    {
        return $this->max_members !== null && $this->memberships()->whereIn('status', ['active', 'past_due', 'pending'])->count() >= $this->max_members;
    }
}
