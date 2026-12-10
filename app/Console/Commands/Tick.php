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
        Restaurant::query()->whereHas('bookings', fn ($q) => $q->whereIn('status', ['confirmed', 'awaiting_payment', 'seated', 'arrived']))
            ->chunkById(100, function ($restaurants) use ($notify) {
                foreach ($restaurants as $r) {
                    $now = $r->wallNow();
                    $hours = max(2, (int) $r->setting('reminder_hours'));
                    if ($r->setting('email_reminders') || $r->setting('sms_reminders')) {
                        Booking::where('restaurant_id', $r->id)->where('status', 'confirmed')->whereNull('reminded_at')
                            ->whereBetween('starts_at', [$now->addHours(1), $now->addHours($hours)])
                            ->where('created_at', '<', now()->subHours(2))
                            ->limit(300)->get()
                            ->each(function (Booking $b) use ($notify) {
                                $b->update(['reminded_at' => now()]);
                                $notify->diner($b, 'reminder');
                            });
                    }
                    Booking::where('restaurant_id', $r->id)->where('status', 'awaiting_payment')->where('hold_until', '<', $now->subMinutes(15))->update(['status' => 'expired']);
                    Booking::where('restaurant_id', $r->id)->whereIn('status', ['confirmed', 'seated', 'arrived'])->where('ends_at', '<', $now->subHours(6))->update(['status' => 'completed']);
                }
            });
        return self::SUCCESS;
    }
}
