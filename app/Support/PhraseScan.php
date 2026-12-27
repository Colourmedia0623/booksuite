<?php

namespace App\Support;

/**
 * Finds every phrase that can be translated, and which part of BookSuite it belongs to:
 * the __('...') wording in the templates and code, and the website's module and sector copy.
 * The result is lang/areas.json, which the Languages page lists and the AI fill works through.
 */
class PhraseScan
{
    public const WEBSITE = 'Website and sign-up';
    public const GUEST = 'Guest pages';
    public const EMAILS = 'Emails';
    public const STAFF = 'Staff app';

    /** A phrase seen in several places is listed once, under the first of these it belongs to. */
    private const ORDER = [self::GUEST, self::EMAILS, self::WEBSITE, self::STAFF];

    /** Which area a file is in, by its path from the app's root. */
    public static function areaFor(string $path): string
    {
        $p = str_replace('\\', '/', $path);
        return match (true) {
            str_contains($p, 'views/mail/') => self::EMAILS,
            str_contains($p, 'views/public/site/'), str_contains($p, 'views/auth/'), str_ends_with($p, 'layouts/site.blade.php'), str_ends_with($p, 'public/home.blade.php'), str_ends_with($p, 'public/pricing.blade.php'), str_ends_with($p, 'public/plans.blade.php'),
            str_ends_with($p, 'partials/business-type.blade.php'), str_ends_with($p, 'Support/SiteModules.php'), str_ends_with($p, 'Support/BusinessTypes.php') => self::WEBSITE,
            str_contains($p, 'views/public/'), str_ends_with($p, 'layouts/bare.blade.php'), str_ends_with($p, 'partials/flash.blade.php') => self::GUEST,
            default => self::STAFF,
        };
    }

    /** The wrapped phrases in one file's text. */
    public static function fromText(string $text): array
    {
        $out = [];
        preg_match_all("/(?:\\b__|\\btrans|@lang)\\(\\s*'((?:[^'\\\\]|\\\\.)*)'/s", $text, $m);
        foreach ($m[1] as $s) {
            $out[] = strtr($s, ["\\'" => "'", '\\\\' => '\\']);
        }
        preg_match_all('/(?:\b__|\btrans|@lang)\(\s*"((?:[^"\\\\$]|\\\\.)*)"/s', $text, $m);
        foreach ($m[1] as $s) {
            $out[] = stripcslashes($s);
        }
        return array_values(array_filter($out, fn ($s) => preg_match('/\p{L}/u', $s) && mb_strlen($s) <= 2000));
    }

    /** Labels in the models' and helpers' lists (statuses, kinds, allergens...), shown through the page-wide translation. */
    public static function constLabels(string $text): array
    {
        $out = [];
        if (! preg_match_all('/(?:public|protected|private)?\s*const [A-Z_0-9]+ = \[/', $text, $m, PREG_OFFSET_CAPTURE)) {
            return [];
        }
        foreach ($m[0] as [$hit, $at]) {
            $i = $at + strlen($hit);
            $depth = 1;
            $len = strlen($text);
            $start = $i;
            while ($i < $len && $depth > 0) {
                $c = $text[$i];
                if ($c === "'") {                       // skip a quoted string
                    for ($i++; $i < $len && $text[$i] !== "'"; $i++) {
                        if ($text[$i] === '\\') { $i++; }
                    }
                } elseif ($c === '[') { $depth++; } elseif ($c === ']') { $depth--; }
                $i++;
            }
            preg_match_all("/'((?:[^'\\\\]|\\\\.)*)'/", substr($text, $start, $i - $start), $mm);
            foreach ($mm[1] as $v) {
                $v = strtr($v, ["\\'" => "'", '\\\\' => '\\']);
                if (self::label($v)) {
                    $out[] = $v;
                }
            }
        }
        return $out;
    }

    /** Messages the controllers show after an action: ->with('ok', '...'), withErrors([... => '...']), abort(403, '...'). */
    public static function messages(string $text): array
    {
        $out = [];
        $q = "'((?:[^'\\\\]|\\\\.)*)'";
        preg_match_all("/->with\\(\\s*'(?:ok|error|warn|info|status)'\\s*,\\s*$q\\s*\\)/", $text, $a);
        preg_match_all("/withErrors\\(\\s*\\[\\s*'[a-z_.]+'\\s*=>\\s*$q\\s*\\]/", $text, $b);
        preg_match_all("/abort(?:_if|_unless)?\\([^;]*?,\\s*$q\\s*\\)/", $text, $c);
        foreach (array_merge($a[1], $b[1], $c[1]) as $v) {
            $v = strtr($v, ["\\'" => "'", '\\\\' => '\\']);
            if (preg_match('/\\p{L}{2}/u', $v) && mb_strlen($v) <= 400) {
                $out[] = $v;
            }
        }
        return $out;
    }

