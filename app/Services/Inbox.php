<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\Guest;
use App\Models\Restaurant;
use Illuminate\Support\Str;

/** Guest messages in, replies out (by the same channel), and the AI assistant's turn. */
class Inbox
{
    public function __construct(private Assistant $assistant, private Notifier $notify) {}

    /** Starts a web chat. */
    public function startWeb(Restaurant $r, ?string $name = null, ?string $email = null): Conversation
    {
        $c = new Conversation(['channel' => 'web', 'name' => $name ? mb_substr(strip_tags($name), 0, 120) : null, 'contact' => $email, 'ai_on' => true]);
        $c->restaurant_id = $r->id;
        $c->token = Str::random(40);
        $c->guest_id = $email ? Guest::where('restaurant_id', $r->id)->where('email', $email)->value('id') : null;
        $c->save();
        return $c;
    }

    /** A text from a guest: the open conversation with that number, or a new one. */
    public function forPhone(Restaurant $r, string $phone, ?Guest $g = null): Conversation
    {
        $c = Conversation::where('restaurant_id', $r->id)->where('channel', 'sms')->where('contact', $phone)->where('status', 'open')->latest('id')->first();
        if (! $c) {
            $c = new Conversation(['channel' => 'sms', 'contact' => $phone, 'name' => $g?->name, 'ai_on' => (bool) $r->setting('assistant_sms')]);
            $c->restaurant_id = $r->id;
            $c->token = Str::random(40);
            $c->guest_id = $g?->id;
            $c->save();
        }
        return $c;
    }

    /** The guest said something. The assistant answers if it's on for this conversation; otherwise the team is told. */
    public function fromGuest(Conversation $c, string $body): ?ConversationMessage
    {
        $c->messages()->create(['from' => 'guest', 'body' => mb_substr(trim($body), 0, 4000)]);
        $c->forceFill(['last_at' => now(), 'unread' => $c->unread + 1, 'status' => 'open'])->save();
        if (! $c->ai_on || $c->needs_staff || ! $this->assistant->ready($c->restaurant)) {
            $this->needsStaff($c);
            return null;
        }
        $out = $this->assistant->reply($c->fresh());
        if (! $out) {
            $this->needsStaff($c);
            return null;
        }
        $m = $c->messages()->create(['from' => 'ai', 'body' => $out['text'], 'meta' => ['links' => $out['links'], 'handover' => $out['handover']]]);
        $c->forceFill(['last_at' => now()])->save();
        $this->deliver($c, $m);
        if ($out['handover']) {
            $this->needsStaff($c);
        }
        return $m;
    }

    /** Flags the conversation for the team and emails them the first time. */
    private function needsStaff(Conversation $c): void
    {
        $was = $c->needs_staff;
        $c->forceFill(['needs_staff' => true])->save();
        $r = $c->restaurant;
        $to = $r->setting('notify_email') ?: $r->email;
        if (! $was && $to) {
            $last = $c->messages()->where('from', 'guest')->reorder('id', 'desc')->value('body');
            $this->notify->mail($to, 'A guest needs a reply: ' . $c->label(), 'mail.inbox-alert', ['r' => $r, 'c' => $c, 'last' => $last]);
        }
    }

    /** A member of the team replies. */
    public function fromStaff(Conversation $c, string $body, ?int $userId): ConversationMessage
    {
        $m = $c->messages()->create(['from' => 'staff', 'body' => mb_substr(trim($body), 0, 4000), 'user_id' => $userId]);
        $c->forceFill(['last_at' => now(), 'needs_staff' => false, 'unread' => 0])->save();
        $this->deliver($c, $m);
        return $m;
    }

    /** Web chat replies wait for the chat to fetch them; texts and emails are sent. */
    private function deliver(Conversation $c, ConversationMessage $m): void
    {
        $r = $c->restaurant;
        if ($c->channel === 'sms' && $c->contact) {
            $this->notify->smsTo($r, $c->contact, 'inbox', mb_substr($m->body, 0, 600));
        } elseif ($c->channel === 'portal' && $c->contact && ($f = $c->functionBooking)) {
            // Event portal: the client reads the reply in their portal; email tells them it's there.
            $this->notify->mail($c->contact, 'A reply from ' . $r->name . ' about ' . $f->title, 'mail.portal-message', ['r' => $r, 'f' => $f, 'm' => $m], $r->setting('notify_email') ?: $r->email);
        } elseif ($c->channel === 'email' && $c->contact) {
            $this->notify->mail($c->contact, 'Re: your message to ' . $r->name, 'mail.inbox', ['r' => $r, 'm' => $m], $r->setting('notify_email') ?: $r->email);
        }
    }
}
