<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\BotCheck;
use App\Support\Platform;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/** Admin › Security: the CAPTCHA on public forms, and Cloudflare Turnstile's keys (the secret stored encrypted). */
class SecurityController extends Controller
{
    public function show()
    {
        return view('admin.security', [
            'site' => BotCheck::setting('site'),
            'hasSecret' => BotCheck::setting('secret') !== '',
            'hosts' => BotCheck::setting('hosts'),
        ]);
    }

    public function save(Request $request)
    {
        $d = $request->validate([
            'turnstile_site' => 'nullable|string|max:100',
            'turnstile_secret' => 'nullable|string|max:200',
            'turnstile_hosts' => 'nullable|string|max:500',
            'off' => 'nullable|boolean',
        ]);
        if (! empty($d['off'])) {
            Platform::put('turnstile_site', null);
            Platform::put('turnstile_secret', null);
            return back()->with('ok', 'Turnstile switched off. The built-in check still protects every form.');
        }
        $hosts = collect(preg_split('/[\s,]+/', strtolower((string) ($d['turnstile_hosts'] ?? ''))))->map(fn ($h) => trim(preg_replace('#^https?://#', '', $h), '/ '))->filter()->unique()->implode(',');
        Platform::put('turnstile_hosts', $hosts ?: 'booksuite.net,booksuite.co.uk');
        if (! empty($d['turnstile_site'])) { Platform::put('turnstile_site', trim($d['turnstile_site'])); }
        if (! empty($d['turnstile_secret'])) {
            // Check the secret with Cloudflare: a good secret with an empty test answer says "invalid input response";
            // a wrong secret says "invalid input secret".
            $secret = trim($d['turnstile_secret']);
            try {
                $codes = (array) Http::asForm()->timeout(8)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', ['secret' => $secret, 'response' => 'test'])->json('error-codes');
            } catch (\Throwable $e) {
                $codes = [];
            }
            if (in_array('invalid-input-secret', $codes, true)) {
                return back()->withErrors(['turnstile_secret' => 'Cloudflare didn’t accept that secret key. Copy it again from the Turnstile widget.']);
            }
            Platform::put('turnstile_secret', $secret);
        }
        $on = BotCheck::setting('site') !== '' && BotCheck::setting('secret') !== '';
        return back()->with('ok', $on ? 'Saved. Turnstile is on for ' . str_replace(',', ', ', BotCheck::setting('hosts')) . '.' : 'Saved. Add both keys to switch Turnstile on.');
    }
}
