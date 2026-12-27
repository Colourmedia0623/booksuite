<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Phrase;
use App\Support\Langs;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Languages & wording, for BookSuite admin: which languages guests can choose, every phrase in every
 * language (drafts to check, or changed wording), and a spreadsheet to send to a translator.
 */
class LanguagesController extends Controller
{
    /** [area, english] for every phrase, in order. */
    private function all(): array
    {
        $out = [];
        foreach (Langs::areas() as $area => $list) {
            foreach ($list as $en) {
                $out[] = [$area, $en];
            }
        }
        return $out;
    }

    /** BookSuite-wide changed wording for one language: hash => [text, checked]. */
    private function overrides(string $loc): array
    {
        return Phrase::whereNull('restaurant_id')->where('locale', $loc)->get(['key_hash', 'text', 'checked'])
            ->mapWithKeys(fn ($p) => [$p->key_hash => [$p->text, $p->checked]])->all();
    }

    public function index(Request $request)
    {
        $loc = array_key_exists($request->query('lang'), Langs::ALL) ? $request->query('lang') : 'fr';
        $area = (string) $request->query('area', '');
        $q = trim((string) $request->query('q', ''));
        $show = in_array($request->query('show'), ['all', 'unchecked', 'changed', 'missing'], true) ? $request->query('show') : 'all';
        $ov = $this->overrides($loc);
        $rows = [];
        foreach ($this->all() as [$a, $en]) {
            if ($area !== '' && $a !== $area) {
                continue;
            }
            $h = Langs::key($en);
            $file = Langs::fromFile($en, $loc);
            $text = $ov[$h][0] ?? $file;
            $checked = $loc === 'en' || (bool) ($ov[$h][1] ?? false);
            if ($q !== '' && stripos($en, $q) === false && stripos((string) $text, $q) === false) {
                continue;
            }
            if (($show === 'unchecked' && $checked) || ($show === 'changed' && ! isset($ov[$h])) || ($show === 'missing' && $text !== null)) {
                continue;
            }
            $rows[] = ['area' => $a, 'en' => $en, 'hash' => $h, 'text' => $text, 'file' => $file, 'checked' => $checked, 'changed' => isset($ov[$h])];
        }
        $page = max(1, (int) $request->query('page', 1));
        $per = 50;
        $stats = [];
        $total = count($this->all());
        foreach (array_keys(Langs::ALL) as $c) {
            $o = $c === $loc ? $ov : $this->overrides($c);
            $done = 0; $ok = 0;
            foreach ($this->all() as [, $en]) {
                $h = Langs::key($en);
                if (isset($o[$h]) || Langs::fromFile($en, $c) !== null) { $done++; }
                if ($c === 'en' || ($o[$h][1] ?? false)) { $ok++; }
            }
            $stats[$c] = ['done' => $done, 'checked' => $ok, 'total' => $total];
        }
        return view('admin.languages', [
            'loc' => $loc, 'area' => $area, 'q' => $q, 'show' => $show, 'stats' => $stats,
            'rows' => array_slice($rows, ($page - 1) * $per, $per), 'count' => count($rows), 'page' => $page, 'pages' => max(1, (int) ceil(count($rows) / $per)),
            'areas' => array_keys(Langs::areas()), 'live' => Langs::live(), 'ai' => \App\Support\PhraseAi::state(),
        ]);
    }

    /** Save a page of phrases for one language. */
    public function save(Request $request)
    {
        $loc = $request->input('lang');
        abort_unless(array_key_exists($loc, Langs::ALL), 422);
        $known = collect($this->all())->mapWithKeys(fn ($x) => [Langs::key($x[1]) => $x[1]]);
        $n = 0;
        foreach ((array) $request->input('rows', []) as $h => $row) {
            $en = $known[$h] ?? null;
            if ($en === null || ! is_array($row)) {
                continue;
            }
            $n += $this->put($loc, $en, (string) ($row['text'] ?? ''), ! empty($row['checked']), $request->user()->id) ? 1 : 0;
        }
        Langs::forget($loc, null);
        return back()->with('ok', $n ? $n . ' phrase' . ($n === 1 ? '' : 's') . ' saved.' : 'Nothing changed.');
    }

    /** Changed wording is kept only where it differs from the file or has been checked; otherwise the file is used. */
    private function put(string $loc, string $en, string $text, bool $checked, ?int $by): bool
    {
        $text = trim(str_replace("\r", '', $text));
        $file = Langs::fromFile($en, $loc);
        $h = Langs::key($en);
        $cur = Phrase::whereNull('restaurant_id')->where('locale', $loc)->where('key_hash', $h)->first();
        $plain = $text === '' || ($text === $file && ! $checked) || ($loc === 'en' && $text === $en);
        if ($plain) {
            if ($cur) { $cur->delete(); return true; }
            return false;
        }
        if ($cur && $cur->text === $text && $cur->checked === $checked) {
            return false;
        }
        Phrase::updateOrCreate(['restaurant_id' => null, 'locale' => $loc, 'key_hash' => $h], ['key' => $en, 'text' => mb_substr($text, 0, 2000), 'checked' => $checked, 'user_id' => $by]);
        return true;
    }

