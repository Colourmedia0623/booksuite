<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A customer's stars and words about something they bought. Shown once the business approves it. */
class ProductReview extends Model
{
    protected $guarded = ['id'];

    public function product() { return $this->belongsTo(MenuItem::class, 'menu_item_id'); }
    public function order() { return $this->belongsTo(Order::class); }
}
