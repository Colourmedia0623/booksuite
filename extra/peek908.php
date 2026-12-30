<?php
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
foreach ([17, 57, 8] as $id) {
    $r = App\Models\Restaurant::find($id);
    $s = collect($r->settings ?? [])->filter(fn ($v, $k) => preg_match('/^(collection|delivery|order|tables_off|takeaway|leisure_areas|stays_on)/', $k));
    echo "$id {$r->name} plan=" . ($r->plan ?? '-') . ' ' . json_encode($s) . ' menus=' . $r->menus()->count() . ' items=' . App\Models\MenuItem::where('restaurant_id', $id)->count() . ' photos=' . App\Models\MenuItem::where('restaurant_id', $id)->whereNotNull('photo')->count() . ' ordering=' . (App\Support\SiteBuilder::has($r, 'ordering') ? 'y' : 'n') . "\n";
}
echo implode(',', array_keys(App\Models\Restaurant::find(57)->getAttributes())) . "\n";
