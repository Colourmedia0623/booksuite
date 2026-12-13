<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A line on a stay's bill: a charge (bar, dinner, extras added later), a payment, or a refund. */
class StayCharge extends Model
{
    protected $guarded = ['id'];

    public function stay() { return $this->belongsTo(Stay::class); }
    public function check() { return $this->belongsTo(Check::class); }
    public function order() { return $this->belongsTo(Order::class); }
}
