<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CardReader extends Model
{
    protected $guarded = ['id', 'restaurant_id'];

    protected function casts(): array
    {
        return ['meta' => 'array'];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function till() { return $this->belongsTo(Till::class); }
}
