<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** A guest's stay: room, cottage, pod or pitch, from arrival to departure. */
class Stay extends Model
{
    public const STATUSES = ['awaiting_payment' => 'Awaiting payment', 'confirmed' => 'Confirmed', 'checked_in' => 'Checked in', 'checked_out' => 'Checked out', 'cancelled' => 'Cancelled', 'no_show' => 'No-show', 'expired' => 'Not paid'];
    /** Stays that hold the room. */
    public const HOLDING = ['awaiting_payment', 'confirmed', 'checked_in'];
    public const PAY = ['deposit' => 'Deposit online', 'full' => 'Paid in full online', 'guarantee' => 'Card to guarantee', 'arrival' => 'Pay on arrival', 'channel' => 'Through the booking site'];

    protected $guarded = ['id', 'restaurant_id', 'token'];

    protected function casts(): array
    {
        return ['arrival' => 'immutable_date', 'departure' => 'immutable_date', 'agreed_at' => 'datetime', 'balance_due_on' => 'immutable_date', 'balance_reminded_at' => 'datetime', 'extras' => 'array', 'nights' => 'array', 'special' => 'array',
            'hold_until' => 'datetime', 'checked_in_at' => 'datetime', 'checked_out_at' => 'datetime', 'reminded_at' => 'datetime', 'cancelled_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        $mark = function (Stay $s) {
            $nights = fn ($a, $d) => \App\Support\ChannexDirty::mark($s->restaurant_id, $s->stay_type_id, $a, \Carbon\CarbonImmutable::parse($d)->subDay(), 'avail');
            if (! $s->wasRecentlyCreated && $s->exists && ! $s->wasChanged(['status', 'arrival', 'departure', 'stay_unit_id', 'stay_type_id', 'hold_until'])) {
                return;   // a note or payment changed: rooms free are the same
            }
            $nights($s->arrival, $s->departure);
            if ($s->getOriginal('arrival') && ($s->wasChanged(['arrival', 'departure', 'stay_type_id']))) {
                \App\Support\ChannexDirty::mark($s->restaurant_id, $s->getOriginal('stay_type_id'), $s->getOriginal('arrival'), \Carbon\CarbonImmutable::parse($s->getOriginal('departure'))->subDay(), 'avail');
            }
        };
        static::saved($mark);
        static::deleted($mark);
        static::creating(function (Stay $s) {
            $s->token ??= Str::random(40);
            $s->ref ??= strtoupper(Str::random(6));
        });
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function type() { return $this->belongsTo(StayType::class, 'stay_type_id'); }
    public function unit() { return $this->belongsTo(StayUnit::class, 'stay_unit_id'); }
    public function guest() { return $this->belongsTo(Guest::class); }
    public function charges() { return $this->hasMany(StayCharge::class)->orderBy('id'); }
    public function promo() { return $this->belongsTo(StayPromo::class, 'promo_id'); }
    public function package() { return $this->belongsTo(StayPackage::class, 'package_id'); }
    public function tableBookings() { return $this->hasMany(Booking::class)->orderBy('starts_at'); }
    public function orders() { return $this->hasMany(Order::class); }

    public function nightCount(): int { return (int) $this->arrival->diffInDays($this->departure); }
    public function guests(): int { return $this->adults + $this->children; }
    /** The key safe code for this booking, made when first needed (places with a key safe only). */
    public function keyCode(): ?string
    {
        if (! $this->type?->key_safe) {
            return null;
        }
        if (! $this->key_code && $this->exists) {
            $this->key_code = (string) random_int(1000, 9999);
            $this->saveQuietly();
        }
        return $this->key_code;
    }

    public function holds(): bool { return in_array($this->status, self::HOLDING, true); }

    /** Room and extras, plus anything added to the bill since (bar, dinner…). */
    public function totalDue(): int
    {
        return $this->total_pence + (int) $this->charges->where('kind', 'charge')->sum('amount_pence');
    }

    public function paid(): int
    {
        return (int) $this->charges->where('kind', 'payment')->sum('amount_pence') - (int) $this->charges->where('kind', 'refund')->sum('amount_pence');
    }

    public function balance(): int { return $this->totalDue() - $this->paid(); }

    /** Where the money stands for a holiday let: paid, due (with the date), overdue. */
    public function payState(?CarbonImmutable $today = null): string
    {
        if ($this->balance() <= 0) return 'paid';
        $today ??= CarbonImmutable::now('UTC')->startOfDay();
        if (! $this->balance_due_on) return 'on_arrival';
        return $this->balance_due_on->lt($today) ? 'overdue' : 'due';
    }

    public const DAMAGE = ['due' => 'To pay', 'held' => 'Held', 'returned' => 'Returned', 'kept' => 'Kept', 'part' => 'Part returned'];

    public function manageUrl(): string { return route('public.stay.manage', $this->token); }

    public function dates(): string
    {
        $a = $this->arrival; $d = $this->departure;
        return $a->format(\App\Support\Region::fmt('D j M', $this->restaurant)) . ' to ' . $d->format(\App\Support\Region::fmt('D j M Y', $this->restaurant)) . ' · ' . $this->nightCount() . ' night' . ($this->nightCount() === 1 ? '' : 's');
    }

    /** Free cancellation until this many days before arrival (from the restaurant's settings). */
    public function freeCancelUntil(): ?CarbonImmutable
    {
        $days = (int) $this->restaurant->setting('stays_cancel_days');
        return $days >= 0 ? $this->arrival->subDays($days) : null;
    }

    public function canCancelFree(): bool
    {
        if ($this->package?->nonrefundable) {
            return false;
        }
        $until = $this->freeCancelUntil();
        return $until && $this->restaurant->wallNow()->startOfDay()->lte($until);
    }
}
