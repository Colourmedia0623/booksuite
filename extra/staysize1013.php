<?php
// Demo places to stay: a size in m² for each (only where none is set), so the website cards show guests and size.
// Rooms from about 20 m², huts and pods small, cottages and houses by how many they sleep. Safe to run again.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\StayType;
$n = 0;
foreach (StayType::whereIn('restaurant_id', [8, 16, 30, 59])->whereNull('size_m2')->get() as $t) {
    $name = strtolower($t->name . ' ' . $t->kind);
    $size = match (true) {
        str_contains($name, 'hut') || str_contains($name, 'pod') || str_contains($name, 'shepherd') => 10 + 2 * $t->sleeps,
        str_contains($name, 'tent') || str_contains($name, 'yurt') || str_contains($name, 'glamp') => 12 + 4 * $t->sleeps,
        $t->kind === 'room' || str_contains($name, 'room') || str_contains($name, 'suite') => (str_contains($name, 'suite') ? 38 : 18 + 3 * $t->sleeps),
        default => 30 + 18 * $t->sleeps,
    };
    $t->forceFill(['size_m2' => $size])->save();
    $n++;
}
echo "{$n} places given a size\n";
