<?php

namespace App\Support;

use App\Models\Restaurant;

/**
 * Where a restaurant is: its currency, how money and dates are written, its phone code, postcodes and tax rates.
 * Each restaurant has its own, so a group can run sites in the UK in pounds and in Ireland in euros.
 * Money is stored in the currency's minor unit (pence, cents) everywhere.
 */
class Region
{
    /**
     * dates: dmy (13 Dec) or mdy (Dec 13). clock: 24 or 12. week: first day, 1 = Monday, 7 = Sunday.
     * money: [symbol before?, decimal mark, thousands mark, space between].
     * rates: tax rates for food and drink, as shown on menus and bills; prices include tax.
     */
    public const COUNTRIES = [
        'GB' => ['name' => 'United Kingdom', 'currency' => 'GBP', 'dial' => '44', 'dates' => 'dmy', 'clock' => 24, 'week' => 1, 'tz' => 'Europe/London',
            'tax' => 'VAT', 'rates' => ['20' => '20% standard', '5' => '5% reduced', '0' => '0% zero rated (e.g. cold takeaway food)'], 'rate' => '20', 'postcode' => 'Postcode', 'money' => [true, '.', ',', false]],
        'IE' => ['name' => 'Ireland', 'currency' => 'EUR', 'dial' => '353', 'dates' => 'dmy', 'clock' => 24, 'week' => 1, 'tz' => 'Europe/Dublin',
            'tax' => 'VAT', 'rates' => ['23' => '23% standard (e.g. alcohol, soft drinks)', '13.5' => '13.5% reduced (e.g. food and hot drinks)', '9' => '9% second reduced', '0' => '0%'], 'rate' => '13.5', 'postcode' => 'Eircode', 'money' => [true, '.', ',', false]],
        'FR' => ['name' => 'France', 'currency' => 'EUR', 'dial' => '33', 'dates' => 'dmy', 'clock' => 24, 'week' => 1, 'tz' => 'Europe/Paris',
            'tax' => 'TVA', 'rates' => ['20' => '20% (alcohol)', '10' => '10% (food and soft drinks)', '5.5' => '5.5%', '0' => '0%'], 'rate' => '10', 'postcode' => 'Code postal', 'money' => [false, ',', ' ', true]],
        'ES' => ['name' => 'Spain', 'currency' => 'EUR', 'dial' => '34', 'dates' => 'dmy', 'clock' => 24, 'week' => 1, 'tz' => 'Europe/Madrid',
            'tax' => 'IVA', 'rates' => ['21' => '21% general', '10' => '10% (hospitality)', '4' => '4%', '0' => '0%'], 'rate' => '10', 'postcode' => 'Código postal', 'money' => [false, ',', '.', true]],
        'PT' => ['name' => 'Portugal', 'currency' => 'EUR', 'dial' => '351', 'dates' => 'dmy', 'clock' => 24, 'week' => 1, 'tz' => 'Europe/Lisbon',
            'tax' => 'IVA', 'rates' => ['23' => '23% normal', '13' => '13% intermediate (food)', '6' => '6% reduced', '0' => '0%'], 'rate' => '13', 'postcode' => 'Código postal', 'money' => [false, ',', ' ', true]],
        'IT' => ['name' => 'Italy', 'currency' => 'EUR', 'dial' => '39', 'dates' => 'dmy', 'clock' => 24, 'week' => 1, 'tz' => 'Europe/Rome',
            'tax' => 'IVA', 'rates' => ['22' => '22% ordinary', '10' => '10% (hospitality)', '5' => '5%', '4' => '4%', '0' => '0%'], 'rate' => '10', 'postcode' => 'CAP', 'money' => [false, ',', '.', true]],
        'DE' => ['name' => 'Germany', 'currency' => 'EUR', 'dial' => '49', 'dates' => 'dmy', 'clock' => 24, 'week' => 1, 'tz' => 'Europe/Berlin',
            'tax' => 'MwSt', 'rates' => ['19' => '19% standard (drinks)', '7' => '7% reduced (food)', '0' => '0%'], 'rate' => '19', 'postcode' => 'PLZ', 'money' => [false, ',', '.', true]],
        'NL' => ['name' => 'Netherlands', 'currency' => 'EUR', 'dial' => '31', 'dates' => 'dmy', 'clock' => 24, 'week' => 1, 'tz' => 'Europe/Amsterdam',
            'tax' => 'BTW', 'rates' => ['21' => '21% (alcohol)', '9' => '9% (food and soft drinks)', '0' => '0%'], 'rate' => '9', 'postcode' => 'Postcode', 'money' => [true, ',', '.', true]],
        'BE' => ['name' => 'Belgium', 'currency' => 'EUR', 'dial' => '32', 'dates' => 'dmy', 'clock' => 24, 'week' => 1, 'tz' => 'Europe/Brussels',
            'tax' => 'BTW/TVA', 'rates' => ['21' => '21% (alcohol)', '12' => '12% (restaurant food)', '6' => '6%', '0' => '0%'], 'rate' => '12', 'postcode' => 'Postcode', 'money' => [false, ',', '.', true]],
        'US' => ['name' => 'United States', 'currency' => 'USD', 'dial' => '1', 'dates' => 'mdy', 'clock' => 12, 'week' => 7, 'tz' => 'America/New_York',
            'tax' => 'Sales tax', 'rates' => ['0' => 'No tax in the price'], 'rate' => '0', 'postcode' => 'ZIP code', 'money' => [true, '.', ',', false]],
        'CA' => ['name' => 'Canada', 'currency' => 'CAD', 'dial' => '1', 'dates' => 'mdy', 'clock' => 12, 'week' => 7, 'tz' => 'America/Toronto',
            'tax' => 'Sales tax', 'rates' => ['0' => 'No tax in the price'], 'rate' => '0', 'postcode' => 'Postal code', 'money' => [true, '.', ',', false]],
        'AU' => ['name' => 'Australia', 'currency' => 'AUD', 'dial' => '61', 'dates' => 'dmy', 'clock' => 12, 'week' => 1, 'tz' => 'Australia/Sydney',
            'tax' => 'GST', 'rates' => ['10' => '10% GST', '0' => 'GST-free'], 'rate' => '10', 'postcode' => 'Postcode', 'money' => [true, '.', ',', false]],
        'NZ' => ['name' => 'New Zealand', 'currency' => 'NZD', 'dial' => '64', 'dates' => 'dmy', 'clock' => 12, 'week' => 1, 'tz' => 'Pacific/Auckland',
            'tax' => 'GST', 'rates' => ['15' => '15% GST', '0' => 'Zero-rated'], 'rate' => '15', 'postcode' => 'Postcode', 'money' => [true, '.', ',', false]],
    ];

