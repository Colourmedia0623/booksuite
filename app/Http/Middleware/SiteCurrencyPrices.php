<?php

namespace App\Http\Middleware;

use App\Http\Controllers\Public\SiteController;
use App\Support\SiteCurrency;
use Closure;
use Illuminate\Http\Request;

/** Website and sign-up pages show prices in the visitor's currency (pound prices converted to euros and dollars). */
class SiteCurrencyPrices
{
    public function handle(Request $request, Closure $next)
    {
        $route = $request->route();
        $site = $route && ($route->getControllerClass() === SiteController::class || in_array($route->getName(), ['signup', 'pricing', 'app.new'], true));
        if (! $site) {
            return $next($request);
        }
        $cur = SiteCurrency::pick($request);
        view()->share('siteCur', $cur);
        $response = $next($request);
        $type = (string) $response->headers->get('Content-Type');
        if ($cur !== 'GBP' && method_exists($response, 'getContent') && ($type === '' || str_contains($type, 'text/html')) && is_string($c = $response->getContent())) {
            $response->setContent(SiteCurrency::convert($c, $cur, app()->getLocale()));
        }
        return $response;
    }
}
