<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A group of products in the shop: Cheese, Christmas gifts, Under £20. A product can be in several. */
class Collection extends Model
{
    protected $guarded = ['id', 'restaurant_id'];

    protected function casts(): array { return ['visible' => 'boolean', 'photos' => 'array']; }

    /** Every picture, the main one first. */
    public function gallery(): array
    {
        $disk = \Illuminate\Support\Facades\Storage::disk('public');
        return array_values(array_map(fn ($p) => $disk->url($p), array_filter(array_merge([$this->photo], (array) $this->photos))));
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }

    public function products()
    {
        return $this->belongsToMany(MenuItem::class, 'collection_items')->withPivot('sort')->orderByPivot('sort')->orderBy('menu_items.name');
    }

    /** Its own page in the shop: the shop that shows it (or the first shop), opened on just this collection. */
    public function shopUrl(): ?string
    {
        $r = $this->restaurant ?? Restaurant::find($this->restaurant_id);
        if (! $r) { return null; }
        $shops = $r->shops()->where('visible', true)->get();
        $s = $shops->first(fn ($s) => ! $s->collectionIds() || in_array((int) $this->id, $s->collectionIds(), true)) ?? $shops->first();
        return $s ? route('public.shop.collection', [$r, $s->slug, $this->id]) : null;
    }

    public function photoUrl(): ?string { return $this->photo ? \Illuminate\Support\Facades\Storage::disk('public')->url($this->photo) : null; }
}
