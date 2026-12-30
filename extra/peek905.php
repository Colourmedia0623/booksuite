<?php
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
echo 'periods 58=' . DB::table('service_periods')->where('restaurant_id', 58)->count() . ' 60=' . DB::table('service_periods')->where('restaurant_id', 60)->count() . ' hours=' . json_encode(App\Models\Restaurant::find(60)->setting('leisure_hours')) . "\n";