    public function live(Request $request)
    {
        $code = $request->input('code');
        abort_unless(array_key_exists($code, Langs::ALL) && $code !== 'en', 422);
        DB::table('languages')->updateOrInsert(['code' => $code], ['live' => $request->boolean('live'), 'updated_at' => now(), 'created_at' => now()]);
        Cache::forget('langs:live');
        return back()->with('ok', Langs::ALL[$code][0] . ($request->boolean('live') ? ' is now offered to guests.' : ' is no longer offered to guests.'));
    }

    /** Look through the code again for wording to translate. */
    public function scan()
    {
        $n = \App\Support\PhraseScan::write();
        return back()->with('ok', number_format($n) . ' phrases found.');
    }

    /** Start (or stop) filling in every missing translation with AI. */
    public function ai(Request $request)
    {
        if ($request->boolean('stop')) {
            \App\Support\PhraseAi::stop();
            return back()->with('ok', 'Stopped. What’s done so far is kept.');
        }
        $langs = array_values(array_intersect((array) $request->input('langs', []), array_diff(array_keys(Langs::ALL), ['en'])));
        if (! $langs) {
            return back()->withErrors(['langs' => 'Choose at least one language.']);
        }
        if (! config('booksuite.ai.key')) {
            return back()->withErrors(['langs' => 'There’s no AI key on the server yet.']);
        }
        \App\Support\PhraseAi::start($langs);
        return back()->with('ok', 'Translating now. It works in the background a batch at a time; refresh this page to see how far it has got.');
    }

    /** Every phrase in every language, for a translator. */
    public function export()
    {
        $codes = array_keys(Langs::ALL);
        $ov = collect($codes)->mapWithKeys(fn ($c) => [$c => $this->overrides($c)])->all();
        $rows = $this->all();
        return response()->streamDownload(function () use ($rows, $codes, $ov) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $head = ['Area', 'Key (do not change)'];
            foreach ($codes as $c) { $head[] = Langs::ALL[$c][0]; $head[] = Langs::ALL[$c][0] . ' checked'; }
            fputcsv($out, $head);
            foreach ($rows as [$a, $en]) {
                $h = Langs::key($en);
                $line = [$a, $en];
                foreach ($codes as $c) {
                    $line[] = $ov[$c][$h][0] ?? Langs::fromFile($en, $c) ?? '';
                    $line[] = $c === 'en' || ($ov[$c][$h][1] ?? false) ? 'yes' : '';
                }
                fputcsv($out, $line);
            }
            fclose($out);
        }, 'booksuite-wording-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** The same spreadsheet back, after a translator has filled it in. */
    public function import(Request $request)
    {
        $request->validate(['csv' => 'required|file|mimes:csv,txt|max:4096']);
        $fh = fopen($request->file('csv')->getRealPath(), 'r');
        $head = fgetcsv($fh) ?: [];
        if (isset($head[0])) { $head[0] = preg_replace('/^\xEF\xBB\xBF/', '', $head[0]); }
        $cols = [];
        foreach (Langs::ALL as $c => [$name]) {
            $i = array_search($name, $head, true);
            $j = array_search($name . ' checked', $head, true);
            if ($i !== false) { $cols[$c] = [$i, $j]; }
        }
        $k = array_search('Key (do not change)', $head, true);
        if ($k === false || ! $cols) {
            return back()->withErrors(['csv' => 'That isn’t the wording spreadsheet. Download it from this page, fill it in, and upload it again.']);
        }
        $known = collect($this->all())->mapWithKeys(fn ($x) => [$x[1] => true]);
        $n = 0;
        while (($line = fgetcsv($fh)) !== false) {
            $en = $line[$k] ?? null;
            if (! $en || ! isset($known[$en])) { continue; }
            foreach ($cols as $c => [$i, $j]) {
                $text = (string) ($line[$i] ?? '');
                if ($text === '') { continue; }
                $checked = $j !== false && in_array(strtolower(trim((string) ($line[$j] ?? ''))), ['yes', 'y', '1', 'true', '✓'], true);
                $n += $this->put($c, $en, $text, $checked, $request->user()->id) ? 1 : 0;
            }
        }
        fclose($fh);
        foreach (array_keys(Langs::ALL) as $c) { Langs::forget($c, null); }
        return back()->with('ok', $n . ' phrase' . ($n === 1 ? '' : 's') . ' updated from the spreadsheet.');
    }
}
