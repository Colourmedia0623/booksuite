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
 * With the Website module published, the bare address and the site's own pages show the venue's website,
 * on its BookSuite address and on its own domain once that domain's DNS has been checked.
 */
class VenueHost
{
    /** Pages that belong to booksuite.net itself, never to a venue's address. */
    private const STAFF = ['app', 'login', 'logout', 'register', 'forgot', 'reset-password', 'password', 'admin', 'verify', 'email', 'invite', 'join'];

    public function handle(Request $request, Closure $next)
    {
        $base = parse_url(config('booksuite.app_url'), PHP_URL_HOST);
        $host = strtolower($request->getHost());
        if (! $base) {
            return $next($request);
        }
        if (! str_ends_with($host, '.' . $base)) {
            // A venue's own domain (www.example.co.uk), once its DNS has been checked.
            $r = self::ownDomain($host, $base);
            return $r ? $this->serve($request, $next, $r, true) : $next($request);
        }
        if (str_starts_with($host, 'www.')) {
            return $next($request);
        }
        $sub = substr($host, 0, -strlen('.' . $base));
        $r = preg_match('/^[a-z0-9-]{2,40}$/', $sub) ? Restaurant::where('settings->subdomain', $sub)->first() : null;
        if (! $r) {
            return redirect()->away(config('booksuite.app_url') . '/', 302);
        }
        return $this->serve($request, $next, $r);
    }

    private static function ownDomain(string $host, string $base): ?Restaurant
    {
        $site = parse_url(config('booksuite.site_url'), PHP_URL_HOST);
        if ($host === $base || ($site && ($host === $site || str_ends_with($host, '.' . $site))) || ! str_contains($host, '.')
            || filter_var($host, FILTER_VALIDATE_IP) || ! preg_match('/^[a-z0-9.-]{4,190}$/', $host)) {
            return null;
        }
        $bare = str_starts_with($host, 'www.') ? substr($host, 4) : $host;
        $r = Restaurant::whereIn('settings->site_domain', array_unique([$host, $bare, 'www.' . $bare]))->first();
        return $r && $r->setting('site_domain_ok') ? $r : null;
    }

    /** $own: the venue's own domain, which shows only its website; booking, ordering and accounts stay on its BookSuite address. */
    private function serve(Request $request, Closure $next, Restaurant $r, bool $own = false)
    {
        $path = trim($request->path(), '/');
        $seg = explode('/', $path);
        if (in_array($seg[0], self::STAFF, true) || ($seg[0] === 'r' && ($seg[1] ?? '') !== $r->slug)) {
            return redirect()->away(config('booksuite.app_url') . $request->getRequestUri(), 302);
        }
        $pages = \App\Support\SiteBuilder::slugs($r);
        $site = \App\Support\SiteBuilder::live($r) !== null;
        $isSite = $site && ($path === '' || (count($seg) === 1 && in_array($seg[0], $pages, true)));
        $bookSuite = $r->ownAddress() ?: rtrim(config('booksuite.app_url'), '/');
        if ($own && ! $isSite) {
            $uri = $request->getRequestUri();
            if ($r->ownAddress() === null && ($path === '' || in_array($seg[0], self::venuePages(), true))) {
                $uri = '/r/' . $r->slug . ($path === '' ? '' : '/' . $path) . ($request->getQueryString() ? '?' . $request->getQueryString() : '');
            }
            if (in_array($seg[0], ['storage', 'assets', 'build', 'favicon.ico', 'robots.txt', 'widget.js'], true)) {
                return $next($request); // files: answered on any address
            }
            return redirect()->away($bookSuite . $uri, 302);
        }
        // Links from the website to BookSuite pages go to the BookSuite address, where guests' sessions live.
        URL::forceRootUrl($own ? $bookSuite : $request->getSchemeAndHttpHost());
        $to = null;
        if ($isSite) {
            $to = '/r/' . $r->slug . '/site' . ($path === '' ? '' : '/' . $path); // the venue's website
        } elseif ($path === '' || in_array($seg[0], self::venuePages(), true)) {
            $to = '/r/' . $r->slug . ($path === '' ? '' : '/' . $path);
        }
        if ($to !== null) {
            $server = $request->server->all();
            $qs = $request->getQueryString();
            $server['REQUEST_URI'] = $to . ($qs ? '?' . $qs : '');
            $request = $request->duplicate(null, null, null, null, null, $server);
            app()->instance('request', $request);
            Facade::clearResolvedInstance('request');
        }
        $request->attributes->set('venue_host', $r->id);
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
