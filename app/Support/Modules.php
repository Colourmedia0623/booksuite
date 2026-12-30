<?php

namespace App\Support;

use App\Models\Restaurant;

/**
 * BookSuite is sold as modules. Each module switches on one or more features; the four leisure modules
 * (Spa, Golf, Facilities, Activities) share one calendar engine and each opens its own areas.
 */
class Modules
{
    /** key => [name, what it does, icon, feature keys it covers, leisure areas it opens] */
    public const LIST = [
        'catering' => ['Tables', 'Table bookings, the calendar and floor plan, menus, the till, stock, deposits, reminders, vouchers and reports.', 'utensils',
            ['floor', 'guests', 'export', 'deposits', 'sms', 'waitlist', 'events', 'vouchers', 'reports', 'pos', 'stock', 'boards', 'tips'], []],
        'fulfilment' => ['Fulfilment and takeaway', 'Orders at the table, for collection and for delivery, the self-serve kiosk and the orders board.', 'bag',
            ['ordering', 'delivery', 'kiosk'], []],
        'accommodation' => ['Accommodation', 'Rooms, cottages, apartments, lodges, glamping and pitches: online booking, the front desk, housekeeping and calendar sync.', 'bed',
            ['stays'], []],
        'lets' => ['Holiday lets', 'Holiday cottages and letting agencies: property pages and search, short breaks and seasons, a rates calendar, owners with commission and statements, and widgets for your website.', 'home',
            ['lets'], []],
        'conferencing' => ['Conferencing', 'Conferences, meetings and functions: rooms and layouts, meals and breaks, equipment hire, packages, proposals clients accept and pay online, and event orders for each team.', 'timeline',
            ['functions'], []],
        'weddings' => ['Weddings', 'Weddings from enquiry to the big day: proposals, the couple’s own wedding account, where they arrange their guests, pay on their own timeline, choose add-ons and keep their guest list, checklist and budget, a floor and seating planner, and event orders for each team.', 'heart',
            ['weddings'], []],
        'shop' => ['Shop', 'An online shop apart from your menus: products with sizes and photos, collections, several shops, build-your-own hampers and gift boxes, delivery by post, discount codes and gift vouchers, reviews, inventory, picking and dispatch.', 'gift',
            ['shop'], []],
        'loyalty' => ['Loyalty', 'Loyalty cards with stamps, points or both: printed cards staff scan or stamp, or a card in the guest’s online account. Earned at the till, on online orders and stays, and used at the till.', 'heart',
            ['loyalty'], []],
        'memberships' => ['Memberships', 'Membership plans, card subscriptions and renewals, member prices, and a password-protected account for members and anyone who books.', 'users',
            ['members'], []],
        'spa' => ['Spa, salon and wellness', 'Treatments and therapists, hair and beauty appointments with stylists, wellness classes, the sauna and thermal suite, products used and sold, and online booking.', 'leaf',
            ['spa'], ['spa', 'salon', 'wellness']],
        'golf' => ['Golf', 'Tee times across one or more courses, lessons with your pros, simulators and bays, and online booking.', 'flag',
            ['golf'], ['golf']],
        'facilities' => ['Facilities', 'Swimming pools, tennis, padel and squash courts, archery and shooting, the gym and classes, each with its own calendar.', 'target',
            ['facilities'], ['tennis', 'archery', 'club']],
        'activities' => ['Activities', 'Fishing, bikes, guided walks, paddleboarding and anything else guests can book, with guides and kit.', 'compass',
            ['activities'], ['activities']],
        'packages' => ['Packages', 'Break packages for rooms and stays: dinner, bed and breakfast, spa breaks and more, on cards with what’s included, a price a person and a ribbon, on a packages page and your website, booked or bought as a gift voucher.', 'gift',
            ['packages'], []],
        'website' => ['Website', 'Your own website alongside your booking pages: templates, pages and sections you edit, your photos and menu, booking built in, at your BookSuite address or your own domain.', 'browser',
            ['website'], []],
    ];

    /** Not part of a module: sold on its own. */
    public const EXTRAS = ['assistant'];

    /** The feature that opens each leisure area. */
    public const AREA_FEATURE = ['spa' => 'spa', 'salon' => 'spa', 'wellness' => 'spa', 'golf' => 'golf', 'tennis' => 'facilities', 'archery' => 'facilities', 'club' => 'facilities', 'activities' => 'activities'];

    public const LEISURE = ['spa', 'golf', 'facilities', 'activities'];

    public static function name(string $key): string
    {
        return self::LIST[$key][0] ?? ucfirst($key);
    }

    /** The module a feature belongs to. */
    public static function of(string $feature): ?string
    {
        foreach (self::LIST as $k => $m) {
            if (in_array($feature, $m[3], true)) {
                return $k;
            }
        }
        return null;
    }

    /** A module is on when all of its features are (Tables: unless switched off for a business that doesn't take table bookings). */
    public static function on(Restaurant $r, string $key): bool
    {
        if ($key === 'catering') {
            return $r->takesTables();
        }
        // Holiday lets runs on the accommodation engine; the Accommodation module itself is the rooms side.
        if ($key === 'accommodation') {
            return $r->hasAccommodation();
        }
        return collect(self::LIST[$key][3] ?? [])->every(fn ($f) => $r->allows($f));
    }

    /** Leisure areas this venue's modules allow. */
    public static function areas(Restaurant $r): array
    {
        return array_values(array_filter(array_keys(self::AREA_FEATURE), fn ($a) => $r->allows(self::AREA_FEATURE[$a])));
    }
}
