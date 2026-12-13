<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A guest email: a one-off campaign to a group of guests, or an automatic one. */
class Campaign extends Model
{
    public const AUTO = [
        'post_stay' => ['After a stay', 'Thanks for staying, a few days after they leave', 2],
        'birthday' => ['Birthday', 'A greeting (and an offer, if you like) before their birthday', 7],
        'winback' => ['We miss you', 'To guests who haven’t been back for a while', 180],
    ];

    protected $guarded = ['id', 'restaurant_id'];

    protected function casts(): array
    {
        return ['segment' => 'array', 'started_at' => 'datetime', 'finished_at' => 'datetime'];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function sends() { return $this->hasMany(CampaignSend::class); }

    public function isAuto(): bool { return $this->kind !== 'campaign'; }
}
