<?php
// The Bakery & café template's demo: "Larkrise Bakery & Café": a café that takes table bookings, an online shop
// for bread, cakes and gifts, and gift vouchers. Table plan, booking rules and opening times start from Saffron &
// Ember's; the menu, products and drawn pictures are its own. Safe to run again.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\{Restaurant, MenuItem};
use Illuminate\Support\Facades\{DB, Storage};
$src = Restaurant::find(17);
$r = Restaurant::where('slug', 'larkrise-bakery')->first();
if (! $r) {
    $r = $src->replicate(['stripe_id', 'pm_type', 'pm_last_four', 'connect_id', 'connect_ready']);
    $r->name = 'Larkrise Bakery & Café';
    $r->slug = 'larkrise-bakery';
    $keep = [];
    foreach (($src->settings ?? []) as $k => $v) {
        if (preg_match('/^(site|website|logo|domain|ga4|stripe|paypal|section_videos|hero_photos|photo$|menu_hero|brand|order|collection|delivery|takeaway)/', $k)) continue;
        $keep[$k] = $v;
    }
    $r->settings = $keep;
    $r->save();
    foreach ($src->users as $u) { $r->users()->syncWithoutDetaching([$u->id => ['role' => $u->pivot->role]]); }
    // The table plan: areas and tables.
    $areaMap = [];
    foreach (DB::table('areas')->where('restaurant_id', $src->id)->get() as $a) {
        $row = (array) $a; $old = $row['id']; unset($row['id']); $row['restaurant_id'] = $r->id; $areaMap[$old] = DB::table('areas')->insertGetId($row);
    }
    foreach (DB::table('tables')->where('restaurant_id', $src->id)->get() as $t) {
        $row = (array) $t; unset($row['id']); $row['restaurant_id'] = $r->id; $row['area_id'] = $areaMap[$row['area_id']] ?? null;
        if (array_key_exists('order_code', $row)) { $row['order_code'] = null; }
        DB::table('tables')->insert($row);
    }
}
foreach (['phone' => '01632 960733', 'email' => 'hello@example.com'] as $col => $val) {
    if (array_key_exists($col, $r->getAttributes())) { $r->$col = $val; }
}
$f = $r->features ?? [];
$f['on'] = array_values(array_unique(array_merge($f['on'] ?? [], ['shop', 'vouchers'])));
$f['off'] = array_values(array_diff($f['off'] ?? [], ['shop', 'vouchers']));
$r->features = $f;
$r->save();
// Opening times: breakfast to late afternoon, Tuesday to Sunday.
DB::table('service_periods')->where('restaurant_id', $r->id)->delete();
foreach ([2, 3, 4, 5, 6, 7] as $d) {
    DB::table('service_periods')->insert(['restaurant_id' => $r->id, 'weekday' => $d, 'name' => '', 'first_booking' => '08:30', 'last_booking' => $d === 7 ? '14:30' : '15:30', 'created_at' => now(), 'updated_at' => now()]);
}
$disk = Storage::disk('public');
$files = [];
foreach (glob(__DIR__ . '/bake/*.webp') as $file) {
    $to = 'site/' . $r->id . '/' . basename($file);
    if (! $disk->exists($to)) { $disk->put($to, file_get_contents($file)); }
    $files[basename($file, '.webp')] = $to;
}
$s = $r->settings ?? [];
$s['tables_off'] = false;
$s['vouchers_on'] = true;
$s['hero_photos'] = [$files['banner-counter'], $files['scene-cake-stand'], $files['scene-tarts']];
$s['site_photos'] = array_values(array_filter($files, fn ($k) => ! str_starts_with($k, 'shop-'), ARRAY_FILTER_USE_KEY));
$s['photo'] = $files['banner-cafe'];
$r->settings = $s;
$r->save();
// The café menu.
$cafe = $r->menus()->where('name', 'Café menu')->first() ?? $r->menus()->create(['name' => 'Café menu', 'kind' => 'menu', 'visible' => true, 'sort' => 0]);
$cafeItems = [
    'Breakfast' => [['Toasted sourdough', 'With butter and our own jam.', 450, ['vegetarian']], ['Eggs on toast', 'Poached or scrambled, on sourdough.', 750, ['vegetarian']], ['Bacon roll', 'Dry-cured bacon in a soft white roll.', 650, []]],
    'Lunch' => [['Soup of the day', 'With a hunk of bread and butter.', 750, ['vegetarian']], ['Cheese and pickle toastie', 'Mature cheddar and house chutney.', 850, ['vegetarian']], ['Quiche and salad', 'Changes daily; ask at the counter.', 950, ['vegetarian']]],
    'Cakes and bakes' => [['Slice of cake', 'From the counter: choose when you arrive.', 450, ['vegetarian']], ['Cinnamon bun', 'Warm, with a cardamom glaze.', 380, ['vegetarian']], ['Scone with jam and cream', 'Plain or fruit.', 450, ['vegetarian']]],
    'Drinks' => [['Flat white', 'Single-origin espresso.', 340, ['vegetarian']], ['Pot of tea', 'Breakfast, Earl Grey or mint.', 300, ['vegan']], ['Hot chocolate', 'Made with milk or oat milk.', 380, ['vegetarian']]],
];
$sort = 0;
foreach ($cafeItems as $sname => $items) {
    $sec = $cafe->sections()->where('name', $sname)->first() ?? $cafe->sections()->create(['name' => $sname, 'sort' => $sort]);
    $sort++;
    foreach ($items as $i => [$name, $desc, $pence, $diet]) {
        $it = MenuItem::where('restaurant_id', $r->id)->where('menu_section_id', $sec->id)->where('name', $name)->first() ?? new MenuItem();
        $it->restaurant_id = $r->id;
        $it->forceFill(['menu_section_id' => $sec->id, 'name' => $name, 'description' => $desc, 'price_pence' => $pence, 'dietary' => $diet, 'available' => true, 'on_menu_page' => true, 'takeaway' => false, 'sort' => $i, 'kind' => 'dish'])->save();
    }
}
// The shop: products in three collections.
$pm = $r->menus()->where('kind', 'products')->first() ?? $r->menus()->create(['name' => 'Products', 'kind' => 'products', 'visible' => true, 'sort' => 9]);
$psec = $pm->sections()->first() ?? $pm->sections()->create(['name' => 'Products', 'sort' => 0]);
$cols = [
    'Bread' => [['Sourdough loaf', 'Slow-proved for 36 hours, with a dark crust.', 550, 'sourdough'], ['Baguettes, pair', 'Baked through the morning.', 450, 'baguettes'], ['Croissants, box of four', 'All-butter, laminated by hand.', 900, 'croissants']],
    'Cakes and bakes' => [['Chocolate celebration cake', 'Three layers, serves twelve. Order two days ahead.', 4200, 'chocolate-cake'], ['Cupcakes, box of six', 'Vanilla, pistachio and raspberry.', 1500, 'cupcakes'], ['Lemon tart', 'Whole, serves eight.', 2400, 'lemon-tart'], ['Cinnamon buns, box of four', 'With a cardamom glaze.', 1000, 'cinnamon-buns'], ['Macarons, box of six', 'Six flavours.', 1200, 'macarons'], ['Cookies, bag of six', 'Dark chocolate chunk.', 800, 'cookies']],
    'Pantry and gifts' => [['Jam, pair of jars', 'Strawberry and Seville orange marmalade.', 900, 'jam'], ['Coffee beans, 250g', 'Our house espresso.', 950, 'coffee-beans'], ['Gift box', 'A loaf, jam, cookies and coffee, wrapped.', 3500, 'gift-box']],
];
$colIds = [];
$ci = 0;
foreach ($cols as $cname => $prods) {
    $cid = DB::table('collections')->where('restaurant_id', $r->id)->where('name', $cname)->value('id')
        ?? DB::table('collections')->insertGetId(['restaurant_id' => $r->id, 'name' => $cname, 'visible' => 1, 'sort' => $ci, 'created_at' => now(), 'updated_at' => now()]);
    $colIds[] = $cid; $ci++;
    foreach ($prods as $i => [$name, $desc, $pence, $pic]) {
        $it = MenuItem::where('restaurant_id', $r->id)->where('menu_section_id', $psec->id)->where('name', $name)->first() ?? new MenuItem();
        $it->restaurant_id = $r->id;
        $it->forceFill(['menu_section_id' => $psec->id, 'name' => $name, 'description' => $desc, 'price_pence' => $pence, 'photo' => $files['shop-' . $pic] ?? null, 'available' => true, 'on_menu_page' => false, 'takeaway' => true, 'sort' => $i, 'kind' => 'product'])->save();
        DB::table('collection_items')->updateOrInsert(['collection_id' => $cid, 'menu_item_id' => $it->id], ['sort' => $i]);
    }
}
$shopRow = DB::table('shops')->where('restaurant_id', $r->id)->first();
if ($shopRow) { DB::table('shops')->where('id', $shopRow->id)->update(['collections' => json_encode($colIds), 'visible' => 1]); }
else { DB::table('shops')->insert(['restaurant_id' => $r->id, 'name' => 'Shop', 'slug' => 'shop', 'intro' => 'Bread, cakes and gifts to collect from the counter.', 'collections' => json_encode($colIds), 'visible' => 1, 'sort' => 0, 'created_at' => now(), 'updated_at' => now()]); }
$r->refresh();
echo "bakery demo: business {$r->id} {$r->slug}; tables " . DB::table('tables')->where('restaurant_id', $r->id)->count() . '; café items ' . MenuItem::where('restaurant_id', $r->id)->where('kind', 'dish')->count()
    . '; products ' . MenuItem::where('restaurant_id', $r->id)->where('kind', 'product')->count() . '; shop ' . (App\Support\SiteBuilder::has($r, 'shop') ? 'yes' : 'no') . '; tables ' . ($r->takesTables() ? 'yes' : 'no') . '; vouchers ' . ($r->allows('vouchers') ? 'yes' : 'no') . "\n";
