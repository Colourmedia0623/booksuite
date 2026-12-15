<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Something a function can have: a meal, a coffee break, drinks, a projector, a DJ… */
class FunctionExtra extends Model
{
    public const KINDS = ['meal' => 'Meals', 'refreshment' => 'Refreshments & breaks', 'drink' => 'Drinks', 'equipment' => 'Equipment hire', 'service' => 'Services & extras'];
    public const UNITS = ['person' => 'a person', 'item' => 'each', 'day' => 'a day', 'hour' => 'an hour'];

    protected $guarded = ['id', 'restaurant_id'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'vat_rate' => 'float', 'addon' => 'boolean'];
    }

    /** Offered for this kind of event (blank: every kind). */
    public function offeredFor(string $type): bool
    {
        return ! $this->for_types || in_array($type, explode(',', $this->for_types), true);
    }
}
