<?php
// Kiln & Clay Studio (Maker's shop demo): the user's second set of licensed product photos (extra/pt), each on the piece
// it shows, renamed to match the picture. Safe to run again.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\{Restaurant, MenuItem};
use Illuminate\Support\Facades\Storage;
$r = Restaurant::where('slug', 'kiln-clay')->firstOrFail();
$sw = 'Stoneware, food safe and dishwasher safe. Each one is made by hand, so no two are quite the same.';
// photo => [old name, new name, description, price]
$map = [
    'black-oil-burner' => ['Ring cone', 'Charcoal oil burner', 'A tea-light oil burner in matt charcoal: a few drops of oil in the dish, a candle underneath.', 2200],
    'blue-bud-vase' => ['Bud vase', 'Blue bud vase', 'A narrow-necked vase for a single stem, in a blue glaze that breaks to stone at the shoulder. 15cm tall.', 2200],
    'blue-espresso-cup' => ['Espresso cup and saucer', 'Blue espresso cup', 'A small, chunky cup in a deep blue glaze, with the bare clay at the foot.' . $sw, 1800],
    'brown-catchall-dish' => ['Trinket dish', 'Amber catch-all dish', 'A shallow tray in a glossy amber glaze, for keys, rings and everything by the door.', 1600],
    'cream-ribbed-planter' => ['Ridged planter', 'Cream ribbed planter', 'Fluted sides in a matt cream glaze, with a drainage hole. 12cm across.', 2400],
    'olive-serving-platter' => ['Oval serving dish', 'Olive oval platter', 'A long, organic platter in a glossy olive glaze. 36cm long.' . $sw, 4400],
    'pink-side-plate' => ['Side plate, 21cm', 'Pink side plate, 21cm', 'A soft dusky pink glaze with a wavy rim.' . $sw, 2400],
    'rust-breakfast-bowl' => ['Sunset glaze bowl', 'Rust glaze bowl', 'A deep bowl in a rust glaze that runs and pools over the outside.' . $sw, 3200],
    'rustic-water-jug' => ['Napkin holder', 'Rustic water jug', 'A round-bellied jug in a honey glaze that runs at the rim. Holds a litre.', 3800],
    'sage-tumbler' => ['Handleless tumbler', 'Sage fluted tumbler', 'A tall tumbler with twisted flutes, in a sage-green glaze.' . $sw, 2200],
    'speckled-lidded-jar' => ['Jewellery bowl', 'Speckled lidded jar', 'A fluted jar with a knobbed lid, for sugar, coffee or treasures.', 3400],
    'white-egg-cup' => ['Dip bowls, set of four', 'Fluted egg cups, set of two', 'Two egg cups on a foot, with fluted sides in a speckled white glaze.' . $sw, 2400],
];
$n = 0;
foreach ($map as $file => [$old, $new, $desc, $pence]) {
    $it = MenuItem::where('restaurant_id', $r->id)->where('kind', 'product')->whereIn('name', [$old, $new])->first();
    if (! $it) { echo "missing: {$old}\n"; continue; }
    $path = "site/{$r->id}/pt-{$file}.jpg";
    Storage::disk('public')->put($path, file_get_contents(__DIR__ . "/pt/pt-{$file}.jpg"));
    $it->forceFill(['name' => $new, 'description' => $desc, 'price_pence' => $pence, 'photo' => $path])->save();
    $n++;
}
echo "{$r->id}: {$n} products from set 2; " . MenuItem::where('restaurant_id', $r->id)->where('kind', 'product')->whereNotNull('photo')->count() . " of " . MenuItem::where('restaurant_id', $r->id)->where('kind', 'product')->count() . " with photos\n";
