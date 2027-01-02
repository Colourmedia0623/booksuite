<?php
// New House Farm, Lorton: a live customer (wedding barn venue and country guest house). Content and photos are the
// client's own, used with their permission. Makes the business with the wedding modules on, its three barns, the
// suppliers it recommends, its photos (downloaded from its current site) and its website. Safe to run again.
require '/var/www/booksuite/vendor/autoload.php';
$app = require '/var/www/booksuite/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\{FunctionSpace, Restaurant};
use App\Support\SiteBuilder as SB;
use Illuminate\Support\Facades\{Http, Storage};

$r = Restaurant::where('slug', 'new-house-farm')->first() ?? new Restaurant(['slug' => 'new-house-farm']);
$r->forceFill([
    'name' => 'New House Farm', 'timezone' => 'Europe/London', 'email' => 'hazel@newhouse-farm.co.uk', 'phone' => '07841 159 818',
    'address' => 'Lorton', 'town' => 'Cockermouth', 'postcode' => 'CA13 9UU', 'website' => 'https://www.newhouse-farm.com',
    'brand_colour' => '#5f6b52', 'online_enabled' => true,
]);
$r->features = ['on' => ['weddings', 'website'], 'off' => [], 'note' => 'Live customer: wedding barn venue.'];
if (! $r->exists) { $r->trial_ends_at = now()->addDays(30); }
$r->save();
// The BookSuite account that set it up looks after it until the client has their own sign-in.
$r->users()->syncWithoutDetaching([2 => ['role' => 'owner']]);

// Photos from their site: the full-size original where there is one, else the size shown.
$disk = Storage::disk('public');
$base = 'https://www.newhouse-farm.com/wp-content/uploads/';
$want = [
    'hero-lake' => '2024/12/897B9D51-4EB9-4FD3-8A91-58F528415CC0.jpg',
    'way-rustic' => '2021/04/box1.jpg', 'way-vintage' => '2021/04/box2.jpg', 'way-barn' => '2024/12/Mid-Week-Weddings-1.jpg',
    'way-lakes' => '2024/12/Unknown-1-scaled.jpeg', 'way-winter' => '2024/12/Helen-Tom-321-copy-2.jpg', 'way-midweek' => '2024/12/image2.jpeg',
    'hero-couple' => '2024/12/NewHouseFarmWeddingPhotography-GeorgeJosh-Previews-ChelseaCannarPhotography_-24-1024x683.jpg',
    'hero-barn' => '2024/12/NewHouseFarmWedding-GeorgeJosh-ChelseaCannarPhotography-520-1024x683.jpg',
    'hero-ceremony' => '2024/12/CathyJames-221008-1316-1024x732.jpg',
    'home-1' => '2021/03/image1.jpg', 'home-draw' => '2021/03/draw.jpg', 'home-2' => '2024/12/1-1024x683.jpeg', 'rooms' => '2021/03/rooms.jpg',
    'info-1' => '2021/04/inf1.jpg', 'info-2' => '2021/04/inf2.jpg', 'info-3' => '2021/04/inf3.jpg',
    'tea-1' => '2021/04/tea1.jpg', 'tea-2' => '2021/04/tea2.jpg', 'tea-3' => '2021/04/tea3.jpg', 'tea-4' => '2021/04/tea4.jpg',
    'occasions' => '2024/12/NewHouseFarmWeddingPhotography-GeorgeJosh-Previews-ChelseaCannarPhotography_-57.jpg',
    'faq' => '2025/07/NewHouseFarmWedding-GeorgeJosh-ChelseaCannarPhotography-555-1024x683.jpg',
    'loc-1' => '2021/04/loc1.jpg', 'loc-2' => '2021/04/loc2.jpg',
    'logo' => '2024/12/NHF_Logo_copy_3-removebg-preview.png',
    // The "ways to say I do" pages: their photos.
    'wp-rustic-1' => '2021/04/rust0.jpg',
    'wp-rustic-2' => '2021/04/rust1.jpg',
    'wp-rustic-3' => '2021/04/Gemma-and-Ian-cake-scaled.jpg',
    'wp-rustic-4' => '2021/04/327-WALLACE.jpg',
    'wp-rustic-5' => '2021/04/Amy___Ben_wedding_High_Res-337.jpg',
    'wp-vintage-1' => '2021/04/0Y5A5166-scaled.jpg',
    'wp-vintage-2' => '2021/04/Cumbria-Coaches.jpg',
    'wp-barn-1' => '2021/04/0Y5A6615-scaled.jpg',
    'wp-barn-2' => '2021/04/Emilie_Tom_WebReady070.jpg',
    'wp-barn-3' => '2021/04/Helen-Tom-296.jpg',
    'wp-barn-4' => '2021/04/Table-Setting-Rustic-2016.jpg',
    'wp-lakes-1' => '2021/04/Buttermere-Bride-and-Groom-2-scaled.jpg',
    'wp-lakes-2' => '2021/04/Emilie_Tom_WebReady243.jpg',
    'wp-lakes-3' => '2021/04/Newlands-Vintage-Car.jpg',
    'wp-lakes-4' => '2021/04/Tek-Care-Lambs-ont-Road-Buttermere.jpg',
    'wp-winter-1' => '2021/04/AI5T7521-copy-scaled.jpg',
    'wp-winter-2' => '2021/04/Amy___Ben_wedding_High_Res-305-Copy.jpg',
    'wp-winter-3' => '2021/04/Emilie_Tom_WebReady243-Copy.jpg',
    'wp-winter-4' => '2021/04/Helen-Tom-321-copy-2-Copy.jpg',
    'wp-winter-5' => '2021/04/Holly_and_James_419-Copy.jpg',
    'wp-winter-6' => '2021/04/Unknown-copy-2.jpeg',
    'wp-winter-7' => '2021/04/9ba9abce34756aaf2068f87fba793dfb-medium-Copy.jpg',
    'wp-midweek-1' => '2021/04/MG_2982.png',
    'wp-midweek-2' => '2021/04/Emilie_Tom_WebReady222.jpg',
    'wp-midweek-3' => '2021/04/Holly_and_James_425.jpg',
    'wp-midweek-4' => '2021/04/Lucy-F-5.jpg',
    // The five bedrooms: the card photo, then the photos on each room's own page.
    'room-dairy' => '2021/04/acc1.jpg', 'room-dairy-2' => '2021/04/book2.jpg', 'room-dairy-3' => '2021/04/book3.jpg',
    'room-swinside' => '2021/04/acc2.jpg', 'room-swinside-2' => '2021/04/IMG_0721-2048x1152.jpeg', 'room-swinside-3' => '2021/04/IMG_0711-2048x1536.jpeg',
    'room-whiteside' => '2021/04/acc3.jpg', 'room-whiteside-2' => '2021/04/IMG_0647-2048x1152.jpeg', 'room-whiteside-3' => '2021/04/IMG_0654-2048x1152.jpeg',
    'room-stable' => '2021/04/acc4.jpg', 'room-stable-2' => '2021/04/2-2048x1152.jpeg', 'room-stable-3' => '2021/04/3-2048x2048.jpg',
    'room-lowfell' => '2021/04/acc5.jpg', 'room-lowfell-2' => '2021/04/IMG_0667-2048x1152.jpeg', 'room-lowfell-3' => '2021/04/IMG_0681-2048x1152.jpeg',
];
$gal = ['74308000_2328568233921510_2695885056836108288_o-1024x684.jpg', '78191562_2360738070704526_3648001412832428032_o.jpg', '78432062_2379364748841858_2277161243380809728_o.jpg',
    '79017393_2360607690717564_6267734062400536576_o-1024x682.jpg', '80103740_2379365088841824_1176374731872403456_o.jpg', '82343489_2455533291225003_9054538345622798336_o-1024x694.jpg',
    '87486951_2539355556176109_8347963414512926720_o.jpg', '99011090_2736763679768628_617946378286399488_o-1024x683.jpg', '106330040_2835609013217427_6386111141236677861_o-1024x684.jpg',
    '117037516_2932529433525384_5955357374688581833_o-1024x682.jpg', '118665375_3015317568579903_3440217753397926782_o-1024x684.jpg', '122005025_3189090817869243_2553651804473951208_o-1024x683.jpg',
    '122041487_3189090837869241_7352793663220016124_o-1024x683.jpg', '122166228_3189090844535907_8809327399890585064_o-1024x683.jpg', '122289392_3189090827869242_4104945822524601612_o-1024x683.jpg',
    '127839149_3285475674897423_5267539160705979460_o-1024x682.jpg', '130468309_3331679130277077_8277475144003032375_o-1024x683.jpg', '130557846_3324234387688218_6207504966487787284_o-1024x683.jpg',
    '131124039_3324231244355199_4677572052978155252_o-1024x683.jpg', '131384140_3324232427688414_5710348172092778772_o-1024x683.jpg', '137281773_3395094430602213_6223459507580543572_o-1024x576.jpg',
    'FOSTER_063-1024x683.jpg', 'RebeccaandAlex-46-1024x683.jpg', 'unspecified-80-1024x682.jpeg', '56513142_1935308746580796_3758892026691584000_n.jpg',
    '56985565_1935308796580791_2116774296826150912_o-1024x662.jpg', '59985748_1978622518916085_6841256777900621824_o-1024x683.jpg', '69805793_2465170756881834_9061234173867458560_o-1024x683.jpg',
    '70172241_2465166403548936_1978254716697575424_o-1024x683.jpg'];
