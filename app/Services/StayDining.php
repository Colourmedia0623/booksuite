<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Order;
use App\Models\Stay;
use Carbon\CarbonImmutable;

/** Eating with us while staying: a table in the restaurant, and room service charged to the room. */
class StayDining
{
    public function __construct(private Bookings $bookings) {}

    /** Guests can be offered a table when they book a room (and from their booking page). */
    public function offersTables(\App\Models\Restaurant $r): bool
    {
        return (bool) $r->setting('stays_dining') && $r->isLive();
    }

    /** The days a guest staying can eat with us: from the day they arrive to the day they leave (for lunch). */
    public function days(Stay $s): array
    {
        $out = [];
        for ($d = $s->arrival; $d->lte($s->departure); $d = $d->addDay()) {
            $out[$d->format('Y-m-d')] = $d->format(\App\Support\Region::fmt('D j M'));
        }
        return $out;
    }

    /**
     * Books a table for someone staying. Guests get the times that are free online; staff can book any time.
     *
     * @throws BookingException
     */
    public function bookTable(Stay $s, string $date, string $time, int $party, bool $byStaff = false, ?int $userId = null): Booking
    {
        $r = $s->restaurant;
        if (! array_key_exists($date, $this->days($s))) {
            throw new BookingException('Choose a day during your stay.');
        }
        if (! $byStaff) {
            $slots = (new Availability($r))->slots($date, $party);
            if (! collect($slots['slots'])->first(fn ($x) => $x['ok'] && $x['time'] === $time)) {
                throw new BookingException($slots['message'] ?: 'Sorry, ' . $time . ' isn’t free that day. Please choose another time.');
            }
        }
        $where = $s->unit?->name ?? $s->type?->name;
        $b = $this->bookings->create($r, [
            'date' => $date, 'time' => $time, 'party' => $party, 'name' => $s->name, 'email' => $s->email, 'phone' => $s->phone,
            'notes' => 'Staying with us' . ($where ? ' in ' . $where : '') . ' (stay ' . $s->ref . ')', 'status' => 'confirmed',
        ], 'stay', $userId);
        $b->forceFill(['stay_id' => $s->id])->save();
        return $b;
    }

    /** Room service is on, and this guest is here (or arriving today) and not gone. */
    public function roomServiceOpen(Stay $s): bool
    {
        $r = $s->restaurant;
        if (! $r->allows('stays') || ! $r->allows('ordering') || ! $r->setting('stays_room_service')) {
            return false;
        }
        $today = $r->wallNow()->startOfDay();
        return in_array($s->status, ['checked_in', 'confirmed'], true) && $s->arrival->lte($today) && $s->departure->gte($today);
    }

    /** Puts a room service order on the room bill. */
    public function chargeOrder(Stay $s, Order $o): void
    {
        $s->charges()->create(['kind' => 'charge', 'description' => 'Room service #' . $o->number, 'amount_pence' => $o->total_pence + (int) $o->tip_pence, 'method' => 'room', 'order_id' => $o->id]);
    }

    /** A room service order cancelled by the kitchen comes off the bill. */
    public function orderCancelled(Order $o): void
    {
        if ($o->stay_id) {
            \App\Models\StayCharge::where('order_id', $o->id)->delete();
        }
    }
}
