<?php
// The takeaway demo's welcome slides: three licensed Adobe Stock pizza photos (supplied by the user).
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\Storage;
$r = App\Models\Restaurant::where('slug', 'stokehold-pizza')->firstOrFail();
$disk = Storage::disk('public');
$order = ['317812346', '309679592', '229732806'];
$paths = [];
foreach ($order as $id) {
    $f = __DIR__ . "/stock/hero-stock-$id.webp";
    $to = 'site/' . $r->id . "/hero-stock-$id.webp";
    $disk->put($to, file_get_contents($f));
    $paths[] = $to;
}
$band = 'site/' . $r->id . '/band-stock-244352425.webp';
$disk->put($band, file_get_contents(__DIR__ . '/stock/band-stock-244352425.webp'));
$paths2 = array_merge($paths, [$band]);
$s = $r->settings ?? [];
$s['hero_photos'] = $paths;
$s['site_photos'] = array_values(array_unique(array_merge($paths2, (array) ($s['site_photos'] ?? []))));
$r->settings = $s;
$r->save();
echo 'takeaway hero: ' . implode(', ', $paths) . "\n";
