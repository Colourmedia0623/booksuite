<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    protected $guarded = ['id'];

    public function stay() { return $this->belongsTo(Stay::class); }

    public const STATUSES = [
        'awaiting_payment' => 'Awaiting deposit',
        'pending' => 'Needs confirming',
        'confirmed' => 'Confirmed',
        'arrived' => 'Arrived',
        'seated' => 'Seated',
        'completed' => 'Finished',
        'cancelled' => 'Cancelled',
        'no_show' => 'No-show',
        'expired' => 'Not paid (released)',
    ];

    /** Statuses that hold a table. */
    public const HOLDING = ['pending', 'confirmed', 'arrived', 'seated', 'awaiting_payment'];

    public const SOURCES = ['online' => 'Online', 'widget' => 'Website', 'gdg' => 'Green Dining Guide', 'google' => 'Google', 'phone' => 'Phone', 'walkin' => 'Walk-in', 'stay' => 'Room guest', 'import' => 'Brought across'];

    /** Sources where the guest booked themselves. */
    public const ONLINE = ['online', 'widget', 'gdg', 'google'];

    protected function casts(): array
    {
        return [
            'joined' => 'array',
            'thanked_at' => 'datetime',
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'hold_until' => 'immutable_datetime',
            'reminded_at' => 'datetime',
            'sms_reminded_at' => 'datetime',
            'seated_at' => 'datetime',
            'guest_confirmed_at' => 'datetime',
        ];
    }

    public function restaurant() { return $this->belongsTo(Restaurant::class); }
    public function guest() { return $this->belongsTo(Guest::class); }
    public function table() { return $this->belongsTo(Table::class); }
    public function event() { return $this->belongsTo(Event::class); }

    /** Every table this booking holds: its own table plus any joined to it. */
    public function tableIds(): array
    {
        return array_values(array_unique(array_filter(array_merge([(int) $this->table_id], array_map('intval', $this->joined ?? [])))));
    }

    public function uses(int $tableId): bool
    {
        return in_array($tableId, $this->tableIds(), true);
    }

    /** "T3" or "T3 + T4". */
    public function seatName(?\Illuminate\Support\Collection $tables = null): string
    {
        $ids = $this->tableIds();
        if (! $ids) {
            return 'No table';
        }
        $tables ??= Table::whereIn('id', $ids)->get();
        $byId = $tables->keyBy('id');
        return collect($ids)->map(fn ($id) => $byId[$id]->name ?? '?')->implode(' + ');
    }

    public function statusLabel(): string { return self::STATUSES[$this->status] ?? $this->status; }

    public function when(): string
    {
        $loc = app()->getLocale();
        if ($loc !== 'en') {
            // Other languages: their own day and month names, and the 24-hour clock.
            return __(':date at :time', ['date' => $this->starts_at->copy()->locale($loc)->translatedFormat('l j F Y'), 'time' => $this->starts_at->format('H:i')]);
        }
        return $this->starts_at->format(\App\Support\Region::fmt('l j F Y', $this->restaurant)) . ' at ' . $this->starts_at->format('g:ia');
    }

    public function who(): string
    {
        return $this->party == 1 ? __('1 person') : __(':n people', ['n' => $this->party]);
    }

    public function manageUrl(): string
    {
        return route('public.manage', $this->token);
    }

    public function isHolding(): bool
    {
        if ($this->status === 'awaiting_payment') {
            return $this->hold_until && $this->hold_until->gt($this->restaurant->wallNow());
        }
        return in_array($this->status, self::HOLDING, true);
    }

    /** In the restaurant's own currency: the one being shown, or $r. */
    public static function money(int $pence, ?Restaurant $r = null): string
    {
        return \App\Support\Region::money($pence, $r);
    }

    /** "First visit", "2nd visit", "12th visit": counts this visit too. */
    public function visitLabel(): ?string
    {
        if (! $this->guest || in_array($this->source, ['walkin'], true) && ! $this->guest->email && ! $this->guest->phone) {
            return null;
        }
        $n = (int) $this->guest->visits + (in_array($this->status, ['seated', 'completed'], true) ? 0 : 1);
        if ($n <= 1) {
            return 'First visit';
        }
        $suffix = in_array($n % 100, [11, 12, 13], true) ? 'th' : (['th', 'st', 'nd', 'rd'][$n % 10] ?? 'th');
        return $n . $suffix . ' visit';
    }

    /** Minutes since the table was seated (null when not seated). */
    public function seatedMinutes(\DateTimeInterface $now): ?int
    {
        if ($this->status !== 'seated') {
            return null;
        }
        $from = $this->seated_at ? \Carbon\CarbonImmutable::parse($this->seated_at->format('Y-m-d H:i:s'), 'UTC') : $this->starts_at;
        return max(0, (int) floor(($now->getTimestamp() - $from->getTimestamp()) / 60));
    }

    /** Minutes a seated table has run past its booked end time (0 when on time). */
    public function overMinutes(\DateTimeInterface $now): int
    {
        if ($this->status !== 'seated') {
            return 0;
        }
        return max(0, (int) floor(($now->getTimestamp() - $this->ends_at->getTimestamp()) / 60));
    }

    public function menu() { return $this->belongsTo(Menu::class); }
    public function preorders() { return $this->hasMany(Preorder::class)->orderBy('sort')->orderBy('id'); }

    public function preorderUrl(): string { return $this->manageUrl() . '/food'; }

    /** Pre-orders can be changed until 24 hours before (or until the restaurant locks them by starting). */
    public function preorderOpen(): bool
    {
        return $this->menu_id && in_array($this->status, ['confirmed', 'pending', 'awaiting_payment'], true)
            && $this->starts_at->gt($this->restaurant->wallNow()->addHours(24));
    }

    /** Dish counts for the kitchen: [section name => [dish name => count]]. */
    public function preorderCounts(): array
    {
        if (! $this->menu) {
            return [];
        }
        $items = MenuItem::whereIn('menu_section_id', $this->menu->sections->pluck('id'))->pluck('name', 'id');
        $out = [];
        foreach ($this->menu->sections as $sec) {
            foreach ($this->preorders as $p) {
                $id = $p->choices[$sec->id] ?? null;
                if ($id && isset($items[$id])) {
                    $out[$sec->name][$items[$id]] = ($out[$sec->name][$items[$id]] ?? 0) + 1;
                }
            }
        }
        return $out;
    }
}
