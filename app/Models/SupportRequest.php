<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** A request to BookSuite support. The person who raised it follows it with a private link. */
class SupportRequest extends Model
{
    public const PRIORITIES = ['critical' => 'Business critical', 'normal' => 'Something isn’t working', 'question' => 'A question'];
    public const STATUSES = ['open' => 'Open', 'waiting' => 'Waiting for you', 'answered' => 'Answered', 'closed' => 'Closed'];

    protected $guarded = ['id', 'token', 'ref'];

    protected function casts(): array
    {
        return ['replies' => 'array', 'last_reply_at' => 'datetime'];
    }

    public static function raise(array $d): self
    {
        $r = new self($d);
        $r->token = Str::random(40);
        do {
            $r->ref = 'S' . strtoupper(Str::random(6));
        } while (self::where('ref', $r->ref)->exists());
        $r->save();
        return $r;
    }

    public function addReply(string $from, string $name, string $text): void
    {
        $this->replies = array_merge((array) $this->replies, [['from' => $from, 'name' => $name, 'text' => $text, 'at' => now()->toIso8601String()]]);
        $this->last_reply_at = now();
        $this->status = $from === 'us' ? 'answered' : 'open';
        $this->save();
    }

    public function url(): string { return config('booksuite.site_url') . '/support/requests/' . $this->token; }
    public function statusLabel(): string { return self::STATUSES[$this->status] ?? $this->status; }
}
