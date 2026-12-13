<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One till (register) in a restaurant: the front counter, the bar, the terrace… Each cashes up on its own. */
class Till extends Model
{
    protected $guarded = ['id', 'restaurant_id'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'settings' => 'array'];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }

    public function zReports() { return $this->hasMany(ZReport::class)->orderByDesc('id'); }

    /** The till that also takes payments recorded before there were several tills. */
    public function isMain(): bool
    {
        return $this->restaurant->mainTill()->id === $this->id;
    }
}
