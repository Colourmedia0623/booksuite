<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    protected $guarded = ['id', 'restaurant_id'];

    public function items() { return $this->hasMany(StockItem::class); }
}
