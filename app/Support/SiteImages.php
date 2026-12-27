<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/** Photo spots on the booksuite.co.uk website. Upload them in Admin → Website images. */
class SiteImages
{
    /** key => [where it shows, what to use, suggested size] */
    public const SLOTS = [
        'home-hero' => ['Home: top of the page', 'A busy, warm dining room or a host greeting guests', '1600 × 1100'],
        'home-collage-1' => ['Home: “One place” collage, large', 'Staff at the host stand with a tablet', '1000 × 1200'],
        'home-collage-2' => ['Home: “One place” collage, small', 'A plated dish or a table set for dinner', '800 × 800'],
        'home-guests' => ['Home: Guests section', 'Guests laughing at a table', '1200 × 900'],
        'home-operations' => ['Home: Operations section', 'A team member seating guests or the pass in the kitchen', '1200 × 900'],
        'home-growth' => ['Home: Growth section', 'A full room on a weekend night', '1200 × 900'],
        'home-cta' => ['Home: bottom of the page', 'A wide shot of a restaurant exterior or bar', '1800 × 900'],
        'guests-hero' => ['Guests page: top', 'A guest booking on their phone', '1400 × 1000'],
        'operations-hero' => ['Operations page: top', 'A host looking at a tablet at the door', '1400 × 1000'],
        'growth-hero' => ['Growth page: top', 'A happy table raising glasses', '1400 × 1000'],
        'who-its-for' => ['Who it’s for page: top', 'A busy café counter or bar', '1800 × 770'],
        'operations-till' => ['Operations page: the till', 'Staff using a tablet at the counter', '1200 × 900'],
        'growth-events' => ['Growth page: vouchers and events', 'A buffet, set menu or event table', '1200 × 900'],
        'banner-features' => ['Banner: Features page', 'A wide dining room or bar', '2000 × 800'],
        'banner-pricing' => ['Banner: Pricing page', 'A wide shot of food or a table', '2000 × 800'],
        'banner-help' => ['Banner: Help page', 'Staff at the counter', '2000 × 800'],
        'banner-contact' => ['Banner: Contact page', 'A friendly host or team member', '2000 × 800'],
        'banner-gdg' => ['Banner: Green Dining Guide page', 'Plant-based food', '2000 × 800'],
        'self-serve' => ['Feature page: self-serve ordering', 'A guest ordering at a screen or by QR code', '1600 × 1140'],
        'about' => ['About page', 'Your team, or a restaurant you work with', '1400 × 900'],
        // The new site: the moving strip on the home page (tall), who it's for, modules and marketing (wide).
        'strip-1' => ['Home strip 1', 'A hotel bedroom, made up and light', '900 × 1000'],
        'strip-2' => ['Home strip 2', 'A restaurant dining room in service', '900 × 1000'],
        'strip-3' => ['Home strip 3', 'A spa treatment room or relaxation area', '900 × 1000'],
        'strip-4' => ['Home strip 4', 'A golf course', '900 × 1000'],
        'strip-5' => ['Home strip 5', 'A wedding or conference room set up', '900 × 1000'],
        'strip-6' => ['Home strip 6', 'A cottage, B&B or lodge from outside', '900 × 1000'],
        'sector-restaurants' => ['Who it’s for: restaurants', 'A restaurant or pub interior', '1400 × 900'],
        'sector-cafes' => ['Who it’s for: cafés', 'A café counter or coffee being made', '1400 × 900'],
        'sector-takeaways' => ['Who it’s for: takeaways', 'A takeaway counter or a bag of food ready to collect', '1400 × 900'],
        'sector-delis' => ['Who it’s for: delis', 'A deli counter with cheese and charcuterie', '1400 × 900'],
        'sector-farm-shops' => ['Who it’s for: farm shops', 'A farm shop with fresh produce', '1400 × 900'],
        'sector-hotels' => ['Who it’s for: hotels', 'A hotel lobby or reception', '1400 × 900'],
        'sector-wedding-venues' => ['Who it’s for: wedding venues', 'A ceremony room or wedding table set for dinner', '1400 × 900'],
        'sector-accommodation' => ['Who it’s for: B&Bs and accommodation', 'A B&B or holiday cottage', '1400 × 900'],
        'sector-leisure' => ['Who it’s for: spas and golf clubs', 'A clubhouse, pool or spa', '1400 × 900'],
        'sector-salons' => ['Who it’s for: hair and beauty salons', 'A stylist with a client, or a salon interior', '1400 × 900'],
        'sector-leisure-centres' => ['Who it’s for: pools and leisure centres', 'A swimming pool or a class in a studio', '1400 × 900'],
        'sector-conference-venues' => ['Who it’s for: conference venues', 'A meeting room or conference set up', '1400 × 900'],
        'home-weekend' => ['Home: a weekend away', 'Guests arriving at a country hotel, or relaxing', '2000 × 900'],
        'module-tables' => ['Module page: Tables', 'A table set for dinner, or a host greeting guests', '1600 × 1100'],
        'module-fulfilment' => ['Module page: Fulfilment', 'A takeaway handed over, or ordering by QR code', '1600 × 1100'],
        'module-accommodation' => ['Module page: Accommodation', 'A hotel room or cottage interior', '1600 × 1100'],
        'module-lets' => ['Module page: Holiday lets', 'A holiday cottage, cabin or lodge from outside', '1600 × 1100'],
        'module-shop' => ['Module page: Shop', 'Products on a shelf, or an order being packed', '1600 × 1100'],
        'module-conferencing' => ['Module page: Conferencing', 'A meeting room or conference set up', '1600 × 1100'],
        'module-weddings' => ['Module page: Weddings', 'A wedding breakfast, bouquet or reception room', '1600 × 1100'],
        'module-loyalty' => ['Module page: Loyalty', 'A coffee and a stamp card on a café counter', '1600 × 1100'],
        'module-memberships' => ['Module page: Memberships', 'A member at the gym, pool or spa reception', '1600 × 1100'],
        'module-spa' => ['Module page: Spa', 'A treatment in progress', '1600 × 1100'],
        'module-golf' => ['Module page: Golf', 'A golfer teeing off, or a clubhouse view', '1600 × 1100'],
        'module-facilities' => ['Module page: Facilities', 'A tennis or padel court, gym or pool', '1600 × 1100'],
        'module-activities' => ['Module page: Activities', 'Paddleboarding, walks, bikes or fishing', '1600 × 1100'],
        'marketing' => ['Guest marketing page', 'Someone reading an email on their phone, or a dinner toast', '1600 × 1100'],
    ];

    private static ?array $files = null;

    public static function url(string $key): ?string
    {
        self::$files ??= collect(Storage::disk('public')->files('site'))->mapWithKeys(fn ($f) => [pathinfo($f, PATHINFO_FILENAME) => $f])->all();
        $f = self::$files[$key] ?? null;
        return $f ? url(Storage::disk('public')->url($f)) . '?v=' . Storage::disk('public')->lastModified($f) : null;
    }

    /** CSS for a page banner: this slot's photo, or a fallback slot's until one is added. */
    public static function banner(?string $key, ?string $fallback = null): string
    {
        $u = ($key ? self::url($key) : null) ?? ($fallback ? self::url($fallback) : null);
        return $u ? "--bn: url('" . e($u) . "')" : '';
    }

    public static function forget(): void
    {
        self::$files = null;
    }
}