foreach ($gal as $i => $g) { $want['gallery-' . ($i + 1)] = '2021/04/' . $g; }
$p = [];
foreach ($want as $key => $rel) {
    $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION)) === 'png' ? 'png' : 'jpg';
    $to = "site/{$r->id}/nhf-{$key}.{$ext}";
    if (! $disk->exists($to)) {
        $body = null;
        foreach (array_unique([preg_replace('/-\d{3,4}x\d{3,4}(\.\w+)$/', '$1', $rel), $rel]) as $try) {
            $res = Http::timeout(40)->withHeaders(['User-Agent' => 'BookSuite site setup'])->get($base . $try);
            if ($res->successful() && strlen($res->body()) > 2000 && str_starts_with((string) $res->header('Content-Type'), 'image/')) { $body = $res->body(); break; }
        }
        if (! $body) { echo "missing {$key}\n"; continue; }
        $disk->put($to, $body);
    }
    $p[$key] = $to;
}
// The Hayloft floor plan, kept with the business's files so it stays when the old site goes.
// Photos Hazel sent directly (uploaded with this script's deploy).
if ($disk->exists("site/{$r->id}/nhf-info-banner.jpg")) { $p['info-banner'] = "site/{$r->id}/nhf-info-banner.jpg"; }
$planPath = "site/{$r->id}/nhf-hayloft-plan.pdf";
if (! $disk->exists($planPath)) {
    $res = Http::timeout(40)->get($base . '2021/04/newhouse-farm-barn-plan.pdf');
    if ($res->successful() && str_contains((string) $res->header('Content-Type'), 'pdf')) { $disk->put($planPath, $res->body()); }
}
$planUrl = $disk->exists($planPath) ? $disk->url($planPath) : '';
$g = array_values(array_filter(array_map(fn ($i) => $p['gallery-' . $i] ?? null, range(1, count($gal)))));
$pick = fn (string $k, int $i = 0) => $p[$k] ?? ($g[$i % max(1, count($g))] ?? '');

