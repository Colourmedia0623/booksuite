<?php

namespace App\Http\Controllers;

use App\Support\TillDemo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** /demo/till: opens a demo business's till, signed in as the till demo user. */
class TillDemoController extends Controller
{
    public function start(Request $request)
    {
        $r = TillDemo::restaurant();
        abort_unless($r, 404);
        $me = $request->user();
        // Someone already signed in to their own BookSuite stays signed in: they go to the demo till if they work there.
        if ($me && ! TillDemo::isDemoUser($me)) {
            return $me->roleAt($r) ? redirect()->route('app.till', $r) : redirect('/app')->with('warn', 'Sign out first to try the till demo.');
        }
        TillDemo::staff($r);
        if (! $me) {
            Auth::login(TillDemo::user($r));
            $request->session()->regenerate();
        }
        $request->session()->put('till_demo', $r->id);
        return redirect()->route('app.till', $r);
    }
}
