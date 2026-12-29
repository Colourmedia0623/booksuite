<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * booksuite.co.uk shows the marketing website; everything else lives on booksuite.net.
 * www. is folded into the bare domain.
 */
class SplitDomains
{
    private const SITE_PATHS = ['/', 'pricing', 'demos', 'guests', 'operations', 'growth', 'features', 'who-its-for', 'green-dining-guide', 'about', 'help', 'integrations', 'contact', 'privacy', 'terms', 'cookies', 'dpa', 'sitemap.xml'];

    public function handle(Request $request, Closure $next)
    {
        $site = parse_url(config('booksuite.site_url'), PHP_URL_HOST);
        $app = parse_url(config('booksuite.app_url'), PHP_URL_HOST);
        $host = strtolower($request->getHost());
        if (! $site || ! $app || ! in_array($host, [$site, $app, 'www.' . $site, 'www.' . $app], true)) {
            return $next($request); // Local development, tests.
        }
        $path = $request->path();
        if ($path === 'robots.txt') {
            return $next($request); // Each domain answers its own.
        }
        $isSitePage = in_array($path, self::SITE_PATHS, true) || (bool) preg_match('#^(features|modules|for|templates)/[a-z0-9-]+$#', $path) || (bool) preg_match('#^templates/[a-z]+/[a-z-]+$#', $path) || $path === 'templates' || $path === 'marketing' || (bool) preg_match('#^support(/[A-Za-z0-9/-]*)?$#', $path);
        if (str_starts_with($host, 'www.')) {
            $target = in_array(substr($host, 4), [$site], true) && $isSitePage ? config('booksuite.site_url') : config('booksuite.app_url');
            return redirect()->away($target . $request->getRequestUri(), 301);
        }
        if ($host === $site && ! $isSitePage) {
            return redirect()->away(config('booksuite.app_url') . $request->getRequestUri(), 301);
        }
        if ($host === $app && $path === '/') {
            return redirect()->to('/app');
        }
        if ($host === $app && $isSitePage) {
            return redirect()->away(config('booksuite.site_url') . $request->getRequestUri(), 301);
        }
        return $next($request);
    }
}
