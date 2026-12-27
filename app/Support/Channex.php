<?php

namespace App\Support;

use App\Models\Restaurant;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * Channex, the channel manager behind BookSuite's links to Booking.com, Airbnb, Expedia and other booking sites.
 * The API key is entered by the super admin (Admin, Channels) and kept encrypted. Every business is off until switched on there.
 */
class Channex
{
    public const HOSTS = ['staging' => 'https://staging.channex.io', 'production' => 'https://app.channex.io'];
    public const ARI_PER_MINUTE = 18;   // Channex allows 20 availability and rate calls a minute; keep a little spare.

    public static function ready(): bool
    {
        return (bool) Platform::get('channex_key');
    }

    public static function env(): string
    {
        return Platform::get('channex_env') === 'production' ? 'production' : 'staging';
    }

    public static function host(): string
    {
        return self::HOSTS[self::env()];
    }

    /** This business has been switched on by the super admin. */
    public static function on(?Restaurant $r): bool
    {
        return $r && self::ready() && ! empty(((array) $r->setting('channex'))['on']);
    }

    public static function propertyId(Restaurant $r): ?string
    {
        return ((array) $r->setting('channex'))['property_id'] ?? null;
    }

    public static function save(Restaurant $r, array $changes): void
    {
        $r->markSetting('channex', array_merge((array) $r->setting('channex'), $changes));
    }

    /** One call to Channex. Returns [status, json]. */
    public static function call(string $method, string $path, array $body = [], array $query = []): array
    {
        $req = Http::timeout(40)->acceptJson()->asJson()->withHeaders(['user-api-key' => (string) Platform::get('channex_key')]);
        $url = self::host() . '/api/v1/' . ltrim($path, '/');
        $res = match (strtoupper($method)) {
            'GET' => $req->get($url, $query),
            'POST' => $req->post($url . ($query ? '?' . http_build_query($query) : ''), $body),
            'PUT' => $req->put($url . ($query ? '?' . http_build_query($query) : ''), $body),
            'DELETE' => $req->delete($url . ($query ? '?' . http_build_query($query) : '')),
        };
        return [$res->status(), $res->json() ?? []];
    }

    /** An availability or rates call, within Channex's per-minute limit. Returns false if the minute's allowance is used up. */
    public static function ari(string $path, array $values): array|false
    {
        $key = 'channex-ari:' . now()->format('YmdHi');
        $n = Cache::increment($key);
        if ($n === 1) {
            Cache::put($key, 1, 120);
        }
        if ($n > self::ARI_PER_MINUTE) {
            return false;
        }
        return self::call('POST', $path, ['values' => $values]);
    }

    /** The task ID Channex gives each availability or rate update (kept for checking an update with Channex). */
    public static function taskId(array $j): ?string
    {
        $ids = collect($j['data'] ?? [])->map(fn ($x) => is_array($x) ? ($x['id'] ?? null) : null)->filter()->values();
        return $ids->isEmpty() ? null : $ids->implode(',');
    }

    /** The first error message in a Channex reply. */
    public static function error(array $json): string
    {
        $e = $json['errors'] ?? null;
        if (is_array($e)) {
            $details = isset($e['details']) ? json_encode($e['details']) : '';
            return mb_substr(trim(($e['title'] ?? $e['code'] ?? 'Error') . ' ' . $details), 0, 400);
        }
        $w = $json['meta']['warnings'] ?? [];
        return $w ? mb_substr(json_encode($w), 0, 400) : 'No reply';
    }

    public static function log(?Restaurant $r, string $kind, string $message, ?string $task = null): void
    {
        DB::table('channex_log')->insert(['restaurant_id' => $r?->id, 'kind' => $kind, 'message' => mb_substr($message, 0, 500), 'task_id' => $task ? mb_substr($task, 0, 64) : null, 'created_at' => now()]);
    }
}
