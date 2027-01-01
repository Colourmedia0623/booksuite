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
if ($p) {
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
}
// Japanese photos (licensed) for the Japanese template's demo: banner and its own photos first.
$q = [];
foreach (glob(__DIR__ . '/jp/*.jpg') as $f) { $to = "site/{$r->id}/" . basename($f); $disk->put($to, file_get_contents($f)); $q[basename($f, '.jpg')] = $to; }
if ($q) {
    $s = $r->settings ?? [];
    $dh = (array) ($s['demo_hero'] ?? []); $dh['sushi'] = $q['jp-436772370']; $s['demo_hero'] = $dh;
    $dp = (array) ($s['demo_photos'] ?? []);
    $dp['sushi'] = array_values(array_filter([$q['jp-2018130295'] ?? null, $q['jp-1964000276'] ?? null, $q['jp-1568622424'] ?? null, $q['jp-2236038296'] ?? null, $q['jp-626400960'] ?? null, $q['jp-283921601'] ?? null, $q['jp-932434990'] ?? null, $q['jp-333671436'] ?? null]));
    $s['demo_photos'] = $dp;
    $s['site_photos'] = array_values(array_unique(array_merge((array) ($s['site_photos'] ?? []), array_values($q))));
    $r->settings = $s; $r->save();
    echo count($q) . " japanese photos\n";
}
// Seafood photos (licensed) for the Seafood template's demo: banner and its own photos first.
$q = [];
foreach (glob(__DIR__ . '/sf/*.jpg') as $f) { $to = "site/{$r->id}/" . basename($f); $disk->put($to, file_get_contents($f)); $q[basename($f, '.jpg')] = $to; }
if ($q) {
    $s = $r->settings ?? [];
    $dh = (array) ($s['demo_hero'] ?? []); $dh['seafood'] = $q['sf-163412103']; $s['demo_hero'] = $dh;
    $dp = (array) ($s['demo_photos'] ?? []);
    $dp['seafood'] = array_values(array_filter([$q['sf-219706680'] ?? null, $q['sf-231960276'] ?? null, $q['sf-426769697'] ?? null, $q['sf-69292301'] ?? null, $q['sf-190773828'] ?? null, $q['sf-2052297558'] ?? null, $q['sf-519997279'] ?? null, $q['sf-2091420625'] ?? null, $q['sf-826823086'] ?? null]));
    $s['demo_photos'] = $dp;
    $s['site_photos'] = array_values(array_unique(array_merge((array) ($s['site_photos'] ?? []), array_values($q))));
    $r->settings = $s; $r->save();
    echo count($q) . " seafood photos\n";
}
// The other restaurant templates shown with this business: restaurant photos in their cards (not the demo's own dish photos).
$fd = fn ($id) => "site/{$r->id}/fd-{$id}.jpg";
$s = $r->settings ?? [];
$dp = (array) ($s['demo_photos'] ?? []);
$sets = [
    'grand' => ['1283527131', '70247724', '189410501', '218231188', '1785549098'],
    'classic' => ['218231188', '2008642490', '500091657', '1659573638', '426769597'],
    'brasserie' => ['1658534319', '500091657', '254882360', '560201015', '119969940'],
    'patio' => ['560201015', '500091657', '1658534319', '218231188', '70247724'],
    'patiofine' => ['189410501', '1283527131', '70247724', '1785549098', '218231188'],
    'elegant' => ['1785549098', '1283527131', '189410501', '70247724', '218231188'],
    'casual' => ['1780938315', '560201015', '119969940', '500091657', '1658534319'],
    'pub' => ['1659573638', '1780938315', '560201015', '500091657', '119969940'],
];
foreach ($sets as $t => $ids) { $dp[$t] = array_values(array_filter(array_map($fd, $ids), fn ($x) => $disk->exists($x))); }
$s['demo_photos'] = $dp; $r->settings = $s; $r->save();
echo "restaurant template photos set\n";
// Bistro photos (licensed) for the Bistro template's demo; the Japanese canteen photo joins the Japanese demo.
$q = [];
foreach (glob(__DIR__ . '/bi/*.jpg') as $f) { $to = "site/{$r->id}/" . basename($f); $disk->put($to, file_get_contents($f)); $q[basename($f, '.jpg')] = $to; }
if ($q) {
    $s = $r->settings ?? [];
    $dh = (array) ($s['demo_hero'] ?? []); $dh['bistro'] = $q['bi-187332671']; $s['demo_hero'] = $dh;
    $dp = (array) ($s['demo_photos'] ?? []);
    $dp['bistro'] = array_values(array_filter([$q['bi-2115714091'] ?? null, $q['bi-511237516'] ?? null, $q['bi-2080456556'] ?? null, $q['bi-2108366242'] ?? null]));
    $dp['sushi'] = array_values(array_unique(array_merge((array) ($dp['sushi'] ?? []), array_filter([$q['bi-420916516'] ?? null]))));
    $s['demo_photos'] = $dp;
    $s['site_photos'] = array_values(array_unique(array_merge((array) ($s['site_photos'] ?? []), array_values($q))));
    $r->settings = $s; $r->save();
    echo count($q) . " bistro photos\n";
}
