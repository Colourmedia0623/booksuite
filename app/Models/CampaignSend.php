<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CampaignSend extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['opened_at' => 'datetime', 'clicked_at' => 'datetime'];
    }

    public function campaign() { return $this->belongsTo(Campaign::class); }
    public function guest() { return $this->belongsTo(Guest::class); }
}
