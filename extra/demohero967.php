<?php
// Gives each restaurant template's demo its own banner: a different wide photo from the demo business's own library.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\Restaurant;
use App\Support\SiteBuilder;
$plan = [17 => ['brasserie', 'grand', 'classic', 'patio', 'patiofine', 'seafood', 'steakhouse', 'sushi', 'pub', 'casual', 'elegant'], 62 => ['teahouse', 'patisserie', 'coffee'], 61 => ['pizzeria']];
foreach ($plan as $id => $keys) {
    $r = Restaurant::find($id);
    if (! $r) { continue; }
    $wide = [];
    foreach (array_column(SiteBuilder::library($r), 'path') as $p) {
        $f = storage_path('app/public/' . $p);
        $sz = is_file($f) ? @getimagesize($f) : false;
        if ($sz && $sz[0] >= 600 && $sz[0] >= $sz[1]) { $wide[$p] = $sz[0] * 10 + (str_contains($p, "hero") ? 5 : 0); }
    }
    arsort($wide);
    $wide = array_keys($wide);
    echo "$id: " . count($wide) . " wide photos\n";
    if (! $wide) { continue; }
    $s = $r->settings ?? [];
    $dh = (array) ($s['demo_hero'] ?? []);
    foreach ($keys as $i => $k) {
        if (! isset($dh[$k])) { $dh[$k] = $wide[$i % count($wide)]; echo "  $k => {$dh[$k]}\n"; }
    }
    $s['demo_hero'] = $dh;
    $r->settings = $s;
    $r->save();
}
