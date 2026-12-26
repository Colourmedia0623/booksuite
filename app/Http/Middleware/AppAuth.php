<?php

namespace App\Http\Middleware;

use App\Models\AppToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** The staff app: signed in with its bearer token rather than a browser session. */
class AppAuth
{
    public function handle(Request $request, Closure $next)
    {
        $t = AppToken::findPlain($request->bearerToken());
        if (! $t || ! $t->user) {
            return response()->json(['message' => 'Please log in again.'], 401);
        }
        if (! $t->last_used_at || $t->last_used_at->lt(now()->subMinutes(5))) {
            $t->forceFill(['last_used_at' => now()])->saveQuietly();
        }
        Auth::setUser($t->user);
        $request->setUserResolver(fn () => $t->user);
        $request->attributes->set('app_token', $t);
        return $next($request);
    }
}
