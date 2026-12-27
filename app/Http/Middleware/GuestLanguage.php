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
            $q = (string) $request->query('lang');
            // BookSuite admin can look at any language on a venue's pages, live or not, to check it.
            app()->setLocale($request->user()?->is_admin && isset(Langs::ALL[$q]) ? $q : Langs::pickForGuest($request, $r));
        } elseif ($request->user()?->locale && in_array($request->user()->locale, self::allowed($request), true) && ! $request->query('lang')) {
            app()->setLocale($request->user()->locale);
        } else {
            // The website, sign-up and log-in, and staff who haven't chosen: ?lang=, an earlier choice, then the browser.
            app()->setLocale(self::visitor($request));
        }
        return $next($request);
    }

    /** Languages this visitor can see: the live ones, and every one for BookSuite admin checking translations. */
    public static function allowed(Request $request): array
    {
        return $request->user()?->is_admin ? array_keys(Langs::ALL) : Langs::live();
    }

    public static function visitor(Request $request): string
    {
        $ok = self::allowed($request);
        $q = (string) $request->query('lang');
        if ($q && in_array($q, $ok, true)) {
            $request->hasSession() && $request->session()->put('site_lang', $q);
            return $q;
        }
        $s = $request->hasSession() ? (string) $request->session()->get('site_lang') : '';
        if ($s && in_array($s, $ok, true)) {
            return $s;
        }
        foreach ($request->getLanguages() as $l) {
            $c = strtolower(substr($l, 0, 2));
            if (in_array($c, $ok, true) && in_array($c, Langs::live(), true)) {
                return $c;
            }
        }
        return 'en';
    }
}
