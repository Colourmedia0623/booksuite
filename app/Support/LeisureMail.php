<?php

namespace App\Support;

use App\Models\SpaAppointment;
use App\Services\Notifier;

/** The emails for a leisure booking: to the guest, and to the venue. */
class LeisureMail
{
    public static function booked(SpaAppointment $a): void
    {
        $a->loadMissing('service', 'staff', 'room', 'restaurant');
        $r = $a->restaurant;
        $n = app(Notifier::class);
        $to = $r->setting('notify_email') ?: $r->email;
        if ($a->email) {
            $n->mail($a->email, ucfirst($a->service->name) . ' booked at ' . $r->name, 'mail.leisure', ['r' => $r, 'a' => $a, 'kind' => 'guest'], $to);
        }
        if ($to) {
            $n->mail($to, 'New booking: ' . $a->service->name . ', ' . $a->name . ', ' . $a->starts_at->format(Region::fmt('D j M H:i')), 'mail.leisure', ['r' => $r, 'a' => $a, 'kind' => 'venue']);
        }
    }
}
