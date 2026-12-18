<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One more photo of a product, for its page. */
class ProductPhoto extends Model
{
    protected $guarded = ['id'];

    public function url(): string { return \Illuminate\Support\Facades\Storage::disk('public')->url($this->path); }
}
