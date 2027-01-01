<?php
// A demo of its own for the Patisserie and Tea room templates: "Sable & Rose Pâtisserie", a pâtisserie and tea room
// that takes table bookings (afternoon tea), sells cakes and boxes to collect, and gift vouchers. The table plan and
// booking rules start from Saffron & Ember's; the menu, products and photos (the licensed pâtisserie photos) are its own.
// Safe to run again.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\{Restaurant, MenuItem};
use Illuminate\Support\Facades\{DB, Storage};
$src = Restaurant::find(17);
$r = Restaurant::where('slug', 'sable-rose-patisserie')->first();
if (! $r) {
    $r = $src->replicate(['stripe_id', 'pm_type', 'pm_last_four', 'connect_id', 'connect_ready']);
    $r->name = 'Sable & Rose Pâtisserie';
    $r->slug = 'sable-rose-patisserie';
    $keep = [];
    foreach (($src->settings ?? []) as $k => $v) {
        if (preg_match('/^(site|website|logo|domain|ga4|stripe|paypal|section_videos|hero_photos|photo$|menu_hero|brand|order|collection|delivery|takeaway|demo_hero|leisure)/', $k)) continue;
        $keep[$k] = $v;
    }
    $r->settings = $keep;
    $r->save();
    foreach ($src->users as $u) { $r->users()->syncWithoutDetaching([$u->id => ['role' => $u->pivot->role]]); }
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
$r->address = '7 Orchard Lane'; $r->town = 'Kendal'; $r->postcode = 'LA9 4QR';
foreach (['phone' => '01632 960418', 'email' => 'hello@example.com'] as $col => $val) {
    if (array_key_exists($col, $r->getAttributes())) { $r->$col = $val; }
}
$f = $r->features ?? [];
$f['on'] = array_values(array_unique(array_merge($f['on'] ?? [], ['shop', 'vouchers', 'ordering'])));
$f['off'] = array_values(array_diff($f['off'] ?? [], ['shop', 'vouchers', 'ordering']));
$r->features = $f;
$r->save();
// Breakfast, brunch and dinner: open every day, 9 till 9 (tables bookable from 9am to 8pm).
DB::table('service_periods')->where('restaurant_id', $r->id)->delete();
foreach ([1, 2, 3, 4, 5, 6, 7] as $d) {
    DB::table('service_periods')->insert(['restaurant_id' => $r->id, 'weekday' => $d, 'name' => '', 'first_booking' => '09:00', 'last_booking' => '20:00', 'created_at' => now(), 'updated_at' => now()]);
}
// The licensed pâtisserie photos (copied to Larkrise's folder by bd970) become this business's own.
$disk = Storage::disk('public');
$ids = ['688068113', '217439689', '42186402', '409438845', '44976726', '265573268', '126176063', '176331484', '293640457', '247042849', '136693338', '118313046'];
$p = [];
foreach ($ids as $id) {
    $from = 'site/62/bk-' . $id . '.jpg';
    $to = 'site/' . $r->id . '/pat-' . $id . '.jpg';
    if ($disk->exists($from) && ! $disk->exists($to)) { $disk->copy($from, $to); }
    if ($disk->exists($to)) { $p[$id] = $to; }
}
echo count($p) . " photos\n";
$hours = [];
foreach ([1, 2, 3, 4, 5, 6, 7] as $d) { $hours[$d] = [['from' => '09:00', 'until' => '20:30']]; }
$s = $r->settings ?? [];
$s = array_merge($s, ['tables_off' => false, 'vouchers_on' => true, 'ordering_on' => true, 'collection_on' => true, 'delivery_on' => false, 'order_pay' => 'later', 'collection_lead' => 60,
    'order_times' => 'own', 'order_interval' => 15, 'order_hours' => $hours, 'order_layout' => 'modern']);
$s['hero_photos'] = array_values(array_filter([$p['126176063'] ?? null, $p['688068113'] ?? null, $p['42186402'] ?? null]));
$s['site_photos'] = array_values($p);
$s['photo'] = $p['293640457'] ?? ($s['photo'] ?? null);
$r->settings = $s;
$r->save();
// The menu: all-day breakfast, brunch, mains, pâtisserie and desserts, and drinks (dishes and prices from the
// pâtisserie menu supplied for this demo; descriptions written for the demo).
$cafe = $r->menus()->where('name', 'Tea room menu')->first();
if ($cafe) { $cafe->name = 'Menu'; $cafe->save(); }
$cafe = $cafe ?? ($r->menus()->where('name', 'Menu')->where('kind', 'menu')->first() ?? $r->menus()->create(['name' => 'Menu', 'kind' => 'menu', 'visible' => true, 'sort' => 0]));
// Start the sections afresh (the demo's own menu only).
foreach ($cafe->sections as $old) { MenuItem::where('menu_section_id', $old->id)->delete(); $old->delete(); }
$v = ['vegetarian']; $vg = ['vegan']; $n = [];
$menu = [
    'All-day breakfast' => [
        ['Full breakfast', 'Two eggs fried or scrambled, two chicken sausages, two hash browns, grilled tomato, baked beans, mushrooms and toast.', 1300, $n],
        ['Vegetarian breakfast', 'Two eggs your way, two vegetarian sausages, two hash browns, tomato, beans, mushrooms and toast.', 1300, $v],
        ['Eggs on toast', 'Fried, scrambled or poached, on buttered white or wholemeal toast.', 600, $v],
        ['Omelette and toast', 'Choose two fillings: onion, cheese, tomato, mushroom, peppers or green chilli. Extra fillings £2 each.', 900, $v],
        ['Build your own breakfast', 'Pick what you like, £2 each: toast, sausage (meat or veg), hash brown, beans, mushrooms, tomato, egg, avocado, cheese or hollandaise. Grilled halloumi £3, smoked salmon £4.', 200, $n],
        ['Breakfast brioche bun', 'Fill a soft brioche bun with your choice from the build-your-own list.', 400, $n],
        ['High-protein scramble with avocado', 'Six egg whites and two yolks, scrambled or as an omelette, with two slices of brown toast, beans and half an avocado. About 700 calories.', 1000, $v],
        ['High-protein scramble with salmon', 'Six egg whites and two yolks with brown toast, beans and smoked salmon. About 580 calories.', 1200, $n],
        ['High-protein desi scramble', 'Spiced egg-white scramble or omelette with brown toast, beans and half an avocado. About 700 calories.', 1200, $v],
        ['High-protein chicken omelette', 'Four egg whites and two yolks with chicken, brown toast and beans. About 700 calories. Add half an avocado £2.', 1200, $n],
    ],
    'Avocado and croissants' => [
        ['Avocado on sourdough', 'Crushed avocado with chilli flakes and two poached eggs on sourdough. Add hollandaise £2.', 900, $v],
        ['Avocado and smoked salmon', 'Crushed avocado, smoked salmon and two poached eggs on sourdough.', 1200, $n],
        ['Chilli avocado and feta toast', 'Avocado on sourdough with feta, roasted chilli chickpeas and a drizzle of chilli oil. Add two poached eggs £2.', 1000, $v],
        ['Butter croissant', 'Flaky, all-butter and warm.', 400, $v],
        ['Croissant with scrambled eggs and beans', 'A lightly toasted croissant with creamy scrambled eggs and baked beans.', 900, $v],
        ['Croissant with avocado and eggs', 'Toasted croissant, crushed avocado, chilli flakes and two poached eggs. Add hollandaise £2.', 1000, $v],
        ['Croissant with salmon and avocado', 'Toasted croissant, avocado, smoked salmon and two poached eggs. Add hollandaise £2.', 1200, $n],
    ],
    'Benedicts' => [
        ['Salmon Benedict', 'Two poached eggs and smoked salmon on a toasted muffin with hollandaise.', 1200, $n],
        ['Avocado Benedict', 'Two poached eggs and crushed avocado on a toasted muffin with hollandaise. Add salmon £2.', 1200, $v],
        ['Crispy chicken Benedict', 'Fried chicken on toasted sourdough with two poached eggs and hollandaise.', 1200, $n],
        ['Chicken and hash Benedict', 'Sourdough, two spiced hash browns, crispy chicken and poached eggs with sriracha hollandaise.', 1200, $n],
        ['Onion bhaji Benedict', 'Warm naan with homemade onion bhajis, mint sauce, poached eggs and sriracha hollandaise.', 1200, $v],
    ],
    'Desi breakfast' => [
        ['Desi omelette', 'A spiced omelette with onion, herbs and chilli, with two parathas or toast. Add spicy beans £2.', 1000, $v],
        ['Halwa, paratha and channay', 'Sweet halwa and spiced chickpeas with two parathas, pickle and mint sauce.', 1100, $v],
        ['Channay and paratha', 'Spiced chickpeas with paratha.', 900, $v],
        ['Stuffed paratha', 'Keema and cheese, chicken and cheese, or spicy potato and cheese.', 800, $n],
    ],
    'Eggs from around the world' => [
        ['Lebanese eggs', 'Baba ghanoush, spiced potato cake, poached eggs and chilli oil with stone-baked naan.', 1200, $v],
        ['Turkish eggs', 'Garlic and mint labneh, roasted cherry tomatoes, two poached eggs and chilli oil with sourdough.', 1200, $v],
        ['Hot honey hash', 'Sourdough, spiced hash browns, avocado, grilled halloumi, poached eggs and hollandaise with chilli honey.', 1200, $v],
        ['Italian eggs', 'Sourdough with tomato pesto, cherry tomatoes, pickled onion, feta and poached eggs.', 1200, $v],
        ['Shakshuka', 'Eggs baked in a spiced tomato, pepper and chickpea sauce with labneh and toast. Add chicken £3.', 1100, $v],
        ['Garlic mushrooms and poached eggs', 'Creamy garlic mushrooms and two poached eggs on sourdough.', 1200, $v],
    ],
    'Breakfast naan' => [
        ['House breakfast naan', 'Fresh naan with beans, onion, tomato, mushrooms, mini hash browns, melted cheese and an egg. Add sausage £2.', 1200, $v],
        ['Desi breakfast naan', 'Fresh naan with beans, mushrooms, spiced hash browns, onion, green chilli, egg, tomato and cheese. Add sausage £2.', 1200, $v],
        ['Keema naan', 'Fresh naan with spiced keema, hash browns, peppers, jalapeño, egg and cheese.', 1200, $n],
        ['Chicken naan', 'Fresh naan with spiced chicken, hash browns, peppers, jalapeño, egg and cheese.', 1200, $n],
    ],
    'French toast and pancakes' => [
        ['French toast', 'Thick brioche with cream and icing sugar. Choose strawberry and chocolate, fresh fruit and maple syrup, or marshmallow and chocolate.', 1100, $v],
        ['Signature French toast', 'Brioche French toast in tiramisu, caramel biscuit, pistachio and kunafa, or banoffee style, with a pouring cream.', 1200, $v],
        ['Buttermilk pancakes', 'A fluffy stack with cream and icing sugar. Choose strawberry and chocolate, fresh fruit and maple syrup, or marshmallow and chocolate.', 1100, $v],
        ['Signature pancakes', 'Pancakes in tiramisu, caramel biscuit, pistachio and kunafa, or banoffee style, with a pouring cream.', 1200, $v],
    ],
    'Small plates' => [
        ['Soup of the day', 'With crusty bread.', 700, $v],
        ['Whipped garlic and chilli feta', 'With sourdough toast.', 800, $v],
        ['Meat samosas', 'Homemade, filled with spiced mince.', 700, $n],
        ['Seekh kebab', 'Minced chicken with onion, herbs, chilli and coriander.', 700, $n],
        ['Samosa chaat', 'Samosas with spiced chickpeas, sweet yogurt, chutneys and crispy onions. Make it a double £3.', 800, $v],
        ['Keema tacos', 'Three mini tacos with spiced keema, onion, peppers and cheese.', 700, $n],
        ['Hummus and naan', 'Creamy hummus with warm naan.', 700, $vg],
        ['Nachos', 'With cheese sauce, jalapeños, salsa and grated cheese. Add keema £3.', 700, $v],
        ['Garlic bread', 'Toasted ciabatta with garlic butter. Add cheese £1.', 600, $v],
        ['Dynamite prawns', 'Tempura prawns in a creamy chilli sauce with gem lettuce.', 900, $n],
        ['Dynamite chicken strips', 'Crispy chicken in a creamy chilli sauce. Add chips £3.', 900, $n],
    ],
    'Lunch and light meals' => [
        ['Panini, wrap or toastie', 'With chips. Peri chicken, tuna mayo, cheese and onion, keema, egg mayo, chicken mayo or crispy chicken.', 1000, $n],
        ['Seekh kebab wrap', 'Two kebabs in a tortilla with salad and chips.', 900, $n],
        ['Cheese and onion quiche', 'Homemade, with mash or chips and beans.', 1200, $v],
        ['Chicken masala quiche', 'Homemade, with mash or chips and beans.', 1400, $n],
        ['Fish finger sandwich', 'On white or wholemeal, with chips.', 1000, $n],
        ['Croque monsieur', 'Thick bread with your filling, cheese sauce and grated cheese, grilled. Add chips £3.', 900, $n],
        ['Loaded cheesy chips', 'Chips with cheese sauce and grated cheese. Topped with keema, peri chicken, chaat, seekh kebab or jalapeños; extra toppings £2.', 900, $n],
        ['Enchiladas', 'Filled wraps baked in a spiced tomato sauce with cheese, with salad and chips: beef and potato, sweet chilli chicken, or keema and cheese.', 1100, $n],
        ['Sausage and mash', 'Buttery mash, sausages, caramelised onions and gravy.', 1000, $n],
        ['Beef bourguignon', 'Slow-cooked beef with shallots, carrots and mushrooms in a rich gravy, with buttery mash.', 1300, $n],
        ['Chilli and rice', 'Slow-cooked beef chilli with kidney beans, labneh, nachos and basmati rice.', 1300, $n],
        ['Children’s menu', 'Popcorn chicken; macaroni cheese, sausage and mash or fish fingers, chips and beans; a mini sundae; and a juice or milk.', 800, $n],
    ],
    'Burgers' => [
        ['Classic beef smash', 'Cheese, lettuce, onion, tomato and burger sauce, with chips. Make it a double £2.', 1100, $n],
        ['Dynamite smash', 'Beef with jalapeños, cheese, salad and creamy chilli sauce, with chips.', 1300, $n],
        ['Hot crunch smash', 'Beef with spicy corn crunch, cheese, salad and burger sauce, with chips.', 1300, $n],
        ['Tex Mex smash', 'Beef with salsa, avocado, cheese, salad and burger sauce, with chips.', 1200, $n],
        ['Classic chicken burger', 'Crispy chicken breast with cheese, salad and burger sauce, with chips.', 1100, $n],
        ['Dynamite chicken burger', 'Crispy chicken with jalapeños, cheese, salad and creamy chilli sauce, with chips.', 1300, $n],
        ['Tex Mex chicken burger', 'Crispy chicken with salsa, avocado, cheese and salad, with chips.', 1200, $n],
        ['Halloumi and sweet chilli burger', 'Grilled halloumi, jalapeños, cheese and salad, with chips. Add avocado £2.', 1100, $v],
    ],
    'Pies' => [
        ['Shepherd’s pie', 'Minced lamb under mash with a cheesy crust, with peas and gravy.', 1400, $n],
        ['Beef and potato pie', 'Shortcrust pie with peas, mash or chips and gravy.', 1400, $n],
        ['Chicken and mushroom pie', 'In a creamy sauce, with peas, mash or chips.', 1400, $n],
        ['Spicy keema pie', 'Spiced minced lamb, with peas, spicy gravy and mash or chips.', 1400, $n],
        ['Masala chicken pie', 'Chicken masala in shortcrust, with peas, spicy gravy and mash or chips.', 1400, $n],
        ['Cheese and onion pie', 'With peas, gravy and mash or chips.', 1300, $v],
    ],
    'Grill, noodles and curry' => [
        ['Chicken Romana', 'Breaded chicken breast with creamy garlic sauce and salt and pepper chips.', 1400, $n],
        ['Chicken steak', 'Grilled chicken breast with a spiced tomato sauce and salt and pepper chips.', 1400, $n],
        ['Chicken parmo', 'Breaded chicken baked with a creamy sauce, chilli, peppers and cheese, with salt and pepper chips.', 1400, $n],
        ['Salt and pepper chips', 'With chilli flakes. Add chicken £3.', 900, $vg],
        ['Sweet chilli chicken noodles', 'Chicken, peppers and onion with spicy noodles and sesame.', 1300, $n],
        ['Chicken musakhan', 'Grilled chicken with caramelised onions, sumac, labneh and pine nuts on naan.', 1400, $n],
        ['Karahi chicken', 'A homemade Pakistani curry with two naan.', 1300, $n],
    ],
    'Pasta' => [
        ['Mushroom penne', 'Creamy mushroom sauce. Add chicken £2.', 1100, $v],
        ['Tomato and basil penne', 'Fresh tomato, basil and black pepper, with melted cheese. Ask for it with chilli.', 1000, $v],
        ['Chicken or keema penne', 'Spiced chicken or lamb in tomato and basil sauce with cheese.', 1200, $n],
        ['Lasagne', 'Homemade, with spiced mince, with chips or salad.', 1300, $n],
        ['Mac and cheese', 'With a garlic cheese sauce, grilled. Add keema or chicken £3.', 1000, $v],
    ],
    'Pâtisserie and cakes' => [
        ['Homemade scone', 'Warm, with our own jam and whipped cream. Add tea or an Americano £2.', 500, $v],
        ['Chocolate fudge cake', 'Light chocolate sponge with ganache and chocolate shavings, with chocolate sauce or hot custard.', 800, $v],
        ['Chocolate cake with mint custard', 'Our chocolate cake with a retro green mint custard.', 800, $v],
        ['Warm Bakewell cake', 'A rich almond sponge with a frangipane-like middle, served warm.', 800, $v],
        ['Tiramisu', 'Coffee-soaked sponge fingers and mascarpone cream: classic, caramel biscuit or pistachio.', 800, $v],
        ['Giant soft cookie', 'Crisp outside, soft inside, with cream: pistachio, double chocolate or caramel biscuit.', 700, $v],
        ['White chocolate and raspberry blondie', 'Warm, with soft-serve ice cream.', 700, $v],
        ['Warm brownie', 'With soft-serve and your choice of topping.', 700, $v],
        ['Brownie pieces', 'Brownie pieces with soft-serve and your choice of toppings.', 700, $v],
    ],
    'Crumbles' => [
        ['Custard and crumble', 'Buttery crumble with hot custard.', 700, $v],
        ['Apple crumble', 'With hot custard.', 700, $v],
        ['Tiramisu crumble', 'Tiramisu base, cream, crumble and hot custard.', 900, $v],
        ['Eton mess crumble', 'Strawberry compote, crumble, custard, vanilla cream and fresh berries.', 900, $v],
        ['Crème brûlée crumble', 'Apple, vanilla cream, crumble, custard and caramelised sugar.', 900, $v],
        ['Banoffee crumble', 'Banana and caramel, crumble, custard and toffee cream.', 900, $v],
        ['Pistachio kunafa crumble', 'Kunafa, custard, crumble and pistachio cream.', 900, $v],
    ],
    'Sundaes' => [
        ['Pistachio, kunafa and strawberry sundae', 'Soft-serve with pistachio, kunafa and fresh strawberries.', 700, $v],
        ['Strawberry popping sundae', 'Fresh strawberries and popping pearls with soft-serve.', 700, $v],
        ['Strawberry and hazelnut chocolate sundae', 'Soft-serve with fresh strawberries and chocolate spread.', 700, $v],
        ['Mango popping sundae', 'Mango compote and popping pearls with soft-serve.', 700, $v],
        ['Caramel biscuit sundae', 'Soft-serve with crushed caramel biscuits and sauce.', 700, $v],
        ['Sherbet sundae', 'Sherbet and popping pearls with soft-serve.', 700, $v],
    ],
    'Hot drinks' => [
        ['Espresso', 'Single or double.', 300, $vg],
        ['Americano', 'With or without milk.', 300, $vg],
        ['Flat white', '', 350, $v],
        ['Cappuccino', '', 400, $v],
        ['Latte', '', 400, $v],
        ['Mocha', 'Espresso and hot chocolate with steamed milk.', 500, $v],
        ['Chai latte', '', 500, $v],
        ['Spanish latte', '', 500, $v],
        ['Pistachio latte', '', 500, $v],
        ['Hot chocolate', 'Cream or marshmallows £1; vanilla, hazelnut or caramel syrup £1.', 500, $v],
        ['Tea', 'English breakfast, Earl Grey, green or mint. A pot £4.50.', 250, $vg],
        ['Asian tea', 'A cup, or £7.50 for a pot.', 450, $v],
        ['Loaded hot chocolate', 'Pistachio, hazelnut praline, chocolate orange or caramel biscuit, with cream and sauce.', 700, $v],
    ],
    'Cold drinks' => [
        ['Iced latte', 'Original, Spanish, brown sugar, caramel biscuit, pistachio, caramel, strawberry, banana bread, white chocolate or taro. Iced mocha the same price.', 500, $v],
        ['Iced matcha', 'Plain, latte, mocha, strawberry and vanilla, mango, banana bread, white chocolate or taro.', 700, $v],
        ['Milkshake', 'White chocolate and raspberry, hazelnut praline, caramel biscuit, strawberry or chocolate brownie.', 700, $v],
        ['Mango bubble frappé', 'Blended mango with popping mango pearls.', 800, $v],
        ['Strawberry bubble frappé', 'Blended strawberry cream with strawberry pearls.', 800, $v],
        ['Mocktail', 'Virgin mojito, orange and lime, strawberry daiquiri, mango and strawberry, or our two-tone sunset.', 500, $vg],
        ['Soft drinks', 'Cola, diet cola, lemonade and other cans.', 300, $vg],
        ['Fresh juice', 'Orange or apple.', 400, $vg],
        ['Mineral water', '', 250, $vg],
    ],
];
$sort = 0;
foreach ($menu as $sname => $items) {
    $sec = $cafe->sections()->create(['name' => $sname, 'sort' => $sort]);
    $sort++;
    foreach ($items as $i => [$name, $desc, $pence, $diet]) {
        $it = new MenuItem();
        $it->restaurant_id = $r->id;
        $it->forceFill(['menu_section_id' => $sec->id, 'name' => $name, 'description' => $desc, 'price_pence' => $pence, 'dietary' => $diet, 'photo' => null,
            'available' => true, 'on_menu_page' => true, 'takeaway' => true, 'sort' => $i, 'kind' => 'dish'])->save();
    }
}
// The shop: cakes and boxes to collect.
$pm = $r->menus()->where('kind', 'products')->first() ?? $r->menus()->create(['name' => 'Products', 'kind' => 'products', 'visible' => true, 'sort' => 9]);
$psec = $pm->sections()->first() ?? $pm->sections()->create(['name' => 'Products', 'sort' => 0]);
$cols = [
    'Celebration cakes' => [
        ['Raspberry and pistachio gâteau', 'Pistachio sponge, raspberry mousse and fresh berries. Serves 10. Order two days ahead.', 3800, '42186402'],
        ['Chocolate mirror cake', 'Dark chocolate mousse with a glossy glaze. Serves 10. Order two days ahead.', 4200, '265573268'],
        ['Fruit gâteau', 'Light sponge, cream and glazed seasonal fruit. Serves 12.', 4000, '126176063'],
    ],
    'Boxes to share' => [
        ['Petits gâteaux, box of six', 'A mix from the counter: tarts, domes and pavlovas.', 3000, '688068113'],
        ['Macarons, box of twelve', 'Raspberry, pistachio, salted caramel and vanilla.', 1800, '44976726'],
        ['Cupcakes, box of six', 'Strawberry, chocolate and vanilla.', 1500, '176331484'],
    ],
    'Viennoiserie' => [
        ['Croissants, box of four', 'All-butter. Collect from 10am.', 1000, '136693338'],
        ['Tartlets, box of four', 'Raspberry and lemon.', 1800, '217439689'],
    ],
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
        $it->forceFill(['menu_section_id' => $psec->id, 'name' => $name, 'description' => $desc, 'price_pence' => $pence, 'photo' => $p[$pic] ?? null, 'available' => true, 'on_menu_page' => false, 'takeaway' => true, 'sort' => $i, 'kind' => 'product'])->save();
        DB::table('collection_items')->updateOrInsert(['collection_id' => $cid, 'menu_item_id' => $it->id], ['sort' => $i]);
    }
}
$shopRow = DB::table('shops')->where('restaurant_id', $r->id)->first();
if ($shopRow) { DB::table('shops')->where('id', $shopRow->id)->update(['collections' => json_encode($colIds), 'visible' => 1]); }
else { DB::table('shops')->insert(['restaurant_id' => $r->id, 'name' => 'Shop', 'slug' => 'shop', 'intro' => 'Cakes and boxes to collect from the shop.', 'collections' => json_encode($colIds), 'visible' => 1, 'sort' => 0, 'created_at' => now(), 'updated_at' => now()]); }
$r->refresh();
echo "patisserie demo: business {$r->id} {$r->slug}; tables " . DB::table('tables')->where('restaurant_id', $r->id)->count() . '; dishes ' . MenuItem::where('restaurant_id', $r->id)->where('kind', 'dish')->count()
    . '; products ' . MenuItem::where('restaurant_id', $r->id)->where('kind', 'product')->count() . '; shop ' . (App\Support\SiteBuilder::has($r, 'shop') ? 'yes' : 'no') . '; books tables ' . ($r->takesTables() ? 'yes' : 'no') . "\n";

