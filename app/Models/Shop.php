<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One of a business's online shops: a page of product collections with its own basket and checkout. */
class Shop extends Model
{
    protected $guarded = ['id', 'restaurant_id'];

    protected function casts(): array { return ['collections' => 'array', 'visible' => 'boolean', 'collect_on' => 'boolean', 'post_on' => 'boolean', 'basket_first' => 'boolean']; }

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
