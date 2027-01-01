<?php
// Kiln & Clay Studio: the demo business for the Maker's shop template. A pottery studio with a shop of 48 pieces in
// five collections (mugs, pots, plates, decor, bowls), sent by post or collected, and pottery classes to book (events).
// Product photos come later (the user's licensed images). Safe to run again: products keep their photos; classes without
// bookings are rebuilt.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\{Restaurant, MenuItem, Event};
use Illuminate\Support\Facades\DB;
$src = Restaurant::find(17);
$srcS = $src->settings ?? [];
$r = Restaurant::where('slug', 'kiln-clay')->first();
if (! $r) {
    $r = $src->replicate(['stripe_id', 'pm_type', 'pm_last_four', 'connect_id', 'connect_ready']);
    $r->name = 'Kiln & Clay Studio'; $r->slug = 'kiln-clay';
    $keep = [];
    foreach ($srcS as $k => $val) { if (preg_match('/^(site|website|logo|domain|ga4|stripe|paypal|section_videos|hero_photos|photo$|menu_hero|brand|order|collection|delivery|takeaway|demo_)/', $k)) continue; $keep[$k] = $val; }
    $r->settings = $keep;
    $r->save();
    foreach ($src->users as $u) { $r->users()->syncWithoutDetaching([$u->id => ['role' => $u->pivot->role]]); }
}
$r->name = 'Kiln & Clay Studio';
[$r->address, $r->town, $r->postcode] = ['3 Mill Yard', 'Staveley', 'LA8 9LR'];
foreach (['phone' => '01632 960418', 'email' => 'hello@example.com'] as $col => $val) { if (array_key_exists($col, $r->getAttributes())) { $r->$col = $val; } }
$f = $r->features ?? [];
$f['on'] = array_values(array_unique(array_merge($f['on'] ?? [], ['shop', 'events', 'vouchers', 'ordering'])));
$f['off'] = array_values(array_diff($f['off'] ?? [], ['shop', 'events', 'vouchers', 'ordering']));
$r->features = $f;
$s = $r->settings ?? [];
$s['tables_off'] = true;
$s['events_label'] = 'Book a class';
$s['collection_on'] = true;
$r->settings = $s;
$r->save();

