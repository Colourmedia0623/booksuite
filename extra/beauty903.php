<?php
// The Wellness template's demo: "Still Water Beauty", a beauty and spa business made from the salon demo's setup
// (opening times, booking settings), with its own treatments, therapists and drawn pictures. Safe to run again.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\{Restaurant, SpaService};
use Illuminate\Support\Facades\{DB, Storage};
$src = Restaurant::find(58);
$r = Restaurant::where('slug', 'still-water-beauty')->first();
if (! $r) {
    $r = $src->replicate(['stripe_id', 'pm_type', 'pm_last_four', 'connect_id', 'connect_ready']);
    $r->name = 'Still Water Beauty';
    $r->slug = 'still-water-beauty';
    $keep = [];
    foreach (($src->settings ?? []) as $k => $v) {
        if (preg_match('/^(site|website|logo|domain|ga4|stripe|paypal|section_videos|hero_photos|photo$|leisure_photos|salon_)/', $k)) continue;
        $keep[$k] = $v;
    }
    $r->settings = $keep;
    $r->save();
    foreach ($src->users as $u) { $r->users()->syncWithoutDetaching([$u->id => ['role' => $u->pivot->role]]); }
    foreach (DB::table('service_periods')->where('restaurant_id', $src->id)->get() as $p) {
        $row = (array) $p; unset($row['id']); $row['restaurant_id'] = $r->id; DB::table('service_periods')->insert($row);
    }
}
// The pictures: drawn for this demo, stored as the business's own.
$disk = Storage::disk('public');
$files = [];
foreach (glob(__DIR__ . '/spa/*.jpg') as $f) {
    $to = 'site/' . $r->id . '/' . basename($f);
    if (! $disk->exists($to)) { $disk->put($to, file_get_contents($f)); }
    $files[basename($f, '.jpg')] = $to;
}
$s = $r->settings ?? [];
$hero = [$files['banner-treatment-room'], $files['banner-glow-shelf'], $files['banner-stones-calm']];
$s['hero_photos'] = $hero;
$s['site_photos'] = array_values(array_merge($hero, array_diff(array_values($files), $hero, [$files['banner-offer']]), [$files['banner-offer']]));
$s['photo'] = $files['scene-reception'];
$s['leisure_photos'] = ['salon' => $files['scene-towels']];
$s['site_geo'] = $src->setting('site_geo');
$r->settings = $s;
$r->save();
// Therapists, each a bookable person.
$team = [['Maya Linden', 'Senior therapist'], ['Isla Grant', 'Beauty therapist'], ['Nina Okafor', 'Massage therapist'], ['Freya Shaw', 'Nail and brow technician']];
$res = [];
foreach ($team as $i => [$name, $job]) {
    $sid = DB::table('pos_staff')->where('restaurant_id', $r->id)->where('name', $name)->value('id')
        ?? DB::table('pos_staff')->insertGetId(['restaurant_id' => $r->id, 'name' => $name, 'pin_hash' => '', 'role' => 'staff', 'job' => $job, 'area' => 'spa', 'active' => 1, 'in_tips' => 0, 'till' => 0, 'created_at' => now(), 'updated_at' => now()]);
    $res[$name] = DB::table('spa_resources')->where('restaurant_id', $r->id)->where('pos_staff_id', $sid)->value('id')
        ?? DB::table('spa_resources')->insertGetId(['restaurant_id' => $r->id, 'pos_staff_id' => $sid, 'kind' => 'staff', 'area' => 'salon', 'name' => $name, 'subtitle' => $job, 'capacity' => 1, 'active' => 1, 'sort' => $i, 'created_at' => now(), 'updated_at' => now()]);
}
$skin = [$res['Maya Linden'], $res['Isla Grant']];
$body = [$res['Maya Linden'], $res['Nina Okafor']];
$hands = [$res['Freya Shaw'], $res['Isla Grant']];
$menu = [
    ['Facials', 'Express glow facial', 'Cleanse, exfoliate, mask and moisturise. A quick lift for tired skin.', 30, 4000, $skin],
    ['Facials', 'Signature facial', 'Our full facial, matched to your skin on the day, with a face and scalp massage.', 60, 7000, $skin],
    ['Facials', 'Deep cleanse facial', 'Steam, extractions and a clay mask for congested skin.', 75, 8200, $skin],
    ['Massage', 'Back, neck and shoulder massage', 'Firm or gentle, focused where you hold tension.', 30, 4200, $body],
    ['Massage', 'Full body massage', 'Head to toe with warm oil, at the pressure you like.', 60, 7200, $body],
    ['Massage', 'Hot stone massage', 'Smooth warm stones to ease deep muscle aches.', 75, 8500, $body],
    ['Massage', 'Pregnancy massage', 'Side-lying and supported, from the second trimester.', 60, 7200, $body],
    ['Body', 'Body polish', 'A sugar scrub and rich body cream for soft skin.', 45, 5500, $body],
    ['Body', 'Seaweed body wrap', 'A warming wrap and a scalp massage while it works.', 60, 6800, $body],
    ['Nails', 'Gel manicure', 'Shape, cuticle care and a gel colour that lasts.', 45, 3500, $hands],
    ['Nails', 'Gel pedicure', 'A foot soak, file and gel colour.', 60, 4200, $hands],
    ['Nails', 'File and polish', 'Tidy nails and a classic polish.', 30, 2200, $hands],
    ['Brows and lashes', 'Brow shape and tint', 'Shaped by wax and thread, then tinted to suit.', 30, 2400, $hands],
    ['Brows and lashes', 'Lash lift and tint', 'Natural lashes, lifted and darkened for six weeks or so.', 45, 4500, $hands],
    ['Waxing', 'Half leg wax', 'Knee down, with a soothing lotion after.', 30, 2600, $hands],
    ['Waxing', 'Underarm wax', 'Quick and tidy.', 15, 1200, $hands],
];
foreach ($menu as $i => [$cat, $name, $desc, $min, $pence, $who]) {
    $sv = SpaService::where('restaurant_id', $r->id)->where('name', $name)->first() ?? new SpaService();
    $sv->restaurant_id = $r->id;
    $sv->forceFill(['area' => 'salon', 'name' => $name, 'category' => $cat, 'description' => $desc, 'duration_min' => $min, 'buffer_min' => 10, 'interval_min' => 15, 'max_people' => 1,
        'price_pence' => $pence, 'per_person' => false, 'needs' => 'staff', 'active' => true, 'on_till' => true, 'members_only' => false, 'sort' => $i, 'colour' => SpaService::COLOURS[$i % count(SpaService::COLOURS)]])->save();
    $sv->resources()->sync($who);
}
echo "beauty demo: business {$r->id} {$r->slug}; photos " . count($s['site_photos']) . "; treatments " . SpaService::where('restaurant_id', $r->id)->count() . "; team " . count($res) . "; areas " . json_encode(App\Support\Leisure::enabled($r)) . "\n";
