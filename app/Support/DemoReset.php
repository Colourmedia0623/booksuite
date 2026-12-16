<?php

namespace App\Support;

use App\Models\Restaurant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Demo businesses for the sales team: save how a venue looks now as its starting point, and put it
 * back to that point after a demo. Everything that belongs to the venue is saved: its own rows
 * (anything with its restaurant_id) and the rows that hang off them (booking tables, bill lines…),
 * found from the database's own foreign keys. The team (who can log in) is never touched.
 */
class DemoReset
{
    /** Never saved or put back. */
    private const SKIP = ['users', 'restaurant_user', 'sessions', 'migrations', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens', 'personal_access_tokens', 'languages'];

    private static function path(Restaurant $r): string
    {
        return 'demo/venue-' . $r->id . '.json.gz';
    }

    public static function has(Restaurant $r): bool
    {
        return Storage::disk('local')->exists(self::path($r));
    }

    public static function savedAt(Restaurant $r): ?\Carbon\Carbon
    {
        return self::has($r) ? \Carbon\Carbon::createFromTimestamp(Storage::disk('local')->lastModified(self::path($r))) : null;
    }

    /** No longer a demo: drop the saved copy and its files. */
    public static function forget(Restaurant $r): void
    {
        Storage::disk('local')->delete(self::path($r));
        Storage::disk('local')->deleteDirectory(self::fileDir($r));
    }

    /** child table => [[column, parent table, parent column], …] */
    private static function edges(): array
    {
        $db = DB::getDatabaseName();
        $out = [];
        foreach (DB::select('SELECT TABLE_NAME t, COLUMN_NAME c, REFERENCED_TABLE_NAME p, REFERENCED_COLUMN_NAME pc FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = ? AND REFERENCED_TABLE_NAME IS NOT NULL', [$db]) as $e) {
            $out[$e->t][] = [$e->c, $e->p, $e->pc];
        }
        // A restaurant_id column without a foreign key still means the row is the venue's.
        foreach (DB::select("SELECT TABLE_NAME t FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND COLUMN_NAME = 'restaurant_id'", [$db]) as $c) {
            $has = collect($out[$c->t] ?? [])->contains(fn ($e) => $e[0] === 'restaurant_id');
            if (! $has) { $out[$c->t][] = ['restaurant_id', 'restaurants', 'id']; }
        }
        // Other *_id columns without a foreign key: link them by name (subscription_id → subscriptions).
        $tables = array_flip(array_map(fn ($t) => $t->t, DB::select('SELECT TABLE_NAME t FROM information_schema.TABLES WHERE TABLE_SCHEMA = ?', [$db])));
        foreach (DB::select("SELECT TABLE_NAME t, COLUMN_NAME c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND COLUMN_NAME LIKE '%\\_id'", [$db]) as $c) {
            if ($c->c === 'restaurant_id' || collect($out[$c->t] ?? [])->contains(fn ($e) => $e[0] === $c->c)) { continue; }
            $base = substr($c->c, 0, -3);
            foreach ([$base . 's', $base . 'es', preg_replace('/y$/', 'ies', $base)] as $cand) {
                if (isset($tables[$cand]) && $cand !== 'users') { $out[$c->t][] = [$c->c, $cand, 'id']; break; }
            }
        }
        foreach (self::SKIP as $s) { unset($out[$s]); }
        return $out;
    }

    /** Every row that belongs to the venue: table => list of rows (arrays). */
    public static function collect(Restaurant $r): array
    {
        $edges = self::edges();
        $rows = ['restaurants' => [(array) DB::table('restaurants')->where('id', $r->id)->first()]];
        $seen = ['restaurants' => [self::rowKey('restaurants', $rows['restaurants'][0]) => true]];
        do {
            $added = false;
            foreach ($edges as $t => $list) {
                foreach ($list as [$col, $p, $pc]) {
                    if (empty($rows[$p]) || $t === 'restaurants') { continue; }
                    $vals = array_values(array_unique(array_filter(array_column($rows[$p], $pc), fn ($v) => $v !== null)));
                    if (! $vals) { continue; }
                    foreach (array_chunk($vals, 1000) as $chunk) {
                        foreach (DB::table($t)->whereIn($col, $chunk)->get() as $row) {
                            $row = (array) $row;
                            $k = self::rowKey($t, $row);
                            if (isset($seen[$t][$k])) { continue; }
                            $seen[$t][$k] = true;
                            $rows[$t][] = $row;
                            $added = true;
                        }
                    }
                }
            }
        } while ($added);
        return $rows;
    }

    private static function rowKey(string $t, array $row): string
    {
        return array_key_exists('id', $row) ? 'i' . $row['id'] : md5(json_encode($row));
    }

    /** Uploaded files the venue's records point at (photos, videos, menu pictures…), as paths on the public disk. */
    public static function files(array $rows): array
    {
        $disk = Storage::disk('public');
        $found = [];
        $walk = function ($v) use (&$walk, &$found, $disk) {
            if (is_array($v)) { foreach ($v as $x) { $walk($x); } return; }
            if (! is_string($v) || $v === '' || strlen($v) > 2000) { return; }
            $t = ltrim($v);
            if (($t[0] ?? '') === '{' || ($t[0] ?? '') === '[') {
                $j = json_decode($t, true);
                if (is_array($j)) { $walk($j); return; }
            }
            $path = preg_replace('#^(https?://[^/]+)?/storage/#', '', $v);
            if (preg_match('#^[A-Za-z0-9_\-./]+\.(jpe?g|png|webp|gif|svg|avif|mp4|webm|mov|pdf)$#i', $path) && ! str_contains($path, '..') && $disk->exists($path)) {
                $found[$path] = true;
            }
        };
        foreach ($rows as $list) { foreach ($list as $row) { $walk($row); } }
        return array_keys($found);
    }

    private static function fileDir(Restaurant $r): string
    {
        return 'demo/files-' . $r->id;
    }

    /** Save the venue as it is now as its demo starting point. Returns the number of rows saved. */
    public static function save(Restaurant $r): int
    {
        $rows = self::collect($r);
        // Keep a copy of every uploaded file, so a reset can bring back any picture deleted during a demo.
        $pub = Storage::disk('public'); $loc = Storage::disk('local');
        $loc->deleteDirectory(self::fileDir($r));
        foreach (self::files($rows) as $f) {
            $loc->writeStream(self::fileDir($r) . '/' . $f, $pub->readStream($f));
        }
        Storage::disk('local')->put(self::path($r), gzencode(json_encode(['at' => now()->toIso8601String(), 'rows' => $rows], JSON_INVALID_UTF8_SUBSTITUTE), 6));
        return array_sum(array_map('count', $rows));
    }

    /** Put the venue back to its starting point. */
    public static function restore(Restaurant $r): int
    {
        abort_unless(self::has($r), 404);
        $saved = json_decode(gzdecode(Storage::disk('local')->get(self::path($r))), true)['rows'] ?? [];
        abort_unless(! empty($saved['restaurants'][0]) && (int) $saved['restaurants'][0]['id'] === $r->id, 500, 'The demo copy is for another business.');
        $now = self::collect($r);
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        try {
            DB::transaction(function () use ($now, $saved, $r) {
                foreach ($now as $t => $list) {
                    if ($t === 'restaurants') { continue; }
                    $ids = array_values(array_filter(array_column($list, 'id'), fn ($v) => $v !== null));
                    if ($ids && count($ids) === count($list)) {
                        foreach (array_chunk($ids, 1000) as $c) { DB::table($t)->whereIn('id', $c)->delete(); }
                    } else {
                        foreach ($list as $row) { DB::table($t)->where(array_filter($row, fn ($v) => $v !== null))->limit(1)->delete(); }
                    }
                }
                $cols = [];
                foreach ($saved as $t => $list) {
                    if (in_array($t, self::SKIP, true) || ! \Illuminate\Support\Facades\Schema::hasTable($t)) { continue; }
                    $cols[$t] ??= array_flip(\Illuminate\Support\Facades\Schema::getColumnListing($t));
                    $list = array_map(fn ($row) => array_intersect_key($row, $cols[$t]), $list);
                    if ($t === 'restaurants') {
                        DB::table('restaurants')->where('id', $r->id)->update(collect($list[0])->except('id')->all());
                        continue;
                    }
                    foreach (array_chunk($list, 200) as $c) { DB::table($t)->insert($c); }
                }
            });
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
        foreach (array_keys(Langs::ALL) as $c) { Langs::forget($c, $r->id); }
        // Put back any uploaded file that was deleted or replaced during the demo.
        $pub = Storage::disk('public'); $loc = Storage::disk('local');
        foreach ($loc->allFiles(self::fileDir($r)) as $copy) {
            $f = substr($copy, strlen(self::fileDir($r)) + 1);
            if (! $pub->exists($f) || $pub->size($f) !== $loc->size($copy)) {
                $pub->writeStream($f, $loc->readStream($copy));
            }
        }
        return array_sum(array_map('count', $saved));
    }
}
