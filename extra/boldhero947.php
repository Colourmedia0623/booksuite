<?php
// The licensed Adobe Stock lakeside cabin photo (2108489300) as the banner of the Bold template's demo only.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$r = App\Http\Controllers\Public\VenueSiteController::demoVenue('bold');
$to = 'site/' . $r->id . '/hero-lake-cabin-2108489300.jpg';
Illuminate\Support\Facades\Storage::disk('public')->put($to, file_get_contents(__DIR__ . '/boldhero/hero-lake-cabin-2108489300.jpg'));
$s = $r->settings ?? [];
$s['demo_hero'] = array_merge((array) ($s['demo_hero'] ?? []), ['bold' => $to]);
$r->settings = $s;
$r->save();
echo 'bold demo is ' . $r->id . ' ' . $r->name . '; demo_hero ' . json_encode($r->fresh()->setting('demo_hero')) . "\n";
