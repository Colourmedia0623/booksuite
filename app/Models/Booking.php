<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    protected $guarded = ['id'];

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

    public const SOURCES = ['online' => 'Online', 'widget' => 'Website', 'gdg' => 'Green Dining Guide', 'phone' => 'Phone', 'walkin' => 'Walk-in'];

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
        return $this->starts_at->format('l j F Y') . ' at ' . $this->starts_at->format('g:ia');
    }

    public function who(): string
    {
        return $this->party . ' ' . ($this->party == 1 ? 'person' : 'people');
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

    public static function money(int $pence): string
    {
        return '£' . number_format($pence / 100, $pence % 100 ? 2 : 0);
    }
}
