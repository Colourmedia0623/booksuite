<?php

namespace App\Http\Middleware;

use App\Models\Restaurant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;

/**
 * A venue's own web address on BookSuite, e.g. saffronandember.booksuite.net.
 * The bare address shows the venue's booking page, /menu its menu, /order its takeaway page and so on;
 * links stay on the venue's address. Staff pages and other venues live on booksuite.net.
 */
class VenueHost
{
    /** Pages that belong to booksuite.net itself, never to a venue's address. */
    private const STAFF = ['app', 'login', 'logout', 'register', 'forgot', 'reset-password', 'password', 'admin', 'verify', 'email', 'invite', 'join'];

    public function handle(Request $request, Closure $next)
    {
        $base = parse_url(config('booksuite.app_url'), PHP_URL_HOST);
        $host = strtolower($request->getHost());
        if (! $base || ! str_ends_with($host, '.' . $base) || str_starts_with($host, 'www.')) {
            return $next($request);
        }
        $sub = substr($host, 0, -strlen('.' . $base));
        $r = preg_match('/^[a-z0-9-]{2,40}$/', $sub) ? Restaurant::where('settings->subdomain', $sub)->first() : null;
        if (! $r) {
            return redirect()->away(config('booksuite.app_url') . '/', 302);
        }
        $path = trim($request->path(), '/');
        $seg = explode('/', $path);
        if (in_array($seg[0], self::STAFF, true) || ($seg[0] === 'r' && ($seg[1] ?? '') !== $r->slug)) {
            return redirect()->away(config('booksuite.app_url') . $request->getRequestUri(), 302);
        }
        URL::forceRootUrl($request->getSchemeAndHttpHost());
        if ($path === '' || in_array($seg[0], self::venuePages(), true)) {
            $server = $request->server->all();
            $qs = $request->getQueryString();
            $server['REQUEST_URI'] = '/r/' . $r->slug . ($path === '' ? '' : '/' . $path) . ($qs ? '?' . $qs : '');
            $request = $request->duplicate(null, null, null, null, null, $server);
            app()->instance('request', $request);
            Facade::clearResolvedInstance('request');
        }
        return $next($request);
    }

    /** The first part of every page under /r/{restaurant}/, e.g. menu, order, stay. */
    private static function venuePages(): array
    {
        static $pages = null;
        if ($pages === null) {
            $pages = [];
            foreach (Route::getRoutes() as $route) {
                if (preg_match('#^r/\{restaurant\}/([a-z][a-z0-9-]*)#', $route->uri(), $m)) {
                    $pages[$m[1]] = true;
                }
            }
            $pages = array_keys($pages);
        }
        return $pages;
    }
}
