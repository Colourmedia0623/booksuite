<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A restaurant's design for one kind of thing (emails, booking page, vouchers, QR cards, a poster). */
class Design extends Model
{
    protected $guarded = ['id', 'restaurant_id'];

    protected function casts(): array
    {
        return ['style' => 'array', 'blocks' => 'array'];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
}
