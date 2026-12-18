<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** "Email me when it's back": sent once when a sold-out product can be bought again. */
class StockAlert extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array { return ['sent_at' => 'datetime']; }

    public function product() { return $this->belongsTo(MenuItem::class, 'menu_item_id'); }
}
