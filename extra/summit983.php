<?php
// Foundry Hall: the demo business for the Conference & events template. An events venue with no table bookings:
// four function rooms, a run of ticketed events over the coming months, and photos copied from Saffron & Ember's
// licensed restaurant set (swap for conference photos when we have them). Safe to run again: rooms and events are rebuilt.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\{Restaurant, Event, FunctionSpace};
use Illuminate\Support\Facades\Storage;
$disk = Storage::disk('public');
$src = Restaurant::find(17);
$srcS = $src->settings ?? [];
$r = Restaurant::where('slug', 'foundry-hall')->first();
if (! $r) {
    $r = $src->replicate(['stripe_id', 'pm_type', 'pm_last_four', 'connect_id', 'connect_ready']);
    $r->name = 'Foundry Hall'; $r->slug = 'foundry-hall';
    $keep = [];
    foreach ($srcS as $k => $val) { if (preg_match('/^(site|website|logo|domain|ga4|stripe|paypal|section_videos|hero_photos|photo$|menu_hero|brand|order|collection|delivery|takeaway|demo_)/', $k)) continue; $keep[$k] = $val; }
    $r->settings = $keep;
    $r->save();
    foreach ($src->users as $u) { $r->users()->syncWithoutDetaching([$u->id => ['role' => $u->pivot->role]]); }
}
$r->name = 'Foundry Hall';
[$r->address, $r->town, $r->postcode] = ['14 Canal Wharf', 'Lancaster', 'LA1 1SX'];
foreach (['phone' => '01632 960731', 'email' => 'hello@example.com'] as $col => $val) { if (array_key_exists($col, $r->getAttributes())) { $r->$col = $val; } }
$f = $r->features ?? [];
$f['on'] = array_values(array_unique(array_merge($f['on'] ?? [], ['events', 'functions'])));
$f['off'] = array_values(array_diff($f['off'] ?? [], ['events', 'functions']));
$r->features = $f;

// Photos: the room and table shots from the restaurant set.
$names = ['fd-189410501', 'fd-1785549098', 'fd-70247724', 'fd-426769597', 'bi-511237516', 'fd-1659573638', 'fd-1780938315', 'bi-2115714091', 'fd-560201015', 'fd-2008642490', 'fd-1283527131', 'bi-187332671'];
$find = function (string $n) use ($disk) {
    foreach (["site/17/{$n}.jpg", "site/67/{$n}.jpg", "site/68/{$n}.jpg"] as $p) { if ($disk->exists($p)) return $p; }
    foreach ($disk->allFiles('site') as $p) { if (basename($p) === "{$n}.jpg") return $p; }
    return null;
};
$pics = [];
foreach ($names as $n) {
    if (! ($from = $find($n))) continue;
    $to = "site/{$r->id}/{$n}.jpg";
    if (! $disk->exists($to)) { $disk->copy($from, $to); }
    $pics[] = $to;
}
$pic = fn (int $i) => $pics ? $pics[$i % count($pics)] : null;
$s = $r->settings ?? [];
$s['tables_off'] = true;
$s['demo_hero'] = ['summit' => $pic(0)];
$s['demo_photos'] = ['summit' => $pics];
$s['hero_photos'] = array_filter([$pic(0)]);
$s['site_photos'] = $pics;
$s['photo'] = $pic(0);
$r->settings = $s;
$r->save();

// Function rooms.
FunctionSpace::where('restaurant_id', $r->id)->delete();
$rooms = [
    ['The Great Hall', 'Our largest room: high ceilings, a stage and its own bar. For conferences, awards nights and dinners.', ['theatre' => 300, 'cabaret' => 180, 'banquet' => 220, 'reception' => 350], 180000, 110000, 150000, 1],
    ['The Loom Room', 'A bright, flexible room for training days, workshops and product launches, with two big screens.', ['theatre' => 80, 'classroom' => 48, 'ushape' => 28, 'cabaret' => 56], 65000, 40000, 50000, 2],
    ['The Boardroom', 'One long table, a screen and video calling, with coffee brought in through the day.', ['boardroom' => 16], 28000, 18000, 0, 3],
    ['The Terrace Suite', 'Looking over the canal, with doors onto the terrace. Made for receptions and summer parties.', ['reception' => 120, 'banquet' => 90, 'cabaret' => 64], 75000, 0, 90000, 4],
];
foreach ($rooms as $i => [$n, $d, $l, $day, $half, $eve, $pi]) {
    $sp = new FunctionSpace(); $sp->restaurant_id = $r->id;
    $sp->forceFill(['name' => $n, 'description' => $d, 'layouts' => $l, 'day_pence' => $day, 'half_day_pence' => $half, 'evening_pence' => $eve, 'photo' => $pic($pi), 'active' => true, 'sort' => $i])->save();
}

// Events: two or three a fortnight for the next six months (only those without bookings are replaced).
Event::where('restaurant_id', $r->id)->whereDoesntHave('bookings')->delete();
$kinds = [
    ['Northern Business Summit', 'A day of talks and panels on growing a business in the North, with lunch and an evening drinks reception.', 9, 17, 14500, 250],
    ['Digital Marketing Masterclass', 'A hands-on morning on search, social and email, for small teams doing it themselves.', 9, 13, 6500, 60],
    ['Leadership Breakfast', 'Breakfast and a short talk from a local business leader, then time to meet people.', 7, 9, 2500, 80],
    ['Founders’ Meetup', 'An informal evening for people starting or running their own business. First drink included.', 18, 21, 0, 120],
    ['Design & Build Conference', 'Architects, builders and designers on better buildings, with an exhibition hall.', 9, 17, 12000, 220],
    ['Wellbeing at Work Workshop', 'Practical ways to look after yourself and your team, with plenty of time for questions.', 10, 15, 4500, 40],
    ['AI for Small Business', 'What the new tools can really do for a small business, shown live, without the jargon.', 13, 17, 5500, 70],
    ['Winter Networking Evening', 'Canapés, drinks and good conversation in the Great Hall.', 18, 22, 1500, 200],
];
$start = now()->startOfDay()->addDays(3);
$made = 0;
for ($w = 0; $w < 26; $w++) {
    $day = $start->copy()->addWeeks($w);
    foreach (array_slice([0, 2, 4], 0, $w % 2 ? 2 : 3) as $j => $offset) {
        [$t, $d, $h1, $h2, $p, $cap] = $kinds[($w * 3 + $j) % count($kinds)];
        $date = $day->copy()->addDays($j === 2 ? 0 : $offset);
        $ev = new Event(); $ev->restaurant_id = $r->id;
        $ev->forceFill(['title' => $t, 'description' => $d, 'starts_at' => $date->copy()->setTime($h1, 0), 'ends_at' => $date->copy()->setTime($h2, 0), 'capacity' => $cap, 'max_per_booking' => 10, 'price_pence' => $p, 'published' => true, 'photo' => $pic(($w + $j) % max(1, count($pics)))])->save();
        $made++;
    }
}
echo "{$r->id} foundry-hall: " . count($pics) . " photos, " . FunctionSpace::where('restaurant_id', $r->id)->count() . " rooms, {$made} events\n";
