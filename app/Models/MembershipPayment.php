<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MembershipPayment extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['covers_from' => 'immutable_date', 'covers_to' => 'immutable_date'];
    }

    public function membership() { return $this->belongsTo(Membership::class); }
}
