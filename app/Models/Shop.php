<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One of a business's online shops: a page of product collections with its own basket and checkout. */
class Shop extends Model
{
    protected $guarded = ['id', 'restaurant_id'];

    protected function casts(): array { return ['collections' => 'array', 'visible' => 'boolean', 'collect_on' => 'boolean', 'delivery_on' => 'boolean', 'post_on' => 'boolean', 'basket_first' => 'integer', 'step_texts' => 'array', 'dispatch_blocks' => 'array', 'dispatch_notice' => 'integer', 'myo' => 'array']; }

    /** Hamper shops: 0 = no, 1 = other products greyed until a basket is chosen, 2 = hidden until then. */
    /** Days this shop can send parcels on (its cut-off, notice and blocked dates on top of the business's own). */
    public function dispatchDays(int $ahead = 60): array
    {
        return $this->restaurant->dispatchDays($ahead, $this->dispatch_cutoff, (int) $this->dispatch_notice, (array) $this->dispatch_blocks);
    }

    /** Make your own: the defaults are a hamper shop's words. */
    public const MYO = [
        'base' => 'hamper', 'bases' => 'basket or tray', 'names' => 'tray, basket, box, hamper',
        'items' => 'items', 'addons' => 'ribbon and gift card', 'gifts' => true,
        // Where making one starts: 'shop' (the shop's front page) or 'page' (only its own collection page; the
        // front page then shows the shop's range as ordinary products, with a button to make your own).
        'where' => 'shop',
    ];

    /** This shop's Make your own words and options. */
    public function myo(): array
    {
        $m = array_merge(self::MYO, array_filter((array) $this->myo, fn ($v) => $v !== null && $v !== ''));
        $m['gifts'] = (bool) ($this->myo['gifts'] ?? true);
        $m['where'] = ($m['where'] ?? 'shop') === 'page' ? 'page' : 'shop';
        $m['names'] = array_values(array_filter(array_map(fn ($x) => mb_strtolower(trim($x)), explode(',', (string) $m['names']))));
        return $m;
    }

    /** A blocked dispatch range covering this day, or null. */
    public static function blockedOn(array $blocks, string $date): ?array
    {
        foreach ($blocks as $b) {
            $from = $b['from'] ?? null; $to = ($b['to'] ?? null) ?: $from;
            if ($from && $date >= $from && $date <= $to) { return $b; }
        }
        return null;
    }

    public const BASKET_GREY = 1, BASKET_HIDE = 2, BASKET_STEPS = 3;

    /** Postage on a spend: free over the threshold, if there is one. */
    public function postFor(int $spend): int
    {
        return $this->post_free_over_pence > 0 && $spend >= $this->post_free_over_pence ? 0 : (int) $this->post_pence;
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }

    /** Its collections, in its own order (only the ones that still exist). */
    public function collectionIds(): array
    {
        return array_values(array_map('intval', (array) ($this->collections ?? [])));
    }

    public function url(): string
    {
        return route('public.shop', [$this->restaurant, $this->slug]);
    }
}
