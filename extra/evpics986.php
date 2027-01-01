<?php
// Foundry Hall (Conference & events demo): the licensed conference and event photos (extra/ev) in place of the
// restaurant photos: the welcome, the photo strip and wall, each function room and each kind of event. Safe to run again.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\{Restaurant, Event, FunctionSpace};
use Illuminate\Support\Facades\Storage;
$disk = Storage::disk('public');
$r = Restaurant::where('slug', 'foundry-hall')->firstOrFail();
$put = function (string $id) use ($disk, $r) {
    $to = "site/{$r->id}/ev-{$id}.jpg";
    $disk->put($to, file_get_contents(__DIR__ . "/ev/ev-{$id}.jpg"));
    return $to;
};
// Order matters: 0 the welcome, 1–5 the strip, 6 the countdown, 7 beside the tickets, then the photo wall.
$order = ['285418240', '1958904211', '1406946584', '838265714', '103067655', '87154525', '290495782', '2213821155', '525116279', '138528755', '205253803'];
$pics = array_map($put, $order);
$p = array_combine($order, $pics);
$s = $r->settings ?? [];
$s['demo_hero'] = ['summit' => $p['285418240']];
$s['demo_photos'] = ['summit' => $pics];
$s['hero_photos'] = [$p['285418240']];
$s['site_photos'] = $pics;
$s['photo'] = $p['285418240'];
$r->settings = $s;
$r->save();
$rooms = ['The Great Hall' => '525116279', 'The Loom Room' => '1406946584', 'The Boardroom' => '2213821155', 'The Terrace Suite' => '103067655'];
foreach ($rooms as $name => $id) { FunctionSpace::where('restaurant_id', $r->id)->where('name', $name)->update(['photo' => $p[$id]]); }
$events = ['Northern Business Summit' => '525116279', 'Digital Marketing Masterclass' => '285418240', 'Leadership Breakfast' => '103067655', 'Founders’ Meetup' => '1958904211',
    'Design & Build Conference' => '138528755', 'Wellbeing at Work Workshop' => '2213821155', 'AI for Small Business' => '205253803', 'Winter Networking Evening' => '290495782'];
$n = 0;
foreach ($events as $title => $id) { $n += Event::where('restaurant_id', $r->id)->where('title', $title)->update(['photo' => $p[$id]]); }
echo "{$r->id}: " . count($pics) . " photos, {$n} events updated\n";
