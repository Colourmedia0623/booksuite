<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OfflineOp extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    /** True if this change was already saved (sent twice after a dropped connection). */
    public static function seen(int $restaurantId, ?string $uid): ?self
    {
        return $uid ? static::where('restaurant_id', $restaurantId)->where('uid', $uid)->first() : null;
    }

    public static function record(int $restaurantId, string $uid, string $kind, ?string $local = null, ?int $real = null, ?string $problem = null): self
    {
        return static::create(['restaurant_id' => $restaurantId, 'uid' => mb_substr($uid, 0, 60), 'kind' => mb_substr($kind, 0, 12),
            'local_ref' => $local, 'real_id' => $real, 'problem' => $problem ? mb_substr($problem, 0, 255) : null]);
    }
}
