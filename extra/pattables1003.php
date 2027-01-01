<?php
// Sable & Rose Pâtisserie (patisserie demo): table booking on, so "Book a table" is in its menu. Areas, tables and
// service periods are copied from Saffron & Ember (17) only if it has none. Safe to run again.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\Restaurant;
use Illuminate\Support\Facades\DB;
$r = Restaurant::where('slug', 'sable-rose-patisserie')->firstOrFail();
$s = $r->settings ?? [];
echo "before: tables_off=" . json_encode($s['tables_off'] ?? null) . ' areas=' . DB::table('areas')->where('restaurant_id', $r->id)->count() . ' tables=' . DB::table('tables')->where('restaurant_id', $r->id)->count() . ' periods=' . DB::table('service_periods')->where('restaurant_id', $r->id)->count() . "\n";
if (! DB::table('tables')->where('restaurant_id', $r->id)->exists()) {
    $areaMap = [];
    foreach (DB::table('areas')->where('restaurant_id', 17)->get() as $a) { $row = (array) $a; $old = $row['id']; unset($row['id']); $row['restaurant_id'] = $r->id; $areaMap[$old] = DB::table('areas')->insertGetId($row); }
    foreach (DB::table('tables')->where('restaurant_id', 17)->get() as $t) { $row = (array) $t; unset($row['id']); $row['restaurant_id'] = $r->id; $row['area_id'] = $areaMap[$row['area_id']] ?? null; if (array_key_exists('order_code', $row)) { $row['order_code'] = null; } DB::table('tables')->insert($row); }
}
if (! DB::table('service_periods')->where('restaurant_id', $r->id)->exists()) {
    foreach (DB::table('service_periods')->where('restaurant_id', 17)->get() as $sp) { $row = (array) $sp; unset($row['id']); $row['restaurant_id'] = $r->id; DB::table('service_periods')->insert($row); }
}
$s['tables_off'] = false;
$r->settings = $s;
$r->save();
$f = $r->features ?? [];
$off = $f['off'] ?? [];
if (in_array('tables', $off, true)) { $f['off'] = array_values(array_diff($off, ['tables'])); $r->features = $f; $r->save(); }
$r->refresh();
echo "after: takesTables=" . json_encode($r->takesTables()) . ' tables=' . DB::table('tables')->where('restaurant_id', $r->id)->count() . ' periods=' . DB::table('service_periods')->where('restaurant_id', $r->id)->count() . ' book=' . json_encode(App\Support\SiteBuilder::offers($r, 'book')) . "\n";
