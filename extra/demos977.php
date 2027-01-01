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
    'maison-rouge' => ['name' => 'Maison Rouge Bistro', 'addr' => ['9 Bank Street', 'Keswick', 'CA12 5JY'], 'phone' => '01632 960664', 'templates' => ['bistro', 'elegant'], 'menu' => [
        'Entrées' => [['French onion soup', 'With a gruyère crouton.', 800, $v], ['Chicken liver pâté', 'With toasted brioche and chutney.', 900, []], ['Goat’s cheese salad', 'Walnuts, beetroot and honey.', 850, $v]],
        'Plats' => [['Steak frites', 'Bavette with béarnaise and fries.', 2400, []], ['Moules marinière', 'White wine, garlic and cream, with fries.', 1800, []], ['Duck confit', 'With lentils and a cherry sauce.', 2200, []], ['Wild mushroom risotto', 'With parmesan and truffle oil.', 1700, $v]],
        'Desserts' => [['Crème brûlée', 'Vanilla, with a shortbread biscuit.', 750, $v], ['Tarte tatin', 'With crème fraîche.', 800, $v], ['Cheese board', 'Three French cheeses with crackers.', 1100, $v]],
    ]],
    'copper-pan' => ['name' => 'The Copper Pan', 'addr' => ['3 Castle Street', 'Cockermouth', 'CA13 9EU'], 'phone' => '01632 960381', 'templates' => ['grand', 'classic', 'patiofine', 'brasserie', 'patio'], 'menu' => [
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
        foreach ($items as $i => [$n, $desc, $pence, $diet]) {
            $it = new MenuItem(); $it->restaurant_id = $r->id;
            $it->forceFill(['menu_section_id' => $sec->id, 'name' => $n, 'description' => $desc, 'price_pence' => $pence, 'dietary' => $diet, 'photo' => null, 'available' => true, 'on_menu_page' => true, 'takeaway' => false, 'sort' => $i, 'kind' => 'dish'])->save();
        }
    }
    echo "{$r->id} {$slug}: " . count($all) . " photos, " . MenuItem::where('restaurant_id', $r->id)->where('kind', 'dish')->count() . " dishes\n";
}