// The three barns, for proposals, the calendar and the website's spaces section.
$spaces = [
    ['The Hayloft', 'A restored Lakeland barn with oak beams, exposed stone walls, a sprung floor and a vintage bar, with its own professional kitchen. Arranged however you like: we have a drawing pack with scaled layouts.', ['banquet' => 130, 'reception' => 130], 'hero-barn'],
    ['The Cart Shed', 'A fully glazed gable end looking south to Buttermere and Haystacks, a large sandstone fireplace and its own bar. Licensed for ceremonies inside and out, and lovely for smaller weddings and parties.', ['theatre' => 60, 'reception' => 60], 'hero-ceremony'],
    ['The Milking Parlour', 'Part of a Lakeland bank barn from around 1886, with an open fire, its original floor and a professional kitchen. Perfect for the night before, or an intimate celebration.', ['banquet' => 16, 'reception' => 30], 'info-2'],
];
foreach ($spaces as $i => [$name, $desc, $lay, $ph]) {
    $sp = FunctionSpace::firstOrNew(['restaurant_id' => $r->id, 'name' => $name]);
    $sp->forceFill(['restaurant_id' => $r->id, 'name' => $name, 'description' => $desc, 'layouts' => $lay, 'photo' => $pick($ph, $i), 'active' => true, 'sort' => $i])->save();
}

// The old website's wedding calendar: each stay from check-in to check-out (c), with the full days booked (b).
$old = '20270212c,20270213b,20270214b,20270215c,20270301c,20270302b,20270303c,20270312c,20270313b,20270314c,20270319c,20270320b,20270321c,20270324c,20270325c,20270326c,20270327b,20270328b,20270329c,20270330c,20270331b,20270401b,20270402c,20270407c,20270408b,20270409c,20270421c,20270422b,20270423c,20270424b,20270425c,20270430c,20270501b,20270502c,20270506c,20270507b,20270508b,20270509b,20270510c,20270514c,20270515b,20270516c,20270521c,20270522b,20270523c,20270526c,20270527b,20270528c,20270529b,20270530c,20270531b,20270601c,20270602c,20270603c,20270604c,20270605b,20270606c,20270611c,20270612b,20270613c,20270616c,20270617b,20270618c,20270619b,20270620c,20270625c,20270626b,20270627c,20270630c,20270701b,20270702c,20270703b,20270704c,20270716c,20270717b,20270718c,20270723c,20270724b,20270725c,20270726b,20270727c,20270728c,20270729b,20270730c,20270731b,20270801c,20270804c,20270805b,20270806c,20270809c,20270810b,20270811c,20270812b,20270813c,20270814b,20270815c,20270818c,20270819b,20270820c,20270822c,20270823c,20270824b,20270825c,20270826b,20270827c,20270828b,20270829c,20270901c,20270902b,20270903c,20270904b,20270905c,20270915c,20270916b,20270917c,20271006c,20271007b,20271008c,20271009c,20271010b,20271011c,20271015c,20271016b,20271017c,20271022c,20271023b,20271024c,20271025c,20271026b,20271027c,20271104c,20271105b,20271106c,20271217c,20271218b,20271219c,20280331c,20280401b,20280402c,20280412c,20280413b,20280414c,20280425c,20280426b,20280427b,20280428c,20280429b,20280430b,20280501c,20280517c,20280518b,20280519c,20280526c,20280527b,20280528c,20280531c,20280601b,20280602c,20280603b,20280604c,20280726c,20280727b,20280728c,20280729b,20280730c,20280826c,20280827b,20280828c,20280906c,20280907b,20280908c,20281201c,20281202b,20281203c,20281207c,20281208b,20281209c,20290613c,20290614b,20290615c,20290808c,20290809b,20290810c,20291205c,20291206b,20291207c';
$days = [];
foreach (explode(',', $old) as $x) { $days[] = [substr($x, 0, 4) . '-' . substr($x, 4, 2) . '-' . substr($x, 6, 2), substr($x, 8, 1)]; }
$stays = []; $open = null; $prev = null;
foreach ($days as $i => [$d, $k]) {
    $next = isset($days[$i + 1]) && strtotime($days[$i + 1][0]) - strtotime($d) === 86400;
    $joined = $prev && strtotime($d) - strtotime($prev) === 86400;
    if ($open && ! $joined) { $stays[] = $open; $open = null; }
    if (! $open) { $open = ['in' => $d, 'out' => $d, 'full' => $k === 'b' ? [$d] : []]; $prev = $d; continue; }
    if ($k === 'b') { $open['full'][] = $d; $open['out'] = $d; }
    else { $open['out'] = $d; $stays[] = $open; $open = $next ? ['in' => $d, 'out' => $d, 'full' => []] : null; }
    $prev = $d;
}
if ($open) { $stays[] = $open; }
$stays = array_values(array_filter($stays, fn ($x) => $x['out'] > $x['in'] || $x['full']));
\App\Models\FunctionBooking::where('restaurant_id', $r->id)->where('notes', 'like', '%old website calendar%')->delete();
$fx = app(\App\Services\Functions::class);
foreach ($stays as $x) {
    $day = $x['full'][0] ?? $x['in'];
    $fx->create($r, ['type' => 'wedding', 'title' => 'Wedding (from the old website calendar)', 'client_name' => 'Couple to add', 'email' => 'hazel@newhouse-farm.co.uk',
        'date' => $day, 'date_to' => $x['full'] ? end($x['full']) : $day, 'status' => 'confirmed', 'guests' => 0,
        'notes' => 'Booked on the old website calendar: arriving ' . $x['in'] . ', leaving ' . $x['out'] . '. Add the couple and their details.']);
}
echo count($stays) . " bookings from the old calendar\n";

