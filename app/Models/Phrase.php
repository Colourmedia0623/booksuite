<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Wording that overrides the language files: for everyone (restaurant_id null) or for one venue. */
class Phrase extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['checked' => 'boolean'];
    }
}
