<?php

namespace App\Http\Middleware;

use App\Models\Restaurant;
use App\Support\Langs;
use Closure;
use Illuminate\Http\Request;

/**
 * Guest pages show in the guest's language (when the venue offers it), and with the venue's own wording.
 * Staff pages use the member of staff's own language.
 */
class GuestLanguage
{
    public function handle(Request $request, Closure $next)
    {
        $route = $request->route();
        $r = $route?->parameter('restaurant');
        $name = (string) $route?->getName();
        if ($r instanceof Restaurant && str_starts_with($name, 'public.')) {
            Langs::$venue = $r->id;
            app()->setLocale(Langs::pickForGuest($request, $r));
        } elseif ($request->user()?->locale && in_array($request->user()->locale, Langs::live(), true)) {
            app()->setLocale($request->user()->locale);
        }
        return $next($request);
    }
}
