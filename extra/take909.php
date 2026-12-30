<?php
// The Takeaway template's demo: "Stokehold Pizza Co.", a pizza and burger takeaway (collection and delivery, no
// tables), with its own order menu and drawn pictures. Order settings start from Saffron & Ember's. Safe to run again.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\{Restaurant, MenuItem};
use Illuminate\Support\Facades\{DB, Storage};
$src = Restaurant::find(17);
$r = Restaurant::where('slug', 'stokehold-pizza')->first();
if (! $r) {
    $r = $src->replicate(['stripe_id', 'pm_type', 'pm_last_four', 'connect_id', 'connect_ready']);
    $r->name = 'Stokehold Pizza Co.';
    $r->slug = 'stokehold-pizza';
    $keep = [];
    foreach (($src->settings ?? []) as $k => $v) {
        if (preg_match('/^(site|website|logo|domain|ga4|stripe|paypal|section_videos|hero_photos|photo$|menu_hero|brand|order_blocked)/', $k)) continue;
        $keep[$k] = $v;
    }
    $r->settings = $keep;
    $r->save();
    foreach ($src->users as $u) { $r->users()->syncWithoutDetaching([$u->id => ['role' => $u->pivot->role]]); }
}
foreach (['phone' => '01632 960418', 'email' => 'hello@example.com'] as $col => $val) {
    if (array_key_exists($col, $r->getAttributes())) { $r->$col = $val; }
}
$r->save();
// Opening times: lunch and evening, Tuesday to Sunday.
DB::table('service_periods')->where('restaurant_id', $r->id)->delete();
foreach ([2, 3, 4, 5, 6, 7] as $d) {
    DB::table('service_periods')->insert(['restaurant_id' => $r->id, 'weekday' => $d, 'name' => '', 'first_booking' => '12:00', 'last_booking' => '22:00', 'created_at' => now(), 'updated_at' => now()]);
}
// Pictures: drawn for this demo, stored as the business's own.
$disk = Storage::disk('public');
$files = [];
foreach (glob(__DIR__ . '/take/*.webp') as $f) {
    $to = 'site/' . $r->id . '/' . basename($f);
    if (! $disk->exists($to)) { $disk->put($to, file_get_contents($f)); }
    $files[basename($f, '.webp')] = $to;
}
$hours = [];
foreach ([2, 3, 4, 5, 6, 7] as $d) { $hours[$d] = [['from' => '12:00', 'until' => '21:30']]; }
$s = $r->settings ?? [];
$s = array_merge($s, [
    'tables_off' => true, 'ordering_on' => true, 'collection_on' => true, 'delivery_on' => true, 'collection_lead' => 20, 'order_pay' => 'later', 'order_layout' => 'modern',
    'order_times' => 'own', 'order_interval' => 15, 'order_hours' => $hours,
    'delivery_zones' => [['name' => 'Town centre', 'areas' => 'S1, S2, S3', 'fee' => 250, 'min' => 1500, 'free' => 3000]],
    'hero_photos' => [$files['banner-pizza-red'], $files['banner-burger-red'], $files['banner-garden-red']],
    'site_photos' => array_values(array_filter($files, fn ($k) => ! str_starts_with($k, 'dish-'), ARRAY_FILTER_USE_KEY)),
    'photo' => $files['band-cream-pizza'],
]);
$r->settings = $s;
$r->save();
// The order menu.
$menu = $r->menus()->where('name', 'Takeaway menu')->first() ?? $r->menus()->create(['name' => 'Takeaway menu', 'kind' => 'menu', 'visible' => true, 'sort' => 0]);
$size = [['name' => 'Size', 'min' => 1, 'max' => 1, 'choices' => [['name' => '10 inch', 'price_pence' => 0], ['name' => '12 inch', 'price_pence' => 250], ['name' => '14 inch', 'price_pence' => 450]]],
    ['name' => 'Extras', 'min' => 0, 'max' => 4, 'choices' => [['name' => 'Extra mozzarella', 'price_pence' => 150], ['name' => 'Vegan cheese', 'price_pence' => 100], ['name' => 'Gluten-free base', 'price_pence' => 200], ['name' => 'Hot honey drizzle', 'price_pence' => 100]]]];
