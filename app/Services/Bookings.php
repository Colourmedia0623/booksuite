<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Guest;
use App\Models\Restaurant;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Creating bookings and moving them through their statuses, with the emails, texts, refunds and
 * guest history that go with each change.
 */
class Bookings
{
    public function __construct(private Notifier $notify, private Payments $payments) {}

    /**
     * @param array{date:string,time:string,party:int,name:string,email?:?string,phone?:?string,notes?:?string,table_id?:?int,force?:bool,minutes?:?int,status?:?string,marketing?:bool} $d
     * @param string $source online|widget|gdg|phone|walkin
     *
     * @throws BookingException
     */
    public function create(Restaurant $r, array $d, string $source = 'online', ?int $userId = null): Booking
    {
        $online = in_array($source, Booking::ONLINE, true);
        $party = (int) ($d['party'] ?? 0);
        try {
            $start = CarbonImmutable::createFromFormat('Y-m-d H:i', ($d['date'] ?? '') . ' ' . ($d['time'] ?? ''), 'UTC');
        } catch (\Throwable) {
            $start = null;
        }
        if (! $start || $party < 1 || $party > 99) {
            throw new BookingException('Choose a date, time and number of people.');
        }
        $name = trim(strip_tags((string) ($d['name'] ?? '')));
        $email = trim((string) ($d['email'] ?? '')) ?: null;
        $phone = trim((string) ($d['phone'] ?? '')) ?: null;
        if ($name === '') {
            throw new BookingException('Add a name for the booking.');
        }
        if ($online && (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen(preg_replace('/\D/', '', (string) $phone)) < 9)) {
            throw new BookingException('Add an email address and a mobile number so the restaurant can reach you.');
        }
        $avail = new Availability($r);
        $minutes = ! empty($d['minutes']) && (int) $d['minutes'] >= 15 ? (int) $d['minutes'] : $avail->duration($party);
        $end = $start->addMinutes($minutes);

        $lock = 'booksuite_' . $r->id;
        DB::select('SELECT GET_LOCK(?, 10)', [$lock]);
        try {
            if ($online) {
                $slots = $avail->slots($start->format('Y-m-d'), $party);
                $ok = collect($slots['slots'])->first(fn ($s) => $s['ok'] && $s['time'] === $start->format('H:i'));
                if (! $ok) {
                    throw new BookingException($slots['message'] ?: 'Sorry, that time has just gone. Please choose another.', true);
                }
            }
            $existing = $avail->holding($start->startOfDay(), $start->startOfDay()->addDay()->addHours(8));
            $tables = $r->tables()->get();
            $combos = $r->combos()->get();
            if (! empty($d['table_id'])) {
                $seat = $avail->seatFor((string) $d['table_id'], $tables, $combos);
                if (! $seat) {
                    throw new BookingException('That table no longer exists.');
                }
                $ids = array_merge([$seat[0]->id], $seat[1]);
                $clash = $existing->first(fn ($b) => $b->starts_at->lt($end) && $b->ends_at->gt($start) && array_intersect($ids, $b->tableIds()));
                if ($clash && empty($d['force'])) {
                    throw new BookingException('That table is already booked then (' . $clash->name . ', ' . $clash->starts_at->format('H:i') . '). Choose another table, or tick “Double-book anyway”.');
                }
            } else {
                $seat = $avail->pickSeat($tables, $combos, $existing, $start, $end, $party, $online);
                if (! $seat && $online) {
                    throw new BookingException('Sorry, that time has just gone. Please choose another.', true);
                }
            }
            $deposit = $online ? $avail->depositFor($party) : 0;
            $status = $d['status'] ?? ($deposit ? 'awaiting_payment' : ($online && ! $r->setting('auto_confirm') ? 'pending' : ($source === 'walkin' ? 'seated' : 'confirmed')));
            $guest = Guest::match($r, $name, $email, $phone);
            if (! empty($d['marketing'])) {
                $guest->update(['marketing_opt_in' => true]);
            }
            $b = Booking::create([
                'restaurant_id' => $r->id,
                'guest_id' => $guest->id,
                'table_id' => $seat ? $seat[0]->id : null,
                'joined' => $seat && $seat[1] ? $seat[1] : null,
                'starts_at' => $start,
                'ends_at' => $end,
                'party' => $party,
                'status' => array_key_exists($status, Booking::STATUSES) ? $status : 'confirmed',
                'seated_at' => $status === 'seated' ? $r->wallNow() : null,
                'source' => $source,
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'notes' => isset($d['notes']) ? Str::limit(strip_tags((string) $d['notes']), 1000, '') : null,
                'token' => Str::random(48),
                'deposit_pence' => $deposit,
                'hold_until' => $deposit ? $r->wallNow()->addMinutes(35) : null,
                'created_by' => $userId,
            ]);
        } finally {
            DB::select('SELECT RELEASE_LOCK(?)', [$lock]);
        }
        $b->setRelation('restaurant', $r);
        if (! empty($d['allergies']) && $b->guest) {
            $b->guest->update(['allergies' => Str::limit(strip_tags((string) $d['allergies']), 500, '')]);
        }
        $this->clearWaitlist($r, $b, $d['waitlist_entry'] ?? null);
        if (! empty($d['enquiry'])) {
            $r->enquiries()->whereKey((int) $d['enquiry'])->update(['status' => 'booked', 'booking_id' => $b->id]);
        }
        if (! $deposit && $online) {
            $this->notify->newBooking($b);
        }
        return $b;
    }

