<?php

namespace App\Http\Controllers;

use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;

/** A new business owner's welcome link: choose a password, then straight into the set-up guide. Works once, for 14 days. */
class WelcomeController extends Controller
{
    public static function link(User $u, Restaurant $r): string
    {
        return URL::temporarySignedRoute('welcome', now()->addDays(14), ['user' => $u->id, 'restaurant' => $r->slug, 'h' => self::stamp($u)]);
    }

    /** Changes when the password does, so the link stops working once it's been used. */
    private static function stamp(User $u): string
    {
        return substr(hash('sha256', $u->id . '|' . $u->password), 0, 16);
    }

    public function show(Request $request, User $user, Restaurant $restaurant)
    {
        if (! hash_equals(self::stamp($user), (string) $request->query('h'))) {
            return redirect()->route('login')->with('ok', 'That link has already been used. Log in with your email and password, or use “Forgotten your password?”.');
        }
        return view('welcome', ['u' => $user, 'r' => $restaurant]);
    }

    public function save(Request $request, User $user, Restaurant $restaurant)
    {
        abort_unless(hash_equals(self::stamp($user), (string) $request->query('h')), 403, 'That link has already been used.');
        $d = $request->validate(['password' => 'required|string|min:8|max:200|confirmed'], ['password.min' => 'Please use at least 8 characters.', 'password.confirmed' => 'The two passwords don’t match.']);
        $user->forceFill(['password' => Hash::make($d['password']), 'email_verified_at' => $user->email_verified_at ?? now()])->save();
        Auth::login($user, true);
        $request->session()->regenerate();
        return redirect()->route('app.setup', $restaurant)->with('ok', 'Welcome to BookSuite. Here’s how to get ' . $restaurant->name . ' ready.');
    }
}
