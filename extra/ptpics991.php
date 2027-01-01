<?php
// Kiln & Clay Studio (Maker's shop demo): the user's licensed product photos (extra/pt) on the six pieces they show,
// renamed to match the pictures, and each put first in its collection. Safe to run again.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\{Restaurant, MenuItem};
use Illuminate\Support\Facades\{DB, Storage};
$disk = Storage::disk('public');
$r = Restaurant::where('slug', 'kiln-clay')->firstOrFail();
$sw = 'Stoneware, food safe and dishwasher safe. Each one is made by hand, so no two are quite the same.';
// photo => [old name, new name, description, price]
$map = [
    'speckled-stoneware-mug' => ['Everyday mug, speckled white', 'Speckled stoneware mug', 'Our most-loved shape: a cream glaze flecked with iron, with the bare clay showing at the foot. Holds a proper cup of tea. ' . $sw, 2400],
    'terracotta-planter' => ['Terracotta pot on a foot', 'Terracotta planter', 'Thrown in raw red clay, with a gentle waist and a drainage hole. 14cm across.', 3600],
    'ivory-sculptural-vase' => ['Rounded vase', 'Ivory sculptural vase', 'A twisting, hand-shaped vase in a matt ivory glaze. 22cm tall.', 4800],
    'cream-dinner-plate' => ['Dinner plate, 27cm', 'Cream dinner plate, 27cm', 'A soft cream glaze with flecks of iron and a gently raised rim. ' . $sw, 3200],
    'charcoal-incense-holder' => ['Incense holder', 'Charcoal incense holder', 'A long, pebble-shaped tray in matt charcoal to catch the ash.', 1800],
    'sage-ceramic-bowl' => ['Salad bowl', 'Sage serving bowl', 'Wide and shallow, with a wavy rim and a speckled sage-green glaze. ' . $sw, 4800],
];
$done = 0;
foreach ($map as $file => [$old, $new, $desc, $pence]) {
    $it = MenuItem::where('restaurant_id', $r->id)->where('kind', 'product')->whereIn('name', [$old, $new])->first();
    if (! $it) { echo "missing: {$old}\n"; continue; }
    $path = "site/{$r->id}/pt-{$file}.jpg";
    $disk->put($path, file_get_contents(__DIR__ . "/pt/pt-{$file}.jpg"));
    $it->forceFill(['name' => $new, 'description' => $desc, 'price_pence' => $pence, 'photo' => $path])->save();
    // First in its collection.
    foreach (DB::table('collection_items')->where('menu_item_id', $it->id)->pluck('collection_id') as $cid) {
        $order = DB::table('collection_items')->where('collection_id', $cid)->orderBy('sort')->pluck('menu_item_id')->reject(fn ($id) => $id == $it->id)->prepend($it->id)->values();
        foreach ($order as $i => $mid) { DB::table('collection_items')->where('collection_id', $cid)->where('menu_item_id', $mid)->update(['sort' => $i]); }
    }
    $done++;
}
echo "{$r->id}: {$done} products with photos\n";
