<?php
// Give the three newest demos their own made-up addresses, instead of the one copied from Saffron & Ember.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$new = [
    'still-water-beauty' => ['3 Kirkgate Yard', 'Cockermouth', 'CA13 9PJ'],
    'stokehold-pizza' => ['18 Foundry Row', 'Workington', 'CA14 2BD'],
    'larkrise-bakery' => ['5 Market Steps', 'Keswick', 'CA12 5JB'],
];
foreach ($new as $slug => [$a, $t, $p]) {
    $r = App\Models\Restaurant::where('slug', $slug)->first();
    if (! $r) { echo "$slug missing\n"; continue; }
    echo $slug . ': ' . $r->address . ', ' . $r->town . ' ' . $r->postcode;
    $r->address = $a; $r->town = $t; $r->postcode = $p;
    $r->save();
    echo ' -> ' . $r->address . ', ' . $r->town . ' ' . $r->postcode . "\n";
}
// Check for other places the old address was copied (settings or site text).
foreach (array_keys($new) as $slug) {
    $r = App\Models\Restaurant::where('slug', $slug)->first();
    $blob = json_encode([$r->settings, $r->site ?? null]);
    echo $slug . ' still mentions Middlegat: ' . (stripos($blob, 'Middlegat') !== false ? 'yes' : 'no') . "\n";
}
