<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A food order: from a table's QR code, for collection or for delivery. */
class Order extends Model
{
    protected $guarded = ['id', 'restaurant_id', 'token', 'number'];

    public const STATUSES = ['pending_payment' => 'Waiting for payment', 'new' => 'New', 'preparing' => 'Being prepared', 'ready' => 'Ready', 'done' => 'Done', 'cancelled' => 'Cancelled'];

    protected function casts(): array
    {
        return ['collect_at' => 'immutable_datetime', 'placed_at' => 'datetime', 'ready_at' => 'datetime', 'packed_at' => 'datetime', 'dispatched_at' => 'datetime'];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function table() { return $this->belongsTo(Table::class); }
    public function stay() { return $this->belongsTo(Stay::class); }
    public function items() { return $this->hasMany(OrderItem::class); }

    public function url(): string { return route('public.order.status', $this->token); }
    public function total(): string { return Booking::money($this->total_pence); }
    public function statusLabel(): string { return self::STATUSES[$this->status] ?? $this->status; }
    public function label(): string { return '#' . $this->number . ($this->type === 'table' ? ' · ' . ($this->getRelationValue('table')?->name ?? 'Table') : (['delivery' => ' · Delivery', 'kiosk' => ' · Kiosk', 'room' => ' · Room service'][$this->type] ?? ' · Collection')); }
    public function dineLabel(): ?string { return ['eatin' => 'Eat in', 'takeaway' => 'Take away'][$this->dine] ?? null; }

    /** What the items came to, before any money off, postage or delivery. */
    public function itemsTotal(): int
    {
        return (int) $this->total_pence - (int) $this->delivery_fee_pence - (int) $this->post_pence + (int) $this->discount_pence + (int) $this->member_pence + (int) $this->points_pence;
    }

    /** Still to pay by card: the total less what a gift voucher paid. */
    public function dueOnline(): int
    {
        return max(0, (int) $this->total_pence + (int) $this->tip_pence - (int) $this->voucher_pence);
    }

    /** Money off and postage, for receipts: [label, pence]. */
    public function adjustments(): array
    {
        $l = [];
        if ($this->discount_pence) { $l[] = ['Discount' . ($this->discount_code_id ? ' (' . (\App\Models\DiscountCode::whereKey($this->discount_code_id)->value('code') ?? 'code') . ')' : ''), -(int) $this->discount_pence]; }
        if ($this->member_pence) { $l[] = ['Card member discount', -(int) $this->member_pence]; }
        if ($this->points_pence) { $l[] = [$this->points_used . ' loyalty points', -(int) $this->points_pence]; }
        if ($this->post_pence) { $l[] = ['Postage', (int) $this->post_pence]; }
        if ($this->voucher_pence) { $l[] = ['Paid by gift voucher', -(int) $this->voucher_pence]; }
        return $l;
    }

    public function shop() { return $this->belongsTo(Shop::class); }
}
