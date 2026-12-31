<?php
// The licensed Adobe Stock hamper photo (406985720) on every demo business's "Welcome hamper" extra.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$disk = Illuminate\Support\Facades\Storage::disk('public');
$demo = [8, 16, 17, 23, 57, 58, 59, 60, 61, 62];
foreach (App\Models\StayExtra::whereIn('restaurant_id', $demo)->where('name', 'like', '%hamper%')->get() as $x) {
    $path = 'stays/' . $x->restaurant_id . '/extra-hamper-406985720.jpg';
    $disk->put($path, file_get_contents(__DIR__ . '/ex/hamper-stock-406985720.jpg'));
    echo $x->restaurant_id . ' ' . $x->name . ': ' . ($x->photo ?: '-') . ' -> ' . $path . "\n";
    $x->photo = $path; $x->save();
}
