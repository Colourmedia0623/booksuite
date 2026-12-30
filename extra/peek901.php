<?php
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$db = Illuminate\Support\Facades\DB::connection();
$out = [];
foreach ($db->select("SELECT TABLE_NAME t FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME = 'restaurant_id'") as $x) {
    $n = $db->table($x->t)->where('restaurant_id', 58)->count();
    if ($n) $out[] = $x->t . '=' . $n;
}
echo implode(' ', $out) . "\n";
$r = App\Models\Restaurant::find(58);
echo 'areas ' . json_encode(App\Support\Leisure::enabled($r)) . ' cats ' . App\Models\SpaService::where('restaurant_id', 58)->pluck('category')->unique()->implode('|') . "\n";
echo 'settings keys ' . implode(',', array_keys($r->settings ?? [])) . "\n";
