<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WaitlistEntry extends Model
{
    protected $guarded = ['id', 'restaurant_id'];

    public const STATUSES = ['waiting' => 'Waiting', 'offered' => 'Table offered', 'booked' => 'Booked', 'removed' => 'Removed'];

    protected function casts(): array
    {
        return ['date' => 'date', 'offered_at' => 'datetime'];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }

    public function window(): string
    {
        $f = $this->from_time ? substr($this->from_time, 0, 5) : null;
        $u = $this->until_time ? substr($this->until_time, 0, 5) : null;
        return $f && $u ? "$f–$u" : ($f ? "after $f" : ($u ? "before $u" : 'any time'));
    }
}
