<?php

namespace App\Support;

use App\Models\FunctionBooking;
use App\Models\FunctionGuest;
use Illuminate\Http\Request;

/** Changes to an event's guest list and seating, from the team or the client's portal. */
class GuestList
{
    /** Keeps only real dishes for real courses, and sets "meal" to the main course for short lists. */
    public static function cleanChoices(FunctionBooking $f, array $in): array
    {
        $courses = WeddingPlan::courses($f);
        $out = [];
        foreach ($courses as $c) {
            $v = $in[$c['key']] ?? null;
            if (is_string($v) && in_array($v, array_column($c['options'], 'name'), true)) { $out[$c['key']] = $v; }
        }
        $main = WeddingPlan::mainKey($courses);
        return ['choices' => $out ?: null, 'meal' => $main ? ($out[$main] ?? null) : null];
    }

    public static function apply(FunctionBooking $f, Request $request, bool $staff): string
    {
        if (! $staff) {
            abort_unless($f->accepted_at && $f->portal_guests, 403);
            abort_if($f->planningLocked(), 422, 'The guest list is now with the venue. Please get in touch to change it.');
        }
        $f->load('guestList');
        switch ($request->input('do')) {
            case 'add':
                $d = $request->validate(['names' => 'required|string|max:20000', 'party' => 'nullable|string|max:60', 'invite' => 'nullable|in:day,evening', 'table' => 'nullable|string|max:20']);
                // Straight onto a table from the seating plan, if there's room.
                $table = null;
                if (! empty($d['table'])) {
                    $t = collect($f->tables())->firstWhere('k', $d['table']);
                    abort_unless($t, 422, 'That table isn’t on the floor plan.');
                    abort_if($f->guestList->where('table_key', $t['k'])->where('rsvp', 'yes')->count() >= (int) $t['seats'], 422, $t['name'] . ' is full.');
                    $table = $t['k'];
                    $d['names'] = strtok($d['names'], "\n");
                }
                $n = 0;
                $sort = (int) $f->guestList->max('sort');
                foreach (preg_split('/\r?\n/', $d['names']) as $line) {
                    $parts = array_map('trim', explode(',', $line, 2));
                    if ($parts[0] === '' || $f->guestList->count() + $n >= 1500) { continue; }
                    $f->guestList()->create(['name' => mb_substr(strip_tags($parts[0]), 0, 120), 'party' => mb_substr(strip_tags($parts[1] ?? ($d['party'] ?? '')), 0, 60) ?: null,
                        'invite' => $d['invite'] ?? 'day', 'rsvp' => 'yes', 'sort' => ++$sort, 'table_key' => $table]);
                    $n++;
                }
                return $n === 1 ? 'Guest added.' : $n . ' guests added.';
            case 'import':
                // A spreadsheet saved as CSV: Name, Group, Invited (all day / evening), Reply, Menu choice, Dietary needs, Email, Address.
                $request->validate(['file' => 'required|file|mimes:csv,txt|max:1024'], ['file.mimes' => 'Please choose a CSV file (in Excel or Numbers: Save as, CSV).']);
                $h = fopen($request->file('file')->getRealPath(), 'r');
                $n = 0;
                $sort = (int) $f->guestList->max('sort');
                $map = null;
                while (($row = fgetcsv($h, 2000, ',', '"', '')) !== false) {
                    $row = array_map(fn ($x) => trim((string) $x), $row);
                    if ($map === null) {
                        // A header row says which column is which; without one, name, group, invited, reply, menu, dietary, email, address.
                        $low = array_map(fn ($x) => strtolower(preg_replace('/[^a-z]/i', '', $x)), $row);
                        $find = fn (array $words) => collect($low)->search(fn ($x) => collect($words)->contains(fn ($w) => str_contains($x, $w)));
                        $hit = $find(['name']);
                        $map = $hit !== false ? ['name' => $hit, 'party' => $find(['group', 'party', 'side']), 'invite' => $find(['invite', 'evening', 'type']), 'rsvp' => $find(['reply', 'rsvp', 'attend']),
                            'meal' => $find(['meal', 'menu', 'choice']), 'dietary' => $find(['diet', 'allerg']), 'email' => $find(['email']), 'address' => $find(['address'])]
                            : ['name' => 0, 'party' => 1, 'invite' => 2, 'rsvp' => 3, 'meal' => 4, 'dietary' => 5, 'email' => 6, 'address' => 7];
                        // Columns named after a course (Starter, Main…) fill in that course's choice.
                        $map['courses'] = $hit !== false ? collect(WeddingPlan::courses($f))->mapWithKeys(fn ($c) => [$c['key'] => collect($low)->search(strtolower(preg_replace('/[^a-z]/i', '', $c['name'])))])->filter(fn ($i) => $i !== false)->all() : [];
                        if ($hit !== false) { continue; }
                    }
                    $get = fn ($k) => $map[$k] !== false && $map[$k] !== null ? ($row[$map[$k]] ?? '') : '';
                    $name = mb_substr(strip_tags($get('name')), 0, 120);
                    if ($name === '' || $f->guestList->count() + $n >= 1500) { continue; }
                    $rs = strtolower($get('rsvp'));
                    $f->guestList()->create(['name' => $name, 'party' => mb_substr(strip_tags($get('party')), 0, 60) ?: null,
                        'invite' => str_contains(strtolower($get('invite')), 'even') ? 'evening' : 'day',
                        'rsvp' => match (true) { $rs === '' || str_contains($rs, 'wait') || str_contains($rs, 'not rep') || str_contains($rs, 'await') => 'waiting', str_contains($rs, 'decl') || str_contains($rs, 'can') || $rs === 'no' => 'no', default => 'yes' },
                        'meal' => mb_substr(strip_tags($get('meal')), 0, 80) ?: null, 'dietary' => mb_substr(strip_tags($get('dietary')), 0, 200) ?: null,
                        'email' => filter_var($get('email'), FILTER_VALIDATE_EMAIL) ?: null, 'address' => mb_substr(strip_tags($get('address')), 0, 300) ?: null, 'sort' => ++$sort]
                        + (! empty($map['courses']) ? self::cleanChoices($f, array_map(fn ($i) => $row[$i] ?? '', $map['courses'])) : []));
                    $n++;
                }
                fclose($h);
                return $n . ' guests imported.';
            case 'update':
                $d = $request->validate(['guest' => 'required|integer', 'name' => 'required|string|max:120', 'party' => 'nullable|string|max:60', 'invite' => 'required|in:day,evening',
                    'rsvp' => 'required|in:' . implode(',', array_keys(FunctionGuest::RSVP)), 'meal' => 'nullable|string|max:80', 'dietary' => 'nullable|string|max:200',
                    'email' => 'nullable|email|max:190', 'address' => 'nullable|string|max:300', 'notes' => 'nullable|string|max:200']);
                $g = $f->guestList->firstWhere('id', (int) $d['guest']);
                abort_unless($g, 404);
                unset($d['guest']);
                if (WeddingPlan::courses($f)) {
                    $d = self::cleanChoices($f, (array) $request->input('choices')) + $d;
                }
                $g->update($d + ['child' => $request->boolean('child')] + ($d['rsvp'] === 'no' ? ['table_key' => null, 'seat' => null] : []));
                return $g->name . ' saved.';
            case 'delete':
                $g = $f->guestList->firstWhere('id', (int) $request->input('guest'));
                abort_unless($g, 404);
                $g->delete();
                return $g->name . ' removed.';
            case 'seat':
                // {guestId: tableKey or ""}: the whole seating plan from the planner.
                $seats = (array) json_decode((string) $request->input('seats'), true);
                $tables = collect($f->tables())->keyBy('k');
                $count = [];
                foreach ($seats as $id => $k) {
                    if ($k !== '' && $k !== null) { $count[$k] = ($count[$k] ?? 0) + 1; }
                }
                foreach ($count as $k => $n) {
                    abort_unless($tables->has($k), 422, 'That table isn’t on the floor plan.');
                    abort_if($n > (int) $tables[$k]['seats'], 422, $tables[$k]['name'] . ' seats ' . $tables[$k]['seats'] . '.');
                }
                foreach ($f->guestList as $g) {
                    if (array_key_exists((string) $g->id, $seats)) {
                        $k = $seats[(string) $g->id] ?: null;
                        if ($g->table_key !== $k) { $g->update(['table_key' => $k, 'seat' => null]); }
                    }
                }
                return 'Seating saved.';
            case 'table_add':
                $d = $request->validate(['name' => 'nullable|string|max:40', 'seats' => 'required|integer|min:1|max:40', 'shape' => 'required|in:round,square,rect,long,top']);
                $floor = $f->floor ?: ['w' => $f->space?->width_m ?: 20, 'l' => $f->space?->length_m ?: 15, 'items' => []];
                abort_if(count($floor['items']) >= 200, 422, 'That’s the most a plan can hold.');
                [$label, $w, $h] = FloorPlan::TYPES[$d['shape']];
                $n = count(array_filter($floor['items'], fn ($t) => (int) ($t['seats'] ?? 0) > 0 && ($t['type'] ?? '') !== 'top')) + 1;
                // Put it in the next free spot along the bottom of the room; the team can move it on the floor plan.
                $i = count($floor['items']);
                $x = 2 + ($i * 3.2) % max(4, $floor['w'] - 3);
                $y = min($floor['l'] - 1.5, 2 + 3 * floor(($i * 3.2) / max(4, $floor['w'] - 3)));
                $floor['items'][] = ['k' => 't' . substr(md5(uniqid('', true)), 0, 7), 'type' => $d['shape'], 'name' => strip_tags($d['name'] ?? '') ?: ($d['shape'] === 'top' ? 'Top table' : 'Table ' . $n),
                    'seats' => (int) $d['seats'], 'x' => $x, 'y' => $y, 'w' => $w, 'h' => $h, 'rot' => 0];
                $f->update(['floor' => FloorPlan::clean($floor)]);
                return 'Table added.';
            case 'table_edit':
            case 'table_remove':
                $d = $request->validate(['k' => 'required|string|max:20', 'name' => 'nullable|string|max:40', 'seats' => 'nullable|integer|min:1|max:40', 'shape' => 'nullable|in:round,square,rect,long,top']);
                $floor = (array) $f->floor;
                $idx = collect($floor['items'] ?? [])->search(fn ($t) => ($t['k'] ?? '') === $d['k']);
                abort_if($idx === false, 404);
                $here = $f->guestList->where('table_key', $d['k']);
                if ($request->input('do') === 'table_remove') {
                    array_splice($floor['items'], $idx, 1);
                    $f->update(['floor' => FloorPlan::clean($floor)]);
                    $f->guestList()->where('table_key', $d['k'])->update(['table_key' => null, 'seat' => null]);
                    return 'Table removed.' . ($here->count() ? ' Its ' . $here->count() . ' guests are back in “Not seated yet”.' : '');
                }
                $t = $floor['items'][$idx];
                $seats = (int) ($d['seats'] ?? $t['seats']);
                abort_if($here->where('rsvp', 'yes')->count() > $seats, 422, $here->count() . ' people are sat there. Move some first.');
                if (! empty($d['shape']) && $d['shape'] !== $t['type']) {
                    [, $w, $h] = FloorPlan::TYPES[$d['shape']];
                    $t = ['type' => $d['shape'], 'w' => $w, 'h' => $h] + $t;
                }
                $floor['items'][$idx] = ['name' => strip_tags($d['name'] ?? '') ?: $t['name'], 'seats' => $seats] + $t;
                $f->update(['floor' => FloorPlan::clean($floor)]);
                return 'Table saved.';
            case 'choices':
                // The couple (or the team) choosing everyone's dishes at once: choices[guestId][courseKey].
                $all = (array) $request->input('choices');
                $n = 0;
                foreach ($f->guestList as $g) {
                    if (! isset($all[$g->id]) || ! is_array($all[$g->id])) { continue; }
                    $c = self::cleanChoices($f, $all[$g->id]);
                    if ($c['choices'] != $g->choices) { $g->update($c); $n++; }
                }
                return $n ? 'Menu choices saved for ' . $n . ($n === 1 ? ' guest.' : ' guests.') : 'Menu choices saved.';
            case 'menu':
                abort_unless($staff, 403);
                $p = WeddingPlan::planner($f);
                if ($request->filled('menu_id')) {
                    $menu = \App\Models\Menu::where('restaurant_id', $f->restaurant_id)->with('sections.items')->findOrFail((int) $request->input('menu_id'));
                    $p['menu'] = ['menu_id' => $menu->id, 'courses' => WeddingPlan::fromMenu($menu)];
                } else {
                    $courses = WeddingPlan::parseMenu((string) $request->input('menu_text'));
                    $p['menu'] = ['menu_id' => null, 'courses' => $courses];
                }
                $f->update(['planner' => $p]);
                return 'Wedding menu saved: ' . count($p['menu']['courses']) . ' courses.';
            case 'meals':
                $opts = collect(preg_split('/\r?\n/', (string) $request->input('meals')))->map(fn ($x) => trim(mb_substr(strip_tags($x), 0, 80)))->filter()->unique()->values()->take(20)->all();
                $f->update(['planner' => array_merge(WeddingPlan::planner($f), ['meals' => $opts])]);
                return 'Menu choices saved.';
        }
        abort(400);
    }

