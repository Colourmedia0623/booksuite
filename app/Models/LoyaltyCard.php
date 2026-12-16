<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** A loyalty card: printed and handed out, or kept in a guest's online account. Collects stamps, points or both. */
class LoyaltyCard extends Model
{
    protected $guarded = ['id', 'restaurant_id', 'code'];

    protected function casts(): array
    {
        return ['last_used_at' => 'datetime'];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function guest() { return $this->belongsTo(Guest::class); }
    public function moves() { return $this->hasMany(LoyaltyMove::class)->orderByDesc('id'); }

    /** Easy to read out and type: no 0/O, 1/I/L. Shown as ABCD-EFGH. */
    public static function newCode(): string
    {
        do {
            $c = '';
            for ($i = 0; $i < 8; $i++) {
                $c .= 'ABCDEFGHJKMNPQRSTUVWXYZ23456789'[random_int(0, 30)];
            }
        } while (static::where('code', $c)->exists());
        return $c;
    }

    /** Whatever staff typed or the scanner read: spaces, dashes and case don't matter. */
    public static function clean(string $typed): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $typed));
    }

    public static function issue(Restaurant $r, ?Guest $g = null, string $kind = 'printed'): self
    {
        $c = new static(['guest_id' => $g?->id, 'kind' => $kind, 'status' => 'active']);
        $c->restaurant_id = $r->id;
        $c->code = self::newCode();
        $c->save();
        return $c;
    }

    public function shownCode(): string { return substr($this->code, 0, 4) . '-' . substr($this->code, 4); }

    public function holder(): string { return $this->guest?->name ?: 'Card ' . $this->shownCode(); }
}