// The shop.
$pm = $r->menus()->where('kind', 'products')->first() ?? $r->menus()->create(['name' => 'Products', 'kind' => 'products', 'visible' => true, 'sort' => 9]);
$pm->visible = true; $pm->save();
$psec = $pm->sections()->first() ?? $pm->sections()->create(['name' => 'Products', 'sort' => 0]);
$sw = 'Stoneware, food safe and dishwasher safe. Each one is made by hand, so no two are quite the same.';
$cols = [
    'Mugs' => [
        ['Speckled stoneware mug', 'Our most-loved shape: a cream glaze flecked with iron, with the bare clay showing at the foot. Holds a proper cup of tea. ' . $sw, 2400],
        ['Terracotta mug', 'Glazed inside, with the red clay left bare on the outside. ' . $sw, 2600],
        ['Tall latte mug', 'A tall, narrow mug for milky coffee. ' . $sw, 2800],
        ['Blue espresso cup', 'A small, chunky cup in a deep blue glaze, with the bare clay at the foot.' . $sw, 1800],
        ['Stacking mugs, set of two', 'Two mugs that stack neatly in the cupboard. ' . $sw, 4200],
        ['Sage glaze mug', 'A pale green glaze that pools darker at the rim. ' . $sw, 2600],
        ['Sage fluted tumbler', 'A tall tumbler with twisted flutes, in a sage-green glaze.' . $sw, 2200],
        ['Cocktail cup', 'A small cup on a foot, with a crackle glaze. ' . $sw, 3000],
        ['Travel cup with cork sleeve', 'Fits most coffee machines. The cork keeps hands cool. ' . $sw, 3200],
        ['Midnight blue mug', 'A deep blue glaze with a glossy finish. ' . $sw, 2600],
    ],
    'Pots' => [
        ['Striped planter', 'Black and white stripes, with a drainage hole. 12cm across.', 3800],
        ['Cream ribbed planter', 'Fluted sides in a matt cream glaze, with a drainage hole. 12cm across.', 2400],
        ['Terracotta planter', 'Thrown in raw red clay, with a gentle waist and a drainage hole. 14cm across.', 3600],
        ['Small succulent pot', 'For one little plant on a windowsill. 7cm across.', 1400],
        ['Hanging planter', 'With a jute cord to hang it by. 15cm across.', 3400],
        ['Tall floor planter', 'For a big plant in a corner. 30cm tall.', 6800],
        ['Speckled pot with saucer', 'A speckled oatmeal glaze, with its own saucer. 12cm across.', 2900],
        ['Herb pots, set of three', 'Three small pots for the kitchen windowsill.', 4000],
        ['Blue bud vase', 'A narrow-necked vase for a single stem, in a blue glaze that breaks to stone at the shoulder. 15cm tall.', 2200],
        ['Ivory sculptural vase', 'A twisting, hand-shaped vase in a matt ivory glaze. 22cm tall.', 4800],
    ],
    'Plates' => [
        ['Pink side plate, 21cm', 'A soft dusky pink glaze with a wavy rim.' . $sw, 2400],
        ['Cream dinner plate, 27cm', 'A soft cream glaze with flecks of iron and a gently raised rim. ' . $sw, 3200],
        ['Rimmed plate, olive glaze', 'A raised rim in a soft olive green. ' . $sw, 3400],
        ['Serving platter, rust', 'A big round platter in a warm rust glaze. 34cm. ' . $sw, 5800],
        ['Pasta plate', 'Shallow and wide, for pasta and risotto. ' . $sw, 3000],
        ['Cake stand', 'A plate on a foot, for the centre of the table. 26cm.', 5200],
        ['Olive oval platter', 'A long, organic platter in a glossy olive glaze. 36cm long.' . $sw, 4400],
        ['Breakfast plates, set of four', 'Four side plates in mixed glazes. ' . $sw, 8800],
        ['Dessert plate', 'A small plate with a speckled glaze. 18cm. ' . $sw, 2000],
        ['Glazed sharing board', 'For cheese, bread and olives. 40cm long.', 4800],
    ],
    'Decor' => [
        ['Amber catch-all dish', 'A shallow tray in a glossy amber glaze, for keys, rings and everything by the door.', 1600],
        ['Charcoal incense holder', 'A long, pebble-shaped tray in matt charcoal to catch the ash.', 1800],
        ['Pendant light shade', 'A ceramic shade for a single bulb, with a braided cable.', 14000],
        ['Rustic water jug', 'A round-bellied jug in a honey glaze that runs at the rim. Holds a litre.', 3800],
        ['Wall tiles, set of three', 'Hand-pressed tiles with cord to hang them by.', 4800],
        ['Three-arm candle holder', 'For three dinner candles.', 4200],
        ['Charcoal oil burner', 'A tea-light oil burner in matt charcoal: a few drops of oil in the dish, a candle underneath.', 2200],
        ['Soap dish', 'With ridges so the soap stays dry.', 1600],
        ['Speckled lidded jar', 'A fluted jar with a knobbed lid, for sugar, coffee or treasures.', 3400],
    ],
    'Bowls' => [
        ['Breakfast bowl', 'For porridge, cereal or soup. ' . $sw, 2600],
        ['Rice bowl', 'Small, deep and easy to hold. ' . $sw, 2200],
        ['Large serving bowl', 'For salads and pasta for the whole table. ' . $sw, 5500],
        ['Speckled fruit bowl', 'A wide bowl in a warm speckled glaze. ' . $sw, 4500],
        ['Noodle bowl', 'Deep enough for ramen and a lot of broth. ' . $sw, 2800],
        ['Fluted egg cups, set of two', 'Two egg cups on a foot, with fluted sides in a speckled white glaze.' . $sw, 2400],
        ['Sage serving bowl', 'Wide and shallow, with a wavy rim and a speckled sage-green glaze. ' . $sw, 4800],
        ['Rust glaze bowl', 'A deep bowl in a rust glaze that runs and pools over the outside.' . $sw, 3200],
        ['Nesting bowls, set of three', 'Three sizes that sit inside each other. ' . $sw, 5200],
    ],
];
$colIds = []; $ci = 0; $n = 0;
foreach ($cols as $cname => $prods) {
    $cid = DB::table('collections')->where('restaurant_id', $r->id)->where('name', $cname)->value('id')
        ?? DB::table('collections')->insertGetId(['restaurant_id' => $r->id, 'name' => $cname, 'visible' => 1, 'sort' => $ci, 'created_at' => now(), 'updated_at' => now()]);
    $colIds[] = $cid; $ci++;
    foreach ($prods as $i => [$name, $desc, $pence]) {
        $it = MenuItem::where('restaurant_id', $r->id)->where('menu_section_id', $psec->id)->where('name', $name)->first() ?? new MenuItem();
        $it->restaurant_id = $r->id;
        $it->forceFill(['menu_section_id' => $psec->id, 'name' => $name, 'description' => $desc, 'price_pence' => $pence, 'available' => true, 'on_menu_page' => false, 'takeaway' => true, 'sort' => $i, 'kind' => 'product'])->save();
        DB::table('collection_items')->updateOrInsert(['collection_id' => $cid, 'menu_item_id' => $it->id], ['sort' => $i]);
        $n++;
    }
}
$shop = ['name' => 'Shop', 'intro' => 'Handmade pottery, wrapped by hand and sent by post, or collected from the studio.', 'collections' => json_encode($colIds), 'visible' => 1,
    'collect_on' => 1, 'post_on' => 1, 'post_pence' => 495, 'post_free_over_pence' => 6000, 'post_note' => 'Wrapped by hand and sent in 2 to 3 working days'];
