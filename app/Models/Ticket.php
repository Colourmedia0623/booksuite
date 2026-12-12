<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A kitchen or bar ticket: one course of one bill, or one online order. */
class Ticket extends Model
{
    protected $guarded = ['id', 'restaurant_id'];

    protected function casts(): array
    {
        return ['lines' => 'array', 'done_at' => 'datetime'];
    }

    public function check() { return $this->belongsTo(Check::class); }
    public function order() { return $this->belongsTo(Order::class); }
}
