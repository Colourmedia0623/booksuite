<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PosAudit extends Model
{
    protected $table = 'pos_audit';
    protected $guarded = ['id'];
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['details' => 'array', 'created_at' => 'datetime'];
    }

    public function staff() { return $this->belongsTo(PosStaff::class, 'staff_id'); }
    public function approver() { return $this->belongsTo(PosStaff::class, 'approved_by'); }
}
