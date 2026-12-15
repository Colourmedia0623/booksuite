<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MenuSection extends Model
{
    protected $guarded = ['id', 'menu_id'];

    public function menu() { return $this->belongsTo(Menu::class); }
    public function items() { return $this->hasMany(MenuItem::class)->orderBy('sort')->orderBy('id'); }
    public function photoUrl(): ?string { return $this->photo ? \Illuminate\Support\Facades\Storage::disk('public')->url($this->photo) : null; }
}
