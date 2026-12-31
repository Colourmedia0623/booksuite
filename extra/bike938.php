<?php
// The licensed Adobe Stock cycling photo (1200623887) on the "Bike hire" extra of the photo-led holiday let demos.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$disk = Illuminate\Support\Facades\Storage::disk('public');
foreach (App\Models\StayExtra::whereIn('restaurant_id', [16, 59])->where('name', 'like', '%bike%')->get() as $x) {
    $path = 'stays/' . $x->restaurant_id . '/extra-bike-1200623887.jpg';
    $disk->put($path, file_get_contents(__DIR__ . '/ex/bike-stock-1200623887.jpg'));
    echo $x->restaurant_id . ' ' . $x->name . ': ' . ($x->photo ?: '-') . ' -> ' . $path . "\n";
    $x->photo = $path; $x->save();
}
echo "other bike extras: " . App\Models\StayExtra::whereNotIn('restaurant_id', [16, 59])->where('name', 'like', '%bike%')->pluck('restaurant_id')->implode(',') . "\n";
