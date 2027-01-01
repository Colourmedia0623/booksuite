<?php
// Steakhouse photos (licensed) for the Steakhouse template's demo (Saffron & Ember): its banner, and its own photos
// first in that demo only (demo_photos), so the other templates shown with the same business don't change.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\Restaurant;
use Illuminate\Support\Facades\Storage;
$disk = Storage::disk('public');
$r = Restaurant::find(17);
$p = [];
foreach (glob(__DIR__ . '/sk/*.jpg') as $f) { $to = "site/{$r->id}/" . basename($f); $disk->put($to, file_get_contents($f)); $p[basename($f, '.jpg')] = $to; }
$s = $r->settings ?? [];
$dh = (array) ($s['demo_hero'] ?? []); $dh['steakhouse'] = $p['sk-497012384']; $s['demo_hero'] = $dh;
$dp = (array) ($s['demo_photos'] ?? []);
$dp['steakhouse'] = [$p['sk-556465183'], $p['sk-1172783765'], $p['sk-219112024'], $p['sk-455473828']];
$s['demo_photos'] = $dp;
// The photo library needs them too (a section photo must be one of the business's own photos).
$s['site_photos'] = array_values(array_unique(array_merge((array) ($s['site_photos'] ?? []), array_values($p))));
$r->settings = $s;
$r->save();
echo count($p) . " steakhouse photos\n";
