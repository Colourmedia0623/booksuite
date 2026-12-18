<?php

namespace App\Console\Commands;

use App\Models\FunctionPayment;
use App\Services\Notifier;
use App\Services\Payments;
use Illuminate\Console\Command;

/** Reminds clients of instalments: a week before, on the day, and three days late. Once each, and only if the venue has reminders on. */
class FunctionReminders extends Command
{
    protected $signature = 'booksuite:function-reminders {--dry : List what would be sent}';
    protected $description = 'Email clients about wedding and event payments coming up, due or overdue';

    public function handle(Notifier $notify, Payments $payments): int
    {
        $sent = 0;
        FunctionPayment::whereNull('paid_at')->where('kind', 'scheduled')->whereNotNull('due_on')
            ->whereDate('due_on', '<=', now()->addDays(8)->toDateString())->whereDate('due_on', '>=', now()->subDays(30)->toDateString())
            ->whereHas('booking', fn ($b) => $b->whereNotNull('accepted_at')->whereIn('status', ['provisional', 'confirmed']))
            ->with('booking.restaurant')->chunkById(200, function ($list) use ($notify, $payments, &$sent) {
                foreach ($list as $p) {
                    $f = $p->booking;
                    $r = $f->restaurant;
                    if ($r->setting('functions_reminders') === false) { continue; }
                    $today = $r->wallNow()->startOfDay();
                    $days = (int) $today->diffInDays($p->due_on, false);
                    $stage = $days >= 1 && $days <= 7 ? 'before' : ($days === 0 ? 'due' : ($days <= -3 ? 'late' : null));
                    $done = (array) $p->reminded;
                    if (! $stage || ! empty($done[$stage]) || ($stage === 'before' && ! empty($done['due']))) { continue; }
                    if ($this->option('dry')) { $this->line($r->name . ' · ' . $f->title . ' · ' . $p->label . ' · ' . $stage); continue; }
                    $notify->mail($f->email, ($stage === 'late' ? 'Payment overdue: ' : 'Payment reminder: ') . $f->title, 'mail.function-reminder',
                        ['r' => $r, 'f' => $f, 'p' => $p, 'stage' => $stage, 'online' => $r->connect_ready && $payments->enabled($r)], $r->setting('notify_email') ?: $r->email);
                    $p->forceFill(['reminded' => $done + [$stage => now()->toIso8601String()]])->save();
                    $sent++;
                }
            });
        $this->info($sent . ' reminders sent.');
        return self::SUCCESS;
    }
}
