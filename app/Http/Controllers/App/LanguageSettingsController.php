<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Phrase;
use App\Models\Restaurant;
use App\Support\Langs;
use Illuminate\Http\Request;

/** A venue's languages: which ones its guests can choose, and its own words on its guest pages. */
class LanguageSettingsController extends Controller
{
    /** Phrases on guest pages: every area whose name starts with “Guest”. */
    private function guestPhrases(): array
    {
        $out = [];
        foreach (Langs::areas() as $area => $list) {
            if (str_starts_with($area, 'Guest')) {
                foreach ($list as $en) { $out[] = [$area, $en]; }
            }
        }
        return $out;
    }

    public function index(Request $request, Restaurant $restaurant)
    {
        $offered = Langs::forVenue($restaurant);
        $loc = in_array($request->query('lang'), $offered, true) ? $request->query('lang') : 'en';
        $q = trim((string) $request->query('q', ''));
        $mine = Phrase::where('restaurant_id', $restaurant->id)->where('locale', $loc)->pluck('text', 'key_hash')->all();
        $everyone = Phrase::whereNull('restaurant_id')->where('locale', $loc)->pluck('text', 'key_hash')->all();
        $rows = [];
        foreach ($this->guestPhrases() as [$a, $en]) {
            $h = Langs::key($en);
            $base = $everyone[$h] ?? Langs::fromFile($en, $loc) ?? $en;
            if ($q !== '' && stripos($en, $q) === false && stripos($base, $q) === false && stripos($mine[$h] ?? '', $q) === false) { continue; }
            if ($request->query('show') === 'mine' && ! isset($mine[$h])) { continue; }
            $rows[] = ['area' => $a, 'en' => $en, 'hash' => $h, 'base' => $base, 'mine' => $mine[$h] ?? ''];
        }
        return view('app.settings.languages', ['restaurant' => $restaurant, 'loc' => $loc, 'q' => $q, 'rows' => $rows, 'offered' => $offered, 'live' => Langs::live(), 'mineCount' => count($mine)]);
    }

    public function save(Request $request, Restaurant $restaurant)
    {
        if ($request->input('form') === 'langs') {
            $live = Langs::live();
            $on = array_values(array_intersect((array) $request->input('langs', []), $live));
            $def = (string) $request->input('default');
            $restaurant->settings = array_merge($restaurant->settings ?? [], [
                'guest_langs_off' => array_values(array_diff($live, $on, ['en'])),
                'guest_lang_default' => in_array($def, $live, true) ? $def : '',
            ]);
            $restaurant->save();
            return back()->with('ok', 'Languages saved.');
        }
        $loc = $request->input('lang');
        abort_unless(in_array($loc, Langs::forVenue($restaurant), true), 422);
        $known = collect($this->guestPhrases())->mapWithKeys(fn ($x) => [Langs::key($x[1]) => $x[1]]);
        $n = 0;
        foreach ((array) $request->input('rows', []) as $h => $text) {
            $en = $known[$h] ?? null;
            if ($en === null) { continue; }
            $text = trim(str_replace("\r", '', (string) $text));
            $cur = Phrase::where('restaurant_id', $restaurant->id)->where('locale', $loc)->where('key_hash', $h)->first();
            if ($text === '') {
                if ($cur) { $cur->delete(); $n++; }
                continue;
            }
            if ($cur && $cur->text === $text) { continue; }
            Phrase::updateOrCreate(['restaurant_id' => $restaurant->id, 'locale' => $loc, 'key_hash' => $h], ['key' => $en, 'text' => mb_substr($text, 0, 2000), 'checked' => true, 'user_id' => $request->user()->id]);
            $n++;
        }
        Langs::forget($loc, $restaurant->id);
        return back()->with('ok', $n ? 'Your words are saved.' : 'Nothing changed.');
    }
}
