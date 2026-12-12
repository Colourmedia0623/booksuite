<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;

/** Someone who uses the till, identified by a 4 to 6 digit PIN. */
class PosStaff extends Model
{
    protected $table = 'pos_staff';
    protected $guarded = ['id', 'restaurant_id', 'pin_hash'];
    protected $hidden = ['pin_hash'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'in_tips' => 'boolean', 'till' => 'boolean', 'availability' => 'array', 'start_date' => 'date'];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function shifts() { return $this->hasMany(Shift::class, 'staff_id'); }
    public function absences() { return $this->hasMany(StaffAbsence::class, 'staff_id'); }

    public const DAYS = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];

    /** What this person said about a weekday: null (any time), 'off', or 'HH:MM–HH:MM'. */
    public function availableOn(int $isoDay): ?string
    {
        $a = $this->availability[$isoDay] ?? $this->availability[(string) $isoDay] ?? null;
        if (! $a) { return null; }
        if (! empty($a['off'])) { return 'off'; }
        return ! empty($a['from']) && ! empty($a['to']) ? $a['from'] . '–' . $a['to'] : null;
    }

    public function isManager(): bool { return $this->role === 'manager'; }

    /** The active staff member with this PIN, if any. */
    public static function byPin(Restaurant $r, string $pin): ?self
    {
        if (! preg_match('/^\d{4,6}$/', $pin)) {
            return null;
        }
        return static::where('restaurant_id', $r->id)->where('active', true)->where('till', true)->get()->first(fn ($s) => Hash::check($pin, $s->pin_hash));
    }

    public function setPin(string $pin): void
    {
        $this->pin_hash = Hash::make($pin);
    }
}
