<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Support\Migrate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/** Settings, Move to BookSuite: bring guests, bookings, stays, vouchers and menus across from another system. */
class MigrateController extends Controller
{
    public function index(Restaurant $restaurant)
    {
        return view('app.migrate.index', ['kinds' => Migrate::kinds($restaurant)]);
    }

    public function upload(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate([
            'kind' => 'required|in:' . implode(',', array_keys(Migrate::kinds($restaurant))),
            'file' => 'required|file|max:20480|mimes:csv,txt,tsv',
        ], ['file.mimes' => 'Upload a CSV file. In Excel or Google Sheets, use File, Save as (or Download), CSV.', 'file.max' => 'That file is over 20 MB. Split it into smaller files.', 'kind.required' => 'Choose what’s in the file.']);
        $id = Str::random(24);
        @mkdir(Migrate::dir($restaurant), 0770, true);
        $request->file('file')->move(Migrate::dir($restaurant), $id . '.csv');
        [$headers, $rows] = Migrate::read(Migrate::path($restaurant, $id));
        if (! $headers || ! $rows) {
            @unlink(Migrate::path($restaurant, $id));
            return back()->withErrors(['file' => 'We couldn’t find any rows in that file. Check it has a header row and then one row per ' . strtolower(rtrim(Migrate::KINDS[$d['kind']][0], 's')) . '.']);
        }
        $map = Migrate::aiGuess($d['kind'], $headers, array_slice($rows, 0, 5), Migrate::guess($d['kind'], $headers));
        Cache::put(Migrate::key($restaurant, $id), [
            'state' => 'mapping', 'kind' => $d['kind'], 'file' => mb_substr($request->file('file')->getClientOriginalName(), 0, 120),
            'headers' => $headers, 'rows' => count($rows), 'map' => $map, 'opts' => ['remind' => true], 'by' => $request->user()->id,
        ], now()->addDays(2));
        return redirect()->route('app.settings.migrate.show', [$restaurant, $id]);
    }

    public function show(Request $request, Restaurant $restaurant, string $id)
    {
        $st = Cache::get(Migrate::key($restaurant, $id));
        if (! $st) {
            return redirect()->route('app.settings.migrate', $restaurant)->withErrors(['file' => 'That upload has expired. Please upload the file again.']);
        }
        if ($request->wantsJson()) {
            return response()->json(['state' => $st['state']]);
        }
        $check = null;
        if ($st['state'] === 'mapping' && is_file(Migrate::path($restaurant, $id))) {
            [, $rows] = Migrate::read(Migrate::path($restaurant, $id));
            $check = Migrate::process($restaurant, $st['kind'], $rows, $st['map'], $st['opts'] ?? []);
            $sample = array_slice($rows, 0, 3);
        }
        return view('app.migrate.show', ['id' => $id, 'st' => $st, 'check' => $check, 'sample' => $sample ?? [],
            'fields' => Migrate::FIELDS[$st['kind']], 'types' => $st['kind'] === 'stays' ? $restaurant->stayTypes()->get(['id', 'name']) : collect()]);
    }

    public function save(Request $request, Restaurant $restaurant, string $id)
    {
        $key = Migrate::key($restaurant, $id);
        $st = Cache::get($key);
        abort_unless($st && $st['state'] === 'mapping' && is_file(Migrate::path($restaurant, $id)), 404);
        $n = count($st['headers']);
        $map = [];
        foreach (Migrate::FIELDS[$st['kind']] as $f => $x) {
            $v = $request->input('map.' . $f);
            $map[$f] = is_numeric($v) && (int) $v >= 0 && (int) $v < $n ? (int) $v : null;
        }
        $opts = ['remind' => $request->boolean('remind'), 'room_type' => (int) $request->input('room_type') ?: null, 'menu_name' => mb_substr((string) $request->input('menu_name'), 0, 80)];
        $st = array_merge($st, ['map' => $map, 'opts' => $opts]);
        if ($request->input('go') !== 'import') {
            Cache::put($key, $st, now()->addDays(2));
            return redirect()->route('app.settings.migrate.show', [$restaurant, $id])->with('ok', 'Preview updated.');
        }
        $required = collect(Migrate::FIELDS[$st['kind']])->filter(fn ($f) => $f[1])->keys()->reject(fn ($f) => $map[$f] !== null);
        if ($required->isNotEmpty()) {
            Cache::put($key, $st, now()->addDays(2));
            return back()->withErrors(['map' => 'Choose a column for ' . $required->map(fn ($f) => Migrate::FIELDS[$st['kind']][$f][0])->join(', ', ' and ') . '.']);
        }
        Cache::put($key, array_merge($st, ['state' => 'running', 'started' => now()->toIso8601String()]), now()->addDays(2));
        $uid = $request->user()->id;
        $run = fn () => Migrate::run($restaurant, $id, $uid);
        app()->runningInConsole() ? $run() : dispatch($run)->afterResponse();
        return redirect()->route('app.settings.migrate.show', [$restaurant, $id]);
    }

    public function cancel(Restaurant $restaurant, string $id)
    {
        $st = Cache::get(Migrate::key($restaurant, $id));
        if ($st && $st['state'] !== 'running') {
            @unlink(Migrate::path($restaurant, $id));
            Cache::forget(Migrate::key($restaurant, $id));
        }
        return redirect()->route('app.settings.migrate', $restaurant)->with('ok', 'Upload removed.');
    }
}
