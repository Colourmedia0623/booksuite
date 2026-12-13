<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    protected $guarded = ['id', 'restaurant_id'];

    protected function casts(): array
    {
        return ['visible' => 'boolean', 'is_set' => 'boolean'];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function sections() { return $this->hasMany(MenuSection::class)->orderBy('sort')->orderBy('id'); }

    public function setPrice(): ?string
    {
        return $this->set_price_pence ? Booking::money((int) $this->set_price_pence) . ' per person' : null;
    }

    /** "Christmas set menu (£35 per person)", in the restaurant's currency */
    public function label(): string
    {
        return $this->name . ($this->setPrice() ? ' (' . $this->setPrice() . ')' : '');
    }
}
