<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A wedding, conference, meeting or party: who, when, where, what's included, and how it's paid for. */
class FunctionBooking extends Model
{
    public const TYPES = ['conference' => 'Conference or meeting', 'wedding' => 'Wedding', 'party' => 'Party or celebration', 'dining' => 'Private dining', 'other' => 'Other event'];
    public const STATUSES = ['enquiry' => 'Enquiry', 'provisional' => 'Provisional', 'confirmed' => 'Confirmed', 'completed' => 'Completed', 'cancelled' => 'Cancelled', 'lost' => 'Not going ahead'];
    public const LIVE = ['enquiry', 'provisional', 'confirmed'];

    protected $guarded = ['id', 'restaurant_id', 'token'];

    protected function casts(): array
    {
        return ['date' => 'immutable_date', 'date_to' => 'immutable_date', 'hold_until' => 'immutable_date', 'timeline' => 'array', 'floor' => 'array', 'beo' => 'array', 'portal_guests' => 'boolean', 'planner' => 'array', 'sent_at' => 'datetime', 'accepted_at' => 'datetime'];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function space() { return $this->belongsTo(FunctionSpace::class, 'function_space_id'); }
    public function items() { return $this->hasMany(FunctionItem::class)->orderBy('sort')->orderBy('time')->orderBy('id'); }
    /** The schedule, and what's been paid (an unfinished "pay an amount" checkout isn't shown). */
    public function payments() { return $this->hasMany(FunctionPayment::class)->where(fn ($q) => $q->where('kind', 'scheduled')->orWhereNotNull('paid_at'))->orderByRaw('paid_at is null')->orderBy('due_on')->orderBy('id'); }
    public function enquiry() { return $this->belongsTo(Enquiry::class); }

    public function conversation() { return $this->hasOne(Conversation::class)->latestOfMany(); }
    public function guestList() { return $this->hasMany(FunctionGuest::class)->orderBy('sort')->orderBy('id'); }

    /** Teams on the event order (BEO), each with its own staff-only notes. */
    public const TEAMS = ['kitchen' => 'Kitchen', 'bar' => 'Bar', 'setup' => 'Set-up and housekeeping', 'av' => 'AV and equipment', 'foh' => 'Front of house'];

    public function itemsTotal(): int { return (int) $this->items->sum(fn ($i) => $i->line()); }

    /** A minimum spend: anything short of it is charged as a top-up. */
    public function shortfall(): int { return $this->min_spend_pence ? max(0, (int) $this->min_spend_pence - $this->itemsTotal()) : 0; }

    public function total(): int { return $this->itemsTotal() + $this->shortfall(); }

    public function vat(): int
    {
        $rate = (float) max(array_map('floatval', array_keys(\App\Support\Region::of($this->restaurant)['rates'])));
        return (int) round($this->items->sum(fn ($i) => $i->line() - $i->line() / (1 + $i->vat_rate / 100)) + $this->shortfall() * $rate / (100 + $rate));
    }

    /** Tables on the floor plan that seat people. */
    public function tables(): array
    {
        return array_values(array_filter((array) ($this->floor['items'] ?? []), fn ($t) => (int) ($t['seats'] ?? 0) > 0));
    }

    public function isWedding(): bool { return $this->type === 'wedding'; }

    /** The client stops changing guests and seating this many days before (as set up). */
    public function planningLocked(): bool
    {
        $days = (int) ($this->restaurant->setting('functions_lock_days') ?? 7);
        return in_array($this->status, ['cancelled', 'completed', 'lost'], true) || $this->date->subDays($days)->lt($this->restaurant->wallNow()->startOfDay());
    }
    public function paid(): int { return (int) $this->payments->whereNotNull('paid_at')->sum('amount_pence'); }
    public function due(): int { return max(0, $this->total() - $this->paid()); }
    public function proposalUrl(): string { return route('public.proposal', [$this->restaurant, $this->token]); }
    public function statusLabel(): string { return self::STATUSES[$this->status] ?? $this->status; }
    public function typeLabel(): string { return self::TYPES[$this->type] ?? $this->type; }
}
