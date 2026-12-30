<?php
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
// Rough centres of Lake District towns and villages, for the demo places' map pins.
$towns = ['keswick' => [54.6013, -3.1347], 'borrowdale' => [54.5290, -3.1650], 'braithwaite' => [54.6030, -3.1930], 'bassenthwaite' => [54.6800, -3.1960],
  'grasmere' => [54.4590, -3.0240], 'ambleside' => [54.4330, -2.9630], 'windermere' => [54.3800, -2.9070], 'bowness' => [54.3630, -2.9180], 'bowness-on-windermere' => [54.3630, -2.9180],
  'hawkshead' => [54.3750, -2.9990], 'coniston' => [54.3690, -3.0750], 'elterwater' => [54.4300, -3.0350], 'langdale' => [54.4450, -3.0800], 'great langdale' => [54.4450, -3.0800],
  'eskdale' => [54.3960, -3.2860], 'boot' => [54.3960, -3.2740], 'wasdale' => [54.4400, -3.2900], 'ennerdale' => [54.5300, -3.3800], 'buttermere' => [54.5420, -3.2770], 'loweswater' => [54.5800, -3.3300],
  'cockermouth' => [54.6620, -3.3620], 'penrith' => [54.6640, -2.7520], 'pooley bridge' => [54.6120, -2.8200], 'glenridding' => [54.5440, -2.9500], 'patterdale' => [54.5300, -2.9300], 'ullswater' => [54.5900, -2.8800],
  'appleby' => [54.5780, -2.4890], 'appleby-in-westmorland' => [54.5780, -2.4890], 'kirkby stephen' => [54.4720, -2.3490], 'kirkoswald' => [54.7600, -2.6900], 'lazonby' => [54.7500, -2.7000], 'temple sowerby' => [54.6450, -2.6000],
  'cartmel' => [54.2010, -2.9530], 'ulverston' => [54.1950, -3.0920], 'kendal' => [54.3280, -2.7460], 'troutbeck' => [54.4110, -2.9030], 'rydal' => [54.4470, -2.9800], 'staveley' => [54.3760, -2.8190],
  'caldbeck' => [54.7480, -3.0500], 'alston' => [54.8110, -2.4390], 'ravenglass' => [54.3550, -3.4090], 'gosforth' => [54.4200, -3.4370], 'newby bridge' => [54.2700, -2.9700], 'near sawrey' => [54.3500, -2.9700], 'sawrey' => [54.3500, -2.9700]];
$areas = ['north lakes' => [54.60, -3.14], 'central lakes' => [54.43, -3.00], 'south lakes' => [54.33, -2.93], 'western lakes' => [54.42, -3.32], 'eden valley' => [54.64, -2.62]];
$miss = [];
foreach (App\Models\StayType::where('restaurant_id', 16)->get() as $t) {
    $k = mb_strtolower(trim((string) $t->town)); $a = mb_strtolower(trim((string) $t->area));
    $c = $towns[$k] ?? $areas[$a] ?? null;
    if (! $c) { $miss[] = $t->name . ' (' . $t->town . '/' . $t->area . ')'; $c = [54.50, -3.05]; }
    // Spread places in one village a little, so their pins don't sit on top of each other.
    $ang = ($t->id * 137.5) * M_PI / 180; $d = 0.006 + ($t->id % 5) * 0.0025;
    $t->lat = round($c[0] + sin($ang) * $d, 6); $t->lng = round($c[1] + cos($ang) * $d * 1.7, 6); $t->save();
}
echo 'geo placed; unknown: ' . ($miss ? implode(', ', $miss) : 'none') . "\n";
