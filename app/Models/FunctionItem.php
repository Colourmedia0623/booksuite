<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FunctionItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['qty' => 'float', 'vat_rate' => 'float', 'by_client' => 'boolean'];
    }

    public function booking() { return $this->belongsTo(FunctionBooking::class, 'function_booking_id'); }

    /** The line total, VAT included. */
    public function line(): int { return (int) round($this->qty * $this->unit_pence); }
}
