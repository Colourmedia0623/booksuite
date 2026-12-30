<?php
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
foreach ([58, 8] as $id) {
    $r = App\Models\Restaurant::find($id);
    foreach (['site_photos', 'hero_photos', 'leisure_photos', 'photo', 'salon_team_photo', 'salon_colour_photo', 'logo'] as $k) {
        echo "$id $k: " . json_encode($r->setting($k)) . "\n";
    }
}
echo implode(' ', array_map('basename', glob('/var/www/booksuite/storage/app/public/spa/*/*') ?: [])) . "\n";
echo json_encode(App\Models\SpaService::where('restaurant_id', 58)->get(['name','category','duration_min','price_pence','needs'])->take(3)) . "\n";
echo json_encode(DB::table('pos_staff')->where('restaurant_id', 58)->get()->first()) . "\n";
echo json_encode(DB::table('spa_resources')->where('restaurant_id', 58)->get()->first()) . "\n";
