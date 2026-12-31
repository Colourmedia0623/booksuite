<?php
// The licensed Adobe Stock log burner photo (145758800) on the "Basket of logs" extra of the holiday let demos.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$disk = Illuminate\Support\Facades\Storage::disk('public');
foreach (App\Models\StayExtra::whereIn('restaurant_id', [16, 59])->where('name', 'like', '%logs%')->get() as $x) {
    $path = 'stays/' . $x->restaurant_id . '/extra-logs-145758800.jpg';
    $disk->put($path, file_get_contents(__DIR__ . '/ex/logs-stock-145758800.jpg'));
    echo $x->restaurant_id . ' ' . $x->name . ': ' . ($x->photo ?: '-') . ' -> ' . $path . "\n";
    $x->photo = $path; $x->save();
}
