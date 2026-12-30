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
        $this->stays();
        // Shop: reminders for unpaid checkouts, and "it's back in stock" emails.
        try {
            $mk = app(\App\Services\ShopMarketing::class);
            $mk->remindUnfinished();
            $mk->backInStock();
        } catch (\Throwable $e) {
            report($e);
        }
        $this->emails();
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
        try {
            app(\App\Services\Memberships::class)->tick();
        } catch (\Throwable $e) {
            report($e);
        }
        return self::SUCCESS;
    }

    /** Guest emails: campaigns going out a batch at a time; automatic ones once a day, from 10am local time. */
    private function emails(): void
    {
        $svc = app(\App\Services\Campaigns::class);
        \App\Models\Campaign::where('status', 'sending')->with('restaurant')->get()->each(fn ($c) => $svc->runBatch($c, 300));
        Restaurant::query()->whereIn('id', \App\Models\Campaign::where('status', 'on')->select('restaurant_id'))->get()->each(function ($r) use ($svc) {
            $now = $r->wallNow();
            if ($now->hour >= 10 && $now->hour < 20 && \Illuminate\Support\Facades\Cache::add('auto-emails-' . $r->id . '-' . $now->format('Y-m-d'), 1, 86400)) {
                $svc->automatic($r);
            }
        });
    }

    /** Rooms & stays: let go of unpaid holds, send reminders, and sync calendars every half hour or so. */
    private function stays(): void
    {
        // Apple Pay / Google Pay that went through after the guest left the page: confirm, don't let go.
        \App\Models\Stay::where('status', 'awaiting_payment')->where('hold_until', '<', now()->subMinutes(10))->where('stripe_session', 'like', 'pi\_%')
            ->with('restaurant')->get()->unique('stripe_session')->each(function ($s) {
                try {
                    app(\App\Services\Payments::class)->markIntentPaid($s->stripe_session, $s->restaurant);
                } catch (\Throwable $e) {
                    report($e);
                }
            });
        $gone = \App\Models\Stay::where('status', 'awaiting_payment')->where('hold_until', '<', now()->subMinutes(10))->pluck('id');
        if ($gone->count()) {
            \App\Models\Stay::whereIn('id', $gone)->update(['status' => 'expired']);
            // Gift voucher money put towards a stay that was never paid for goes back on the voucher.
            foreach (\App\Models\VoucherRedemption::whereIn('stay_id', $gone)->get() as $red) {
                \Illuminate\Support\Facades\DB::transaction(function () use ($red) {
                    $v = \App\Models\Voucher::whereKey($red->voucher_id)->lockForUpdate()->first();
                    if ($v) {
                        $v->balance_pence += $red->amount_pence;
                        if ($v->status === 'used') {
                            $v->status = 'active';
                        }
                        $v->save();
                    }
                    \App\Models\StayCharge::where('stay_id', $red->stay_id)->where('method', 'voucher')->where('amount_pence', $red->amount_pence)->limit(1)->delete();
                    $red->delete();
                });
            }
            // A table booked with a stay that was never paid for goes too.
            Booking::whereIn('stay_id', $gone)->whereIn('status', ['confirmed', 'pending'])->update(['status' => 'cancelled']);
        }
        Restaurant::query()->whereHas('stayUnits')->chunkById(50, function ($restaurants) {
            $mail = app(\App\Services\StayMail::class);
            $cal = app(\App\Services\StayCalendar::class);
            foreach ($restaurants as $r) {
                if (! $r->allows('stays')) {
                    continue;
                }
                $now = $r->wallNow();
                $days = (int) $r->setting('stays_reminder_days');
                if ($days > 0 && $now->hour >= 9 && $now->hour < 20) {
                    \App\Models\Stay::where('restaurant_id', $r->id)->where('status', 'confirmed')->whereNull('reminded_at')->whereNotNull('email')
                        ->where('arrival', '>', $now->format('Y-m-d'))->where('arrival', '<=', $now->addDays($days)->format('Y-m-d'))
                        ->where('created_at', '<', now()->subHours(12))->limit(200)->get()
                        ->each(function ($s) use ($mail) {
                            $s->update(['reminded_at' => now()]);
                            $mail->reminder($s);
                        });
                }
                // Holiday lets: a reminder some days before the balance is due (once), with the link to pay.
                $before = (int) ($r->setting('lets_reminder_days') ?? 7);
                if ($r->allows('lets') && (int) $r->setting('lets_balance_days') > 0 && $now->hour >= 9 && $now->hour < 20) {
                    \App\Models\Stay::where('restaurant_id', $r->id)->where('status', 'confirmed')->whereNull('balance_reminded_at')->whereNotNull('email')->whereNotNull('balance_due_on')
                        ->where('balance_due_on', '<=', $now->addDays($before)->format('Y-m-d'))->where('arrival', '>', $now->format('Y-m-d'))
                        ->where('created_at', '<', now()->subHours(12))->with('charges')->limit(200)->get()
                        ->filter(fn ($s) => $s->balance() > 0)
                        ->each(function ($s) use ($mail) {
                            $s->update(['balance_reminded_at' => now()]);
                            $mail->balanceDue($s);
                        });
                }
                // Each morning: the cleaners' changeover list for today and tomorrow (once a day).
                if (($ce = $r->setting('lets_cleaner_email')) && $now->hour >= 7 && $r->setting('lets_cleaner_sent') !== $now->format('Y-m-d')) {
                    $r->settings = array_merge($r->settings ?? [], ['lets_cleaner_sent' => $now->format('Y-m-d')]);
                    $r->saveQuietly();
                    $day0 = \Carbon\CarbonImmutable::createFromFormat('!Y-m-d', $now->format('Y-m-d'), 'UTC');
                    $plan = \App\Http\Controllers\App\LetsOpsController::plan($r, $day0, 2);
                    foreach (array_filter(array_map('trim', explode(',', (string) $ce))) as $to) {
                        app(\App\Services\Notifier::class)->mail($to, 'Changeovers: ' . $now->format('D j M') . ' and tomorrow', 'mail.lets-changeovers', ['r' => $r, 'plan' => $plan], $r->email);
                    }
                }
                // The day after a stay ends: ask the guest for a review of the place (once; the business can turn it off).
                if ($r->setting('stays_review_ask') !== false && $now->hour >= 10 && $now->hour < 19) {
                    \App\Models\Stay::where('restaurant_id', $r->id)->whereIn('status', ['checked_out', 'confirmed', 'checked_in'])->whereNull('review_asked_at')->whereNotNull('email')
                        ->where('departure', '<', $now->format('Y-m-d'))->where('departure', '>=', $now->subDays(10)->format('Y-m-d'))
                        ->where('source', '!=', 'channel')->with('type')->limit(200)->get()
                        ->each(function ($s) use ($mail) {
                            $s->update(['review_asked_at' => now()]);
                            $mail->reviewAsk($s);
                        });
                }
                $r->stayUnits()->where('active', true)->whereNotNull('ical_imports')
                    ->where(fn ($q) => $q->whereNull('ical_synced_at')->orWhere('ical_synced_at', '<', now()->subMinutes(25)))->get()
                    ->filter(fn ($u) => count((array) $u->ical_imports) > 0)
                    ->each(function ($u) use ($cal) {
                        try {
                            $cal->import($u);
                        } catch (\Throwable $e) {
                            report($e);
                        }
                    });
            }
        });
    }
}
