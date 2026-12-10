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
        'after_visit' => false,  // thank-you email the morning after a visit
        'review_url' => '',      // e.g. the restaurant's Google review link
        'w_on_brand' => '',   // text on header and buttons; empty = pick automatically
        'w_text' => '#2b2f27', // main text in the booking form
        'w_muted' => '#6f7468', // small print and hints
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
    /** Text colour that reads well on the brand colour, unless the venue chose one. */
    public function brandInk(): string
    {
        $set = $this->setting('w_on_brand');
        if (is_string($set) && preg_match('/^#[0-9a-fA-F]{6}$/', $set)) {
            return $set;
        }
        return self::luminance($this->brand_colour ?: '#5f6d52') > 0.45 ? '#1f2420' : '#ffffff';
    }

    /** CSS custom properties for the booking page and widget. */
    public function widgetVars(): string
    {
        $hex = fn ($v, $d) => is_string($v) && preg_match('/^#[0-9a-fA-F]{6}$/', $v) ? $v : $d;
        $brand = $hex($this->brand_colour, '#5f6d52');
        return '--brand:' . $brand . ';--brand-soft:' . $brand . '1f;--brand-ink:' . $this->brandInk()
            . ';--w-text:' . $hex($this->setting('w_text'), '#2b2f27') . ';--w-muted:' . $hex($this->setting('w_muted'), '#6f7468') . ';';
    }

    public static function luminance(string $hex): float
    {
        $c = array_map(function ($x) {
            $x = hexdec($x) / 255;
            return $x <= 0.03928 ? $x / 12.92 : (($x + 0.055) / 1.055) ** 2.4;
        }, str_split(ltrim($hex, '#'), 2));
        return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
    }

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
    public function combos(): HasMany { return $this->hasMany(TableCombo::class)->orderBy('max_covers'); }
    public function waitlist(): HasMany { return $this->hasMany(WaitlistEntry::class)->orderBy('date')->orderBy('created_at'); }
    public function events(): HasMany { return $this->hasMany(Event::class)->orderBy('starts_at'); }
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

    /** The plan whose features apply now. Trials get everything so venues can try it all. */
    public function plan(): string
    {
        if ($this->trial_ends_at && $this->trial_ends_at->isFuture()) {
            return 'pro';
        }
        $sub = $this->subscription('default');
        if ($sub && $sub->valid()) {
            foreach (config('booksuite.plans') as $key => $plan) {
                if (in_array($sub->stripe_price, array_filter($plan['prices'] ?? []), true)) {
                    return $key;
                }
            }
            return 'growth';
        }
        if ($this->comped) {
            return config('booksuite.comped_plan', 'growth');
        }
        return 'starter';
    }

    public function allows(string $feature): bool
    {
        return in_array($feature, config('booksuite.plans.' . $this->plan() . '.allows', []), true);
    }

    /** Null means unlimited. */
    public function limit(string $what): ?int
    {
        return config('booksuite.plans.' . $this->plan() . '.limits.' . $what);
    }

    /** Cheapest plan that includes a feature, for upgrade prompts. */
    public static function planFor(string $feature): string
    {
        foreach (config('booksuite.plans') as $key => $plan) {
            if (in_array($feature, $plan['allows'] ?? [], true)) {
                return $plan['name'];
            }
        }
        return 'Pro';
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