    /** Symbol, name, and what Stripe and card machines call it. All of these have 100 minor units. */
    public const CURRENCIES = [
        'GBP' => ['£', 'Pounds sterling (£)'], 'EUR' => ['€', 'Euros (€)'], 'USD' => ['$', 'US dollars ($)'], 'CAD' => ['$', 'Canadian dollars ($)'],
        'AUD' => ['$', 'Australian dollars ($)'], 'NZD' => ['$', 'New Zealand dollars ($)'], 'CHF' => ['CHF', 'Swiss francs (CHF)'],
        'DKK' => ['kr', 'Danish kroner (kr)'], 'SEK' => ['kr', 'Swedish kronor (kr)'], 'NOK' => ['kr', 'Norwegian kroner (kr)'], 'PLN' => ['zł', 'Polish złoty (zł)'],
    ];

    private static ?Restaurant $current = null;

    /** The restaurant whose money and dates are being shown now. Set by views and mail; falls back to the route. */
    public static function use(?Restaurant $r): void
    {
        self::$current = $r;
    }

    public static function current(): ?Restaurant
    {
        if (self::$current) {
            return self::$current;
        }
        $route = app()->bound('request') ? request()->route() : null;
        if ($route && is_object($route)) {
            foreach ($route->parameters() as $p) {
                if ($p instanceof Restaurant) {
                    return $p;
                }
                if (is_object($p) && method_exists($p, 'restaurant') && isset($p->restaurant_id)) {
                    return $p->restaurant;
                }
            }
        }
        return null;
    }