    /** Looks like words a person reads, not a code, colour, path or class. */
    private static function label(string $v): bool
    {
        return $v !== '' && mb_strlen($v) <= 300 && preg_match('/\p{L}{2}/u', $v) && $v[0] !== '#'
            && ! preg_match('/^[a-z0-9_\-\.]+$/', $v) && ! preg_match('/^[A-Z0-9_]+$/', $v)
            && ! preg_match('#[\\\\{}<>;=]|^/|^https?:|\.(php|js|css|svg|png|jpe?g)$|^[a-z]+:[a-z]#i', $v);
    }

    /** Wording of the plans and set-up options, kept in config/booksuite.php. */
    public static function planCopy(?array $cfg = null): array
    {
        $cfg ??= ['plans' => config('booksuite.plans', []), 'setup' => config('booksuite.setup', []), 'addons' => config('booksuite.addons', [])];
        $out = [];
        foreach ($cfg['plans'] as $p) {
            array_push($out, $p['name'] ?? '', $p['blurb'] ?? '', ...($p['features'] ?? []));
        }
        foreach ($cfg['setup'] as $p) {
            array_push($out, $p['name'] ?? '', $p['blurb'] ?? '');
        }
        array_push($out, ...($cfg['addons']['all_with_also'] ?? []));
        return array_values(array_filter($out, fn ($v) => is_string($v) && preg_match('/\p{L}{2}/u', $v)));
    }

    /** Strings of the website copy, as SiteModules::t() would translate them. */
    public static function siteCopy(): array
    {
        $out = [];
        $walk = function ($v) use (&$walk, &$out) {
            if (is_array($v)) {
                array_walk($v, fn ($x) => $walk($x));
            } elseif (is_string($v) && $v !== '' && $v[0] !== '#' && ! preg_match('/^[a-z0-9\-]+$/', $v) && preg_match('/\p{L}/u', $v)) {
                $out[] = $v;
            }
        };
        foreach ((new \ReflectionClass(SiteModules::class))->getConstants() as $name => $v) {
            if (in_array($name, ['MODULES', 'SECTORS', 'MARKETING', 'SHARED'], true)) {
                $walk($v);
            }
        }
        return $out;
    }

    /** area => [phrase, ...], in the order they are found. */
    public static function scan(?string $root = null): array
    {
        $root ??= base_path();
        $found = array_fill_keys(self::ORDER, []);
        $files = [];
        foreach (['resources/views', 'app'] as $dir) {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root . '/' . $dir, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) {
                if (str_ends_with($f->getFilename(), '.php')) {
                    $files[] = $f->getPathname();
                }
            }
        }
        sort($files);
        foreach ($files as $f) {
            $area = self::areaFor(substr($f, strlen($root)));
            $text = (string) file_get_contents($f);
            foreach (self::fromText($text) as $s) {
                $found[$area][$s] = true;
            }
            if (str_contains(str_replace('\\', '/', $f), '/app/Http/')) {
                foreach (self::messages($text) as $s) {
                    $found[self::STAFF][$s] = true;
                }
            }
            if (preg_match('#/app/(Models|Support)/#', str_replace('\\', '/', $f)) && ! str_ends_with($f, 'SiteModules.php')) {
                foreach (self::constLabels($text) as $s) {
                    $found[self::STAFF][$s] = true;
                }
            }
        }
        foreach (Langs::JS as $s) {
            $found[self::GUEST][$s] = true;     // the booking widget's script
        }
        foreach (self::planCopy() as $s) {
            $found[self::WEBSITE][$s] = true;  // plans, set-up options and add-ons from config/booksuite.php
        }
        foreach (self::siteCopy() as $s) {
            $found[self::WEBSITE][$s] = true;
        }
        // Each phrase once, under the area that comes first.
        $seen = [];
        $out = [];
        foreach (self::ORDER as $a) {
            foreach (array_keys($found[$a]) as $s) {
                $s = (string) $s;
                if (! isset($seen[$s])) {
                    $seen[$s] = true;
                    $out[$a][] = $s;
                }
            }
        }
        return $out;
    }

    /** Scan and save lang/areas.json. Returns the number of phrases. */
    public static function write(): int
    {
        $areas = self::scan();
        file_put_contents(lang_path('areas.json'), json_encode($areas, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");
        return array_sum(array_map('count', $areas));
    }
}