$s = $r->settings ?? [];
$s['tables_off'] = true;
$s['subdomain'] = 'newhousefarm';
$s['groups_label'] = 'Enquire';
$s['party_enquiries'] = true;
$s['site_burger'] = false;
$s['site_strip'] = true;
$s['site_photos'] = array_values($p);
$s['hero_photos'] = array_values(array_filter([$p['hero-lake'] ?? null, $p['hero-couple'] ?? null, $p['hero-barn'] ?? null, $p['hero-ceremony'] ?? null]));
if (isset($p['logo'])) { $s['logo'] = $p['logo']; }
// Suppliers named on their current site, for couples' planning pages.
$s['wedding_suppliers'] = [
    ['cat' => 'catering', 'name' => 'Fennel and Clove Catering', 'phone' => '', 'email' => '', 'url' => '', 'note' => 'Regular caterer at New House Farm.'],
    ['cat' => 'ceremony', 'name' => 'Cumberland Registration Service', 'phone' => '0300 373 3730', 'email' => 'registration.service@cumberland.gov.uk', 'url' => '', 'note' => 'For civil ceremonies: book the registrar yourselves.'],
    ['cat' => 'ceremony', 'name' => 'Grasmoor Mission Community', 'phone' => '', 'email' => '', 'url' => '', 'note' => 'Church weddings in Lorton, Buttermere and Loweswater.'],
    ['cat' => 'ceremony', 'name' => 'Debra Jessett', 'phone' => '', 'email' => '', 'url' => '', 'note' => 'Humanist celebrant.'],
    ['cat' => 'styling', 'name' => 'DTL Marquee Hire', 'phone' => '', 'email' => '', 'url' => '', 'note' => 'Tables, chairs, dance floor, lighting, heating and extra highchairs.'],
    ['cat' => 'entertainment', 'name' => 'Family Sensory Cumbria', 'phone' => '', 'email' => '', 'url' => '', 'note' => 'Onsite childcare.'],
    ['cat' => 'entertainment', 'name' => 'The Wedding Childcare Company', 'phone' => '', 'email' => '', 'url' => '', 'note' => 'Onsite childcare.'],
];

// The website: the Wellness look in the farm's colours, every word written from their facts.
$id = fn () => SB::id();
$sec = fn (string $type, array $f) => ['id' => $id(), 'type' => $type, 'alt' => false] + $f + ['kicker' => '', 'heading' => '', 'text' => '', 'photo' => '', 'items' => []];
$it = fn (string $title, string $text = '', string $photo = '', string $link = '') => ['icon' => '', 'title' => $title, 'text' => $text, 'photo' => $photo, 'link' => $link, 'filter' => ''];
$enq = '/enquire';
$cta = fn (string $heading, string $text, string $photoKey) => $sec('cta', ['kicker' => 'Weddings at New House Farm', 'heading' => $heading, 'text' => $text, 'label' => 'Enquire about your date', 'link' => $enq, 'photo' => $pick($photoKey, 7)]);
$faq = fn (string $heading, array $qa) => $sec('faq', ['kicker' => 'Questions', 'heading' => $heading, 'items' => array_map(fn ($x) => $it($x[0], $x[1]), $qa)]);
$banner = fn (string $kicker, string $heading, string $text, string $photoKey) => $sec('hero', ['kicker' => $kicker, 'heading' => $heading, 'text' => $text, 'photo' => $pick($photoKey), 'photos' => [], 'buttons' => []]);

