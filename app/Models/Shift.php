<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One shift on the rota. */
class Shift extends Model
{
    protected $guarded = ['id', 'restaurant_id'];

    protected function casts(): array
    {
        return ['date' => 'date'];
    }

    public function staff() { return $this->belongsTo(PosStaff::class, 'staff_id'); }

    /** Paid hours: end minus start (past midnight if needed), minus the break. */
    public function hours(): float
    {
        [$sh, $sm] = array_map('intval', explode(':', substr($this->starts, 0, 5)));
        [$eh, $em] = array_map('intval', explode(':', substr($this->ends, 0, 5)));
        $mins = ($eh * 60 + $em) - ($sh * 60 + $sm);
        if ($mins <= 0) {
            $mins += 1440;
        }
        return round(max(0, $mins - (int) $this->break_minutes) / 60, 2);
    }

    public function label(): string
    {
        return substr($this->starts, 0, 5) . '–' . substr($this->ends, 0, 5);
    }
}
