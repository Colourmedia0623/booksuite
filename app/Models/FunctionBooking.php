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
        return ['date' => 'immutable_date', 'hold_until' => 'immutable_date', 'timeline' => 'array', 'sent_at' => 'datetime', 'accepted_at' => 'datetime'];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function space() { return $this->belongsTo(FunctionSpace::class, 'function_space_id'); }
    public function items() { return $this->hasMany(FunctionItem::class)->orderBy('sort')->orderBy('time')->orderBy('id'); }
    public function payments() { return $this->hasMany(FunctionPayment::class)->orderBy('due_on')->orderBy('id'); }
    public function enquiry() { return $this->belongsTo(Enquiry::class); }

    public function total(): int { return (int) $this->items->sum(fn ($i) => $i->line()); }
    public function vat(): int { return (int) round($this->items->sum(fn ($i) => $i->line() - $i->line() / (1 + $i->vat_rate / 100))); }
    public function paid(): int { return (int) $this->payments->whereNotNull('paid_at')->sum('amount_pence'); }
    public function due(): int { return max(0, $this->total() - $this->paid()); }
    public function proposalUrl(): string { return route('public.proposal', [$this->restaurant, $this->token]); }
    public function statusLabel(): string { return self::STATUSES[$this->status] ?? $this->status; }
    public function typeLabel(): string { return self::TYPES[$this->type] ?? $this->type; }
}
