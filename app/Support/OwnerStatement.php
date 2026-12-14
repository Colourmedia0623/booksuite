<?php

namespace App\Support;

use App\Models\Stay;
use App\Models\StayOwner;
use Carbon\CarbonImmutable;

/**
 * What an owner has earned: their properties' stays that ended in a period, each with the accommodation price,
 * the agency's commission and the owner's share, and what's been paid to them.
 */
class OwnerStatement
{
    public const COUNTS = ['confirmed', 'checked_in', 'checked_out'];

    public static function for(StayOwner $owner, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $types = $owner->types()->get(['id', 'name', 'commission_pct', 'stay_owner_id']);
        $stays = Stay::whereIn('stay_type_id', $types->pluck('id'))->whereIn('status', self::COUNTS)
            ->where('departure', '>=', $from->format('Y-m-d'))->where('departure', '<=', $to->format('Y-m-d'))
            ->orderBy('departure')->get();
        $rows = $stays->map(function (Stay $s) use ($types, $owner) {
            $t = $types->firstWhere('id', $s->stay_type_id);
            $t?->setRelation('owner', $owner);
            $commission = $s->commission_pence ?? (int) round($s->room_pence * ($t ? $t->commission() : $owner->commission()) / 100);
            return ['stay' => $s, 'property' => $t?->name, 'nights' => (int) $s->arrival->diffInDays($s->departure),
                'room' => (int) $s->room_pence, 'commission' => $commission, 'owner' => (int) $s->room_pence - $commission];
        });
        $paid = $owner->payouts()->where('period_from', '<=', $to->format('Y-m-d'))->where('period_to', '>=', $from->format('Y-m-d'))->get();
        return [
            'rows' => $rows, 'room' => $rows->sum('room'), 'commission' => $rows->sum('commission'), 'owner' => $rows->sum('owner'),
            'payouts' => $paid, 'paid' => (int) $paid->whereNotNull('paid_on')->sum('amount_pence'),
            'upcoming' => Stay::whereIn('stay_type_id', $types->pluck('id'))->whereIn('status', ['confirmed', 'checked_in', 'awaiting_payment'])->where('departure', '>', $to->format('Y-m-d'))->count(),
        ];
    }
}
