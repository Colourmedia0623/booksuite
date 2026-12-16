<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One line in a card's history: stamps or points earned, a reward used, or a correction by staff. */
class LoyaltyMove extends Model
{
    protected $guarded = ['id', 'restaurant_id'];

    public const KINDS = ['earn' => 'Earned', 'redeem' => 'Reward used', 'adjust' => 'Changed by staff'];
    public const SOURCES = ['till' => 'Till', 'order' => 'Online order', 'stay' => 'Stay', 'staff' => 'Staff'];

    public function card() { return $this->belongsTo(LoyaltyCard::class, 'loyalty_card_id'); }
    public function check() { return $this->belongsTo(Check::class); }
    public function staff() { return $this->belongsTo(PosStaff::class, 'staff_id'); }
    public function user() { return $this->belongsTo(User::class); }
}
