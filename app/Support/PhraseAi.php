<?php

namespace App\Support;

use App\Models\Phrase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Fills in every phrase that has no translation yet, a batch at a time, with Claude.
 * Admin starts it from Languages & wording; the scheduler works through it every minute.
 * Results are saved as BookSuite-wide drafts (not checked), so they can be reviewed on the same page.
 */
class PhraseAi
{
    public const STATE = 'langs:ai';
    private const BATCH = 70;

    /** How each language should address the reader. */
    private const VOICE = [
        'fr' => 'French, addressing the reader as "vous"',
        'es' => 'Spanish (Spain), addressing the reader as "usted" where a pronoun is needed',
        'de' => 'German, addressing the reader as "Sie"',
        'it' => 'Italian, addressing the reader with the formal "Lei" where a pronoun is needed',
        'nl' => 'Dutch, addressing the reader as "u"',
        'pl' => 'Polish, using polite, neutral forms (impersonal or "Państwo" where a pronoun is needed)',
    ];

    /** Put the pound sign back where a translation turned it into euros ("à partir de :v1 € par mois" → "à partir de £:v1 par mois"). */
    public static function keepPounds(string $en, string $text): string
    {
        if (! str_contains($en, '£') || substr_count($text, '£') === substr_count($en, '£')) {
            return $text;
        }
        $text = preg_replace('/([:\w][\w.,]*)\x{00A0}?\s?€/u', '£$1', $text);
        return str_replace('€', '£', $text);
    }

    public static function state(): array
    {
        return Cache::get(self::STATE, []) + ['langs' => [], 'done' => 0, 'skipped' => 0, 'error' => null, 'started' => null, 'finished' => null];
    }

    public static function start(array $langs): void
    {
        $langs = array_values(array_filter($langs, fn ($c) => isset(self::VOICE[$c])));
        Cache::forever(self::STATE, ['langs' => $langs, 'done' => 0, 'skipped' => 0, 'error' => null, 'started' => now()->toIso8601String(), 'finished' => null]);
        foreach ($langs as $c) {
            Cache::forget(self::STATE . ':skip:' . $c);
        }
    }

    public static function stop(): void
    {
        $s = self::state();
        $s['langs'] = [];
        Cache::forever(self::STATE, $s);
    }

    /** English phrases with no translation in this language (neither in the file nor changed here). */
    public static function missing(string $loc): array
    {
        $have = Phrase::whereNull('restaurant_id')->where('locale', $loc)->pluck('key_hash')->flip();
        $skip = array_flip(Cache::get(self::STATE . ':skip:' . $loc, []));
        $out = [];
        foreach (Langs::areas() as $list) {
            foreach ($list as $en) {
                $h = Langs::key($en);
                if (! isset($have[$h]) && ! isset($skip[$h]) && Langs::fromFile($en, $loc) === null) {
                    $out[$h] = $en;
                }
            }
        }
        return $out;
    }

    /** Called every minute: translate batches until the time budget is spent. */
    public static function work(int $seconds = 50): void
    {
        $until = microtime(true) + $seconds;
        while (microtime(true) < $until) {
            $s = self::state();
            if (! $s['langs'] || $s['error']) {
                return;
            }
            $loc = $s['langs'][0];
            $todo = array_slice(self::missing($loc), 0, self::BATCH, true);
            if (! $todo) {
                array_shift($s['langs']);
                if (! $s['langs']) {
                    $s['finished'] = now()->toIso8601String();
                }
                Cache::forever(self::STATE, $s);
                continue;
            }
            try {
                [$ok, $bad] = self::batch($loc, $todo);
            } catch (\Throwable $e) {
                $s['error'] = mb_substr($e->getMessage(), 0, 300);
                Cache::forever(self::STATE, $s);
                Log::warning('AI translation stopped', ['error' => $e->getMessage()]);
                return;
            }
            if ($bad) {
                Cache::forever(self::STATE . ':skip:' . $loc, array_merge(Cache::get(self::STATE . ':skip:' . $loc, []), $bad));
            }
            $s = self::state();
            $s['done'] += $ok;
            $s['skipped'] += count($bad);
            Cache::forever(self::STATE, $s);
            Langs::forget($loc, null);
        }
    }

