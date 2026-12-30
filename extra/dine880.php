<?php
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$r = App\Models\Restaurant::find(16);
$s = $r->settings ?? []; $s['stays_dining'] = false; $r->settings = $s; $r->save();
echo 'dining offer: ' . (app(App\Services\StayDining::class)->offersTables($r->fresh()) ? 'on' : 'off') . "\n";
