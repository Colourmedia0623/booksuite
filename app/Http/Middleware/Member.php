<?php

namespace App\Http\Middleware;

use App\Models\Restaurant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

/** The signed-in user must work at this restaurant. Shares the restaurant and role with every view. */
class Member
{
    public function handle(Request $request, Closure $next)
    {
        $r = $request->route('restaurant');
        if (! $r instanceof Restaurant) {
            abort(404);
        }
        $role = $request->user()->roleAt($r);
        if (! $role) {
            abort(403, 'You don’t have access to this restaurant.');
        }
        View::share(['restaurant' => $r, 'role' => $role]);
        $request->attributes->set('role', $role);
        // Trial over and no subscription: only billing (and the owner’s way to pay) stays open.
        if (! $r->hasAccess() && ! $request->routeIs('app.billing*')) {
            return $role === 'owner'
                ? redirect()->route('app.billing', $r)->with('warn', 'Your free trial has ended. Choose a plan to keep using BookSuite.')
                : response()->view('app.locked', ['restaurant' => $r], 402);
        }
        return $next($request);
    }
}
