<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One go at taking a card payment on a card machine. */
class CardAttempt extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['meta' => 'array'];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function check() { return $this->belongsTo(Check::class); }
    public function reader() { return $this->belongsTo(CardReader::class, 'card_reader_id'); }
    public function staff() { return $this->belongsTo(PosStaff::class, 'staff_id'); }

    public function total(): int { return $this->amount_pence + $this->tip_pence; }

    public function done(): bool { return in_array($this->status, ['succeeded', 'failed', 'cancelled'], true); }
}
