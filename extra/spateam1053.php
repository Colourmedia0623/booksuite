<?php
// Still Water Beauty (demo 60): the user's licensed team photos on the four therapists. Safe to run again.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\SpaResource;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
foreach (glob(__DIR__ . '/team/*.jpg') as $f) {
    $key = basename($f, '.jpg');
    $m = SpaResource::where('restaurant_id', 60)->where('kind', 'staff')->get()->first(fn ($x) => Str::slug($x->name) === $key);
    if (! $m) { echo "no therapist for {$key}\n"; continue; }
    $path = "leisure/60/team-{$key}.jpg";
    Storage::disk('public')->put($path, file_get_contents($f));
    $m->forceFill(['photo' => $path])->save();
    echo "{$m->name}\n";
}
