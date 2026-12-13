<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\Restaurant;
use App\Services\Notifier;
use Illuminate\Console\Command;

/** Every 15 minutes: reminders, releasing unpaid holds, closing off finished bookings. */
class Tick extends Command
{
    protected $signature = 'booksuite:tick';
    protected $description = 'Send reminders, release unpaid tables, finish old bookings';

    public function handle(Notifier $notify): int
    {
        Restaurant::query()->whereHas('bookings', fn ($q) => $q->whereIn('status', ['confirmed', 'awaiting_payment', 'seated', 'arrived', 'completed']))
            ->chunkById(100, function ($restaurants) use ($notify) {
                foreach ($restaurants as $r) {
                    $now = $r->wallNow();
                    $hours = (int) $r->setting('reminder_hours');
                    if ($r->setting('email_reminders') || $r->setting('sms_reminders')) {
                        $q = Booking::where('restaurant_id', $r->id)->where('status', 'confirmed')->whereNull('reminded_at')
                            ->where('created_at', '<', now()->subHours(2));
                        if ($hours === 0) {
                            // The day before: from 10am until 8pm, for tomorrow's bookings.
                            if ($now->hour < 10 || $now->hour >= 20) {
                                $q = null;
                            } else {
                                $q->where('starts_at', '>=', $now->startOfDay()->addDay())->where('starts_at', '<', $now->startOfDay()->addDays(2));
                            }
                        } else {
                            $q->whereBetween('starts_at', [$now->addHours(1), $now->addHours(max(2, $hours))]);
                        }
                        $q?->limit(300)->get()->each(function (Booking $b) use ($notify) {
                            $b->update(['reminded_at' => now()]);
                            $notify->diner($b, 'reminder');
                        });
                    }
                    Booking::where('restaurant_id', $r->id)->where('status', 'awaiting_payment')->where('hold_until', '<', $now->subMinutes(15))->update(['status' => 'expired']);
                    Booking::where('restaurant_id', $r->id)->whereIn('status', ['confirmed', 'seated', 'arrived'])->where('ends_at', '<', $now->subHours(6))->update(['status' => 'completed']);
                    // Thank-you emails go out from 9am the day after the visit.
                    if ($r->setting('after_visit') && $now->hour >= 9 && $now->hour < 20) {
                        Booking::where('restaurant_id', $r->id)->where('status', 'completed')->whereNull('thanked_at')->whereNotNull('email')
                            ->where('starts_at', '<', $now->startOfDay())->where('starts_at', '>=', $now->startOfDay()->subDays(2))
                            ->limit(200)->get()
                            ->each(function (Booking $b) use ($notify) {
                                $b->update(['thanked_at' => now()]);
                                $notify->diner($b, 'thanks');
                            });
                    }
                }
            });
        // Once a day, in the 9 o’clock hour: tell managers what's running low.
        if (now()->hour === 9 && \Illuminate\Support\Facades\Cache::add('lowstock-' . now()->toDateString(), 1, 7200)) {
            foreach (\App\Models\Restaurant::whereHas('stockItems', fn ($q) => $q->where('active', true)->where('track', true)->whereNotNull('par')->whereColumn('on_hand', '<', 'par'))->get() as $r) {
                $to = $r->setting('notify_email') ?: $r->email;
                if (! $to || ! $r->allows('stock')) {
                    continue;
                }
                $low = $r->stockItems()->where('active', true)->where('track', true)->whereNotNull('par')->whereColumn('on_hand', '<', 'par')->orderBy('name')->get();
                $notify->mail($to, $low->count() . ' stock ' . ($low->count() === 1 ? 'item is' : 'items are') . ' running low', 'mail.low-stock', ['r' => $r, 'low' => $low]);
            }
        }
        // Gift vouchers: send the ones dated for today, and close off expired ones.
        \App\Models\Voucher::where('status', 'active')->whereNull('sent_at')->whereNotNull('recipient_email')->whereDate('send_on', '<=', now()->toDateString())
            ->with('restaurant')->limit(200)->get()->each(fn ($v) => $notify->voucherSend($v));
        \App\Models\Voucher::where('status', 'active')->whereDate('expires_on', '<', now()->toDateString())->update(['status' => 'expired']);
        \App\Models\Voucher::where('status', 'pending_payment')->where('created_at', '<', now()->subDays(2))->delete();
        return self::SUCCESS;
    }
}
