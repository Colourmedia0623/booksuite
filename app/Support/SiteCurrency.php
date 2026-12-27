<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * The currency the website shows prices in: pounds, or euros and dollars converted from the pound prices.
 * Chosen by the visitor (?cur=), or worked out from their country, or their browser's language.
 */
class SiteCurrency
{
    public const ALL = ['GBP' => '£', 'EUR' => '€', 'USD' => '$'];

    /** Countries billed in pounds; the rest of Europe in euros; everywhere else in dollars. */
    private const GBP = ['GB', 'UK', 'GG', 'JE', 'IM', 'GI'];
    private const EUROPE = ['AT', 'BE', 'BG', 'HR', 'CY', 'CZ', 'DK', 'EE', 'FI', 'FR', 'DE', 'GR', 'HU', 'IE', 'IT', 'LV', 'LT', 'LU', 'MT', 'NL', 'PL', 'PT', 'RO', 'SK', 'SI', 'ES', 'SE',
        'IS', 'LI', 'NO', 'CH', 'AD', 'MC', 'SM', 'VA', 'ME', 'AL', 'MK', 'RS', 'BA', 'XK', 'MD'];

    public static function forCountry(?string $cc): ?string
    {
        $cc = strtoupper((string) $cc);
        return match (true) {
            $cc === '' || $cc === 'XX' => null,
            in_array($cc, self::GBP, true) => 'GBP',
            in_array($cc, self::EUROPE, true) => 'EUR',
            default => 'USD',
        };
    }

    public static function pick(Request $request): string
    {
        $q = strtoupper((string) $request->query('cur'));
        if (isset(self::ALL[$q])) {
            $request->hasSession() && $request->session()->put('site_cur', $q);
            return $q;
        }
        $s = $request->hasSession() ? (string) $request->session()->get('site_cur') : '';
        if (isset(self::ALL[$s])) {
            return $s;
        }
        foreach (['CloudFront-Viewer-Country', 'CF-IPCountry', 'X-Country-Code'] as $h) {
            if ($c = self::forCountry($request->header($h))) {
                return $c;
            }
        }
        // The browser's language: en-US is dollars, fr-FR euros; a bare "fr" or "de" is euros too.
        foreach ($request->getLanguages() as $l) {
            if (preg_match('/^[a-z]{2}[_-]([A-Za-z]{2})$/', $l, $m) && ($c = self::forCountry($m[1]))) {
                return $c;
            }
            $lang = strtolower(substr($l, 0, 2));
            if (in_array($lang, ['fr', 'de', 'es', 'it', 'nl', 'pl', 'pt', 'el', 'fi', 'sv', 'da', 'cs', 'sk', 'hu', 'ro', 'hr', 'sl', 'bg', 'et', 'lv', 'lt'], true)) {
                return 'EUR';
            }
        }
        return 'GBP';
    }

    /** Pounds to this currency at the set rate (config booksuite.fx), rounded to a whole amount. */
    public static function amount(float $gbp, string $cur): int
    {
        return (int) round($gbp * ($cur === 'GBP' ? 1 : (float) config('booksuite.fx.' . $cur, 1)));
    }

    /** Every £ price on a page, converted to this currency; euros go after the number in most European languages. */
    public static function convert(string $html, string $cur, string $locale): string
    {
        if ($cur === 'GBP') {
            return $html;
        }
        $sym = self::ALL[$cur];
        $after = $cur === 'EUR' && in_array($locale, ['fr', 'de', 'es', 'it', 'pl'], true);
        $sep = match ($locale) { 'fr', 'pl' => "\u{00A0}", 'de', 'es', 'it', 'nl' => '.', default => ',' };
        $html = str_replace('&pound;', '£', $html);
        $html = preg_replace_callback('/£\s?(\d[\d,]*(?:\.\d+)?)|(\d[\d,.]*)(?:\s|\x{00A0}|&nbsp;)?£/u', function ($m) use ($cur, $sym, $after, $sep) {
            $raw = ($m[1] ?? '') !== '' ? $m[1] : $m[2];
            if (($m[1] ?? '') === '' && preg_match('/^\d{1,3}(\.\d{3})+$/', $raw)) {
                $raw = str_replace('.', '', $raw);       // 1.490 £ written the German way
            }
            $n = number_format(self::amount((float) str_replace(',', '', $raw), $cur), 0, '', $sep);
            return $after ? $n . "\u{00A0}" . $sym : $sym . $n;
        }, $html);
        return str_replace('£', $sym, $html);   // a pound sign with no number (an icon, say)
    }
}