$burgerOpts = [['name' => 'Make it a meal', 'min' => 0, 'max' => 1, 'choices' => [['name' => 'Fries and a can', 'price_pence' => 350]]], ['name' => 'Add', 'min' => 0, 'max' => 3, 'choices' => [['name' => 'Bacon', 'price_pence' => 120], ['name' => 'Extra cheese', 'price_pence' => 80], ['name' => 'Jalapeños', 'price_pence' => 60]]]];
$G = ['gluten', 'milk']; 
$secs = [
    'Pizzas' => [
        ['Margherita', 'San Marzano tomato, fior di latte, fresh basil, olive oil.', 1050, 'pizza-margherita', ['vegetarian'], $G, $size],
        ['Pepperoni', 'Double pepperoni, tomato, mozzarella, oregano.', 1250, 'pizza-pepperoni', [], $G, $size],
        ['Garden', 'Peppers, olives, mushrooms, red onion, tomato and mozzarella.', 1150, 'pizza-garden', ['vegetarian'], $G, $size],
        ['BBQ chicken', 'Smoky barbecue base, roast chicken, red onion, mozzarella.', 1350, 'pizza-bbq-chicken', [], $G, $size],
        ['Hot honey', 'Pepperoni, chillies, mozzarella and a drizzle of hot honey.', 1350, 'pizza-hot-honey', ['spicy'], $G, $size],
        ['Wild mushroom', 'Garlic mushrooms, basil, mozzarella, white base.', 1250, 'pizza-mushroom', ['vegetarian'], $G, $size],
        ['Chicken and pineapple', 'Roast chicken, pineapple, tomato and mozzarella.', 1250, 'pizza-hawaiian', [], $G, $size],
    ],
    'Burgers' => [
        ['Classic burger', 'Beef patty, lettuce, tomato, house sauce, brioche bun.', 950, 'burger-classic', [], ['gluten', 'eggs', 'mustard', 'sesame'], $burgerOpts],
        ['Double cheese', 'Two beef patties, double cheese, pickles, house sauce.', 1250, 'burger-double', [], ['gluten', 'milk', 'eggs', 'mustard', 'sesame'], $burgerOpts],
        ['Crispy chicken burger', 'Buttermilk chicken, slaw, chilli mayo.', 1050, 'burger-chicken', [], ['gluten', 'milk', 'eggs'], $burgerOpts],
    ],
    'Wraps and salads' => [
        ['Chicken wrap', 'Grilled chicken, salad and garlic mayo in a toasted wrap.', 850, 'wrap-chicken', [], ['gluten', 'eggs'], []],
        ['House salad', 'Leaves, tomatoes, grilled chicken, lemon dressing.', 800, 'salad-bowl', ['gluten_free'], [], []],
    ],
    'Sides' => [
        ['Skin-on fries', 'Salted, crisp and golden.', 350, 'fries', ['vegan'], [], []],
        ['Garlic bread', 'Stone-baked, with garlic butter and parsley.', 450, 'garlic-bread', ['vegetarian'], $G, []],
        ['Chicken wings', 'Six wings, buffalo or barbecue, with a dip.', 650, 'wings', [], ['milk'], [['name' => 'Sauce', 'min' => 1, 'max' => 1, 'choices' => [['name' => 'Buffalo', 'price_pence' => 0], ['name' => 'Barbecue', 'price_pence' => 0]]]]],
        ['Dough balls', 'Eight dough balls with a garlic butter dip.', 450, 'dough-balls', ['vegetarian'], $G, []],
    ],
    'Drinks' => [
        ['Cans', 'Cola, diet cola or orange.', 150, 'drink-cola', ['vegan'], [], [['name' => 'Flavour', 'min' => 1, 'max' => 1, 'choices' => [['name' => 'Cola', 'price_pence' => 0], ['name' => 'Diet cola', 'price_pence' => 0], ['name' => 'Orange', 'price_pence' => 0]]]]],
        ['Thick shake', 'Chocolate, strawberry or salted caramel.', 450, 'milkshake', ['vegetarian'], ['milk'], []],
    ],
    'Desserts' => [
        ['Chocolate brownie', 'Warm, with a scoop of vanilla.', 500, 'brownie', ['vegetarian'], ['gluten', 'milk', 'eggs'], []],
        ['Ice cream tub', 'Strawberry, vanilla and chocolate, 500ml.', 550, 'ice-cream', ['vegetarian'], ['milk'], []],
    ],
];
$sort = 0;
foreach ($secs as $sname => $items) {
    $sec = $menu->sections()->where('name', $sname)->first() ?? $menu->sections()->create(['name' => $sname, 'sort' => $sort]);
    $sort++;
    foreach ($items as $i => [$name, $desc, $pence, $pic, $diet, $all, $opts]) {
        $it = MenuItem::where('restaurant_id', $r->id)->where('name', $name)->first() ?? new MenuItem();
        $it->restaurant_id = $r->id;
        $it->forceFill(['menu_section_id' => $sec->id, 'name' => $name, 'description' => $desc, 'price_pence' => $pence, 'photo' => $files['dish-' . $pic] ?? null,
            'dietary' => $diet, 'allergens' => $all, 'options' => $opts ?: null, 'available' => true, 'on_menu_page' => true, 'takeaway' => true, 'sort' => $i, 'kind' => 'dish'])->save();
    }
}
echo "takeaway demo: business {$r->id} {$r->slug}; items " . MenuItem::where('restaurant_id', $r->id)->count() . "; photos " . count($files) . '; ordering ' . (App\Support\SiteBuilder::has($r, 'ordering') ? 'yes' : 'no') . '; tables ' . ($r->takesTables() ? 'yes' : 'no') . "\n";
