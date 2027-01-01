<?php
// Saffron & Ember (17): the licensed fine-dining photos go into its photo library, and each restaurant template's demo gets its own banner.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\Restaurant;
use Illuminate\Support\Facades\Storage;
$r = Restaurant::findOrFail(17);
$disk = Storage::disk('public');
$paths = [];
foreach (glob(__DIR__ . '/fd/fd-*.jpg') as $f) {
    $p = 'site/17/' . basename($f);
    $disk->put($p, file_get_contents($f));
    $paths[basename($f, '.jpg')] = $p;
}
$s = $r->settings ?? [];
$s['site_photos'] = array_values(array_unique(array_merge(array_values($paths), (array) ($s['site_photos'] ?? []))));
$map = ['brasserie' => '1658534319', 'grand' => '1283527131', 'classic' => '218231188', 'patio' => '560201015', 'patiofine' => '189410501',
    'seafood' => '2008642490', 'steakhouse' => '70247724', 'sushi' => '426769597', 'pub' => '1659573638', 'casual' => '1780938315', 'elegant' => '1785549098'];
$dh = (array) ($s['demo_hero'] ?? []);
foreach ($map as $t => $id) { $dh[$t] = $paths['fd-' . $id]; }
$s['demo_hero'] = $dh;
$r->settings = $s;
$r->save();
echo count($paths) . " photos, " . count($map) . " banners\n";
