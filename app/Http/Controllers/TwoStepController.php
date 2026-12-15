<?php

namespace App\Http\Controllers;

use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** Two-step sign-in for BookSuite admins: set it up with an authenticator app, then enter its code to reach the admin pages. */
class TwoStepController extends Controller
{
    public function show(Request $request)
    {
        $u = $request->user();
        abort_unless($u->is_admin, 403);
        if ($u->two_factor_confirmed_at) {
            return view('auth.two-step', ['mode' => $request->session()->get('two_step_passed') === $u->id ? 'manage' : 'challenge']);
        }
        // Setting up: a new secret, kept in the session until a code from the app proves it was added.
        $secret = $request->session()->get('two_step_new') ?: Totp::newSecret();
        $request->session()->put('two_step_new', $secret);
        return view('auth.two-step', ['mode' => 'setup', 'secret' => $secret, 'uri' => Totp::uri($secret, $u->email)]);
    }

    public function confirm(Request $request)
    {
        $u = $request->user();
        abort_unless($u->is_admin && ! $u->two_factor_confirmed_at, 403);
        $secret = (string) $request->session()->get('two_step_new');
        $request->validate(['code' => 'required|string|max:12']);
        if (! $secret || ! Totp::verify($secret, $request->input('code'))) {
            return back()->withErrors(['code' => 'That code didn’t match. Check the time on your phone is set automatically, and try the newest code.']);
        }
        $codes = collect(range(1, 8))->map(fn () => strtoupper(Str::random(5) . '-' . Str::random(5)))->all();
        $u->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now(), 'two_factor_recovery' => array_map(fn ($c) => Hash::make($c), $codes)])->save();
        $request->session()->forget('two_step_new');
        $request->session()->put('two_step_passed', $u->id);
        $request->session()->regenerate();
        Log::info('Two-step sign-in turned on', ['user' => $u->id]);
        return view('auth.two-step', ['mode' => 'codes', 'codes' => $codes]);
    }

    public function verify(Request $request)
    {
        $u = $request->user();
        abort_unless($u->is_admin && $u->two_factor_confirmed_at, 403);
        $request->validate(['code' => 'required|string|max:20']);
        $code = trim((string) $request->input('code'));
        $ok = Totp::verify($u->two_factor_secret, $code);
        if (! $ok && strlen($code) > 6) {
            // A one-time backup code: it works once, then it's gone.
            $left = (array) $u->two_factor_recovery;
            foreach ($left as $i => $hash) {
                if (Hash::check(strtoupper($code), $hash)) {
                    unset($left[$i]);
                    $u->forceFill(['two_factor_recovery' => array_values($left)])->save();
                    $ok = true;
                    Log::warning('Admin used a backup code', ['user' => $u->id, 'left' => count($left)]);
                    break;
                }
            }
        }
        if (! $ok) {
            Log::warning('Wrong two-step code', ['user' => $u->id, 'ip' => $request->ip()]);
            return back()->withErrors(['code' => 'That code didn’t match. Try the newest one from your app.']);
        }
        $request->session()->regenerate();
        $request->session()->put('two_step_passed', $u->id);
        return redirect()->intended(route('admin.dashboard'));
    }

    /** Turning it off needs a current code, so someone at an unlocked screen can't just switch it off. */
    public function disable(Request $request)
    {
        $u = $request->user();
        abort_unless($u->is_admin && $u->two_factor_confirmed_at && $request->session()->get('two_step_passed') === $u->id, 403);
        $request->validate(['code' => 'required|string|max:12']);
        if (! Totp::verify($u->two_factor_secret, $request->input('code'))) {
            return back()->withErrors(['code' => 'That code didn’t match.']);
        }
        $u->forceFill(['two_factor_secret' => null, 'two_factor_recovery' => null, 'two_factor_confirmed_at' => null])->save();
        Log::warning('Two-step sign-in turned off', ['user' => $u->id]);
        return redirect()->route('admin.dashboard')->with('ok', 'Two-step sign-in is off.');
    }
}
