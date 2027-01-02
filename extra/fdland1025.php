<?php
// Fell & Dale Cottages (Cottage and Bold demos): the user's licensed Lake District photos as the scenery photos, used
// for the home page banner and big photo sections and a banner on every page. Safe to run again.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\Restaurant;
use Illuminate\Support\Facades\Storage;
$r = Restaurant::findOrFail(16);
$names = ['sheep-by-the-lake', 'lake-view-from-the-fell', 'rowing-boats-on-the-shore', 'still-lake-at-dawn', 'valley-and-reservoir', 'slate-hut-above-the-valley', 'autumn-mist-over-the-lake'];
$paths = [];
foreach ($names as $n) {
    $path = "site/{$r->id}/land-{$n}.jpg";
    Storage::disk('public')->put($path, file_get_contents(__DIR__ . "/fd/land-{$n}.jpg"));
    $paths[] = $path;
}
$s = $r->settings ?? [];
$s['scenery_photos'] = $paths;
$s['site_photos'] = array_values(array_unique(array_merge((array) ($s['site_photos'] ?? []), $paths)));
$s['demo_hero'] = array_merge((array) ($s['demo_hero'] ?? []), ['cottage' => $paths[0], 'bold' => $paths[1]]);
$r->settings = $s;
$r->save();
echo count($paths) . " scenery photos set\n";