    /** The guest list as a CSV download. */
    public static function csv(FunctionBooking $f): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $tables = collect($f->tables())->keyBy('k');
        $courses = WeddingPlan::courses($f);
        return response()->streamDownload(function () use ($f, $tables, $courses) {
            $o = fopen('php://output', 'w');
            fputcsv($o, array_merge(['Name', 'Group', 'Invited', 'Reply', 'Child'], $courses ? array_column($courses, 'name') : ['Menu choice'], ['Dietary needs', 'Table', 'Email', 'Address', 'Notes']), ',', '"', '');
            foreach ($f->guestList()->get() as $g) {
                fputcsv($o, array_map(fn ($v) => preg_match('/^[=+\-@]/', (string) $v) ? "'" . $v : $v, array_merge([$g->name, $g->party, FunctionGuest::INVITE[$g->invite] ?? '', FunctionGuest::RSVP[$g->rsvp] ?? '', $g->child ? 'Yes' : ''],
                    $courses ? array_map(fn ($c) => $g->choice($c['key']) ?? '', $courses) : [$g->meal],
                    [$g->dietary, $g->table_key ? ($tables[$g->table_key]['name'] ?? '') : '', $g->email, $g->address, $g->notes])), ',', '"', '');
            }
            fclose($o);
        }, \Illuminate\Support\Str::slug($f->title) . '-guests.csv', ['Content-Type' => 'text/csv']);
    }

    /** Counts for the kitchen: meal choices, dietary needs and children, for guests who are coming. */
    public static function counts(FunctionBooking $f): array
    {
        $yes = $f->guestList->where('rsvp', 'yes');
        return ['coming' => $yes->count(), 'day' => $yes->where('invite', 'day')->count(), 'evening' => $yes->where('invite', 'evening')->count(),
            'children' => $yes->where('child', true)->count(), 'waiting' => $f->guestList->where('rsvp', 'waiting')->count(), 'no' => $f->guestList->where('rsvp', 'no')->count(),
            'meals' => $yes->whereNotNull('meal')->countBy('meal')->sortDesc()->all(),
            'courses' => collect(WeddingPlan::courses($f))->mapWithKeys(fn ($c) => [$c['name'] => $yes->map(fn ($g) => $g->choice($c['key']))->filter()->countBy()->all()])->filter()->all(),
            'unchosen' => WeddingPlan::courses($f) ? $yes->where('invite', 'day')->filter(fn ($g) => count((array) $g->choices) < count(WeddingPlan::courses($f)))->count() : 0,
            'dietary' => $yes->filter(fn ($g) => trim((string) $g->dietary) !== '')->values(),
            'unseated' => $yes->where('invite', 'day')->whereNull('table_key')->count()];
    }
}
