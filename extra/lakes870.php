<?php
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$disk = Illuminate\Support\Facades\Storage::disk('public');
$disk->put('site/16/lakes.jpg', file_get_contents($argv[1]));
$r = App\Models\Restaurant::find(16);
$s = $r->settings ?? []; $s['owners_photo'] = 'site/16/lakes.jpg';
$ph = (array) ($s['site_photos'] ?? []); if (! in_array('site/16/lakes.jpg', $ph, true)) { $ph[] = 'site/16/lakes.jpg'; } $s['site_photos'] = $ph;
$r->settings = $s; $r->save();
echo 'lakes ' . $disk->size('site/16/lakes.jpg') . "\n";
