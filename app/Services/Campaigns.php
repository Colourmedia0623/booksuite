<?php

namespace App\Services;

use App\Models\Campaign;
use App\Models\CampaignSend;
use App\Models\EmailSuppression;
use App\Models\Guest;
use App\Models\Restaurant;
use App\Models\Stay;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/** Sending guest emails: campaigns a batch at a time, and the automatic ones once a day. */
class Campaigns
{
    public function __construct(private GuestSegments $segments, private Notifier $notify) {}

    /** Guests a campaign goes to: in its segment, happy to hear news, with an email that isn't blocked, not sent yet. */
    public function recipients(Campaign $c): Builder
    {
        $r = $c->restaurant;
        return $this->segments->query($r, (array) $c->segment + ['news' => 1])
            ->whereNotIn('email', EmailSuppression::query()->select('email'))
            ->whereNotIn('id', CampaignSend::where('campaign_id', $c->id)->whereNotNull('guest_id')->select('guest_id'));
    }

    /** Sends the next batch of a campaign that's going out; marks it sent when everyone has had it. */
    public function runBatch(Campaign $c, int $limit = 150): int
    {
        $n = 0;
        foreach ($this->recipients($c)->orderBy('id')->limit($limit)->get() as $g) {
            $n += $this->send($c, $g) ? 1 : 0;
        }
        if ($n < $limit && ! $this->recipients($c)->exists()) {
            $c->update(['status' => 'sent', 'finished_at' => now()]);
        }
        return $n;
    }

    /** One email to one guest. $ref stops automatic ones repeating (one per stay, one per birthday). */
    public function send(Campaign $c, Guest $g, ?string $ref = null, bool $test = false, ?string $to = null): bool
    {
        $email = $to ?? $g->email;
        if (! $email || (! $test && EmailSuppression::blocked($email))) {
            return false;
        }
        $send = null;
        if (! $test) {
            $send = CampaignSend::firstOrNew(['campaign_id' => $c->id, 'guest_id' => $g->id, 'ref' => $ref]);
            if ($send->exists) {
                return false;
            }
            $send->fill(['email' => $email, 'token' => Str::random(40)])->save();
            $c->increment('sent');
        }
        $r = $c->restaurant;
        $vars = ['name' => trim(strtok($g->name, ' ') ?: $g->name), 'restaurant' => $r->name];
        $this->notify->mail($email, ($test ? '[Test] ' : '') . $this->fill($c->subject, $vars), 'mail.campaign', [
            'r' => $r, 'c' => $c, 'g' => $g, 'body' => $this->fill($c->body, $vars), 'send' => $send,
            'buttonUrl' => $send ? route('public.campaign.click', $send->token) : ($c->button_url ?: $r->publicUrl()),
        ], $r->setting('notify_email') ?: $r->email);
        return true;
    }

    /** The automatic emails for one restaurant, for today. */
    public function automatic(Restaurant $r): int
    {
        $n = 0;
        $today = $r->wallNow()->startOfDay();
        foreach (Campaign::where('restaurant_id', $r->id)->where('status', 'on')->where('kind', '!=', 'campaign')->get() as $c) {
            if ($c->kind === 'post_stay') {
                // A thank-you, not marketing: everyone who stayed and left this many days ago, unless their email is blocked.
                $stays = Stay::where('restaurant_id', $r->id)->where('status', 'checked_out')->whereNotNull('guest_id')->whereNotNull('email')
                    ->where('departure', $today->subDays($c->delay_days)->format('Y-m-d'))->with('guest')->get();
                foreach ($stays as $s) {
                    $n += $s->guest && $this->send($c, $s->guest, 'stay ' . $s->id) ? 1 : 0;
                }
            } elseif ($c->kind === 'birthday') {
                $day = $today->addDays($c->delay_days);
                $guests = Guest::where('restaurant_id', $r->id)->where('marketing_opt_in', true)->whereNotNull('email')
                    ->whereMonth('birthday', (int) $day->format('n'))->whereDay('birthday', (int) $day->format('j'))->get();
                foreach ($guests as $g) {
                    $n += $this->send($c, $g, 'birthday ' . $day->format('Y')) ? 1 : 0;
                }
            } elseif ($c->kind === 'winback') {
                $since = $today->subDays($c->delay_days);
                $guests = Guest::where('restaurant_id', $r->id)->where('marketing_opt_in', true)->whereNotNull('email')
                    ->whereBetween('last_visit_at', [$since->subDay(), $since])->get();
                foreach ($guests as $g) {
                    $n += $this->send($c, $g, 'winback ' . $g->last_visit_at?->format('Y-m-d')) ? 1 : 0;
                }
            }
        }
        return $n;
    }

    /** {name} and {restaurant} in subjects and messages. */
    public function fill(string $text, array $vars): string
    {
        return strtr($text, ['{name}' => $vars['name'], '{restaurant}' => $vars['restaurant']]);
    }

    /** How it did: sent, opened, clicked, and guests who booked within two weeks of being sent it. */
    public function report(Campaign $c): array
    {
        $sends = CampaignSend::where('campaign_id', $c->id);
        $sent = (clone $sends)->count();
        $booked = 0;
        $value = 0;
        (clone $sends)->whereNotNull('guest_id')->get(['guest_id', 'created_at'])->chunk(500)->each(function ($chunk) use (&$booked, &$value) {
            foreach ($chunk as $s) {
                $b = \App\Models\Booking::where('guest_id', $s->guest_id)->whereBetween('created_at', [$s->created_at, $s->created_at->copy()->addDays(14)])->exists();
                $st = Stay::where('guest_id', $s->guest_id)->whereBetween('created_at', [$s->created_at, $s->created_at->copy()->addDays(14)])->whereNotIn('status', ['expired', 'cancelled'])->get();
                if ($b || $st->count()) {
                    $booked++;
                    $value += (int) $st->sum('total_pence');
                }
            }
        });
        return ['sent' => $sent, 'opened' => (clone $sends)->whereNotNull('opened_at')->count(), 'clicked' => (clone $sends)->whereNotNull('clicked_at')->count(), 'booked' => $booked, 'value' => $value];
    }
}
