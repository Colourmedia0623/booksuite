<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A product a treatment uses, e.g. 20 ml of massage oil. Charged lines are added to the guest's bill. */
class SpaServiceProduct extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['charge' => 'boolean', 'qty' => 'float'];
    }

    public function service() { return $this->belongsTo(SpaService::class, 'spa_service_id'); }
    public function stock() { return $this->belongsTo(StockItem::class, 'stock_item_id'); }

    /** What the product used costs the business, in pence. */
    public function cost(): float
    {
        return $this->stock ? $this->qty * $this->stock->unitCost() : 0.0;
    }
}
