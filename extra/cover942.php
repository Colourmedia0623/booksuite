<?php
// The licensed Adobe Stock snowed-in car photo (119162948) on the "Holiday cancellation cover" extra of the holiday let demos.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$disk = Illuminate\Support\Facades\Storage::disk('public');
foreach (App\Models\StayExtra::whereIn('restaurant_id', [16, 59])->where('name', 'like', '%cancellation%')->get() as $x) {
    $path = 'stays/' . $x->restaurant_id . '/extra-cover-119162948.jpg';
    $disk->put($path, file_get_contents(__DIR__ . '/ex/cover-stock-119162948.jpg'));
    echo $x->restaurant_id . ' ' . $x->name . ': ' . ($x->photo ?: '-') . ' -> ' . $path . "\n";
    $x->photo = $path; $x->save();
}
