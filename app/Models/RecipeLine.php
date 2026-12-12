<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RecipeLine extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array { return ['qty' => 'float']; }

    public function stockItem() { return $this->belongsTo(StockItem::class); }
    public function menuItem() { return $this->belongsTo(MenuItem::class); }
}
