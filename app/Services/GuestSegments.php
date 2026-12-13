<?php

namespace App\Services;

use App\Models\Restaurant;
use Illuminate\Database\Eloquent\Builder;

/** Filters for finding groups of guests: regulars, room guests, lapsed, birthdays this month, how they book. */
class GuestSegments
{
    public const FILTERS = ['q', 'tag', 'stayed', 'min_visits', 'lapsed', 'recent', 'birthday', 'source', 'news'];

    public const PRESETS = [
        'regulars' => ['Regulars (5+ visits)', ['min_visits' => 5]],
        'stayed' => ['Have stayed with us', ['stayed' => 1]],
        'lapsed' => ['Not seen for 6 months', ['lapsed' => 180]],
        'birthday' => ['Birthday this month', ['birthday' => 'month']],
        'news' => ['Happy to hear news', ['news' => 1]],
    ];

    public function query(Restaurant $r, array $f): Builder
    {
        $today = $r->wallNow();
        return $r->guests()->getQuery()
            ->when(($f['q'] ?? '') !== '', fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', '%' . $f['q'] . '%')->orWhere('email', 'like', '%' . $f['q'] . '%')->orWhere('phone', 'like', '%' . $f['q'] . '%')))
            ->when(($f['tag'] ?? '') !== '', fn ($w) => $w->whereJsonContains('tags', $f['tag']))
            ->when(! empty($f['stayed']), fn ($w) => $w->whereHas('stays', fn ($s) => $s->whereIn('status', ['confirmed', 'checked_in', 'checked_out'])))
            ->when((int) ($f['min_visits'] ?? 0) > 0, fn ($w) => $w->where('visits', '>=', (int) $f['min_visits']))
            ->when((int) ($f['lapsed'] ?? 0) > 0, fn ($w) => $w->whereNotNull('last_visit_at')->where('last_visit_at', '<', $today->subDays((int) $f['lapsed'])))
            ->when((int) ($f['recent'] ?? 0) > 0, fn ($w) => $w->where('last_visit_at', '>=', $today->subDays((int) $f['recent'])))
            ->when(($f['birthday'] ?? '') === 'month', fn ($w) => $w->whereMonth('birthday', (int) $today->format('n')))
            ->when(($f['source'] ?? '') !== '', fn ($w) => $w->whereHas('bookings', fn ($b) => $b->where('source', $f['source'])))
            ->when(! empty($f['news']), fn ($w) => $w->where('marketing_opt_in', true)->whereNotNull('email'));
    }

    public function filters(array $input): array
    {
        $f = array_intersect_key($input, array_flip(self::FILTERS));
        $preset = $input['segment'] ?? '';
        if (isset(self::PRESETS[$preset])) {
            $f = self::PRESETS[$preset][1] + $f;
        }
        return array_filter($f, fn ($v) => $v !== null && $v !== '');
    }
}
