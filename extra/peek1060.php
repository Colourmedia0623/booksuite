<?php
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\Restaurant;
use Illuminate\Support\Facades\DB;
foreach (Restaurant::orderBy('id')->get() as $r) {
    $n = DB::table('function_packages')->where('restaurant_id', $r->id)->where('type', 'wedding')->count();
    $sp = DB::table('function_spaces')->where('restaurant_id', $r->id)->count();
    if ($n || $sp || $r->setting('subdomain')) echo "{$r->id} {$r->name} | sub=" . $r->setting('subdomain') . " | wpk=$n sp=$sp | feat=" . json_encode($r->features) . " | site_on=" . json_encode($r->setting('site_on')) . "\n";
}
echo "users of 8: " . Restaurant::find(8)->users->pluck('id')->implode(',') . "\n";
echo "app_url " . config('booksuite.app_url') . "\n";
echo "wedding settings keys of 8: " . implode(',', array_filter(array_keys(Restaurant::find(8)->settings ?? []), fn ($k) => preg_match('/wed|func|occas|enq|pay/', $k))) . "\n";
