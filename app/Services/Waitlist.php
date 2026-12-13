<?php

namespace App\Services;

use App\Models\Restaurant;
use App\Models\WaitlistEntry;

/** Offers freed-up tables to people on the waitlist. */
class Waitlist
{
    public function __construct(private Notifier $notify) {}

    /** After a cancellation: anyone waiting for that date whose party now fits gets offered the table. */
    public function check(Restaurant $r, string $date): int
    {
        if (! $r->allows('waitlist') || ! $r->isLive()) {
            return 0;
        }
        $a = new Availability($r);
        $n = 0;
        foreach ($r->waitlist()->whereDate('date', $date)->where('status', 'waiting')->get() as $w) {
            $from = $w->from_time ? substr($w->from_time, 0, 5) : '00:00';
            $until = $w->until_time ? substr($w->until_time, 0, 5) : '23:59';
            $fit = collect($a->slots($date, $w->party)['slots'])->first(fn ($s) => $s['ok'] && $s['time'] >= $from && $s['time'] <= $until);
            if ($fit) {
                $this->offer($w, $fit['time']);
                $n++;
            }
        }
        return $n;
    }

    /** Emails and texts the guest a link to book. First to book gets the table. */
    public function offer(WaitlistEntry $w, ?string $time = null): void
    {
        $r = $w->restaurant;
        $url = $r->publicUrl() . '?' . http_build_query(['date' => $w->date->format('Y-m-d'), 'party' => $w->party]);
        $when = $w->date->format(\App\Support\Region::fmt('l j F')) . ($time ? ' around ' . date('g:ia', strtotime($time)) : '');
        if ($w->email) {
            $words = \App\Support\Wording::email($r, 'waitlist', ['name' => $w->name, 'restaurant' => $r->name, 'party' => $w->party, 'when' => $when]);
            $this->notify->mail($w->email, $words['subject'], 'mail.waitlist', ['w' => $w, 'r' => $r, 'url' => $url, 'when' => $when, 'words' => $words], $r->setting('notify_email') ?: $r->email);
        }
        $this->notify->smsTo($r, $w->phone, 'waitlist', \App\Support\Wording::sms($r, 'waitlist', ['restaurant' => $r->name, 'party' => $w->party, 'when' => $when, 'link' => $url]));
        $w->update(['status' => 'offered', 'offered_at' => now()]);
    }
}
