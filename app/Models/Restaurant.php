<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Laravel\Cashier\Billable;

class Restaurant extends Model
{
    use Billable;

    protected $guarded = ['id', 'stripe_id', 'pm_type', 'pm_last_four', 'connect_id', 'connect_ready', 'comped', 'source'];

    public const DEFAULTS = [
        'interval' => 15,
        'dur_small' => 90,    // 1–2 people, minutes
        'dur_mid' => 105,     // 3–4
        'dur_large' => 120,   // 5+
        'max_party' => 8,
        'lead' => 60,         // minutes' notice
        'days_ahead' => 60,
        'auto_confirm' => true,
        'pacing' => 0,        // max covers arriving per slot, 0 = no limit
        'policy' => '',
        'deposit_on' => false,
        'deposit_pp' => 1000, // pence per person
        'deposit_from' => 6,
        'refund_hours' => 48,
        'email_reminders' => true,
        'sms_reminders' => false,
        'reminder_hours' => 24,
        'notify_email' => '',
        'ask_marketing' => true,
    ];

    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'online_enabled' => 'boolean',
            'connect_ready' => 'boolean',
            'comped' => 'boolean',
            'trial_ends_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Restaurant $r) {
            if (! $r->slug) {
                $base = Str::slug($r->name) ?: 'restaurant';
                $slug = $base;
                $i = 2;
                while (static::where('slug', $slug)->exists()) {
                    $slug = $base . '-' . $i++;
                }
                $r->slug = $slug;
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** One setting, falling back to the default. */
    public function setting(string $key): mixed
    {
        return ($this->settings ?? [])[$key] ?? self::DEFAULTS[$key] ?? null;
    }

    public function allSettings(): array
    {
        return array_merge(self::DEFAULTS, $this->settings ?? []);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('role')->withTimestamps();
    }

    public function areas(): HasMany { return $this->hasMany(Area::class)->orderBy('sort'); }
    public function tables(): HasMany { return $this->hasMany(Table::class)->orderBy('sort')->orderBy('name'); }
    public function periods(): HasMany { return $this->hasMany(ServicePeriod::class)->orderBy('weekday')->orderBy('first_booking'); }
    public function closures(): HasMany { return $this->hasMany(Closure::class)->orderBy('date'); }
    public function guests(): HasMany { return $this->hasMany(Guest::class); }
    public function bookings(): HasMany { return $this->hasMany(Booking::class); }

    /** Whether the restaurant can use BookSuite right now (trial, subscription, or granted). */
    public function hasAccess(): bool
    {
        return $this->comped
            || ($this->trial_ends_at && $this->trial_ends_at->isFuture())
            || $this->subscribed('default');
    }

    /** Diners can book online. */
    public function isLive(): bool
    {
        return $this->online_enabled && $this->hasAccess() && $this->tables()->where('online', true)->exists();
    }

    /**
     * The restaurant's local wall-clock time, as a plain (UTC-labelled) time. Booking times are stored
     * the same way, as local wall-clock times, so they compare directly.
     */
    public function wallNow(): \Carbon\CarbonImmutable
    {
        return \Carbon\CarbonImmutable::parse(now($this->timezone)->format('Y-m-d H:i:s'), 'UTC');
    }

    public function stripeName(): ?string { return $this->name; }
    public function stripeEmail(): ?string { return $this->email ?: $this->users()->wherePivot('role', 'owner')->value('email'); }

    public function publicUrl(): string { return route('public.book', $this); }
}
