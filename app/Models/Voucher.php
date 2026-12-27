<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Voucher extends Model
{
    protected $guarded = ['id', 'restaurant_id', 'code', 'token'];

    public const STATUSES = ['pending_payment' => 'Not paid yet', 'active' => 'Active', 'used' => 'Used up', 'expired' => 'Expired', 'cancelled' => 'Cancelled'];

    protected function casts(): array
    {
        return ['send_on' => 'date', 'expires_on' => 'date', 'sent_at' => 'datetime', 'paid_at' => 'datetime'];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function redemptions() { return $this->hasMany(VoucherRedemption::class)->latest(); }

    /** A new voucher with a unique code and private link. */
    public static function start(Restaurant $r): self
    {
        $v = new static();
        $v->restaurant_id = $r->id;
        do {
            $code = self::randomCode();
        } while (static::where('code', $code)->exists());
        $v->code = $code;
        $v->token = Str::random(40);
        return $v;
    }

    /** 8 characters without look-alikes (no 0/O, 1/I/L), shown as ABCD-EFGH. */
    public static function randomCode(): string
    {
        $chars = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
        $s = '';
        for ($i = 0; $i < 8; $i++) {
            $s .= $chars[random_int(0, strlen($chars) - 1)];
        }
        return substr($s, 0, 4) . '-' . substr($s, 4);
    }

    /** Finds a voucher from whatever staff type: spaces, lower case, missing dash. */
    public static function findCode(Restaurant $r, string $typed): ?self
    {
        $c = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $typed));
        if ($c === '') {
            return null;
        }
        if (strlen($c) === 8 && ($v = static::where('restaurant_id', $r->id)->where('code', substr($c, 0, 4) . '-' . substr($c, 4))->first())) {
            return $v;
        }
        // Codes brought across from an old system keep their own shape.
        return static::where('restaurant_id', $r->id)->where('paid_by', 'import')->get(['id', 'code'])->first(fn ($x) => strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $x->code)) === $c)?->fresh();
    }

    public function url(): string { return route('public.voucher', $this->token); }
    public function value(): string { return Booking::money($this->value_pence); }
    public function balance(): string { return Booking::money($this->balance_pence); }
    public function statusLabel(): string { return self::STATUSES[$this->status] ?? $this->status; }
    public function label(): string { return $this->title ?: $this->value() . ' gift voucher'; }

    public function usable(): bool
    {
        return $this->status === 'active' && $this->balance_pence > 0 && $this->expires_on->endOfDay()->isFuture();
    }
}
