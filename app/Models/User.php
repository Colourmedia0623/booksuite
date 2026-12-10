<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = ['name', 'email', 'phone', 'password'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'is_admin' => 'boolean'];
    }

    public function restaurants(): BelongsToMany
    {
        return $this->belongsToMany(Restaurant::class)->withPivot('role')->withTimestamps()->orderBy('name');
    }

    public function roleAt(Restaurant $r): ?string
    {
        if ($this->is_admin) {
            return 'owner';
        }
        return $this->restaurants()->where('restaurants.id', $r->id)->first()?->pivot->role;
    }

    /** owner > manager > staff */
    public function can_(Restaurant $r, string $need): bool
    {
        $rank = ['staff' => 1, 'manager' => 2, 'owner' => 3];
        $role = $this->roleAt($r);
        return $role && ($rank[$role] ?? 0) >= ($rank[$need] ?? 9);
    }
}
