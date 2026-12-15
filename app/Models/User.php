<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = ['name', 'email', 'phone', 'password'];
    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'is_admin' => 'boolean', 'two_factor_secret' => 'encrypted', 'two_factor_recovery' => 'encrypted:array', 'two_factor_confirmed_at' => 'datetime'];
    }

    public function restaurants(): BelongsToMany
    {
        return $this->belongsToMany(Restaurant::class)->withPivot('role')->withTimestamps()->orderBy('name');
    }

    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class)->withPivot('role')->withTimestamps()->orderBy('name');
    }

    public function roleAt(Restaurant $r): ?string
    {
        if ($this->is_admin) {
            return 'owner';
        }
        $rank = ['staff' => 1, 'manager' => 2, 'owner' => 3];
        $own = $this->restaurants()->where('restaurants.id', $r->id)->first()?->pivot->role;
        // Group owners and managers work in every restaurant in the group.
        $viaGroup = $r->group_id ? $this->groups()->where('groups.id', $r->group_id)->first()?->pivot->role : null;
        if ($own && $viaGroup) {
            return ($rank[$viaGroup] ?? 0) > ($rank[$own] ?? 0) ? $viaGroup : $own;
        }
        return $own ?? $viaGroup;
    }

    public function groupRole(Group $g): ?string
    {
        return $this->is_admin ? 'owner' : $this->groups()->where('groups.id', $g->id)->first()?->pivot->role;
    }

    /** Every restaurant this person can open: their own, and every site in their groups. */
    public function allRestaurants()
    {
        $groupIds = $this->groups()->pluck('groups.id');
        return Restaurant::whereIn('id', $this->restaurants()->pluck('restaurants.id'))
            ->orWhereIn('group_id', $groupIds)->orderBy('name')->get();
    }

    /** owner > manager > staff */
    public function can_(Restaurant $r, string $need): bool
    {
        $rank = ['staff' => 1, 'manager' => 2, 'owner' => 3];
        $role = $this->roleAt($r);
        return $role && ($rank[$role] ?? 0) >= ($rank[$need] ?? 9);
    }
}
