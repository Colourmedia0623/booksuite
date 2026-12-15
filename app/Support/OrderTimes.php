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
        return ['order_times' => $d['order_times'] ?? 'booking', 'order_interval' => (int) ($d['order_interval'] ?? 15), 'order_hours' => $hours];
    }
}