    /** Translate one batch and save it. Returns [saved count, hashes that came back unusable]. */
    public static function batch(string $loc, array $todo): array
    {
        $key = config('booksuite.ai.key');
        if (! $key) {
            throw new \RuntimeException('No AI key is set.');
        }
        $items = [];
        $i = 0;
        $byIndex = [];
        foreach ($todo as $h => $en) {
            $items[] = ['i' => $i, 'en' => $en];
            $byIndex[$i++] = $h;
        }
        $prompt = "Translate the user-interface text of BookSuite into " . self::VOICE[$loc] . ".\n"
            . "BookSuite is booking and till software for restaurants, hotels, holiday cottages, spas, salons, leisure clubs, venues and shops. "
            . "Its guests book tables, rooms, treatments and events, order food and buy gift vouchers; its staff run the business with it.\n\n"
            . "Rules:\n"
            . "- Keep every placeholder that starts with a colon (like :name, :v1, :count) exactly as it is, untranslated, and keep each one.\n"
            . "- Keep any HTML tags and their attributes exactly as they are; translate only the words between them.\n"
            . "- Keep every £ sign exactly where it is, in front of its number (£:v1, £29): prices are converted to the reader's currency later. Never change it to € or another currency, and don't move it.\n"
            . "- Keep the brand names BookSuite, Stripe, Google, Channex, Booking.com, Airbnb, Expedia, Instagram and other product names as they are.\n"
            . "- Many items are short labels or fragments of a sentence that sits around a link or a number: translate them so they read naturally in that place, keeping leading or trailing spaces and punctuation.\n"
            . "- Use the words a native speaker in hospitality would expect on a website or app: short, clear and friendly. Don't add explanations.\n"
            . "- If an item is a name, code or something that shouldn't change, return it unchanged.\n\n"
            . "Call save_translations once with every item.\n\n"
            . "Items (JSON):\n" . json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $res = Http::timeout(170)->withHeaders(['x-api-key' => $key, 'anthropic-version' => '2023-06-01'])
            ->post('https://api.anthropic.com/v1/messages', [
                'model' => config('booksuite.ai.translate_model'),
                'max_tokens' => 16000,
                'tools' => [[
                    'name' => 'save_translations',
                    'description' => 'Save the translation of every item.',
                    'input_schema' => ['type' => 'object', 'required' => ['items'], 'properties' => ['items' => ['type' => 'array', 'items' => [
                        'type' => 'object', 'required' => ['i', 'text'], 'properties' => ['i' => ['type' => 'integer'], 'text' => ['type' => 'string']],
                    ]]]],
                ]],
                'tool_choice' => ['type' => 'auto'],
                'messages' => [['role' => 'user', 'content' => $prompt]],
            ]);
        if (! $res->successful()) {
            throw new \RuntimeException('The AI service said: ' . ($res->json('error.message') ?: 'error ' . $res->status()));
        }
        $content = collect($res->json('content'));
        $items = $content->firstWhere('type', 'tool_use')['input']['items'] ?? null;
        if (! is_array($items)) {
            // Answered in text instead: take the JSON list out of it.
            $text = $content->where('type', 'text')->pluck('text')->implode("\n");
            if (preg_match('/\[\s*\{.*\}\s*\]/s', $text, $m)) {
                $items = json_decode($m[0], true);
            }
        }
        $got = collect(is_array($items) ? $items : [])->filter(fn ($x) => is_array($x) && isset($x['i']))->keyBy('i');
        $ok = 0;
        $bad = [];
        $missed = [];
        foreach ($byIndex as $idx => $h) {
            $en = $todo[$h];
            if (! isset($got[$idx])) {
                $missed[] = $h;                         // not in the reply: try again in a later batch
                continue;
            }
            $text = $got[$idx]['text'] ?? null;
            $text = is_string($text) ? self::keepPounds($en, $text) : $text;
            if (! is_string($text) || trim($text) === '' || ! self::fits($en, $text)) {
                $bad[] = $h;
                continue;
            }
            Phrase::updateOrCreate(['restaurant_id' => null, 'locale' => $loc, 'key_hash' => $h], ['key' => $en, 'text' => mb_substr($text, 0, 2000), 'checked' => false, 'user_id' => null]);
            $ok++;
        }
        if (! $ok && ! $bad) {
            $bad = $missed;                             // a reply with nothing usable: don't ask for the same batch for ever
        }
        return [$ok, $bad];
    }

    /** The translation keeps every placeholder, HTML tag and pound sign of the English. */
    public static function fits(string $en, string $text): bool
    {
        if (substr_count($en, '£') !== substr_count($text, '£')) {
            return false;
        }
        $marks = function (string $s) {
            preg_match_all('/:[a-z_][a-z0-9_]*|<\/?[a-z][a-z0-9]*/i', $s, $m);
            $m = $m[0];
            sort($m);
            return $m;
        };
        return $marks($en) === $marks($text);
    }
}
