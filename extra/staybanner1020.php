<?php
// Demo: Fell & Dale shows its cottages and houses per week, and two places carry a red offer banner. Safe to run again.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\StayType;
$types = StayType::where('restaurant_id', 16)->orderBy('id')->get();
$week = 0;
foreach ($types as $t) {
    if (in_array($t->kind, ['cottage', 'house', 'lodge', 'apartment'], true) && $t->sleeps >= 4) { $t->forceFill(['price_show' => 'week', 'price_from' => true])->save(); $week++; }
}
$flags = [
    ['Save up to £575 on stays booked by 31 Jan 2027', '2027-01-31'],
    ['February half term: 15% off 7-night stays', '2027-02-21'],
];
$picked = $types->where('price_show', 'week')->values();
foreach ($flags as $i => [$text, $until]) {
    if ($t = $picked->get($i * 2)) { $t->forceFill(['banner' => $text, 'banner_until' => $until])->save(); echo "banner: {$t->name}\n"; }
}
echo "{$week} places per week\n";
