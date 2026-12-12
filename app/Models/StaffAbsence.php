<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Holiday, sickness or other time someone can't work. */
class StaffAbsence extends Model
{
    protected $guarded = ['id', 'restaurant_id'];

    public const REASONS = ['holiday' => 'Holiday', 'sick' => 'Sick', 'unavailable' => 'Not available', 'other' => 'Other'];

    protected function casts(): array
    {
        return ['date_from' => 'date', 'date_to' => 'date'];
    }

    public function staff() { return $this->belongsTo(PosStaff::class, 'staff_id'); }
    public function label(): string { return self::REASONS[$this->reason] ?? 'Off'; }
}
