<?php

namespace App\Services;

use App\Models\Stay;

/** Emails about stays: to the guest, and a heads-up to the venue for each new online booking. */
class StayMail
{
    public function __construct(private Notifier $notify) {}

    public function confirmed(Stay $s): void
    {
        $this->guest($s, 'confirmed', 'Your stay at ' . $s->restaurant->name . ' is booked');
        $r = $s->restaurant;
        if ($s->source === 'online' && $r->email) {
            $this->notify->mail($r->email, 'New stay: ' . $s->name . ', ' . $s->dates(), 'mail.stay', ['s' => $s, 'r' => $r, 'kind' => 'venue'], $s->email);
        }
    }

    public function balanceDue(Stay $s): void { $this->guest($s, 'balance', 'Your balance is due: ' . $s->restaurant->name); }
    public function depositReturned(Stay $s): void { $this->guest($s, 'deposit_returned', 'Your damage deposit: ' . $s->restaurant->name); }
    public function reviewAsk(Stay $s): void
    {
        if ($s->email) {
            $this->notify->mail($s->email, 'How was your stay at ' . ($s->type?->name ?? $s->restaurant->name) . '?', 'mail.stay-review', ['s' => $s, 'r' => $s->restaurant], $s->restaurant->email);
        }
    }

    public function reminder(Stay $s): void { $this->guest($s, 'reminder', 'See you soon at ' . $s->restaurant->name); }
    public function cancelled(Stay $s, bool $byGuest): void { $this->guest($s, $byGuest ? 'cancelled_by_you' : 'cancelled', 'Your stay at ' . $s->restaurant->name . ' is cancelled'); }

    private function guest(Stay $s, string $kind, string $subject): void
    {
        if ($s->email) {
            $this->notify->mail($s->email, $subject, 'mail.stay-guest', ['s' => $s, 'r' => $s->restaurant, 'kind' => $kind], $s->restaurant->email);
        }
    }
}
