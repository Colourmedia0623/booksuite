<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** A holiday property's owner, when an agency lets it for them: their commission and their private link. */
class StayOwner extends Model
{
    protected $guarded = ['id', 'restaurant_id', 'token'];

    protected function casts(): array
    {
        return ['commission_pct' => 'decimal:2', 'can_block' => 'boolean', 'last_seen_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(fn (StayOwner $o) => $o->token ??= Str::random(48));
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function types() { return $this->hasMany(StayType::class)->orderBy('sort')->orderBy('name'); }
    public function payouts() { return $this->hasMany(StayOwnerPayout::class)->orderByDesc('period_to'); }

    /** The commission the agency takes, as a percentage. */
    public function commission(): float
    {
        return (float) ($this->commission_pct ?? $this->restaurant->setting('owners_commission') ?? 20);
    }

    public function portalUrl(): string
    {
        return route('owner.home', $this->token);
    }

    /** A new private link: the old one stops working. */
    public function newLink(): void
    {
        $this->forceFill(['token' => Str::random(48)])->save();
    }
}
