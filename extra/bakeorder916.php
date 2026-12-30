<?php
// The bakery demo's shop needs a checkout: shop orders are collected from the counter (pay on collection).
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$r = App\Models\Restaurant::where('slug', 'larkrise-bakery')->firstOrFail();
$f = $r->features ?? [];
$f['on'] = array_values(array_unique(array_merge($f['on'] ?? [], ['ordering'])));
$f['off'] = array_values(array_diff($f['off'] ?? [], ['ordering']));
$r->features = $f;
$hours = [];
foreach ([2, 3, 4, 5, 6] as $d) { $hours[$d] = [['from' => '09:00', 'until' => '15:00']]; }
$hours[7] = [['from' => '09:00', 'until' => '14:00']];
$s = $r->settings ?? [];
$s = array_merge($s, ['ordering_on' => true, 'collection_on' => true, 'delivery_on' => false, 'order_pay' => 'later', 'collection_lead' => 30, 'order_times' => 'own', 'order_interval' => 15, 'order_hours' => $hours, 'order_layout' => 'modern']);
$r->settings = $s;
$r->save();
$r->refresh();
echo 'bakery ordering: ' . (App\Support\SiteBuilder::has($r, 'ordering') ? 'on' : 'off') . '; shop ' . (App\Support\SiteBuilder::has($r, 'shop') ? 'on' : 'off') . "\n";
