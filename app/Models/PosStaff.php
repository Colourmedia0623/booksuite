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
        return ['active' => 'boolean'];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function isManager(): bool { return $this->role === 'manager'; }

    /** The active staff member with this PIN, if any. */
    public static function byPin(Restaurant $r, string $pin): ?self
    {
        if (! preg_match('/^\d{4,6}$/', $pin)) {
            return null;
        }
        return static::where('restaurant_id', $r->id)->where('active', true)->get()->first(fn ($s) => Hash::check($pin, $s->pin_hash));
    }

    public function setPin(string $pin): void
    {
        $this->pin_hash = Hash::make($pin);
    }
}
