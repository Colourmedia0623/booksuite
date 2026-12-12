<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseOrderLine extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array { return ['packs' => 'float', 'received_packs' => 'float']; }

    public function item() { return $this->belongsTo(StockItem::class, 'stock_item_id'); }
}
