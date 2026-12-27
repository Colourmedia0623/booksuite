<?php

namespace App\Support;

use App\Models\Restaurant;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Notes which nights changed, so the next minute's update sends only those to the booking sites. Nothing happens for businesses not on Channex. */
class ChannexDirty
{
    private static array $on = [];

    public static function mark(?int $restaurantId, ?int $typeId, $from, $to): void
    {
        if (! $restaurantId || ! Channex::ready()) {
            return;
        }
        self::$on[$restaurantId] ??= Channex::on(Restaurant::find($restaurantId));
        if (! self::$on[$restaurantId]) {
            return;
        }
        $f = CarbonImmutable::parse($from);
        $t = CarbonImmutable::parse($to);
        if ($t->lt($f)) {
            $t = $f;
        }
        DB::table('channex_dirty')->insert(['restaurant_id' => $restaurantId, 'stay_type_id' => $typeId, 'date_from' => $f->format('Y-m-d'), 'date_to' => $t->format('Y-m-d'), 'created_at' => now()]);
    }

    /** All dates ahead for a type (its prices, rules or rooms changed). */
    public static function type(?int $restaurantId, ?int $typeId): void
    {
        self::mark($restaurantId, $typeId, CarbonImmutable::today(), CarbonImmutable::today()->addDays(499));
    }

    public static function forget(): void
    {
        self::$on = [];
    }
}
