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
