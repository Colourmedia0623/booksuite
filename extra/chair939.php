<?php
// The licensed Adobe Stock high chair photo (1733189205) on the "Travel cot and highchair" extra of the holiday let demos.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$disk = Illuminate\Support\Facades\Storage::disk('public');
foreach (App\Models\StayExtra::whereIn('restaurant_id', [16, 59])->where('name', 'like', '%highchair%')->get() as $x) {
    $path = 'stays/' . $x->restaurant_id . '/extra-highchair-1733189205.jpg';
    $disk->put($path, file_get_contents(__DIR__ . '/ex/highchair-stock-1733189205.jpg'));
    echo $x->restaurant_id . ' ' . $x->name . ': ' . ($x->photo ?: '-') . ' -> ' . $path . "\n";
    $x->photo = $path; $x->save();
}
