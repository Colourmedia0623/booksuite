<?php

namespace App\Http\Controllers;

use App\Models\Restaurant;
use App\Models\User;
use App\Services\Setup;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AuthController extends Controller
{
    public function signupForm(Request $request)
    {
        // Links from the Green Dining Guide owner dashboard prefill the form.
        return view('auth.signup', [
            'plan' => $request->query('plan', 'growth'),
            'prefill' => [
                'restaurant' => mb_substr((string) $request->query('restaurant', ''), 0, 120),
                'email' => filter_var($request->query('email'), FILTER_VALIDATE_EMAIL) ?: '',
                'src' => $request->query('src') === 'gdg' ? 'gdg' : '',
                // ?type=hotel from a page about hotels; Green Dining Guide listings are places to eat.
                'type' => in_array($request->query('type'), \App\Support\BusinessTypes::keys(), true) ? $request->query('type') : ($request->query('src') === 'gdg' ? 'restaurant' : ''),
            ],
        ]);
    }

    public function signup(Request $request)
    {
        if ($request->filled('website_url')) { // Honeypot.
            return redirect('/');
        }
        $d = $request->validate([
            'restaurant' => ['required', 'string', 'max:120'],
            'town' => ['nullable', 'string', 'max:80'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => ['required', PasswordRule::min(10)],
            'terms' => ['accepted'],
            'type' => ['required', 'in:' . implode(',', \App\Support\BusinessTypes::keys())],
        ], ['type.required' => 'Choose the type of business you are.', 'email.unique' => 'There’s already an account with this email. Log in instead.', 'terms.accepted' => 'Please accept the terms to continue.']);

        $src = $request->input('src') === 'gdg' ? 'gdg' : null;
        $r = DB::transaction(function () use ($d, $src) {
            $user = User::create(['name' => $d['name'], 'email' => strtolower($d['email']), 'phone' => $d['phone'] ?? null, 'password' => $d['password']]);
            $r = Restaurant::create([
                'name' => $d['restaurant'],
                'town' => $d['town'] ?? null,
                'email' => strtolower($d['email']),
                'phone' => $d['phone'] ?? null,
                'trial_ends_at' => now()->addDays((int) config('booksuite.trial_days', 14)),
            ]);
            $r->forceFill(['dpa_accepted_at' => now(), 'dpa_version' => Restaurant::DPA_VERSION, 'dpa_accepted_by' => $d['name'] . ' <' . strtolower($d['email']) . '>'])->save();
            if ($src) {
                $r->forceFill(['source' => $src])->save(); // Shown in admin, so free access can be given.
            }
            $r->users()->attach($user->id, ['role' => 'owner']);
            \App\Support\BusinessTypes::apply($r, $d['type']);
            Auth::login($user, true);
            return $r;
        });
        $request->session()->regenerate();
        [$to, $msg] = \App\Support\BusinessTypes::welcome($r->fresh());
        return redirect()->to($to)->with('ok', $msg);
    }

    public function loginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $d = $request->validate(['email' => ['required', 'email'], 'password' => ['required']]);
        if (! Auth::attempt(['email' => strtolower($d['email']), 'password' => $d['password']], $request->boolean('remember', true))) {
            return back()->withInput($request->only('email'))->withErrors(['email' => 'That email and password don’t match an account.']);
        }
        $request->session()->regenerate();
        return redirect()->intended(route('app'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }

    /** Sign out and straight back to the sign-in page, to come back to the same page as someone else. */
    public function switchAccount(Request $request)
    {
        $next = (string) $request->input('next', '');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        if (str_starts_with($next, '/') && ! str_starts_with($next, '//') && strlen($next) < 500) {
            $request->session()->put('url.intended', url($next));
        }
        return redirect()->route('login')->with('ok', 'You’re signed out. Sign in with the other account.');
    }

    public function forgotForm()
    {
        return view('auth.forgot');
    }

    public function forgot(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);
        Password::sendResetLink(['email' => strtolower($request->input('email'))]);
        // Same answer either way, so nobody can find out who has an account.
        return back()->with('ok', 'If there’s an account with that email, we’ve sent a link to reset the password.');
    }

    public function resetForm(Request $request, string $token)
    {
        return view('auth.reset', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $request->validate(['token' => 'required', 'email' => ['required', 'email'], 'password' => ['required', 'confirmed', PasswordRule::min(10)]]);
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
                event(new PasswordReset($user));
            }
        );
        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('ok', 'Password changed. You can log in now.')
            : back()->withErrors(['email' => 'That reset link has expired or was already used. Ask for a new one.']);
    }

    /** The language a member of staff sees BookSuite in. */
    public function myLanguage(Request $request)
    {
        $c = (string) $request->input('locale');
        abort_unless(in_array($c, \App\Http\Middleware\GuestLanguage::allowed($request), true), 422);
        $request->user()->forceFill(['locale' => $c === 'en' ? null : $c])->save();
        $request->session()->put('site_lang', $c);
        return back();
    }
}
