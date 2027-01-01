<?php
// Kiln & Clay Studio (Maker's shop demo): the user's licensed class photos (extra/pt/cl-*), one on every session of
// its class, and in the template demo's photos (classes section, Classes and About pages, the photo strip). Safe to run again.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\{Restaurant, Event};
use Illuminate\Support\Facades\Storage;
$r = Restaurant::where('slug', 'kiln-clay')->firstOrFail();
$classes = [
    'wheel-throwing-taster' => 'Wheel-throwing taster',
    'beginners-wheel-course' => 'Beginners’ wheel course (six weeks)',
    'glazing-workshop' => 'Glazing workshop',
    'date-night-at-the-wheel' => 'Date night at the wheel',
    'hand-building-planter' => 'Hand-building: make a planter',
    'kids-clay-club' => 'Kids’ clay club (ages 7 to 12)',
];
$paths = []; $n = 0;
foreach ($classes as $file => $title) {
    $path = "site/{$r->id}/cl-{$file}.jpg";
    Storage::disk('public')->put($path, file_get_contents(__DIR__ . "/pt/cl-{$file}.jpg"));
    $paths[] = $path;
    $n += Event::where('restaurant_id', $r->id)->where('title', $title)->update(['photo' => $path]);
}
$s = $r->settings ?? [];
$banner = ((array) ($s['demo_hero'] ?? []))['pottery'] ?? null;
// Order: the classes section, then the photo strip, then the Classes and About pages.
$s['demo_photos'] = array_merge((array) ($s['demo_photos'] ?? []), ['pottery' => array_values(array_filter(array_merge([$banner], $paths)))]);
$s['site_photos'] = array_values(array_unique(array_merge(array_filter([$banner]), $paths, (array) ($s['site_photos'] ?? []))));
$r->settings = $s;
$r->save();
echo "{$r->id}: {$n} class sessions with photos\n";
