<?php
// Kiln & Clay Studio (Maker's shop demo): the six licensed product photos also on similar pieces whose names and
// descriptions fit each picture, so more of the shop has photos. Safe to run again.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\{Restaurant, MenuItem};
use Illuminate\Support\Facades\Storage;
$r = Restaurant::where('slug', 'kiln-clay')->firstOrFail();
$map = [
    'speckled-stoneware-mug' => ['Tall latte mug', 'Stacking mugs, set of two', 'Espresso cup and saucer'],
    'terracotta-planter' => ['Small succulent pot', 'Herb pots, set of three', 'Tall floor planter', 'Hanging planter'],
    'ivory-sculptural-vase' => ['Bud vase'],
    'cream-dinner-plate' => ['Side plate, 21cm', 'Dessert plate', 'Pasta plate'],
    'charcoal-incense-holder' => ['Trinket dish', 'Soap dish'],
    'sage-ceramic-bowl' => ['Breakfast bowl', 'Large serving bowl'],
];
$n = 0;
foreach ($map as $file => $names) {
    $path = "site/{$r->id}/pt-{$file}.jpg";
    if (! Storage::disk('public')->exists($path)) { echo "missing photo {$path}\n"; continue; }
    foreach ($names as $name) {
        $n += MenuItem::where('restaurant_id', $r->id)->where('kind', 'product')->where('name', $name)->update(['photo' => $path]);
    }
}
echo "{$r->id}: {$n} more products with photos; " . MenuItem::where('restaurant_id', $r->id)->where('kind', 'product')->whereNotNull('photo')->count() . " in all\n";
