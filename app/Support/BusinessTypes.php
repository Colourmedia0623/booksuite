<?php

namespace App\Support;

use App\Models\Restaurant;
use App\Services\Setup;

/**
 * "What type of business are you?" at sign-up. Each type starts with its own modules switched on, the others off,
 * so a new business sees only what it uses. Any module can be added later under Settings, Modules.
 */
class BusinessTypes
{
    /** key => [name, examples, modules, calendar areas to start with] (module keys from Modules::LIST, areas from Leisure::AREAS) */
    public const TYPES = [
        'restaurant' => ['Restaurant, café or pub', 'Table bookings, menus and the till', ['catering', 'fulfilment']],
        'takeaway' => ['Takeaway', 'Orders for collection and delivery', ['fulfilment']],
        'hotel' => ['Hotel', 'Rooms, plus a restaurant or bar', ['accommodation', 'catering', 'fulfilment']],
        'bandb' => ['B&B, inn or guest house', 'Rooms booked direct', ['accommodation']],
        'cottages' => ['Holiday cottages or lets', 'Cottages, lodges, glamping or a letting agency', ['lets']],
        'venue' => ['Wedding or events venue', 'Weddings, conferences and private events', ['weddings', 'conferencing']],
        'spa' => ['Spa or wellness', 'Treatments, classes, sauna and cold plunge', ['spa'], ['spa', 'wellness']],
        'salon' => ['Hair or beauty salon', 'Appointments with your stylists', ['spa'], ['salon']],
        'pool' => ['Swimming pool or leisure centre', 'Swims, lessons, the gym and classes', ['facilities'], ['club']],
        'golf' => ['Golf club', 'Tee times, lessons and members', ['golf', 'memberships'], ['golf']],
        'leisure' => ['Courts or activities', 'Tennis, padel, hire and outdoor activities', ['facilities', 'activities'], ['tennis', 'activities']],
        'shop' => ['Shop or farm shop', 'An online shop with collection and delivery', ['shop']],
    ];

    public static function keys(): array
    {
        return array_keys(self::TYPES);
    }

    /** Switch on the type's modules and off the rest, and set up what it needs to start. */
    public static function apply(Restaurant $r, string $type): void
    {
        $want = self::TYPES[$type][2] ?? self::TYPES['restaurant'][2];
        $f = $r->features ?? [];
        $on = (array) ($f['on'] ?? []);
        $off = (array) ($f['off'] ?? []);
        foreach (Modules::LIST as $key => $m) {
            if ($key === 'catering') {
                continue;   // Tables is switched off with a setting, so the shared parts (till, vouchers, reports) stay
            }
            // As switching a module on or off under Settings, Modules: add-ons chosen here are charged at checkout.
            if (in_array($key, $want, true)) {
                $on = array_merge($on, $m[3]);
                $off = array_diff($off, $m[3]);
            } else {
                $off = array_merge($off, $m[3]);
                $on = array_diff($on, $m[3]);
            }
        }
        $r->features = array_merge($f, ['on' => array_values(array_unique($on)), 'off' => array_values(array_unique($off)), 'by' => 'sign-up', 'at' => now()->toIso8601String()]);
        $settings = ['business_type' => $type];
        if (! in_array('catering', $want, true)) {
            $settings['tables_off'] = true;
        }
        if (in_array('lets', $want, true)) {
            $settings['stays_index'] = 'properties';   // a letting agency: property search, not hotel rooms
        }
        $r->settings = array_merge($r->settings ?? [], $settings);
        $r->save();
        if (in_array('catering', $want, true)) {
            app(Setup::class)->starter($r);   // a sample room of tables and opening hours to start from
        }
        // Calendar areas (the spa, a salon, the pool…), each with a starting set of services to change.
        if ($areas = self::TYPES[$type][3] ?? null) {
            $r->settings = array_merge($r->settings ?? [], ['leisure_areas' => $areas]);
            $r->save();
            foreach ($areas as $a) {
                LeisureStarter::make($r, $a);
            }
        }
    }

    /** Where a new business goes first, and what it's told. [url, message] */
    public static function welcome(Restaurant $r): array
    {
        if ($r->takesTables()) {
            return [route('app.floor.edit', $r), 'Welcome to BookSuite! We’ve set up a sample room with a few tables: drag them where they belong, then set your opening hours.'];
        }
        return [route('app.setup', $r), 'Welcome to BookSuite! Work through your set-up guide and you’ll be taking bookings today. Moving from another system? Bring your guests and bookings across under Settings, Move to BookSuite.'];
    }
}
