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

    /** Where someone works, for grouping the staff list. */
    public const AREAS = ['restaurant' => 'Restaurant & bar', 'kitchen' => 'Kitchen', 'hotel' => 'Hotel & front desk', 'housekeeping' => 'Housekeeping', 'spa' => 'Spa', 'golf' => 'Golf', 'tennis' => 'Tennis & racket sports', 'archery' => 'Archery & shooting', 'salon' => 'Hair & beauty', 'wellness' => 'Wellness', 'club' => 'Swimming pool, gym & classes', 'activities' => 'Activities', 'office' => 'Management & office'];

    /** Their column in the spa calendar, if they do treatments. */
    public function therapist() { return $this->hasOne(SpaResource::class, 'pos_staff_id'); }

    public function isTherapist(): bool { return (bool) $this->therapist?->active; }

    /** Puts them in (or takes them out of) the spa calendar, keeping their name and role in step. */
    public function syncTherapist(bool $on): void
    {
        $x = $this->therapist;
        if (! $on && ! $x) {
            return;
        }
        if (! $x) {
            $x = new SpaResource(['kind' => 'staff', 'sort' => (int) SpaResource::where('restaurant_id', $this->restaurant_id)->where('kind', 'staff')->max('sort') + 1]);
            $x->restaurant_id = $this->restaurant_id;
            $x->pos_staff_id = $this->id;
        }
        $new = ! $x->exists;
        // Their calendar is their department's (golf, tennis…), or the spa's.
        $area = array_key_exists((string) $this->area, \App\Support\Leisure::AREAS) ? $this->area : ($x->area ?: 'spa');
        $moved = ! $new && $x->area !== $area;
        $x->fill(['name' => mb_substr($this->name, 0, 80), 'subtitle' => $this->job, 'active' => $on && $this->active, 'area' => $area])->save();
        if ($new || $moved) {
            // They can do everything in that area that needs a member of staff, until set otherwise in its set-up.
            $x->services()->sync(SpaService::where('restaurant_id', $this->restaurant_id)->where('area', $area)->whereIn('needs', ['staff_room', 'staff'])->pluck('id'));
        }
        $this->setRelation('therapist', $x);
    }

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