// Larkrise's café menu can be ordered for collection too, so its "Order online" page isn't empty.
$lark = Restaurant::where('slug', 'larkrise-bakery')->first();
if ($lark) { echo 'larkrise dishes for collection: ' . MenuItem::where('restaurant_id', $lark->id)->where('kind', 'dish')->update(['takeaway' => true]) . "\n"; }
// Tea room photos (licensed): the Tea room template's demo (this business) gets its own banner and photos first.
$tp = [];
foreach (glob(__DIR__ . '/tr/*.jpg') as $f) { $to = "site/{$r->id}/" . basename($f); $disk->put($to, file_get_contents($f)); $tp[basename($f, '.jpg')] = $to; }
if ($tp) {
    $s = $r->settings ?? [];
    $dh = (array) ($s['demo_hero'] ?? []); $dh['teahouse'] = $tp['tr-187660939']; $dh['patisserie'] = $p['126176063'] ?? ($dh['patisserie'] ?? ''); $s['demo_hero'] = array_filter($dh);
    $dp = (array) ($s['demo_photos'] ?? []); $dp['teahouse'] = array_values(array_filter([$tp['tr-2184763996'] ?? null, $tp['tr-941904890'] ?? null, $tp['tr-265808862'] ?? null, $tp['tr-2160208406'] ?? null])); $s['demo_photos'] = $dp;
    $s['site_photos'] = array_values(array_unique(array_merge((array) ($s['site_photos'] ?? []), array_values($tp))));
    $r->settings = $s; $r->save();
    echo count($tp) . " tea room photos\n";
}
