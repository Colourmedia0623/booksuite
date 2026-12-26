<?php

namespace App\Http\Middleware;

use App\Support\TillDemo;
use Closure;
use Illuminate\Http\Request;

/** The till demo user reaches the demo till, its kitchen screen and sign-out, and nothing else. */
class TillDemoGuard
{
    public function handle(Request $request, Closure $next)
    {
        if (! TillDemo::isDemoUser($request->user())) {
            return $next($request);
        }
        $r = TillDemo::restaurant();
        $path = trim($request->path(), '/');
        $slug = $r ? preg_quote($r->slug, '#') : '-';
        $ok = $path === 'logout' || $path === 'demo/till'
            || preg_match('#^app/' . $slug . '/(till|kitchen-screen)(/|$)#', $path);
        // Not the till's own settings or button layout, which every visitor shares.
        if ($ok && preg_match('#/till/(staff|settings|log|tiles)(/|$)#', $path)) {
            $ok = false;
        }
        if ($ok) {
            return $next($request);
        }
        return $request->isMethod('GET') && $r && ! $request->expectsJson()
            ? redirect()->route('app.till', $r)
            : response()->json(['message' => 'That’s not part of the till demo.'], 403);
    }
}
