<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailSuppression extends Model
{
    protected $guarded = [];

    public static function normalise(?string $email): string
    {
        return strtolower(trim((string) $email));
    }

    public static function blocked(?string $email): ?self
    {
        $email = self::normalise($email);
        return $email === '' ? null : self::where('email', $email)->first();
    }

    public static function add(string $email, string $reason, ?string $detail = null): void
    {
        $email = self::normalise($email);
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return;
        }
        // A complaint outranks a bounce; never downgrade.
        $row = self::firstOrNew(['email' => $email]);
        if (! $row->exists || $row->reason !== 'complaint') {
            $row->reason = $reason;
        }
        $row->detail = $detail ? mb_substr($detail, 0, 1000) : $row->detail;
        $row->save();
    }
}
