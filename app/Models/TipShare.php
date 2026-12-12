<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One share-out of tips and service charge to staff, kept as a record. */
class TipShare extends Model
{
    protected $guarded = ['id', 'restaurant_id'];

    protected function casts(): array
    {
        return ['date_from' => 'date', 'date_to' => 'date', 'lines' => 'array'];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function total(): int { return $this->tips_pence + $this->named_pence + $this->service_pence; }
}
