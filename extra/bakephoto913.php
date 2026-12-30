<?php
// The bakery demo's photos (licensed, supplied by the user): the welcome slides and the photos on the home page.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\Storage;
$r = App\Models\Restaurant::where('slug', 'larkrise-bakery')->firstOrFail();
$disk = Storage::disk('public');
$paths = [];
foreach (glob(__DIR__ . '/bakephoto/*.webp') as $f) {
    $to = 'site/' . $r->id . '/' . basename($f);
    $disk->put($to, file_get_contents($f));
    $paths[basename($f, '.webp')] = $to;
}
$s = $r->settings ?? [];
$s['hero_photos'] = [$paths['hero-bakery-rack'], $paths['hero-bakery-counter']];
$s['site_photos'] = array_values(array_unique(array_merge(array_values($paths), (array) ($s['site_photos'] ?? []))));
$r->settings = $s;
$r->save();
echo 'bakery photos: ' . implode(', ', array_values($paths)) . "\n";
