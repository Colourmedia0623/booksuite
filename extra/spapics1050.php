<?php
// Still Water Beauty (demo 60): the user's licensed treatment photos on the matching treatments. Safe to run again.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\SpaService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
$svcs = SpaService::where('restaurant_id', 60)->get();
$slug = fn ($s) => Str::slug(str_replace(['&', '+'], ' and ', (string) $s));
$done = [];
foreach (glob(__DIR__ . '/tx/*.jpg') as $f) {
    $key = basename($f, '.jpg');
    $match = $svcs->filter(fn ($s) => $slug($s->name) === $key);
    if ($match->isEmpty()) { $match = $svcs->filter(fn ($s) => str_contains($slug($s->name), $key) || str_contains($key, $slug($s->name))); }
    if ($match->isEmpty()) { echo "no treatment for {$key}\n"; continue; }
    $path = "leisure/60/tx-{$key}.jpg";
    Storage::disk('public')->put($path, file_get_contents($f));
    foreach ($match as $s) { $s->forceFill(['photo' => $path])->save(); $done[] = $s->name; }
}
echo count($done) . " treatments: " . implode(', ', $done) . "\n";
echo "without a photo: " . $svcs->whereNull('photo')->pluck('name')->implode(', ') . "\n";