    /** Status change with its side effects. $by: venue|diner|system */
    public function setStatus(Booking $b, string $status, string $by = 'venue'): void
    {
        if (! array_key_exists($status, Booking::STATUSES) || $b->status === $status) {
            return;
        }
        $was = $b->status;
        $b->status = $status;
        if ($status === 'seated' && $was !== 'completed') {
            $b->seated_at = $b->restaurant->wallNow(); // turn timer starts
        } elseif (in_array($status, ['confirmed', 'arrived', 'pending'], true)) {
            $b->seated_at = null;
        }
        $b->save();
        $r = $b->restaurant;
        $guest = $b->guest;

        if ($status === 'cancelled' && $b->paid === 'paid') {
            $hours = $r->wallNow()->diffInMinutes($b->starts_at, false) / 60;
            if ($by !== 'diner' || $hours >= (int) $r->setting('refund_hours')) {
                $b->paid = $this->payments->refund($b) ? 'refunded' : 'refund_failed';
            } else {
                $b->paid = 'kept';
            }
            $b->save();
        }
        if ($status === 'no_show') {
            if ($b->paid === 'paid') {
                $b->update(['paid' => 'kept']);
            }
            $guest?->increment('no_shows');
        }
        if ($status === 'cancelled' && $b->starts_at->gt($r->wallNow()) && ! $b->event_id) {
            app(Waitlist::class)->check($r, $b->starts_at->format('Y-m-d'));
        }
        if ($status === 'cancelled') {
            $guest?->increment('cancellations');
            $this->notify->diner($b, $by === 'diner' ? 'cancelled_by_you' : 'cancelled_by_venue');
            if ($by === 'diner') {
                $this->notify->venue($b, 'cancelled');
            }
        }
        if (in_array($status, ['seated', 'completed'], true) && ! in_array($was, ['seated', 'completed'], true) && $guest) {
            $guest->increment('visits');
            $guest->update(['last_visit_at' => now()]);
        }
        if ($status === 'confirmed' && $was === 'pending' && $by === 'venue') {
            $this->notify->diner($b, 'confirmed');
        }
    }

    /** Takes the guest off the waitlist once they have a booking: the entry staff booked from, or one with the same email or mobile that day. */
    private function clearWaitlist(Restaurant $r, Booking $b, $entryId): void
    {
        $q = $r->waitlist()->whereIn('status', ['waiting', 'offered'])->whereDate('date', $b->starts_at->format('Y-m-d'));
        if ($entryId) {
            (clone $q)->whereKey((int) $entryId)->update(['status' => 'booked']);
        }
        $digits = fn ($p) => substr(preg_replace('/\D/', '', (string) $p), -9);
        $email = $b->email ? strtolower($b->email) : null;
        $phone = $b->phone ? $digits($b->phone) : null;
        if (! $email && strlen((string) $phone) < 9) {
            return;
        }
        foreach ($q->get() as $w) {
            if (($email && strtolower((string) $w->email) === $email) || (strlen((string) $phone) === 9 && $digits($w->phone) === $phone)) {
                $w->update(['status' => 'booked']);
            }
        }
    }
}
