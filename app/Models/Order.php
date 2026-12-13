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
        return ['collect_at' => 'immutable_datetime', 'placed_at' => 'datetime', 'ready_at' => 'datetime'];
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

    public function itemsTotal(): int { return (int) $this->total_pence - (int) $this->delivery_fee_pence; }
}
