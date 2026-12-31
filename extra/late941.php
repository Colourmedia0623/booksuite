<?php
// The licensed Adobe Stock lie-in photo (627515664) on the "Late check-out" extra of the holiday let demos.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$disk = Illuminate\Support\Facades\Storage::disk('public');
foreach (App\Models\StayExtra::whereIn('restaurant_id', [16, 59])->where('name', 'like', '%late check%')->get() as $x) {
    $path = 'stays/' . $x->restaurant_id . '/extra-late-627515664.jpg';
    $disk->put($path, file_get_contents(__DIR__ . '/ex/late-stock-627515664.jpg'));
    echo $x->restaurant_id . ' ' . $x->name . ': ' . ($x->photo ?: '-') . ' -> ' . $path . "\n";
    $x->photo = $path; $x->save();
}
