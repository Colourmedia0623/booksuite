<?php

namespace App\Http\Middleware;

use App\Support\BotCheck;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The CAPTCHA on every public form: checks guests' posts (BotCheck), and puts the check's token and script into every
 * public page, so each form, widget and basket carries it without being changed one by one.
 */
class BotGuard
{
    public function handle(Request $request, Closure $next)
    {
        if (BotCheck::applies($request) && ($why = BotCheck::failure($request)) !== null) {
            return BotCheck::reject($request, $why);
        }
        $response = $next($request);
        if ($request->isMethod('GET') && ! auth()->check() && $response instanceof Response && $response->getStatusCode() === 200) {
            $type = (string) $response->headers->get('Content-Type', '');
            $html = $response->getContent();
            if ((str_contains($type, 'text/html') || $type === '') && is_string($html) && stripos($html, '</head>') !== false) {
                $html = preg_replace('#</head>#i', BotCheck::head($request) . '</head>', $html, 1);
                $response->setContent($html);
            }
        }
        return $response;
    }
}
