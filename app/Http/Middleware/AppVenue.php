<?php

namespace App\Http\Middleware;

use App\Models\Restaurant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

/** The staff app's version of Member (and Feature): answers in JSON rather than pages. */
class AppVenue
{
    public function handle(Request $request, Closure $next, ?string $feature = null)
    {
        $r = $request->route('restaurant');
        if (! $r instanceof Restaurant) {
            return response()->json(['message' => 'That business wasn’t found.'], 404);
        }
        $role = $request->user()->roleAt($r);
        if (! $role) {
            return response()->json(['message' => 'You don’t have access to this business.'], 403);
        }
        if (! $r->hasAccess()) {
            return response()->json(['message' => $role === 'owner' ? 'Your free trial has ended. Choose a plan on booksuite.net to carry on.' : 'This account is paused. Ask the owner to choose a plan.', 'locked' => true], 402);
        }
        if ($feature && ! $r->allows($feature)) {
            return response()->json(['message' => 'This business’s plan doesn’t include that.'], 403);
        }
        View::share(['restaurant' => $r, 'role' => $role]);
        $request->attributes->set('role', $role);
        return $next($request);
    }
}