    /** Everything about a restaurant's region, its own choices over its country's defaults. */
    private static array $memo = [];

    public static function of(?Restaurant $r = null): array
    {
        $r ??= self::current();
        $key = $r ? spl_object_id($r) . ':' . md5(json_encode($r->settings ?? [])) : '-';
        return self::$memo[$key] ??= self::build($r);
    }

    private static function build(?Restaurant $r): array
    {
        $set = $r ? (array) ($r->settings ?? []) : [];
        $code = strtoupper((string) ($set['country'] ?? 'GB'));
        $c = self::COUNTRIES[$code] ?? self::COUNTRIES['GB'];
        $cur = strtoupper((string) ($set['currency'] ?? $c['currency']));
        if (! isset(self::CURRENCIES[$cur])) {
            $cur = $c['currency'];
        }
        $rates = $c['rates'];
        $own = trim((string) ($set['tax_rates'] ?? ''));
        if ($own !== '') {
            $rates = [];
            foreach (preg_split('/[,;\s]+/', $own) as $x) {
                if (is_numeric($x) && $x >= 0 && $x < 100) {
                    $k = self::rateKey((float) $x);
                    $rates[$k] = $k . '%';
                }
            }
            $rates = $rates ?: $c['rates'];
        }
        return array_merge($c, ['code' => $code], [
            'currency' => $cur, 'symbol' => self::CURRENCIES[$cur][0],
            'dates' => in_array($set['date_order'] ?? null, ['dmy', 'mdy'], true) ? $set['date_order'] : $c['dates'],
            'clock' => in_array((int) ($set['clock'] ?? 0), [12, 24], true) ? (int) $set['clock'] : $c['clock'],
            'week' => in_array((int) ($set['week_start'] ?? 0), [1, 6, 7], true) ? (int) $set['week_start'] : $c['week'],
            'rates' => $rates,
            // The rate new dishes start with: the business's own choice, or the country's standard rate.
            'rate' => isset($set['tax_default_food']) && array_key_exists((string) $set['tax_default_food'], $rates) ? (string) $set['tax_default_food'] : (array_key_exists($c['rate'], $rates) ? $c['rate'] : (string) array_key_first($rates)),
        ]);
    }

    /** 20 → "20", 13.5 → "13.5": how a tax rate is written and stored as a key. */
    public static function rateKey(float $rate): string
    {
        return rtrim(rtrim(number_format($rate, 3, '.', ''), '0'), '.');
    }

    /** 1250 → "£12.50", 1200 → "£12", or "12,50 €" in France. Whole amounts drop the decimals, as before. */
    public static function money(int $minor, ?Restaurant $r = null, bool $always2 = false): string
    {
        $g = self::of($r);
        [$before, $dec, $thou, $space] = $g['money'];
        $neg = $minor < 0;
        $minor = abs($minor);
        $n = number_format($minor / 100, $always2 || $minor % 100 ? 2 : 0, $dec, $thou);
        $sym = $g['symbol'];
        // A letter code (CHF) always has a space; a sign (£, €, $) only where the country writes one (€ 12,50 in the Netherlands).
        $s = $before ? $sym . ($space || preg_match('/^[A-Za-z]{2,}$/', $sym) ? ' ' : '') . $n : $n . ' ' . $sym;
        return ($neg ? '−' : '') . $s;
    }

    public static function symbol(?Restaurant $r = null): string { return self::of($r)['symbol']; }

    /** For Stripe: "gbp", "eur". */
    public static function stripeCurrency(?Restaurant $r = null): string { return strtolower(self::of($r)['currency']); }

    /** For card machines: "GBP", "EUR". */
    public static function currency(?Restaurant $r = null): string { return self::of($r)['currency']; }

    public static function dial(?Restaurant $r = null): string { return self::of($r)['dial']; }

