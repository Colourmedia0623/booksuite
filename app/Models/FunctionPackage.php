<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A ready-made set of items, e.g. a day delegate rate or a wedding package. */
class FunctionPackage extends Model
{
    protected $guarded = ['id', 'restaurant_id'];

    protected function casts(): array
    {
        return ['items' => 'array', 'active' => 'boolean'];
    }
}
