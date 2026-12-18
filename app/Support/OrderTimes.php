<?php

namespace App\Support;

use App\Models\ServicePeriod;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Collection and delivery times from the settings form: the mode, the slot length and each day's windows. */
class OrderTimes
{
    public const RULES = [
        'order_times' => 'nullable|in:booking,own', 'order_interval' => 'nullable|in:5,10,15,20,30',
        'order_hours' => 'nullable|array', 'order_hours.*' => 'nullable|array|max:3', 'order_hours.*.*.from' => 'nullable|date_format:H:i', 'order_hours.*.*.until' => 'nullable|date_format:H:i',
        'order_days_ahead' => 'nullable|integer|min:0|max:90', 'order_cutoff' => 'nullable|date_format:H:i',
        'order_closed' => 'nullable|array|max:60', 'order_closed.*.from' => 'nullable|date', 'order_closed.*.until' => 'nullable|date', 'order_closed.*.note' => 'nullable|string|max:80',
    ];

    /** The settings to save. Throws a validation error if "own times" has no day set. */
    public static function fromRequest(Request $request): array
    {
        $d = $request->validate(self::RULES);
        $hours = [];
        foreach (ServicePeriod::DAYS as $day => $label) {
            foreach ((array) ($d['order_hours'][$day] ?? []) as $w) {
                if (! empty($w['from']) && ! empty($w['until']) && $w['until'] > $w['from']) { $hours[$day][] = ['from' => $w['from'], 'until' => $w['until']]; }
            }
        }
        if (($d['order_times'] ?? 'booking') === 'own' && ! $hours) {
            throw ValidationException::withMessages(['order_hours' => 'Add at least one day with collection times, or choose “Same as table bookings”.']);
        }
        // Dates closed for orders: a day or a range, with a note guests see (e.g. "Christmas").
        $closed = [];
        foreach ((array) ($d['order_closed'] ?? []) as $c) {
            if (empty($c['from'])) { continue; }
            $from = substr($c['from'], 0, 10); $until = ! empty($c['until']) ? substr($c['until'], 0, 10) : $from;
            if ($until < $from) { [$from, $until] = [$until, $from]; }
            $closed[] = ['from' => $from, 'until' => $until, 'note' => trim(strip_tags((string) ($c['note'] ?? '')))];
        }
        usort($closed, fn ($a, $b) => strcmp($a['from'], $b['from']));
        $out = ['order_times' => $d['order_times'] ?? 'booking', 'order_interval' => (int) ($d['order_interval'] ?? 15), 'order_hours' => $hours];
        // Only forms that show these fields change them.
        if ($request->has('order_days_ahead')) {
            $out += ['order_days_ahead' => (int) ($d['order_days_ahead'] ?? 0), 'order_cutoff' => (string) ($d['order_cutoff'] ?? ''), 'order_closed_dates' => $closed];
        }
        return $out;
    }
}
