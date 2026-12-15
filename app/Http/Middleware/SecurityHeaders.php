<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Browser security headers on every page. Pages made to sit inside a venue's own website (booking, takeaway,
 * rooms and waitlist widgets) set their own framing rules first, and those are left alone.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        $h = $response->headers;

        // No one can put our pages inside their own site to trick people into clicking (clickjacking),
        // apart from the widgets made for that, and menu screens that may run inside a screen player.
        $framed = $h->has('X-Frame-Options') || str_contains((string) $h->get('Content-Security-Policy'), 'frame-ancestors');
        if (! $framed && ! $request->routeIs('public.board*', 'public.screen*')) {
            $h->set('X-Frame-Options', 'SAMEORIGIN');
            $h->set('Content-Security-Policy', trim(($h->get('Content-Security-Policy') ? $h->get('Content-Security-Policy') . '; ' : '') . "frame-ancestors 'self'"));
        }
        // Don't pass private links (a couple's planning page, a guest's booking) to other websites.
        $h->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $h->set('X-Content-Type-Options', 'nosniff');
        // Only the features we use: the camera for scanning codes, location for delivery addresses.
        $h->set('Permissions-Policy', 'camera=(self), microphone=(), geolocation=(self), usb=(), interest-cohort=()');
        // Always HTTPS from now on.
        if ($request->isSecure()) {
            $h->set('Strict-Transport-Security', 'max-age=31536000');
        }
        $h->remove('X-Powered-By');
        return $response;
    }
}
