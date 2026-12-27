<?php

namespace App\Support;

use App\Models\Phrase;
use App\Models\Restaurant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Languages. English (UK) is the base: every phrase in the code is its own English key, and
 * lang/{code}.json holds the translations. Wording can be changed on top: for everyone by BookSuite
 * admin, or for one venue's own pages by the venue. Most specific wins: venue, then everyone, then file.
 */
class Langs
{
    /** code => [name in English, its own name, HTML lang] */
    public const ALL = [
        'en' => ['English', 'English', 'en-GB'],
        'fr' => ['French', 'Français', 'fr'],
        'es' => ['Spanish', 'Español', 'es'],
        'de' => ['German', 'Deutsch', 'de'],
        'it' => ['Italian', 'Italiano', 'it'],
        'nl' => ['Dutch', 'Nederlands', 'nl'],
        'pl' => ['Polish', 'Polski', 'pl'],
    ];

    /** Words the guest pages' scripts show: sent to the page in window.BS_T. */
    public const JS = ['Finding tables…', 'No times available.', 'Next available: :date', 'Time you want is full? Join the waitlist', 'Join the waitlist',
        'Couldn’t load times. Please try again.', '1 person · :date at :time', ':n people · :date at :time',
        'A deposit of :amount secures this table. You’ll pay securely on the next page.', 'Continue to deposit', 'Confirm booking',
        'Please tick to agree to the booking policy.', 'Booking…', 'Something went wrong. Please try again.',
        'Couldn’t send your booking. Please check your connection and try again.'];

    /** The venue whose own wording applies on this request (guest pages). */
    public static ?int $venue = null;

    private static array $memo = [];

    /** Languages BookSuite admin has made live for guests (English always). */
    public static function live(): array
    {
        $live = Cache::remember('langs:live', 600, fn () => DB::table('languages')->where('live', true)->pluck('code')->all());
        return array_values(array_unique(array_merge(['en'], array_intersect(array_keys(self::ALL), $live))));
    }

    /** What a venue's guests can choose: the live languages the venue hasn't switched off. */
    public static function forVenue(Restaurant $r): array
    {
        $off = (array) ($r->setting('guest_langs_off') ?? []);
        return array_values(array_filter(self::live(), fn ($c) => $c === 'en' || ! in_array($c, $off, true)));
    }

    /** Picks the guest's language: ?lang=, then their earlier choice, then the venue's default, then the browser. */
    public static function pickForGuest(Request $request, Restaurant $r): string
    {
        $ok = self::forVenue($r);
        $q = (string) $request->query('lang');
        if ($q && in_array($q, $ok, true)) {
            $request->hasSession() && $request->session()->put('guest_lang', $q);
            return $q;
        }
        $s = $request->hasSession() ? (string) $request->session()->get('guest_lang') : '';
        if ($s && in_array($s, $ok, true)) {
            return $s;
        }
        $def = (string) $r->setting('guest_lang_default');
        if ($def && in_array($def, $ok, true)) {
            return $def;
        }
        foreach ($request->getLanguages() as $l) {
            $c = strtolower(substr($l, 0, 2));
            if (in_array($c, $ok, true)) {
                return $c;
            }
        }
        return 'en';
    }

    public static function key(string $phrase): string
    {
        return sha1($phrase);
    }

    /** The changed wording for a phrase, if any: this venue's, then everyone's. */
    public static function override(string $phrase, string $locale): ?string
    {
        $h = self::key($phrase);
        if (self::$venue) {
            $v = self::map($locale, self::$venue);
            if (isset($v[$h])) {
                return $v[$h];
            }
        }
        $g = self::map($locale, null);
        return $g[$h] ?? null;
    }

    private static function map(string $locale, ?int $venue): array
    {
        $k = 'phrases:' . $locale . ':' . ($venue ?? 'g');
        return self::$memo[$k] ??= Cache::remember($k, 3600, function () use ($locale, $venue) {
            try {
                return Phrase::where('locale', $locale)->where('restaurant_id', $venue)->pluck('text', 'key_hash')->all();
            } catch (\Throwable $e) {
                return []; // before the table exists
            }
        });
    }

    public static function forget(string $locale, ?int $venue): void
    {
        Cache::forget('phrases:' . $locale . ':' . ($venue ?? 'g'));
        unset(self::$memo['phrases:' . $locale . ':' . ($venue ?? 'g')]);
    }

    /** The translation in the language file, or null. */
    public static function fromFile(string $phrase, string $locale): ?string
    {
        if ($locale === 'en') {
            return $phrase;
        }
        static $files = [];
        $files[$locale] ??= is_file($p = lang_path($locale . '.json')) ? (json_decode((string) file_get_contents($p), true) ?: []) : [];
        return $files[$locale][$phrase] ?? null;
    }

    /** Every phrase, by area: from lang/areas.json, made by scanning the code. */
    public static function areas(): array
    {
        return is_file($p = lang_path('areas.json')) ? (json_decode((string) file_get_contents($p), true) ?: []) : [];
    }
}
