<?php
// The Holiday home demo: "Hollin Farmhouse" as a business of its own with just the one property, copied from the
// Fell & Dale demo (its photos, prices, extras, offers and reviews). Safe to run again: it only fills in what's missing.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\{Restaurant, StayType, StayExtra, StayPromo, StayReview};
use Illuminate\Support\Str;
$src = Restaurant::find(16);
$t0 = StayType::find(59);
$r = Restaurant::where('slug', 'hollin-farmhouse')->first();
if (! $r) {
    $r = $src->replicate(['stripe_id', 'pm_type', 'pm_last_four', 'connect_id', 'connect_ready']);
    $r->name = 'Hollin Farmhouse';
    $r->slug = 'hollin-farmhouse';
    $keep = [];
    foreach (($src->settings ?? []) as $k => $v) {
        if (preg_match('/^(site|website|channex|logo|domain|ga4|owners_photo|lets_cleaner|lets_agreement_|stripe|paypal|section_videos)/', $k)) continue;
        $keep[$k] = $v;
    }
    $keep['site_photos'] = array_values((array) $t0->photos);
    $r->settings = $keep;
    $r->save();
    foreach ($src->users as $u) { $r->users()->syncWithoutDetaching([$u->id => ['role' => $u->pivot->role]]); }
}
$t = StayType::where('restaurant_id', $r->id)->first();
if (! $t) {
    $t = $t0->replicate(['stay_owner_id', 'channex_room_type_id', 'channex_rate_plan_id']);
    $t->restaurant_id = $r->id;
    $t->sort = 0;
    $t->save();
    foreach ($t0->units as $u) {
        $nu = $u->replicate(['ical_imports', 'ical_synced_at', 'ical_error']);
        $nu->restaurant_id = $r->id; $nu->stay_type_id = $t->id; $nu->ical_token = Str::random(40);
        foreach (['channex_room_id'] as $c) { if (array_key_exists($c, $nu->getAttributes())) { $nu->$c = null; } }
        $nu->save();
    }
    foreach ($t0->rates as $rt) { $n = $rt->replicate(); $n->stay_type_id = $t->id; $n->save(); }
    foreach (StayExtra::where('restaurant_id', $src->id)->get() as $x) { $n = $x->replicate(); $n->restaurant_id = $r->id; $n->save(); }
    foreach (StayPromo::where('restaurant_id', $src->id)->whereNotNull('within_days')->get() as $p) { $n = $p->replicate(); $n->restaurant_id = $r->id; $n->type_ids = null; $n->save(); }
    foreach (StayReview::where('stay_type_id', $t0->id)->whereNull('stay_id')->get() as $rv) { $n = $rv->replicate(); $n->restaurant_id = $r->id; $n->stay_type_id = $t->id; $n->save(); }
}
echo "home demo: business {$r->id} {$r->slug}; property {$t->id} {$t->name}; units " . $t->units()->count() . "; rates " . $t->rates()->count() . "; reviews " . StayReview::where('stay_type_id', $t->id)->count() . "\n";