// The bedrooms, each with its own page: [photo key, name, card words, page, facts].
$rooms = [
    ['dairy', 'The Old Dairy', 'Ground floor of the listed barn, with a super king oak four-poster and a Victorian-style slipper bath.', 'the-old-dairy',
        "On the ground floor at the far end of the Grade II listed barn beside the house. A super king-size solid oak four-poster looks out across to Fellbarrow and Low Fell in the west.\n\nThe large Victorian-style en-suite has a spacious double-ended slipper bath."],
    ['swinside', 'Swinside', 'First floor of the house, with a super king brass bed and a big double power shower.', 'swinside',
        "On the first floor of the main house, with a super king-size brass bed and an en-suite with a large double power shower.\n\nSit in the window seat and look out at Swinside, covered in heather: the fell that gives the farm its own spring water."],
    ['whiteside', 'Whiteside', 'First floor of the house, with a king-size bed and a double air bath facing the fells.', 'whiteside',
        "On the first floor of the main house, with a king-size bed and views east to Dodd and Whiteside.\n\nThe en-suite has a large double air bath with the same views of the fells."],
    ['stable', 'The Stable', 'Ground floor, a few steps from the house, with a carved king oak four-poster and a brass bathroom.', 'the-stable',
        "On the ground floor, a few yards from the front door of the main house. A beautifully carved king-size solid oak four-poster looks west towards Fellbarrow and Low Fell.\n\nThe brass bathroom, by Catchpole & Rye, feels like stepping back in time."],
    ['lowfell', 'Low Fell', 'The oldest part of the house, with a super king bed and a Victorian slipper bath.', 'low-fell',
        "On the first floor, in the oldest part of the house, with a super king-size bed and a magnificent solid oak headboard.\n\nThe Victorian-style en-suite has a large slipper bath, and both rooms share spectacular views west to Fellbarrow and Low Fell."],
];
$roomPages = array_map(fn ($rm) => ['slug' => $rm[3], 'title' => $rm[1], 'nav' => false, 'sections' => [
    $banner('The House', $rm[1], $rm[2], 'room-' . $rm[0]),
    $sec('about', ['kicker' => 'The room', 'heading' => $rm[1], 'text' => $rm[4] . "\n\nEvery room has its own en-suite, and breakfast is a hearty cooked meal each morning.", 'photo' => $pick('room-' . $rm[0] . '-2'), 'side' => 'right']),
    $sec('pair', ['photos' => array_values(array_filter([$p['room-' . $rm[0] . '-3'] ?? null, $p['room-' . $rm[0]] ?? null]))]),
    $sec('cta', ['kicker' => 'Stay with us', 'heading' => 'Stay at New House Farm', 'text' => 'Ask about taking the house for your wedding party.', 'label' => 'Enquire', 'link' => $enq, 'photo' => $pick('rooms', 5)]),
]], $rooms);
$pages = [
    ['slug' => '', 'title' => 'Home', 'nav' => false, 'sections' => [
        $sec('hero', ['kicker' => 'Lorton Vale · Lake District', 'heading' => 'A wedding venue and country guest house', 'text' => 'A Grade II listed farmhouse from 1650 and its barns, in fifteen acres of fields, woods and streams below the Lakeland fells.', 'photo' => $pick('hero-lake'), 'photos' => $s['hero_photos'], 'buttons' => ['groups']]),
        $sec('about', ['kicker' => 'Welcome', 'heading' => 'Yours, and only yours, for the day', 'text' => "New House Farm sits in the quiet Lorton valley between Buttermere and Lorton, with views of the fells from every window. The house dates from 1650 and the barns from 1886, restored with oak beams and Lakeland stone.\n\nYou have the whole place to yourselves: one wedding at a time, your own choice of caterer and suppliers, and our team on hand to run the bars and look after your guests.", 'photo' => $pick('home-1', 1), 'side' => 'right']),
        $sec('cards', ['kicker' => 'The spaces', 'heading' => 'Three barns, one unforgettable day', 'text' => 'Marry in The Cart Shed with the fells behind you, dine and dance in The Hayloft, and gather in The Milking Parlour the night before.', 'style' => 'plain', 'items' => [
            $it('The Hayloft', 'Up to 130 guests, oak beams, a sprung floor and its own kitchen.', $pick('hero-barn', 2), '/weddings'),
            $it('The Cart Shed', 'A glazed gable facing Buttermere, a sandstone fireplace and its own bar.', $pick('hero-ceremony', 3), '/weddings'),
            $it('The Milking Parlour', 'An open fire and the original floor, for up to 30 guests.', $pick('info-2', 4), '/weddings'),
        ]]),
        $sec('feature', ['kicker' => 'The House', 'heading' => 'Five bedrooms for you and your family', 'text' => 'Stay in the farmhouse with open fires, roll-top baths and carved four-poster beds, and wake up to a hearty cooked breakfast. No televisions, just the view.', 'photo' => $pick('rooms', 5), 'side' => 'left', 'label' => 'See the rooms', 'link' => '/accommodation']),
        $sec('feature', ['kicker' => 'Your wedding planner', 'heading' => 'Plan every detail in your own wedding account', 'text' => 'Once your date is booked, you get your own planning page: your guest list and replies, a seating plan, menu choices, a month-by-month checklist, your budget and payments, and messages to Hazel, all in one place. You can even make your own wedding website for your guests.', 'photo' => $pick('gallery-10', 10), 'side' => 'right', 'label' => 'Try the demo', 'link' => 'https://booksuite.net/demo/wedding']),
        $sec('gallery', ['kicker' => '', 'heading' => '', 'photos' => array_slice($g, 0, 5), 'layout' => 'strip']),
        $sec('icons', ['kicker' => 'At a glance', 'heading' => 'Why couples choose us', 'text' => '', 'items' => [
            ['icon' => 'key'] + $it('Exclusive use'), ['icon' => 'star'] + $it('Up to 130 guests'), ['icon' => 'candle'] + $it('Licensed for ceremonies'), ['icon' => 'list'] + $it('Bring your own caterer'), ['icon' => 'chef'] + $it('Two professional kitchens'), ['icon' => 'clock'] + $it('Bars open until midnight'),
        ]]),
        $cta('Come and see the barns', 'Book a private viewing, or ask about our next open day with a tour of every space.', 'home-draw'),
        $sec('contact', ['heading' => 'Find us', 'text' => 'Lorton, Cockermouth CA13 9UU, in the Lake District National Park.', 'map' => true, 'photo' => '']),
    ]],
    ['slug' => 'weddings', 'title' => 'Weddings', 'nav' => true, 'sections' => [
        $banner('Weddings', 'Weddings at New House Farm', 'A fairytale setting in the Lorton valley, surrounded by the Lakeland fells.', 'hero-lake'),
        $sec('feature', ['kicker' => 'Welcome', 'heading' => 'Your dream wedding in the fells', 'text' => "Set in the beautiful Lorton valley with the fells all around, New House Farm gives you the whole place for your wedding: the barns, fifteen acres of grounds and the house.\n\nSitting rooms with open log fires, individually designed bedrooms and ever-changing views make it a wonderful place to spend your wedding weekend with the people you love.", 'photo' => $pick('hero-couple'), 'side' => 'right', 'label' => 'View our wedding brochure', 'link' => 'https://en.calameo.com/read/0045568543538349a05ca']),
        $sec('feature', ['kicker' => 'Wedding barn', 'heading' => 'The Hayloft', 'text' => "Receptions are held in The Hayloft, an original Lakeland barn restored to the highest standard with traditional materials: oak beams, exposed stone walls, a sprung floor and a vintage bar.\n\nIt holds up to 130 guests and has its own professional kitchen. A blank canvas to style however you like, with tables and seating arranged in lots of ways: our drawing pack has scaled layouts to help you plan.", 'photo' => $pick('hero-barn', 2), 'side' => 'left', 'label' => $planUrl ? 'Hayloft dimensions' : '', 'link' => $planUrl]),
        $sec('cards', ['kicker' => 'Our unique ways', 'heading' => 'Ways to say “I do”', 'text' => '', 'style' => 'plain', 'items' => [
            $it('Rustic weddings', 'Barns dating back to 1886 give a wonderfully rustic feel to your day.', $pick('way-rustic', 3), '/rustic-weddings'),
            $it('Vintage weddings', 'Step back in time and go all out on a vintage theme in The Hayloft.', $pick('way-vintage', 4), '/vintage-weddings'),
            $it('Barn weddings', 'Bright, airy barns with oak beams, stone walls and open fires.', $pick('way-barn', 5), '/barn-weddings'),
            $it('Lake District weddings', 'Magnificent fells and glorious lakes: where better to marry?', $pick('way-lakes', 6), '/lake-district-weddings'),
            $it('Winter weddings', 'Roaring fires and snow on the fells make a magical winter wedding.', $pick('way-winter', 7), '/winter-weddings'),
            $it('Mid-week weddings', 'Everything a weekend wedding offers, at a lower rate.', $pick('way-midweek', 8), '/mid-week-weddings'),
        ]]),
        $sec('feature', ['kicker' => 'All in the detail', 'heading' => 'The Cart Shed', 'text' => "With its fully glazed gable end looking due south down the garden to Buttermere and Haystacks, The Cart Shed is the perfect room for your ceremony or drinks reception.\n\nIt has its own bar and a huge sandstone fireplace where a fire roars on colder days, with stunning views for photographs all year round. It's lovely for smaller, more intimate weddings too.", 'photo' => $pick('hero-ceremony', 3), 'side' => 'right', 'label' => '', 'link' => '']),
        $sec('feature', ['kicker' => 'The night before', 'heading' => 'The Milking Parlour', 'text' => 'Part of an 1886 bank barn with an open fire and its original floor. Gather your closest family and friends here the evening before the wedding, from 6pm to 10pm, or use it for an intimate celebration.', 'photo' => $pick('info-2', 4), 'side' => 'left', 'label' => '', 'link' => '']),
        $sec('spaces', ['kicker' => 'Capacity', 'heading' => 'How many each space holds', 'text' => 'Mid-week weddings are available at a lower rate than weekends.']),
        $sec('gallery', ['kicker' => '', 'heading' => '', 'photos' => array_slice($g, 5, 5), 'layout' => 'strip']),
        $sec('feature', ['kicker' => 'Your wedding planner', 'heading' => 'Plan every detail in your own wedding account', 'text' => 'Once your date is booked, you get your own planning page: your guest list and replies, a seating plan, menu choices, a month-by-month checklist, your budget and payments, and messages to Hazel, all in one place. You can even make your own wedding website for your guests.', 'photo' => $pick('gallery-10', 10), 'side' => 'right', 'label' => 'Try the demo', 'link' => 'https://booksuite.net/demo/wedding']),
        $sec('cta', ['kicker' => 'Wedding calendar', 'heading' => 'Is your date free?', 'text' => 'See which dates are still available, then send us your enquiry.', 'label' => 'See the calendar', 'link' => '/calendar', 'photo' => $pick('hero-couple', 7)]),
    ]],
    ['slug' => 'calendar', 'title' => 'Calendar', 'nav' => true, 'sections' => [
        $banner('Wedding calendar', 'Check your date', 'Green dates are available; booked dates are crossed through.', 'way-lakes'),
        $sec('availability', ['kicker' => 'Availability', 'heading' => 'Wedding calendar', 'text' => 'Dates change quickly, so please get in touch to hold yours.']),
        $cta('Found your date?', 'Send us your enquiry and we’ll confirm it and send your booking form.', 'hero-couple'),
    ]],
    ['slug' => 'booking-form', 'title' => 'Booking form', 'nav' => false, 'sections' => [
        $banner('Booking', 'Booking your wedding', 'Reserve your date in three simple steps.', 'hero-barn'),
        $sec('icons', ['kicker' => 'How it works', 'heading' => 'From enquiry to booked', 'text' => '', 'items' => [
            ['icon' => 'list'] + $it('1. Tell us your date', 'Send your date, numbers and the spaces you’d like.'),
            ['icon' => 'key'] + $it('2. Accept your booking online', 'We send your booking and terms to read and accept.'),
            ['icon' => 'star'] + $it('3. Pay the deposit', '£2,000 secures your date, taken off the barn hire.'),
        ]]),
        $sec('groups', ['kicker' => '', 'heading' => 'Start your booking', 'text' => 'Please take out wedding insurance when you book: we’ll send our terms and conditions with your booking.']),
    ]],
    ['slug' => 'wedding-information', 'title' => 'Information', 'nav' => true, 'sections' => [
        $banner('Planning', 'Wedding information', 'Everything you need to know to plan your day at New House Farm.', isset($p['info-banner']) ? 'info-banner' : 'info-1'),
        $sec('about', ['kicker' => 'A dry-hire venue', 'heading' => 'Choose the people you love to work with', 'text' => "New House Farm is dry hire: you choose your caterer and suppliers, and we take no commission from any of them. Your caterer has two commercial kitchens to use free of charge.\n\nOur own staff run the bars, serve and clear drinks and turn the room round between the meal and the dancing.", 'photo' => $pick('info-3', 6), 'side' => 'right']),
        $faq('The day itself', [
            ['When can we start?', 'As early in the day as you like. Many couples have guests arrive around 1pm, no more than half an hour before the ceremony.'],
            ['What time does the night finish?', 'The bars and music finish at midnight under our licence, and we suggest carriages at ten past twelve.'],
            ['Where can we get married?', 'The Hayloft and The Cart Shed, inside and outside, are licensed for civil ceremonies. Church weddings in Lorton, Buttermere and Loweswater go through Grasmoor Mission Community, and we can suggest a humanist celebrant.'],
            ['Do you arrange the registrar?', 'No, please contact Cumberland Registration Service yourselves on 0300 373 3730.'],
            ['Is there a bar?', 'Yes: both barns have characterful licensed bars, open after your ceremony until midnight, from local ales to champagne, with drinks packages to suit your budget.'],
            ['What about tables and chairs?', 'We provide chairs for ceremonies in The Cart Shed. For The Hayloft, furniture, dance floors, lighting and heating come from our recommended marquee hire company.'],
            ['Can we play music?', 'Live music is welcome in The Hayloft until midnight. Outside, music stops at 6pm because sound travels across the valley, and there is a sound limiter set at sensible levels.'],
            ['What if it rains?', 'It is the Lake District! The barns easily hold everyone, so your day carries on whatever the weather.'],
        ]),
        $cta('Ready to talk dates?', 'Send us a few details and we’ll be in touch.', 'faq'),
    ]],
    ['slug' => 'gallery', 'title' => 'Gallery', 'nav' => true, 'sections' => [
        $banner('Gallery', 'Weddings at New House Farm', 'A few of the couples who have celebrated with us.', 'gallery-3'),
        $sec('gallery', ['kicker' => '', 'heading' => '', 'photos' => array_slice($g, 0, 15), 'layout' => 'grid']),
        $sec('gallery', ['kicker' => '', 'heading' => '', 'photos' => array_slice($g, 15, 15), 'layout' => 'grid']),
        $sec('cta', ['kicker' => 'Our film', 'heading' => 'Watch a wedding day at New House Farm', 'text' => '', 'label' => 'Play the film', 'link' => 'https://vimeo.com/380518508', 'photo' => $pick('gallery-8', 8)]),
    ]],
    ['slug' => 'accommodation', 'title' => 'Accommodation', 'nav' => true, 'sections' => [
        $banner('The House', 'A country guest house', 'Five double en-suite bedrooms in the farmhouse and its barn, each with its own character.', 'home-1'),
        $sec('text', ['kicker' => 'Stay with us', 'heading' => 'Open fires, roll-top baths and four-poster beds', 'text' => "The rooms have no televisions, just views of the fells, and every morning starts with a hearty cooked breakfast. Couples usually book the whole house for their wedding party, and extra nights can be added.\n\nIf you need more beds for guests, we can suggest places to stay nearby."]),
        $sec('cards', ['kicker' => 'The rooms', 'heading' => 'Five bedrooms', 'text' => 'Choose a room to see more photos.', 'style' => 'plain', 'items' => array_map(fn ($rm) => $it($rm[1], $rm[2], $pick('room-' . $rm[0]), '/' . $rm[3]), $rooms)]),
        $cta('Stay for your wedding', 'Ask about taking the house for your wedding party.', 'hero-couple'),
    ]],
    ['slug' => 'special-occasions', 'title' => 'Occasions', 'nav' => true, 'sections' => [
        $banner('Occasions', 'Special occasions', 'Birthdays, christenings, baby showers and more, in the barns and grounds.', 'occasions'),
        $sec('cards', ['kicker' => 'Celebrate with us', 'heading' => 'Occasions we host', 'text' => 'Up to 60 guests in The Cart Shed, or up to 16 seated and 30 standing in The Milking Parlour. We can point you to trusted local suppliers for food, entertainment and decoration.', 'style' => 'plain', 'items' => [
            $it('Hen afternoons', 'An afternoon tea of sandwiches and cakes with a glass of fizz.', $pick('tea-1', 14)),
            $it('Baby showers', 'A relaxed afternoon by the fire or out in the garden.', $pick('tea-2', 15)),
            $it('Christenings and naming days', 'A gathering for family and friends after the service.', $pick('tea-3', 16)),
            $it('Funeral teas', 'A calm, welcoming space to remember someone together.', $pick('tea-4', 17)),
            $it('Birthdays and anniversaries', 'Celebration parties for up to 60 guests.', $pick('occasions', 18)),
        ]]),
        $sec('groups', ['kicker' => 'Enquire', 'heading' => 'Tell us about your occasion', 'text' => 'Give us a date and a few details and we’ll come back to you.']),
    ]],
    ['slug' => 'faqs', 'title' => 'FAQs', 'nav' => true, 'sections' => [
        $banner('FAQs', 'Your questions answered', 'Can’t find what you need? Ask Hazel, who is always happy to help.', 'faq'),
        $faq('The venue', [
            ['Will there be another wedding at the same time?', 'Never. You have exclusive use of the venue for your wedding.'],
            ['Do you host small weddings?', 'Yes, from intimate elopements to big parties: it’s your call.'],
            ['Can we use our own suppliers?', 'Yes. We are a dry-hire venue, take no commission and are happy for you to book anyone you like. We can recommend suppliers too.'],
            ['Do you provide catering?', 'No, your caterer is your choice, and they can use our two commercial kitchens for free.'],
            ['Is the venue accessible?', 'The barns have ramps up to the main doors and there is an accessible toilet in The Cart Shed. Some historic parts of the buildings are harder to reach, so please ask.'],
            ['Is it family friendly?', 'Very. There’s lots of space outside for children to run about, we have highchairs, and we can recommend onsite childcare.'],
            ['Do you allow dogs?', 'Yes, as long as they are under control, and crated when left alone in the house.'],
            ['Where do guests park?', 'In the gravelled courtyard, with an overflow car park when the weather is dry.'],
            ['Can we camp?', 'Not at the farm, but there’s a campsite two miles away in Lorton.'],
            ['Are staff included?', 'Yes, our team runs the bars, serves and clears drinks and turns the room round for dancing.'],
        ]),
        $faq('Timings and access', [
            ['When can we get in?', 'For two-night stays, you and your suppliers can get into the barns from midday the day before, and the house from 2pm. Check-out is at 11am the morning after the wedding.'],
            ['Can we have a gathering the night before?', 'Yes, The Milking Parlour is yours from 6pm to 10pm the evening before.'],
            ['When do the bars close?', 'At midnight, and we suggest carriages at 12.10am.'],
            ['Can we use confetti?', 'Yes, as long as it is real petals.'],
            ['How do guests get home?', 'Please pre-book taxis: they are hard to find late at night in the valley. We can give you a list of local firms.'],
        ]),
        $faq('Booking', [
            ['How much is the deposit?', 'For weddings up to 2027, £2,000 secures your date, and it comes off the barn hire.'],
            ['What if we need to change our date?', 'Please talk to us. Barn hire isn’t refundable, but we will always try to help.'],
            ['Is there a honeymoon suite?', 'No single room is set aside, as every couple is different, but we’re happy to suggest one.'],
        ]),
        $cta('Still have a question?', 'Send us a message and we’ll get back to you.', 'hero-barn'),
    ]],
    ['slug' => 'location', 'title' => 'Location', 'nav' => false, 'sections' => [
        $banner('Location', 'In the heart of the Lorton valley', 'Between Buttermere and Lorton, in the Lake District National Park.', 'loc-1'),
        $sec('features', ['kicker' => 'Nearby', 'heading' => 'Close to the best of the Lakes', 'items' => [
            $it('Lorton village', '2 miles north.', $pick('loc-2', 19)),
            $it('Cockermouth', '6 miles: Wordsworth House, Jennings Brewery and a golf club.', $pick('loc-1', 20)),
            $it('Honister Slate Mine', '8 miles, past Crummock Water and Buttermere.', $pick('gallery-12', 21)),
            $it('Lakes and falls', 'Crummock Water, Buttermere, Loweswater and Scale Force on the doorstep.', $pick('gallery-14', 22)),
        ]]),
        $sec('contact', ['heading' => 'Finding us', 'text' => 'New House Farm, Lorton, Cockermouth CA13 9UU.', 'map' => true, 'photo' => '']),
    ]],
    ['slug' => 'enquire', 'title' => 'Enquire', 'nav' => false, 'sections' => [
        $banner('Enquire', 'Tell us about your day', 'Share your date, your numbers and what you have in mind, and we’ll be in touch.', 'hero-couple'),
        $sec('groups', ['kicker' => '', 'heading' => 'Your enquiry', 'text' => '']),
    ]],
    ['slug' => 'contact', 'title' => 'Contact', 'nav' => true, 'sections' => [
        $sec('contact', ['heading' => 'Contact us', 'text' => 'Call Hazel on 07841 159 818, or send a message below.', 'map' => true, 'photo' => '']),
        $sec('form', ['kicker' => '', 'heading' => 'Send a message', 'text' => '']),
    ]],
];
// Each "way to say I do" has its own page, as on the old site.
$ways = [
    ['rustic', 'rustic-weddings', 'Rustic weddings', 'way-rustic', "Barns from 1886 and a farmhouse from 1650 give your wedding a wonderfully rustic feel. The house becomes your home for your stay: marry in The Cart Shed, take drinks in the garden or The Milking Parlour, and enjoy your wedding breakfast and dancing in The Hayloft.\n\nFull of character from a bygone era, the whole place has been lovingly restored to keep its charm, with every modern comfort you need."],
    ['vintage', 'vintage-weddings', 'Vintage weddings', 'way-vintage', "Step back in time and go all out on a vintage theme in The Hayloft: flowers spilling from old milk churns, hay bales in the garden, candles in every nook and cranny, and bunting wherever you like.\n\nCarry it on into the evening with pizza from a horse trailer. New House Farm is vintage through and through, so it takes very little to bring your theme to life."],
    ['barn', 'barn-weddings', 'Barn weddings', 'way-barn', "Bright, airy barns with oak beams, stone walls and open fires: a perfect place to marry and celebrate.\n\nThe Hayloft gives you the freedom to create your own style with no fixed layouts or colour schemes. The Cart Shed comes dressed, with candles, foliage along the beams and furniture in place, and The Milking Parlour has a huge fire and pieces from days gone by."],
    ['lakes', 'lake-district-weddings', 'Lake District weddings', 'way-lakes', "With magnificent fells and glorious lakes all around, where better to get married? Your guests will love the views, and many will stay on to explore.\n\nThere are three lakes within four miles of the farm, with Crummock Water the favourite for lakeside photographs: glorious in the sunshine and dramatic in wind and rain, all year round."],
    ['winter', 'winter-weddings', 'Winter weddings', 'way-winter', "Heated barns and roaring fires make New House Farm perfect for a winter wedding. Marry in The Cart Shed with the fire behind you and the fells towards Buttermere framed in the glazed gable end.\n\nGather for drinks by the open fire in The Milking Parlour, then move up to the fully heated Hayloft for your wedding breakfast and dancing. Snow on the tops, wild winds, crisp clear days and blue skies are all possible."],
    ['midweek', 'mid-week-weddings', 'Mid-week weddings', 'way-midweek', "A mid-week wedding gives you everything a weekend wedding does, at a lower rate. They're popular with teachers and anyone who can choose any day of the week.\n\nYour favourite photographer, caterer and florist are more likely to be free on a weekday, when weekends book up quickly, and your family and friends will always find time to celebrate with you."],
];
$wayPages = array_map(function ($w) use ($sec, $banner, $pick, $p, $enq) {
    $ph = array_values(array_filter(array_map(fn ($i) => $p['wp-' . $w[0] . '-' . $i] ?? null, range(1, 8))));
    return ['slug' => $w[1], 'title' => $w[2], 'nav' => false, 'sections' => array_values(array_filter([
        $banner('Weddings', $w[2] . ' at New House Farm', '', $ph ? 'wp-' . $w[0] . '-1' : $w[3]),
        $sec('about', ['kicker' => 'Ways to say “I do”', 'heading' => $w[2], 'text' => $w[4], 'photo' => $ph[1] ?? $pick($w[3]), 'side' => 'right']),
        count($ph) > 2 ? $sec('gallery', ['kicker' => '', 'heading' => '', 'photos' => array_slice($ph, 2), 'layout' => 'grid']) : null,
        $sec('groups', ['kicker' => 'Wedding enquiry', 'heading' => 'Make it your dream wedding', 'text' => 'Every wedding here is different. Call Hazel on 07841 159 818, or tell us about your plans below.']),
    ]))];
}, $ways);
$pages = array_merge($pages, $wayPages, $roomPages);
$site = SB::normalise($r, [
    'template' => 'wellness', 'accent' => '#5f6b52', 'head' => '', 'body' => '', 'hero' => '',
    'social' => ['instagram' => 'https://www.instagram.com/newhousefarmuk/', 'facebook' => 'https://www.facebook.com/NewHouseFarmUK/'],
    'footer' => 'New House Farm · Lorton, Cockermouth CA13 9UU · 07841 159 818',
    'topline' => 'Exclusive-use wedding barns and guest house in the Lake District',
    'seo_title' => 'New House Farm · Lake District wedding venue and guest house',
    'seo_description' => 'A Grade II listed farmhouse and barns in the Lorton valley: exclusive-use weddings for up to 130 guests, and five en-suite bedrooms.',
    'pages' => $pages,
]);
$s['site_draft'] = $site;
$s['site_live'] = $site;
$s['site_on'] = true;
$r->settings = $s;
$r->save();
echo "business {$r->id} {$r->slug}; photos " . count($p) . "; gallery " . count($g) . "; pages " . count($site['pages']) . "; address " . SB::address($r) . "\n";
echo "pages: " . implode(', ', array_map(fn ($x) => $x['slug'] . ':' . count($x['sections']), $site['pages'])) . "\n";
