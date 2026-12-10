<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Area extends Model
{
    protected $guarded = ['id', 'restaurant_id'];

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function tables() { return $this->hasMany(Table::class)->orderBy('sort')->orderBy('name'); }
}
