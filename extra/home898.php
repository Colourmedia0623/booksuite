<?php
// Hollin Farmhouse demo: its own copies of the photos (a business's website only shows its own), for the property,
// its extras and the photo library.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$disk = Illuminate\Support\Facades\Storage::disk('public');
$r = App\Models\Restaurant::where('slug', 'hollin-farmhouse')->firstOrFail();
$move = function (?string $p) use ($disk, $r) {
    if (! $p || ! $disk->exists($p)) return $p;
    $to = preg_replace('#^(stays|site)/\d+/#', 'stays/' . $r->id . '/', $p);
    if ($to !== $p && ! $disk->exists($to)) { $disk->copy($p, $to); }
    return $to;
};
$t = $r->stayTypes()->first();
$t->photos = array_map($move, (array) $t->photos);
$t->save();
foreach ($r->stayExtras()->get() as $x) { if ($x->photo) { $x->photo = $move($x->photo); $x->save(); } }
$s = $r->settings ?? [];
$s['site_photos'] = $t->photos;
$r->settings = $s;
$r->save();
echo 'photos ' . count($t->photos) . ' first ' . ($t->photos[0] ?? '-') . ' library ' . count(App\Support\SiteBuilder::library($r)) . "\n";
