<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class Admin
{
    public function handle(Request $request, Closure $next)
    {
        $u = $request->user();
        abort_unless($u?->is_admin, 403);
        // Two-step sign-in: once an admin has set it up, the admin pages need a code from their app in each session.
        if ($u->two_factor_confirmed_at && $request->session()->get('two_step_passed') !== $u->id) {
            $request->session()->put('url.intended', $request->fullUrl());
            return redirect()->route('two-step');
        }
        return $next($request);
    }
}
