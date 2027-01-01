<?php
// Coffee photos (licensed): the Coffee house demo (Larkrise) gets the latte-art photo as its banner and photos in place
// of its drawn product pictures; the Casual café demo (Saffron & Ember) gets the barista photo as its banner.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\{Restaurant, MenuItem};
use Illuminate\Support\Facades\Storage;
$disk = Storage::disk('public');
$put = function (Restaurant $r) use ($disk) {
    $paths = [];
    foreach (glob(__DIR__ . '/cf/*.jpg') as $f) { $p = "site/{$r->id}/" . basename($f); $disk->put($p, file_get_contents($f)); $paths[basename($f, '.jpg')] = $p; }
    $s = $r->settings ?? [];
    $s['site_photos'] = array_values(array_unique(array_merge(array_values($paths), (array) ($s['site_photos'] ?? []))));
    $r->settings = $s;
    return $paths;
};
$l = Restaurant::where('slug', 'larkrise-bakery')->first();
if ($l) {
    $p = $put($l);
    $s = $l->settings; $dh = (array) ($s['demo_hero'] ?? []); $dh['coffee'] = $p['cf-2209548258']; $s['demo_hero'] = $dh; $l->settings = $s; $l->save();
    // Drawn product pictures -> the licensed photos (copied to Larkrise's folder by bd970).
    foreach (['shop-sourdough' => '204599442', 'shop-baguettes' => '1431244927', 'shop-croissants' => '136693338', 'shop-chocolate-cake' => '265573268', 'shop-cupcakes' => '176331484'] as $old => $id) {
        $new = "site/{$l->id}/bk-{$id}.jpg";
        if ($disk->exists($new)) { echo $old . ': ' . MenuItem::where('restaurant_id', $l->id)->where('photo', 'like', "%/{$old}.%")->update(['photo' => $new]) . "\n"; }
    }
}
$e = Restaurant::find(17);
if ($e) {
    $p = $put($e);
    $s = $e->settings; $dh = (array) ($s['demo_hero'] ?? []); $dh['casual'] = $p['cf-143147570']; $s['demo_hero'] = $dh; $e->settings = $s; $e->save();
}
echo "coffee photos done\n";