    /** What the page's scripts need to write money the same way. */
    public static function js(?Restaurant $r = null): array
    {
        $g = self::of($r);
        return ['s' => $g['symbol'], 'b' => $g['money'][0], 'd' => $g['money'][1], 't' => $g['money'][2], 'sp' => $g['money'][3], 'c' => $g['currency']];
    }

    /**
     * Turns a UK date format into this restaurant's: "D j M" → "D, M j" in the US, and adds 12-hour times.
     * Only for showing dates; values sent to forms keep their own formats.
     */
    public static function fmt(string $pattern, ?Restaurant $r = null): string
    {
        $g = self::of($r);
        $p = $pattern;
        if ($g['dates'] === 'mdy') {
            $p = strtr($p, ['d/m/Y' => 'm/d/Y', 'd/m/y' => 'm/d/y', 'd/m' => 'm/d', 'j F Y' => 'F j, Y', 'j M Y' => 'M j, Y', 'jS F' => 'F jS', 'j F' => 'F j', 'j M' => 'M j']);
        }
        if ($g['clock'] === 12) {
            $p = strtr($p, ['H:i' => 'g:ia']);
        }
        return $p;
    }

    /** A time on its own, for showing: "19:30" or "7:30pm". */
    public static function time($when, ?Restaurant $r = null): string
    {
        if (is_string($when)) {
            $when = \Carbon\CarbonImmutable::createFromFormat('H:i', substr($when, 0, 5));
        }
        return $when->format(self::of($r)['clock'] === 12 ? 'g:ia' : 'H:i');
    }

    /** Postcodes: tidies one for this country, or null if it isn't one. UK postcodes and Irish Eircodes are checked properly. */
    public static function postcode(string $p, ?Restaurant $r = null): ?string
    {
        $code = self::of($r)['code'];
        $p = strtoupper(trim(preg_replace('/\s+/', ' ', $p)));
        if ($code === 'GB') {
            $q = str_replace(' ', '', $p);
            return preg_match('/^([A-Z]{1,2}\d[A-Z\d]?)(\d[A-Z]{2})$/', $q, $m) ? $m[1] . ' ' . $m[2] : null;
        }
        if ($code === 'IE') {
            $q = str_replace(' ', '', $p);
            return preg_match('/^([AC-FHKNPRTV-Y]\d{2}|D6W)([0-9AC-FHKNPRTV-Y]{4})$/', $q, $m) ? $m[1] . ' ' . $m[2] : null;
        }
        return preg_match('/^[A-Z0-9][A-Z0-9 \-]{1,9}$/', $p) ? $p : null;
    }

    /** The notes and coins to count at cash-up, largest first, with how they're written. */
    public static function cash(?Restaurant $r = null): array
    {
        $cur = self::of($r)['currency'];
        $values = match ($cur) {
            'EUR' => [10000, 5000, 2000, 1000, 500, 200, 100, 50, 20, 10, 5, 2, 1],
            'USD' => [10000, 5000, 2000, 1000, 500, 100, 25, 10, 5, 1],
            'CAD', 'AUD', 'NZD' => [10000, 5000, 2000, 1000, 500, 200, 100, 50, 25, 20, 10, 5],
            default => [5000, 2000, 1000, 500, 200, 100, 50, 20, 10, 5, 2, 1],
        };
        if (in_array($cur, ['AUD', 'NZD'], true)) {
            $values = array_values(array_diff($values, [25]));
        }
        if ($cur === 'CAD') {
            $values = array_values(array_diff($values, [50, 20]));
        }
        $small = $cur === 'GBP' ? 'p' : 'c';
        $out = [];
        foreach ($values as $v) {
            $out[$v] = $v >= 100 ? self::money($v, $r) : $v . $small;
        }
        return $out;
    }

    /** For Carbon's startOfWeek(): 1 Monday, 0 Sunday, 6 Saturday. */
    public static function weekStart(?Restaurant $r = null): int
    {
        return ['1' => 1, '7' => 0, '6' => 6][(string) self::of($r)['week']] ?? 1;
    }

    public static function countryOptions(): array
    {
        return collect(self::COUNTRIES)->map(fn ($c) => $c['name'])->all();
    }
}
