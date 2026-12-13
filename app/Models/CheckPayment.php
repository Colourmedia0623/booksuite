<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CheckPayment extends Model
{
    protected $guarded = ['id'];

    public const METHODS = ['cash' => 'Cash', 'card' => 'Card (own machine)', 'stripe' => 'Card (Stripe reader)', 'voucher' => 'Gift voucher', 'room' => 'Charged to a room'];

    public function check() { return $this->belongsTo(Check::class); }
    public function staff() { return $this->belongsTo(PosStaff::class, 'staff_id'); }
}
