<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockMove extends Model
{
    protected $guarded = ['id'];
    public const UPDATED_AT = null;
    public const REASONS = ['sale' => 'Sold', 'return' => 'Returned', 'delivery' => 'Delivery', 'waste' => 'Waste', 'count' => 'Stock count', 'adjust' => 'Adjustment'];

    protected function casts(): array { return ['change' => 'float', 'after' => 'float', 'created_at' => 'datetime']; }

    public function item() { return $this->belongsTo(StockItem::class, 'stock_item_id'); }
}
