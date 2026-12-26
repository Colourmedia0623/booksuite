<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** A phone or tablet signed in to the staff app. Only a hash of its token is kept. */
class AppToken extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['two_step' => 'boolean', 'push_on' => 'boolean', 'last_used_at' => 'datetime'];
    }

    public function user() { return $this->belongsTo(User::class); }

    /** A new sign-in: returns the plain token, which is shown to the app once and never stored. */
    public static function issue(User $u, array $attrs): array
    {
        $plain = 'bsa_' . Str::random(60);
        $row = self::create($attrs + ['user_id' => $u->id, 'token_hash' => hash('sha256', $plain), 'last_used_at' => now()]);
        return [$plain, $row];
    }

    public static function findPlain(?string $plain): ?self
    {
        return $plain && str_starts_with($plain, 'bsa_') ? self::where('token_hash', hash('sha256', $plain))->first() : null;
    }
}
