<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A group of products in the shop: Cheese, Christmas gifts, Under £20. A product can be in several. */
class Collection extends Model
{
    protected $guarded = ['id', 'restaurant_id'];

    protected function casts(): array { return ['visible' => 'boolean']; }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }

    public function products()
    {
        return $this->belongsToMany(MenuItem::class, 'collection_items')->withPivot('sort')->orderByPivot('sort')->orderBy('menu_items.name');
    }

    public function photoUrl(): ?string { return $this->photo ? \Illuminate\Support\Facades\Storage::disk('public')->url($this->photo) : null; }
}
