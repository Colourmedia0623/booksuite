<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ZReport extends Model
{
    protected $guarded = ['id', 'restaurant_id'];

    public function till() { return $this->belongsTo(Till::class); }

    protected function casts(): array
    {
        return ['data' => 'array', 'from_at' => 'datetime', 'to_at' => 'datetime'];
    }
}
