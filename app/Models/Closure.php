<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Closure extends Model
{
    protected $guarded = ['id', 'restaurant_id'];

    protected function casts(): array
    {
        return ['date' => 'date'];
    }
}
