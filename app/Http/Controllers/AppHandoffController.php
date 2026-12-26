<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

/** Opening the website from the staff app: a link that works once, within two minutes, then signs that browser in. */
class AppHandoffController extends Controller
{
    public function __invoke(Request $request, string $key)
    {
        $h = strlen($key) === 48 ? Cache::pull('app-handoff:' . $key) : null;
        $u = $h ? User::find($h['user']) : null;
        if (! $u) {
            return redirect('/login')->with('warn', 'That link has expired. Log in to carry on.');
        }
        Auth::login($u, true);
        $request->session()->regenerate();
        if (! empty($h['two_step'])) {
            $request->session()->put('two_step_passed', $u->id);
        }
        return redirect($h['to']);
    }
}
