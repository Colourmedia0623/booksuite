<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A group (chain) of restaurants run from one account. Owners and managers here can work in every site. */
class Group extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['settings' => 'array'];
    }

    public function restaurants(): HasMany
    {
        return $this->hasMany(Restaurant::class)->orderBy('name');
    }

    /** Its public address, made from the name the first time it's needed. */
    public function publicSlug(): string
    {
        if (! $this->slug) {
            $base = \Illuminate\Support\Str::slug($this->name) ?: 'group';
            $slug = $base;
            for ($i = 2; static::where('slug', $slug)->where('id', '!=', $this->id)->exists(); $i++) {
                $slug = $base . '-' . $i;
            }
            $this->forceFill(['slug' => $slug])->save();
        }
        return $this->slug;
    }

    /** Properties in the group taking room bookings online. */
    public function stayProperties()
    {
        return $this->restaurants()->get()->filter(fn ($r) => $r->allows('stays') && $r->hasAccess() && $r->setting('stays_on') && $r->stayTypes()->where('active', true)->exists())->values();
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('role')->withTimestamps()->orderBy('name');
    }
}
