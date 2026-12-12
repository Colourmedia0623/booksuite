<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ZReport extends Model
{
    protected $guarded = ['id', 'restaurant_id'];

    protected function casts(): array
    {
        return ['data' => 'array', 'from_at' => 'datetime', 'to_at' => 'datetime'];
    }
}
