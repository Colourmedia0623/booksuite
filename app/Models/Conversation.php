<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A conversation with a guest in the inbox: web chat, text messages or email. */
class Conversation extends Model
{
    public const CHANNELS = ['web' => 'Website chat', 'sms' => 'Text', 'email' => 'Email', 'portal' => 'Event portal'];

    protected $guarded = ['id', 'restaurant_id', 'token'];

    protected function casts(): array
    {
        return ['needs_staff' => 'boolean', 'ai_on' => 'boolean', 'last_at' => 'datetime'];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function guest() { return $this->belongsTo(Guest::class); }
    public function functionBooking() { return $this->belongsTo(FunctionBooking::class); }
    public function messages() { return $this->hasMany(ConversationMessage::class)->orderBy('id'); }

    public function label(): string { return $this->name ?: ($this->contact ?: 'Website visitor'); }
}
