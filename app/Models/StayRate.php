<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A season's price for a type: applies to nights from date_from to date_to. */
class StayRate extends Model
{
    protected static function booted(): void
    {
        $mark = function (StayRate $x) {
            $t = $x->type;
            if ($t) {
                \App\Support\ChannexDirty::mark($t->restaurant_id, $t->id, $x->getOriginal('date_from') && $x->getOriginal('date_from') < $x->date_from ? $x->getOriginal('date_from') : $x->date_from, max((string) $x->date_to, (string) ($x->getOriginal('date_to') ?? $x->date_to)), 'rates');
            }
        };
        static::saved($mark);
        static::deleted($mark);
    }

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['date_from' => 'date', 'date_to' => 'date', 'arrival_days' => 'array', 'breaks_only' => 'boolean'];
    }

    public function type() { return $this->belongsTo(StayType::class, 'stay_type_id'); }
}