$cols2 = array_flip(\Illuminate\Support\Facades\Schema::getColumnListing('shops'));
if (isset($cols2['delivery_on'])) { $shop['delivery_on'] = 0; }
$shopRow = DB::table('shops')->where('restaurant_id', $r->id)->first();
if ($shopRow) { DB::table('shops')->where('id', $shopRow->id)->update($shop + ['updated_at' => now()]); }
else { DB::table('shops')->insert($shop + ['restaurant_id' => $r->id, 'slug' => 'shop', 'sort' => 0, 'created_at' => now(), 'updated_at' => now()]); }

// Pottery classes: a run of sessions over the next six months.
Event::where('restaurant_id', $r->id)->whereDoesntHave('bookings')->delete();
$classes = [
    ['Wheel-throwing taster', 'Two hours on the wheel with a potter beside you. Make two or three pieces; we fire and glaze your favourite.', 18, 20, 4500, 8, 1],
    ['Hand-building: make a planter', 'Pinch, coil and slab your own planter, then choose a glaze.', 10, 13, 5500, 8, 5],
    ['Beginners’ wheel course (six weeks)', 'One evening a week for six weeks: centring, throwing, trimming and glazing. Price for all six sessions.', 18, 21, 24000, 6, 2],
    ['Glazing workshop', 'Bring pieces from an earlier class, or glaze one of ours, and learn how glazes behave in the kiln.', 14, 16, 3500, 10, 6],
    ['Date night at the wheel', 'Two hours at the wheel with a glass of wine. Price for each person.', 19, 21, 5000, 8, 4],
    ['Kids’ clay club (ages 7 to 12)', 'Animals, pots and tiles, made by hand. A grown-up stays for the session.', 10, 12, 2000, 10, 6],
];
$start = now()->startOfWeek()->addWeek();
$made = 0;
for ($w = 0; $w < 26; $w++) {
    foreach ($classes as $j => [$t, $d, $h1, $h2, $p, $cap, $dow]) {
        if ($j === 2 && $w % 6) { continue; }      // the six-week course starts every six weeks
        if ($j === 3 && $w % 2) { continue; }      // glazing every other week
        $date = $start->copy()->addWeeks($w)->addDays($dow - 1);
        $ev = new Event(); $ev->restaurant_id = $r->id;
        $ev->forceFill(['title' => $t, 'description' => $d, 'starts_at' => $date->copy()->setTime($h1, 0), 'ends_at' => $date->copy()->setTime($h2, 0), 'capacity' => $cap, 'max_per_booking' => 4, 'price_pence' => $p, 'published' => true])->save();
        $made++;
    }
}
$r->refresh();
echo "{$r->id} kiln-clay: {$n} products in " . count($colIds) . " collections, {$made} classes; shop " . (App\Support\SiteBuilder::has($r, 'shop') ? 'yes' : 'no') . "\n";
