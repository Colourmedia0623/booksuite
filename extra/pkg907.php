<?php
// Treatment packages for the Wellness demo (Still Water Beauty): bookable treatments in a "Packages" category,
// each description line one thing included. Safe to run again.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\{Restaurant, SpaService};
use Illuminate\Support\Facades\DB;
$r = Restaurant::where('slug', 'still-water-beauty')->firstOrFail();
$staff = DB::table('spa_resources')->where('restaurant_id', $r->id)->where('kind', 'staff')->pluck('id', 'name');
$list = [
    ['Quick glow', "Express facial\nHand and arm massage\nHerbal tea to finish", 60, 5500, ['Maya Linden', 'Isla Grant']],
    ['Half day of calm', "Full facial\nBack, neck and shoulder massage\nFile and polish\nLight lunch", 150, 12000, ['Maya Linden', 'Nina Okafor']],
    ['The full pamper', "Full body massage\nSignature facial\nBrow shape and tint\nGel manicure", 210, 18500, ['Maya Linden']],
];
foreach ($list as $i => [$name, $desc, $min, $pence, $who]) {
    $sv = SpaService::where('restaurant_id', $r->id)->where('name', $name)->first() ?? new SpaService();
    $sv->restaurant_id = $r->id;
    $sv->forceFill(['area' => 'salon', 'name' => $name, 'category' => 'Packages', 'description' => $desc, 'duration_min' => $min, 'buffer_min' => 15, 'interval_min' => 15, 'max_people' => 1,
        'price_pence' => $pence, 'per_person' => false, 'needs' => 'staff', 'active' => true, 'on_till' => true, 'members_only' => false, 'sort' => 100 + $i, 'colour' => SpaService::COLOURS[$i]])->save();
    $sv->resources()->sync(collect($who)->map(fn ($n) => $staff[$n])->all());
}
echo 'packages: ' . App\Support\SiteBuilder::spaPackages($r)->pluck('name')->implode(', ') . "\n";
