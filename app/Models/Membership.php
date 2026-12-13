<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One person's membership: the plan, how they pay, and when it renews. */
class Membership extends Model
{
    public const STATUSES = ['pending' => 'Waiting for payment', 'active' => 'Active', 'past_due' => 'Payment overdue', 'lapsed' => 'Lapsed', 'cancelled' => 'Cancelled'];
    public const PAY = ['card' => 'Card, taken automatically', 'link' => 'Pays by link when it renews', 'staff' => 'Pays at reception'];
    public const METHODS = ['card' => 'Card', 'cash' => 'Cash', 'bank' => 'Bank transfer', 'stripe' => 'Paid online', 'card_auto' => 'Card (automatic)', 'other' => 'Other'];

    protected $guarded = ['id', 'restaurant_id'];

    protected function casts(): array
    {
        return ['starts_on' => 'immutable_date', 'renews_on' => 'immutable_date', 'reminded_for' => 'immutable_date', 'cancelled_at' => 'datetime', 'auto_renew' => 'boolean'];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function guest() { return $this->belongsTo(Guest::class); }
    public function plan() { return $this->belongsTo(MembershipPlan::class, 'membership_plan_id'); }
    public function payments() { return $this->hasMany(MembershipPayment::class)->orderByDesc('id'); }

    /** Members get their benefits while active, and for a week's grace while a payment is overdue. */
    public function current(): bool
    {
        return in_array($this->status, ['active', 'past_due'], true);
    }

    public function daysLeft(): ?int
    {
        return $this->renews_on ? (int) $this->restaurant->wallNow()->startOfDay()->diffInDays($this->renews_on, false) : null;
    }
}
