<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseOrder extends Model
{
    protected $guarded = ['id', 'restaurant_id', 'number'];

    protected function casts(): array { return ['deliver_on' => 'date', 'sent_at' => 'datetime', 'received_at' => 'datetime']; }

    public function supplier() { return $this->belongsTo(Supplier::class); }
    public function lines() { return $this->hasMany(PurchaseOrderLine::class); }
    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function total(): int { return (int) round($this->lines->sum(fn ($l) => $l->packs * $l->pack_cost_pence)); }
}
