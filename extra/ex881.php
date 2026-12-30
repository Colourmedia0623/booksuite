<?php
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$disk = Illuminate\Support\Facades\Storage::disk('public');
$map = ['Late check-out' => 'latecheckout', 'Welcome hamper' => 'hamper', 'Basket of logs' => 'logs', 'Bring your dog' => 'dog', 'Bike hire' => 'bike', 'Travel cot' => 'cot'];
$n = 0;
foreach (App\Models\StayExtra::where('restaurant_id', 16)->get() as $x) {
    foreach ($map as $start => $file) {
        if (str_starts_with($x->name, $start)) {
            $path = 'stays/16/extra-' . $file . '.jpg';
            $disk->put($path, file_get_contents(__DIR__ . '/ex/' . $file . '.jpg'));
            $x->photo = $path; $x->save(); $n++;
        }
    }
}
echo "extras with photos: $n\n";
