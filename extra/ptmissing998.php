<?php
// Kiln & Clay Studio (Maker's shop demo): the user's licensed photos for the last 19 products (extra/pt/pm-<product>.jpg,
// named after each product), and the background for guests' words (quotes_photo). Safe to run again.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\{Restaurant, MenuItem};
use Illuminate\Support\{Str, Facades\Storage};
$disk = Storage::disk('public');
$r = Restaurant::where('slug', 'kiln-clay')->firstOrFail();
$n = 0; $miss = [];
foreach (glob(__DIR__ . '/pt/pm-*.jpg') as $f) {
    $key = substr(basename($f, '.jpg'), 3);
    $it = MenuItem::where('restaurant_id', $r->id)->where('kind', 'product')->get()->first(fn ($i) => Str::slug($i->name) === $key);
    if (! $it) { $miss[] = $key; continue; }
    $path = "site/{$r->id}/pm-{$key}.jpg";
    $disk->put($path, file_get_contents($f));
    $it->forceFill(['photo' => $path])->save();
    $n++;
}
$bg = "site/{$r->id}/pt-testimonial-background.jpg";
$disk->put($bg, file_get_contents(__DIR__ . '/pt/pt-testimonial-background.jpg'));
$s = $r->settings ?? [];
$s['quotes_photo'] = $bg;
$s['site_photos'] = array_values(array_unique(array_merge((array) ($s['site_photos'] ?? []), [$bg])));
$r->settings = $s;
$r->save();
echo "{$r->id}: {$n} photos" . ($miss ? ' (no product for: ' . implode(', ', $miss) . ')' : '') . '; ' . MenuItem::where('restaurant_id', $r->id)->where('kind', 'product')->whereNull('photo')->count() . " products still without a photo; quotes background set\n";
