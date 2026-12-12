<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockCount extends Model
{
    protected $guarded = ['id', 'restaurant_id'];

    protected function casts(): array { return ['lines' => 'array', 'result' => 'array', 'finished_at' => 'datetime']; }
}
