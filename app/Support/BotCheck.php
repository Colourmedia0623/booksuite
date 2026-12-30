<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * BookSuite's CAPTCHA for public forms. Built in, with nothing for a guest to click:
 *  - a signed token in every page, so a form can't be posted without loading the page first;
 *  - a short wait (a person takes longer than a second and a half to fill in a form);
 *  - a small puzzle the browser solves (a few thousand hashes, a fraction of a second);
 *  - a hidden field only robots fill in.
 * Cloudflare Turnstile is added on top when TURNSTILE_SITE_KEY and TURNSTILE_SECRET_KEY are set, on the
 * hostnames listed in TURNSTILE_HOSTS (it only works on domains added to the Turnstile widget).
 */
class BotCheck
{
    public const HONEYPOT = 'bs_hp_website';
    public const MIN_SECONDS = 1;
    public const MAX_SECONDS = 172800; // two days: a page left open overnight still works
    public const DIFFICULTY = '000';   // the puzzle: the answer's hash starts with these

    /** Paths never checked: payment and message webhooks, devices, signed one-click links, the chat widget (it runs on
     * venues' own websites, where this check can't), the token itself. */
    public const SKIP = '#^(stripe/|hooks/|ses/|sms/|k/|u/|welcome/|chat/|_bt$|api/)#';

    public static function token(): string
    {
        $ts = (string) time();
        return $ts . '.' . substr(hash_hmac('sha256', 'bt|' . $ts, (string) config('app.key')), 0, 32);
    }

    /** Whether this request is one to check: a guest posting a public form. */
    public static function applies(Request $request): bool
    {
        if (in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) { return false; }
        if (auth()->check()) { return false; }            // staff, signed in
        return ! preg_match(self::SKIP, ltrim($request->path(), '/'));
    }

    /** null when the request passes; otherwise why it didn't (for the log). */
    public static function failure(Request $request): ?string
    {
        if (trim((string) $request->input(self::HONEYPOT, '')) !== '') { return 'honeypot'; }
        $t = (string) ($request->input('_bt') ?? $request->header('X-BS-BT', ''));
        $n = (string) ($request->input('_bp') ?? $request->header('X-BS-BP', ''));
        if (! preg_match('/^(\d{9,11})\.([a-f0-9]{32})$/', $t, $m)) { return 'no token'; }
        if (! hash_equals(substr(hash_hmac('sha256', 'bt|' . $m[1], (string) config('app.key')), 0, 32), $m[2])) { return 'bad token'; }
        $age = time() - (int) $m[1];
        if ($age < self::MIN_SECONDS) { return 'too fast'; }
        if ($age > self::MAX_SECONDS) { return 'expired'; }
        if ($n === '' || strlen($n) > 12 || ! str_starts_with(hash('sha256', $t . ':' . $n), self::DIFFICULTY)) { return 'puzzle'; }
        if (self::turnstileFor($request) && ! $request->expectsJson() && ! $request->ajax() && ! self::turnstileOk($request)) { return 'turnstile'; }
        return null;
    }

    public static function reject(Request $request, string $why)
    {
        Log::info('BotCheck blocked a form', ['why' => $why, 'path' => $request->path(), 'ip' => $request->ip()]);
        $msg = __('Sorry, we couldn’t check that you’re not a robot. Please wait a moment and try again.');
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['ok' => false, 'message' => $msg, 'errors' => ['form' => [$msg]]], 422);
        }
        return back()->withInput($request->except(['password', 'password_confirmation', '_bt', '_bp', self::HONEYPOT]))
            ->withErrors(['form' => $msg])->with('error', $msg);
    }

    /** A Turnstile setting: from Admin › Security (stored encrypted), else the server's settings file. */
    public static function setting(string $k): string
    {
        $v = '';
        try { $v = (string) \App\Support\Platform::get('turnstile_' . $k); } catch (\Throwable $e) {}
        if ($v === '') { $v = (string) config('booksuite.turnstile.' . $k); }
        return $k === 'hosts' && $v === '' ? 'booksuite.net,booksuite.co.uk' : $v;
    }

    /** Turnstile's site key when it's switched on for this hostname. */
    public static function turnstileFor(Request $request): ?string
    {
        $key = self::setting('site');
        if ($key === '' || self::setting('secret') === '') { return null; }
        $host = strtolower($request->getHost());
        $hosts = array_filter(array_map('trim', explode(',', strtolower(self::setting('hosts')))));
        foreach ($hosts as $h) {
            if ($host === $h || str_ends_with($host, '.' . $h)) { return $key; }
        }
        return null;
    }

    private static function turnstileOk(Request $request): bool
    {
        $resp = (string) $request->input('cf-turnstile-response', '');
        if ($resp === '') { return false; }
        try {
            $r = Http::asForm()->timeout(6)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'secret' => self::setting('secret'), 'response' => $resp, 'remoteip' => $request->ip(),
            ]);
            return (bool) $r->json('success');
        } catch (\Throwable $e) {
            // Cloudflare can't be reached: don't turn guests away; the built-in checks have passed.
            Log::warning('Turnstile check failed to run', ['e' => $e->getMessage()]);
            return true;
        }
    }

    /** What goes in each page's head: the token, our hostnames, Turnstile's key if on, and the script. */
    public static function head(Request $request): string
    {
        $hosts = array_values(array_unique(array_filter([
            $request->getHost(), parse_url((string) config('booksuite.app_url'), PHP_URL_HOST), parse_url((string) config('booksuite.site_url'), PHP_URL_HOST),
        ])));
        $ts = self::turnstileFor($request);
        $v = @filemtime(public_path('assets/botcheck.js')) ?: 1;
        return '<meta name="bs-bt" content="' . e(self::token()) . '" data-hosts="' . e(implode(',', $hosts)) . '"' . ($ts ? ' data-ts="' . e($ts) . '"' : '') . '>'
            . ($ts ? '<script src="https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit" async defer></script>' : '')
            . '<script src="' . e(asset('assets/botcheck.js')) . '?v=' . $v . '" defer></script>';
    }
}
