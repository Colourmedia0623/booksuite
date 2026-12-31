<?php
// The licensed Adobe Stock pool photo (317567259) as the banner of the Wellness demo (Still Water Beauty).
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$r = App\Models\Restaurant::where('slug', 'still-water-beauty')->firstOrFail();
$to = 'site/' . $r->id . '/hero-pool-317567259.jpg';
Illuminate\Support\Facades\Storage::disk('public')->put($to, file_get_contents(__DIR__ . '/spahero/hero-pool-317567259.jpg'));
$s = $r->settings ?? [];
echo 'hero before: ' . json_encode($s['hero_photos'] ?? []) . "\n";
$s['hero_photos'] = [$to];
$s['site_photos'] = array_values(array_unique(array_merge([$to], (array) ($s['site_photos'] ?? []))));
$r->settings = $s;
$r->save();
echo 'hero now: ' . json_encode($r->fresh()->setting('hero_photos')) . "\n";
