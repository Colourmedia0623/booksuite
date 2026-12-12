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

    /** The link in this table's QR code: orders from it go to this table. */
    public function orderUrl(): string
    {
        if (! $this->order_code) {
            do {
                $code = \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(10));
            } while (static::where('order_code', $code)->exists());
            $this->forceFill(['order_code' => $code])->save();
        }
        return route('public.order.table', $this->order_code);
    }
}
