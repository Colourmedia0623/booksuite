<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The last step for pages in another language: any piece of text on the page (or a placeholder, label, title or
 * alt text) that is a known English phrase is swapped for its translation. Catches wording that comes from data
 * rather than the templates, such as the website's module descriptions. Scripts and styles are left alone,
 * and so is a business's own wording marked <!--keep-->…<!--/keep--> (dish names, descriptions), which stays in its own language.
 */
class TranslatePage
{
    public function handle(Request $request, Closure $next)
    {
        $res = $next($request);
        if (app()->getLocale() === 'en' || ! $res instanceof Response || $res->getStatusCode() >= 400
            || ! str_contains((string) $res->headers->get('Content-Type', 'text/html'), 'text/html')) {
            return $res;
        }
        $html = (string) $res->getContent();
        if ($html === '' || strlen($html) > 3000000) {
            return $res;
        }
        $res->setContent(self::translate($html));
        return $res;
    }

    public static function translate(string $html): string
    {
        return self::walk($html);
    }

    private static function walk(string $html): string
    {
        $chunks = preg_split('#(<(?:script|style|textarea|pre|code)\b[^>]*>.*?</(?:script|style|textarea|pre|code)>|<!--keep-->.*?<!--/keep-->)#is', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        foreach ($chunks as $k => $c) {
            if ($k % 2 === 0) {
                $chunks[$k] = self::chunk($c);
            }
        }
        return implode('', $chunks);
    }

    private static function chunk(string $html): string
    {
        // Text between tags.
        $html = preg_replace_callback('/>([^<>]+)</u', function ($m) {
            $raw = $m[1];
            if (! preg_match('/\p{L}{2}/u', $raw)) {
                return $m[0];
            }
            $t = self::look($raw);
            return $t === null ? $m[0] : '>' . $t . '<';
        }, $html) ?? $html;
        // Attributes people read.
        return preg_replace_callback('/\b(placeholder|title|aria-label|alt)="([^"]*)"/u', function ($m) {
            if (! preg_match('/\p{L}{2}/u', $m[2])) {
                return $m[0];
            }
            $t = self::look($m[2]);
            return $t === null ? $m[0] : $m[1] . '="' . $t . '"';
        }, $html) ?? $html;
    }

    /** The translation of this bit of page (keeping its surrounding spaces), escaped, or null. */
    private static function look(string $raw): ?string
    {
        if (! preg_match('/^(\s*)(.*?)(\s*)$/su', $raw, $p)) {
            return null;
        }
        $text = preg_replace('/\s+/u', ' ', html_entity_decode($p[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($text === '' || mb_strlen($text) > 2000) {
            return null;
        }
        $tr = __($text);
        if (! is_string($tr) || $tr === $text) {
            return null;
        }
        return $p[1] . e($tr) . $p[3];
    }
}
