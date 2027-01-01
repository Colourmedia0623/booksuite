<?php
// Kiln & Clay Studio (Maker's shop demo): the user's licensed banner photo (tableware on a table in the countryside)
// as the welcome photo and first in the photo library. Safe to run again.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\Restaurant;
use Illuminate\Support\Facades\Storage;
$r = Restaurant::where('slug', 'kiln-clay')->firstOrFail();
$path = "site/{$r->id}/pt-banner-tableware.jpg";
Storage::disk('public')->put($path, file_get_contents(__DIR__ . '/pt/pt-banner-tableware.jpg'));
$s = $r->settings ?? [];
$s['demo_hero'] = array_merge((array) ($s['demo_hero'] ?? []), ['pottery' => $path]);
$s['hero_photos'] = [$path];
$s['site_photos'] = array_values(array_unique(array_merge([$path], (array) ($s['site_photos'] ?? []))));
$s['photo'] = $path;
$r->settings = $s;
$r->save();
echo "{$r->id}: banner set\n";
