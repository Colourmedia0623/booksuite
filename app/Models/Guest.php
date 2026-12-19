<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Guest extends Model
{
    protected $guarded = ['id', 'restaurant_id', 'password', 'email_verified_at'];
    protected $hidden = ['password'];

    public const TAGS = ['VIP', 'Regular', 'Vegan', 'Vegetarian', 'Allergy', 'Wheelchair', 'High chair', 'Birthday', 'Anniversary', 'Press', 'Staff'];

    /** Their address book, the usual one first. */
    public function addresses() { return $this->hasMany(GuestAddress::class)->orderByDesc('is_default')->orderBy('label')->orderBy('name'); }

    /**
     * Keep an address they've just sent to: added once (matched by street and postcode), the first one becoming the usual one.
     */
    public function rememberAddress(array $a): ?GuestAddress
    {
        if (empty($a['address']) || empty($a['postcode'])) { return null; }
        $k = GuestAddress::key((string) $a['address'], (string) $a['postcode']);
        foreach ($this->addresses()->get() as $x) { if (GuestAddress::key($x->address, $x->postcode) === $k) { return $x; } }
        if ($this->addresses()->count() >= 50) { return null; }
        $g = new GuestAddress(['name' => mb_substr((string) ($a['name'] ?? '') ?: (string) $this->name, 0, 120), 'address' => mb_substr((string) $a['address'], 0, 200),
            'first_name' => isset($a['first']) ? mb_substr((string) $a['first'], 0, 60) : null, 'last_name' => isset($a['last']) ? mb_substr((string) $a['last'], 0, 60) : null,
            'line1' => isset($a['line1']) ? mb_substr((string) $a['line1'], 0, 100) : null, 'line2' => isset($a['line2']) ? mb_substr((string) $a['line2'], 0, 100) : null,
            'county' => ($a['county'] ?? '') !== '' ? mb_substr((string) $a['county'], 0, 60) : null,
            'town' => mb_substr((string) ($a['town'] ?? ''), 0, 80), 'postcode' => mb_substr((string) $a['postcode'], 0, 12), 'is_default' => ! $this->addresses()->exists()]);
        $g->guest_id = $this->id;
        $g->save();
        return $g;
    }

    protected function casts(): array
    {
        return ['tags' => 'array', 'last_visit_at' => 'datetime', 'marketing_opt_in' => 'boolean', 'birthday' => 'date', 'anniversary' => 'date', 'email_verified_at' => 'datetime', 'last_login_at' => 'datetime'];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function bookings() { return $this->hasMany(Booking::class)->orderByDesc('starts_at'); }
    public function stays() { return $this->hasMany(Stay::class)->orderByDesc('arrival'); }
    public function loyaltyCards() { return $this->hasMany(LoyaltyCard::class); }
    public function memberships() { return $this->hasMany(Membership::class)->orderByDesc('id'); }

    /** Their current membership, if any (active, or in the grace week after a missed payment). */
    public function membership(): ?Membership
    {
        return $this->memberships()->whereIn('status', ['active', 'past_due'])->with('plan')->first();
    }

    public function hasAccount(): bool { return (bool) $this->password && (bool) $this->email_verified_at; }

    /** Finds the guest by email or phone at this restaurant, or creates one. */
    public static function match(Restaurant $r, string $name, ?string $email, ?string $phone): self
    {
        $digits = $phone ? preg_replace('/\D/', '', $phone) : '';
        $q = static::where('restaurant_id', $r->id);
        $g = null;
        if ($email) {
            $g = (clone $q)->whereRaw('LOWER(email) = ?', [strtolower($email)])->first();
        }
        if (! $g && strlen($digits) >= 9) {
            $g = (clone $q)->whereNotNull('phone')->get()->first(fn ($x) => substr(preg_replace('/\D/', '', $x->phone), -9) === substr($digits, -9));
        }
        if (! $g) {
            $g = new static(['name' => $name, 'email' => $email ?: null, 'phone' => $phone ?: null]);
            $g->restaurant_id = $r->id;
            $g->save();
        } else {
            $g->fill(array_filter(['email' => $g->email ?: $email, 'phone' => $g->phone ?: $phone]))->save();
        }
        return $g;
    }

    public function unsubscribeUrl(): string
    {
        return \Illuminate\Support\Facades\URL::signedRoute('public.unsubscribe', ['guest' => $this->id]);
    }
}
