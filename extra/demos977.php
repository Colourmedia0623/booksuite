<?php
// Demo businesses of their own for the restaurant templates that aren't Indian food, so Saffron & Ember (an Indian
// restaurant) isn't behind every one. Each starts from Saffron & Ember's table plan and booking rules, with its own name,
// address, menu and the licensed photos chosen for its templates (copied from Saffron & Ember's folder). Safe to run again.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\{Restaurant, MenuItem};
use Illuminate\Support\Facades\{DB, Storage};
$disk = Storage::disk('public');
$src = Restaurant::find(17);
$srcS = $src->settings ?? [];
$v = ['vegetarian'];
$demos = [
    'harbour-kitchen' => ['name' => 'The Harbour Kitchen', 'addr' => ['2 Quay Street', 'Whitehaven', 'CA28 7AL'], 'phone' => '01632 960512', 'templates' => ['seafood'], 'menu' => [
        'Starters' => [['Rock oysters, half dozen', 'With shallot vinegar and lemon.', 1500, []], ['Fish soup', 'With rouille, croutons and gruyère.', 900, []], ['Crab on toast', 'Brown and white crab, pickled cucumber.', 1100, []], ['Salt and pepper squid', 'With garlic mayonnaise.', 900, []]],
        'Mains' => [['Whole grilled sea bass', 'With herb butter, new potatoes and greens.', 2400, []], ['Seafood linguine', 'Mussels, prawns and squid in tomato and chilli.', 2000, []], ['Beer-battered haddock', 'Chips, mushy peas and tartare sauce.', 1700, []], ['Shellfish platter for two', 'Lobster, crab, langoustines, mussels and oysters.', 7500, []]],
        'Desserts' => [['Lemon tart', 'With crème fraîche.', 750, $v], ['Sticky toffee pudding', 'With toffee sauce and vanilla ice cream.', 750, $v]],
    ]],
    'ironbark-grill' => ['name' => 'Ironbark Grill', 'addr' => ['41 Lowther Street', 'Carlisle', 'CA3 8EE'], 'phone' => '01632 960847', 'templates' => ['steakhouse'], 'menu' => [
        'Starters' => [['Sticky pork ribs', 'Slow-cooked, with house barbecue sauce.', 1000, []], ['Beef carpaccio', 'Parmesan, rocket and capers.', 1100, []], ['Grilled halloumi', 'With chilli honey.', 850, $v]],
        'Steaks' => [['Sirloin, 10oz', 'Dry-aged for 35 days. With chips and a sauce.', 3200, []], ['Ribeye, 10oz', 'Well marbled and full of flavour.', 3400, []], ['Fillet, 8oz', 'The most tender cut.', 3900, []], ['Chateaubriand for two', 'With two sides and two sauces.', 8200, []]],
        'Grill' => [['Ironbark burger', 'Double beef patty, cheddar, bacon and pickles.', 1700, []], ['Half chicken', 'Chargrilled, with peri-peri or garlic butter.', 1800, []]],
        'Sides' => [['Triple-cooked chips', '', 500, ['vegan']], ['Creamed spinach', '', 500, $v], ['Peppercorn sauce', '', 300, []]],
    ]],
    'kumo-japanese' => ['name' => 'Kumo Japanese Kitchen', 'addr' => ['12 Finkle Street', 'Kendal', 'LA9 4AB'], 'phone' => '01632 960293', 'templates' => ['sushi'], 'menu' => [
        'Small plates' => [['Edamame', 'With sea salt or chilli.', 500, ['vegan']], ['Gyoza', 'Pork or vegetable, pan-fried.', 750, []], ['Chicken karaage', 'With yuzu mayonnaise.', 850, []], ['Bao buns, pair', 'Crispy pork belly or tofu.', 900, []]],
        'Sushi and sashimi' => [['Salmon nigiri, pair', '', 600, []], ['Tuna sashimi', 'Five slices.', 1100, []], ['Dragon roll', 'Prawn tempura, avocado and eel sauce.', 1300, []], ['Chef’s selection', 'Twelve pieces of nigiri and maki.', 2600, []]],
        'Mains' => [['Tonkotsu ramen', 'Rich pork broth, chashu, egg and greens.', 1500, []], ['Black cod miso', 'With pickled ginger and rice.', 2800, []], ['Chicken katsu curry', 'With rice and pickles.', 1500, []]],
    ]],
    'maison-rouge' => ['name' => 'The Corner Bistro', 'addr' => ['9 Bank Street', 'Keswick', 'CA12 5JY'], 'phone' => '01632 960664', 'templates' => ['bistro'], 'menu' => [
        'Starters' => [
            ['Bistro wings', 'Chicken wings tossed in buffalo, barbecue or sweet soy glaze, with celery, carrot and a blue cheese or ranch dip.', 1100, []],
            ['Firecracker prawns', 'Crispy prawns in a creamy chilli sauce, with a sweet soy dip.', 1100, []],
            ['Warm crab dip', 'Crab baked with cream and two cheeses, with toasted pitta.', 1300, []],
            ['Loaded nachos', 'Tortilla chips with cheese sauce, salsa, guacamole and soured cream. Add chilli beef £3 or chicken £4.', 950, $v],
            ['Mezze board', 'Falafel, hummus, tzatziki, Greek salad and warm pitta.', 1300, $v],
            ['Spinach and feta dip', 'Baked with garlic, parmesan and cream cheese, with pitta.', 950, $v],
            ['Vegetable spring rolls', 'With a sweet chilli dip.', 800, ['vegan']],
            ['Bacon and cheese fries', 'Fries with cheese sauce, crispy bacon and ranch.', 800, []],
            ['Mozzarella sticks', 'With a tomato dip.', 750, $v],
            ['Crispy sprouts', 'Brussels sprouts with bacon and a balsamic glaze.', 750, []],
            ['Mussels in white wine', 'Garlic, butter and chilli, with garlic bread.', 1100, []],
            ['Salt and chilli squid', 'With a dill yoghurt dip.', 1000, []],
        ],
        'Bruschetta' => [
            ['Smoked salmon and caviar', 'Smoked salmon, cream cheese, dill and a spoon of caviar.', 1200, [], 'br-01'],
            ['Fillet steak and truffle', 'Seared beef fillet, rocket, truffle oil and shaved truffle.', 1400, [], 'br-02'],
            ['Manchego and jamón', 'Manchego, cured ham, quince paste and olive oil.', 1100, [], 'br-03'],
            ['Wild mushrooms', 'Garlic mushrooms with thyme and a truffle glaze.', 900, ['vegetarian'], 'br-04'],
            ['Avocado and charred octopus', 'Crushed avocado, grilled octopus, smoked paprika and lime.', 1300, [], 'br-05'],
            ['Goat’s cheese and fig', 'Goat’s cheese, fig jam, honeycomb and pistachio.', 950, ['vegetarian'], 'br-06'],
            ['Garlic prawn', 'Prawns with garlic, lemon, parsley and chilli.', 1100, [], 'br-07'],
            ['Burrata and pomegranate', 'Burrata, pomegranate, basil and balsamic pearls.', 1050, ['vegetarian'], 'br-08'],
            ['Tomato confit', 'Slow-roasted tomatoes, garlic, thyme and olive oil.', 800, ['vegan'], 'br-09'],
            ['Burrata and cherry tomato', 'Burrata, cherry tomatoes, basil and truffle oil.', 1050, ['vegetarian'], 'br-10'],
            ['Salmon and avocado rose', 'Smoked salmon, cream cheese, dill and an avocado rose.', 1150, [], 'br-11'],
            ['Honey peach and ricotta', 'Whipped ricotta, honey-glazed peach, almonds and mint.', 900, ['vegetarian'], 'br-12'],
            ['Garlic butter prawns', 'Prawns in garlic butter with herbs and lemon zest.', 1100, [], 'br-13'],
            ['Beetroot and feta', 'Roasted beetroot, feta, micro herbs and olive oil.', 850, ['vegetarian'], 'br-14'],
            ['Pesto and mozzarella', 'Mozzarella, basil pesto and cherry tomatoes.', 850, ['vegetarian'], 'br-15'],
            ['Creamy mushroom and thyme', 'Mushrooms in cream with thyme, garlic and black pepper.', 850, ['vegetarian'], 'br-16'],
            ['Mediterranean olive', 'Olives, feta, sun-dried tomato and oregano.', 800, ['vegetarian'], 'br-17'],
            ['Spiced chicken melt', 'Spiced chicken under melted cheese with fresh herbs.', 1000, [], 'br-18'],
            ['Fig, walnut and brie', 'Brie, fresh fig, walnuts and a honey drizzle.', 950, ['vegetarian'], 'br-19'],
            ['Roasted pepper and pine nut', 'Roasted peppers, pine nuts, garlic and basil.', 800, ['vegan'], 'br-20'],
            ['Avocado and soft egg', 'Crushed avocado, a soft egg, chilli flakes and herbs.', 900, ['vegetarian'], 'br-21'],
            ['Strawberry and burrata', 'Fresh strawberries, burrata, basil and balsamic.', 1000, ['vegetarian'], 'br-22'],
            ['Lemon and artichoke', 'Artichoke, lemon zest, herbs and parmesan.', 850, ['vegetarian'], 'br-23'],
            ['Dates and almond', 'Cream cheese, dates, almonds, honey and cinnamon.', 850, ['vegetarian'], 'br-24'],
        ],
        'Salads' => [
            ['Cobb salad', 'Leaves, tomato, cucumber, avocado, bacon, egg, blue cheese and grilled chicken. Half £10.', 1400, []],
            ['Greek salad', 'Olives, feta, tomato, cucumber, red onion and pitta. Half £8.', 1100, $v],
            ['Caesar salad', 'Romaine, parmesan, croutons and Caesar dressing. Half £7.', 900, $v],
            ['Strawberry and spinach salad', 'Candied pecans, goat’s cheese and a strawberry balsamic dressing. Half £9.', 1200, $v],
            ['House salad', 'Mixed leaves, cucumber, tomato, cheddar and croutons. Half £6. Add chicken £4, salmon £5, prawns £5 or steak £6.', 800, $v],
        ],
        'Soups and sides' => [
            ['Soup of the day', 'A cup, or £7.50 for a bowl, with bread.', 550, $v],
            ['Seafood chowder', 'Smoked haddock, prawns and sweetcorn. A cup, or £8.50 for a bowl.', 650, []],
            ['Fries or sweet potato fries', '', 400, ['vegan']],
            ['Onion rings', '', 450, $v],
            ['Roasted vegetables', '', 450, ['vegan']],
            ['Side Caesar or house salad', '', 500, $v],
        ],
        'Sandwiches and burgers' => [
            ['Barbecue chicken ciabatta', 'Grilled chicken, bacon, cheddar and barbecue mayo, with fries.', 1400, []],
            ['Bistro club', 'Roast chicken, ham, bacon, two cheeses and salad on toast, with fries.', 1400, []],
            ['Reuben', 'Salt beef, sauerkraut, Swiss cheese and Russian dressing on rye, with fries.', 1400, []],
            ['Pulled pork bun', 'Slow-roasted pork with slaw and barbecue sauce, with fries.', 1300, []],
            ['Bistro burger', 'Beef patty, cheddar, pickles and burger sauce on brioche, with fries.', 1400, []],
            ['Blue cheese and bacon burger', 'With a Dijon mayonnaise, with fries.', 1600, []],
            ['Buttermilk chicken burger', 'Crispy chicken, pickles and ranch on brioche, with fries.', 1400, []],
            ['Black bean burger', 'With chipotle mayo, cheddar and salad, with fries.', 1200, $v],
            ['Steak and cheese roll', 'Sliced steak, onions, peppers and melted cheese, with fries.', 1500, []],
            ['Chicken Caesar wrap', 'Grilled chicken, romaine and parmesan, with fries.', 1300, []],
            ['Crab cake brioche', 'A crab cake with dill mayonnaise, with fries.', 1600, []],
        ],
        'Mains' => [
            ['Pan-fried salmon', 'On herb rice with the vegetable of the day.', 1900, []],
            ['Crab cakes', 'Two crab cakes with rice and vegetables.', 2200, []],
            ['Mediterranean chicken', 'Marinated chicken with rice, Greek salad, pitta and garlic mayonnaise.', 1500, []],
            ['Fish and chips', 'Battered cod, fries, slaw and dill sauce.', 1600, []],
            ['Penne alla vodka', 'Pink tomato cream sauce with parmesan and garlic bread. Add chicken £4 or prawns £5.', 1400, $v],
            ['Meatloaf', 'With gravy, crushed potatoes and vegetables.', 1500, []],
            ['Ribeye steak, 10oz', 'With crushed potatoes and vegetables.', 2600, []],
            ['Prawn and chorizo gumbo', 'Spiced tomato sauce with peppers and rice, with garlic bread.', 1700, []],
            ['Blackened tacos', 'Prawns, chicken or steak with charred corn, pickled cabbage and a spicy mayo.', 1400, []],
        ],
        'Drinks' => [
            ['Soft drinks', 'Cola, diet cola, lemonade, ginger ale.', 300, ['vegan']],
            ['Iced tea', 'Sweet or unsweetened. Add lavender, strawberry, cherry or vanilla 50p.', 300, ['vegan']],
            ['Filter coffee', 'Regular or decaf.', 250, ['vegan']],
        ],
    ]],
    'copper-pan' => ['name' => 'The Copper Pan', 'addr' => ['3 Castle Street', 'Cockermouth', 'CA13 9EU'], 'phone' => '01632 960381', 'templates' => ['grand', 'classic', 'patiofine', 'brasserie', 'patio', 'elegant'], 'menu' => [
        'To start' => [['Seared scallops', 'Cauliflower purée, black pudding and apple.', 1400, []], ['Heritage tomato salad', 'Burrata, basil oil and sourdough.', 1000, $v], ['Ham hock terrine', 'Piccalilli and toast.', 950, []]],
        'Main courses' => [['Lamb rump', 'Dauphinoise potatoes, peas and mint jus.', 2600, []], ['Roast cod', 'Crushed potatoes, samphire and brown shrimp butter.', 2400, []], ['Cumbrian beef fillet', 'Truffle mash, greens and red wine sauce.', 3400, []], ['Beetroot wellington', 'Chestnut, spinach and a rich gravy.', 1900, ['vegan']]],
        'Puddings' => [['Dark chocolate delice', 'Salted caramel and crème fraîche.', 900, $v], ['Lemon posset', 'Raspberries and shortbread.', 800, $v]],
    ]],
    'lantern-inn' => ['name' => 'The Lantern Inn', 'addr' => ['Main Street', 'Braithwaite', 'CA12 5SY'], 'phone' => '01632 960725', 'templates' => ['pub', 'casual'], 'menu' => [
        'Pub classics' => [['Fish and chips', 'Beer-battered haddock, mushy peas and tartare.', 1600, []], ['Cumberland sausage and mash', 'With onion gravy.', 1500, []], ['Steak and ale pie', 'Shortcrust, with chips or mash.', 1700, []], ['Lantern burger', 'Cheddar, bacon, onion rings and chips.', 1600, []]],
        'Lighter bites' => [['Soup of the day', 'With crusty bread.', 700, $v], ['Ploughman’s', 'Local cheese, ham, pickles and bread.', 1200, []], ['Club sandwich', 'Chicken, bacon, egg and salad, with fries.', 1100, []]],
        'Sunday roasts' => [['Roast beef', 'Yorkshire pudding, roast potatoes and vegetables.', 1800, []], ['Nut roast', 'With all the trimmings.', 1600, $v]],
        'Puddings' => [['Sticky toffee pudding', 'With custard or ice cream.', 700, $v], ['Apple crumble', 'With custard.', 700, $v]],
    ]],
];
$map = [];
foreach ($demos as $slug => $d) {
    $r = Restaurant::where('slug', $slug)->first();
    if (! $r) {
        $r = $src->replicate(['stripe_id', 'pm_type', 'pm_last_four', 'connect_id', 'connect_ready']);
        $r->name = $d['name']; $r->slug = $slug;
        $keep = [];
        foreach ($srcS as $k => $val) { if (preg_match('/^(site|website|logo|domain|ga4|stripe|paypal|section_videos|hero_photos|photo$|menu_hero|brand|order|collection|delivery|takeaway|demo_)/', $k)) continue; $keep[$k] = $val; }
        $r->settings = $keep;
        $r->save();
        foreach ($src->users as $u) { $r->users()->syncWithoutDetaching([$u->id => ['role' => $u->pivot->role]]); }
        $areaMap = [];
        foreach (DB::table('areas')->where('restaurant_id', $src->id)->get() as $a) { $row = (array) $a; $old = $row['id']; unset($row['id']); $row['restaurant_id'] = $r->id; $areaMap[$old] = DB::table('areas')->insertGetId($row); }
        foreach (DB::table('tables')->where('restaurant_id', $src->id)->get() as $t) { $row = (array) $t; unset($row['id']); $row['restaurant_id'] = $r->id; $row['area_id'] = $areaMap[$row['area_id']] ?? null; if (array_key_exists('order_code', $row)) { $row['order_code'] = null; } DB::table('tables')->insert($row); }
        foreach (DB::table('service_periods')->where('restaurant_id', $src->id)->get() as $sp) { $row = (array) $sp; unset($row['id']); $row['restaurant_id'] = $r->id; DB::table('service_periods')->insert($row); }
    }
    [$r->address, $r->town, $r->postcode] = $d['addr'];
    foreach (['phone' => $d['phone'], 'email' => 'hello@example.com'] as $col => $val) { if (array_key_exists($col, $r->getAttributes())) { $r->$col = $val; } }
    // Photos: each of its templates' banner and photos from Saffron & Ember's demo settings, copied to its own folder.
    $copy = function ($from) use ($disk, $r) { if (! $from || ! $disk->exists($from)) return null; $to = "site/{$r->id}/" . basename($from); if (! $disk->exists($to)) { $disk->copy($from, $to); } return $to; };
    $s = $r->settings ?? [];
    $dh = []; $dp = []; $all = [];
    foreach ($d['templates'] as $t) {
        if ($h = $copy(((array) ($srcS['demo_hero'] ?? []))[$t] ?? null)) { $dh[$t] = $h; $all[] = $h; }
        $dp[$t] = array_values(array_filter(array_map($copy, (array) (((array) ($srcS['demo_photos'] ?? []))[$t] ?? []))));
        $all = array_merge($all, $dp[$t]);
    }
    $all = array_values(array_unique($all));
    $s['demo_hero'] = $dh; $s['demo_photos'] = $dp;
    $s['hero_photos'] = array_slice($all, 0, 1);
    $s['site_photos'] = $all;
    $s['photo'] = $all[0] ?? null;
    $s['tables_off'] = false;
    $r->settings = $s;
    $r->save();
    // The menu (its own dishes; replaced on each run).
    $m = $r->menus()->where('kind', 'menu')->first() ?? $r->menus()->create(['name' => 'Menu', 'kind' => 'menu', 'visible' => true, 'sort' => 0]);
    $r->menus()->where('kind', 'menu')->where('id', '!=', $m->id)->update(['visible' => false]);
    $m->name = 'Menu'; $m->visible = true; $m->save();
    foreach ($m->sections as $old) { MenuItem::where('menu_section_id', $old->id)->delete(); $old->delete(); }
    $so = 0;
    foreach ($d['menu'] as $sname => $items) {
        $sec = $m->sections()->create(['name' => $sname, 'sort' => $so++]);
        foreach ($items as $i => $row) {
            [$n, $desc, $pence, $diet] = $row; $pic = $row[4] ?? null; $photo = null;
            if ($pic && is_file(__DIR__ . "/br/{$pic}.jpg")) { $photo = "site/{$r->id}/{$pic}.jpg"; $disk->put($photo, file_get_contents(__DIR__ . "/br/{$pic}.jpg")); }
            $it = new MenuItem(); $it->restaurant_id = $r->id;
            $it->forceFill(['menu_section_id' => $sec->id, 'name' => $n, 'description' => $desc, 'price_pence' => $pence, 'dietary' => $diet, 'photo' => $photo, 'available' => true, 'on_menu_page' => true, 'takeaway' => false, 'sort' => $i, 'kind' => 'dish'])->save();
        }
    }
    echo "{$r->id} {$slug}: " . count($all) . " photos, " . MenuItem::where('restaurant_id', $r->id)->where('kind', 'dish')->count() . " dishes\n";
}
