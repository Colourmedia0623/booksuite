<?php
// Fell & Dale demo: example reviews, arrival details and house guides, damage deposits, dog-only extras,
// a cancellation-cover extra and a late deal. Safe to run again.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\{Restaurant, StayReview, StayExtra, StayPromo};
$r = Restaurant::find(16);
$types = $r->stayTypes()->orderBy('id')->get();
$pool = [
  [5, 'Everything we hoped for', 'Spotless, warm and full of thoughtful touches. The stove was lit within ten minutes of arriving and we barely moved all evening.'],
  [5, 'A perfect week', 'Lovely walks straight from the door, a well-stocked kitchen and the comfiest beds. We’ve already asked about next year.'],
  [4, 'Peaceful and cosy', 'Really quiet spot with a great view. The road in is narrow, so take it slowly, but it’s worth it once you’re there.'],
  [5, 'Ideal with the dog', 'Our spaniel had the time of her life. Muddy-paw towel by the door, bowls waiting, and plenty of dog-friendly pubs nearby.'],
  [5, 'Great for a family break', 'Room for everyone, games in the cupboard and a garden the children loved. Clear arrival instructions made it all easy.'],
  [4, 'Lovely, would return', 'Beautiful place and very comfortable. Wi-Fi was a little slow in the bedrooms, which we didn’t mind at all.'],
  [5, 'Romantic weekend away', 'Candles, a bottle of fizz in the fridge and that view at sunset. Just what we needed.'],
  [5, 'So well looked after', 'Quick, friendly replies before we came, and a welcome note with tips that turned out to be spot on.'],
  [4, 'Wonderful setting', 'The setting is the star: walks, water and wildlife on the doorstep. Kitchen could do with a bigger frying pan!'],
  [5, 'Felt like home', 'Warm, clean and beautifully kept. The hamper was a treat on our first morning.'],
];
$names = [['Sarah', 'Leeds'], ['Tom', 'Bristol'], ['Priya', 'Manchester'], ['James', 'Edinburgh'], ['Helen', 'York'], ['Mark', 'Nottingham'], ['Aisha', 'London'], ['Gareth', 'Cardiff'], ['Ruth', 'Newcastle'], ['Ben', 'Oxford'], ['Claire', 'Sheffield'], ['David', 'Norwich']];
$letters = 'BCDFGHJKLMNPRSTW';
StayReview::where('restaurant_id', $r->id)->whereNull('stay_id')->delete();
$made = 0;
foreach ($types as $ti => $t) {
    $n = 3 + ($t->id % 4);
    for ($k = 0; $k < $n; $k++) {
        [$rating, $title, $body] = $pool[($t->id * 3 + $k * 7) % count($pool)];
        if (! $t->pets && str_contains($body, 'spaniel')) { [$rating, $title, $body] = $pool[1]; }
        [$nm, $town] = $names[($t->id + $k * 5) % count($names)];
        $rv = new StayReview(['stay_type_id' => $t->id, 'name' => $nm . ' ' . $letters[($t->id + $k) % strlen($letters)] . '.', 'town' => $town, 'rating' => $rating,
            'title' => $title, 'body' => $body, 'stayed_on' => now()->subMonths(1 + $k * 2 + ($t->id % 3))->startOfMonth()->toDateString(),
            'reply' => $k === 0 && $rating === 4 ? 'Thank you so much for staying, and for the tip: we’ve passed it on and it’s already sorted.' : null]);
        $rv->restaurant_id = $r->id;
        $rv->save();
        $made++;
    }
    // Arrival details and a house guide (made up for the demo).
    $t->arrival_info = "Directions: from the village, follow signs for the lake, then take the second lane on the right after the church. " . $t->name . " is the last house on the lane.\n\nParking: room for two cars on the drive.\n\nKey: in the key safe by the front door. The code is sent here two days before you arrive.\n\nWi-Fi: network FellDale-" . $t->id . ", password on the card in the kitchen.\n\nBins: black for general waste, green for recycling. Collection is on Tuesday mornings.";
    $t->guide = [
        ['heading' => 'Heating and hot water', 'body' => 'The boiler is in the utility room. Heating comes on morning and evening; use the dial on the landing to change it.'],
        ['heading' => 'The wood burner', 'body' => 'Open both vents, light the firelighters under small sticks, then add logs once it’s going. A basket of logs is in the porch.'],
        ['heading' => 'Kitchen', 'body' => 'Dishwasher tablets are under the sink. The oven takes a few minutes to heat; the grill is the top setting.'],
        ['heading' => 'Walks from the door', 'body' => 'Route cards are in the drawer by the door, from a 40-minute loop by the water to a day on the fells.'],
        ['heading' => 'Pubs and places to eat', 'body' => 'The village pub is a five-minute walk and serves food until 9. For a treat, book the bistro in town at the weekend.'],
        ['heading' => 'In an emergency', 'body' => 'Call 999. For anything about the house, call us on the number in your booking email, any time.'],
    ];
    $t->damage_pence = 15000;
    $t->save();
}
// Dog extras only with places that take dogs; a cancellation-cover extra; a late deal.
StayExtra::where('restaurant_id', $r->id)->where('name', 'like', 'Bring your dog%')->update(['pets_only' => true]);
if (! StayExtra::where('restaurant_id', $r->id)->where('name', 'Holiday cancellation cover')->exists()) {
    $x = new StayExtra(['name' => 'Holiday cancellation cover', 'description' => 'Get your money back if you can’t come for a covered reason, such as illness. Example cover for this demo.', 'price_pence' => 2900, 'per' => 'stay', 'active' => true, 'sort' => 99]);
    $x->restaurant_id = $r->id; $x->save();
}
if (! StayPromo::where('restaurant_id', $r->id)->where('name', 'Late deal')->exists()) {
    $p = new StayPromo(['name' => 'Late deal', 'code' => null, 'kind' => 'percent', 'value' => 15, 'type_ids' => null, 'min_nights' => 2, 'within_days' => 42, 'active' => true]);
    $p->restaurant_id = $r->id; $p->save();
}
echo "reviews $made; types " . $types->count() . "; extras " . StayExtra::where('restaurant_id', $r->id)->count() . "; late deal " . StayPromo::where('restaurant_id', $r->id)->whereNotNull('within_days')->count() . "\n";
