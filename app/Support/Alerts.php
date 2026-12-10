<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Emails the platform owner when something breaks. Each distinct problem at most once an hour. */
class Alerts
{
    public static function send(string $subject, string $body, ?string $key = null): void
    {
        $to = config('booksuite.alert_email');
        if (! $to || ! Cache::add('alert:' . md5($key ?? $subject), 1, 3600)) {
            return;
        }
        try {
            Mail::raw($body . "\n\n" . config('app.url') . ' · ' . now()->toDateTimeString(), fn ($m) => $m->to($to)->subject('[BookSuite] ' . $subject));
        } catch (\Throwable $e) {
            Log::warning('Alert email failed: ' . $e->getMessage());
        }
    }

    public static function exception(\Throwable $e): void
    {
        $req = app()->runningInConsole() ? 'console' : request()->method() . ' ' . request()->fullUrl();
        self::send(
            'Error: ' . mb_substr($e->getMessage(), 0, 120),
            get_class($e) . ': ' . $e->getMessage() . "\n\nWhere: " . $e->getFile() . ':' . $e->getLine() . "\nRequest: " . $req . "\n\n" . mb_substr($e->getTraceAsString(), 0, 3000),
            get_class($e) . $e->getFile() . $e->getLine(),
        );
    }
}
