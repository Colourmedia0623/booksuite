<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Table extends Model
{
    protected $guarded = ['id', 'restaurant_id'];

    protected function casts(): array
    {
        return ['online' => 'boolean'];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function area() { return $this->belongsTo(Area::class); }

    public function label(): string
    {
        return $this->name . ' (' . $this->min_covers . '–' . $this->max_covers . ')';
    }
}
