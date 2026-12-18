<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A discount code for online orders: XMAS10 for 10% off, SAVE5 for £5 off, FREEPOST for free postage. */
class DiscountCode extends Model
{
    protected $guarded = ['id', 'restaurant_id', 'uses'];

    public const KINDS = ['percent' => '% off', 'amount' => 'Money off', 'free_post' => 'Free postage'];

    protected function casts(): array
    {
        return ['shop_ids' => 'array', 'active' => 'boolean', 'once_per_customer' => 'boolean', 'starts_on' => 'date', 'ends_on' => 'date'];
    }

    public static function clean(string $typed): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $typed));
    }

    public static function findCode(Restaurant $r, string $typed): ?self
    {
        $c = self::clean($typed);
        return $c === '' ? null : static::where('restaurant_id', $r->id)->where('code', $c)->first();
    }

    /** "10% off", "£5 off", "Free postage". */
    public function label(): string
    {
        return match ($this->kind) {
            'percent' => $this->value . '% off',
            'amount' => Booking::money((int) $this->value) . ' off',
            default => 'Free postage',
        };
    }

    /** Why it can't be used on this order, or null when it can. $shop null: the takeaway. */
    public function problem(Restaurant $r, ?Shop $shop, int $spend, ?string $email): ?string
    {
        $today = $r->wallNow()->toDateString();
        if (! $this->active) { return 'That code isn’t running at the moment.'; }
        if ($this->starts_on && $this->starts_on->toDateString() > $today) { return 'That code starts on ' . $this->starts_on->format('j M') . '.'; }
        if ($this->ends_on && $this->ends_on->toDateString() < $today) { return 'That code has ended.'; }
        if ($this->max_uses !== null && $this->uses >= $this->max_uses) { return 'That code has been used up.'; }
        if ($this->applies === 'takeaway' && $shop) { return 'That code is for our takeaway, not the shop.'; }
        if ($this->applies === 'shops' && ! $shop) { return 'That code is for our online shop.'; }
        if ($this->applies === 'shops' && $shop && $this->shop_ids && ! in_array($shop->id, array_map('intval', $this->shop_ids), true)) { return 'That code isn’t for this shop.'; }
        if ($spend < $this->min_spend_pence) { return 'Spend ' . Booking::money($this->min_spend_pence) . ' or more to use that code.'; }
        if ($this->once_per_customer && $email && Order::where('discount_code_id', $this->id)->where('email', $email)->whereIn('paid', ['paid'])->exists()) {
            return 'You’ve already used that code.';
        }
        return null;
    }
}
