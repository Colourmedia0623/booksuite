<?php
// Licensed photos for the bakery (Larkrise, 62) and the deli (Moss & Rind, 23): added to each photo library;
// the bakery's templates each get their own demo banner, and the deli gets banner photos if it has none of its own.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\Restaurant;
use Illuminate\Support\Facades\Storage;
$disk = Storage::disk('public');
$put = function (Restaurant $r, string $dir) use ($disk) {
    $paths = [];
    foreach (glob(__DIR__ . "/$dir/*.jpg") as $f) {
        $p = "site/{$r->id}/" . basename($f);
        $disk->put($p, file_get_contents($f));
        $paths[basename($f, '.jpg')] = $p;
    }
    return $paths;
};
$b = Restaurant::find(62);
if ($b && glob(__DIR__ . '/bk/*.jpg')) {
    $paths = $put($b, 'bk');
    $s = $b->settings ?? [];
    $s['site_photos'] = array_values(array_unique(array_merge(array_values($paths), (array) ($s['site_photos'] ?? []))));
    $dh = (array) ($s['demo_hero'] ?? []);
    foreach (['bakery' => '82223602', 'patisserie' => '688068113', 'teahouse' => '42186402', 'coffee' => '111414411'] as $t => $id) { $dh[$t] = $paths['bk-' . $id]; }
    $s['demo_hero'] = $dh;
    $b->settings = $s; $b->save();
    echo "62 {$b->name}: " . count($paths) . " photos\n";
}
$d = Restaurant::find(23);
if ($d && glob(__DIR__ . '/dl/*.jpg')) {
    echo "23 is {$d->name}\n";
    $paths = $put($d, 'dl');
    $s = $d->settings ?? [];
    $s['site_photos'] = array_values(array_unique(array_merge(array_values($paths), (array) ($s['site_photos'] ?? []))));
    if (! array_filter((array) ($s['hero_photos'] ?? []))) { $s['hero_photos'] = [$paths['dl-182851432'], $paths['dl-230680428'], $paths['dl-96366374']]; echo "  banner set\n"; }
    $d->settings = $s; $d->save();
    echo "23: " . count($paths) . " photos\n";
}
