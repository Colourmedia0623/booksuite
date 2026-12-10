<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class Role
{
    public function handle(Request $request, Closure $next, string $need)
    {
        if (! $request->user()->can_($request->route('restaurant'), $need)) {
            abort(403, 'Ask the restaurant’s owner or a manager to do this.');
        }
        return $next($request);
    }
}
