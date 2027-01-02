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

$s = $r->settings ?? [];
$s['tables_off'] = true;
$s['subdomain'] = 'newhousefarm';
$s['groups_label'] = 'Enquire';
$s['party_enquiries'] = true;
$s['site_photos'] = array_values($p);
$s['hero_photos'] = array_values(array_filter([$p['hero-couple'] ?? null, $p['hero-barn'] ?? null, $p['hero-ceremony'] ?? null]));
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
    ['slug' => '', 'title' => 'Home', 'nav' => true, 'sections' => [
        $sec('hero', ['kicker' => 'Lorton Vale · Lake District', 'heading' => 'A wedding venue and country guest house', 'text' => 'A Grade II listed farmhouse from 1650 and its barns, in fifteen acres of fields, woods and streams below the Lakeland fells.', 'photo' => $pick('hero-couple'), 'photos' => $s['hero_photos'], 'buttons' => ['groups']]),
        $sec('about', ['kicker' => 'Welcome', 'heading' => 'Yours, and only yours, for the day', 'text' => "New House Farm sits in the quiet Lorton valley between Buttermere and Lorton, with views of the fells from every window. The house dates from 1650 and the barns from 1886, restored with oak beams and Lakeland stone.\n\nYou have the whole place to yourselves: one wedding at a time, your own choice of caterer and suppliers, and our team on hand to run the bars and look after your guests.", 'photo' => $pick('home-1', 1), 'side' => 'right']),
        $sec('cards', ['kicker' => 'The spaces', 'heading' => 'Three barns, one unforgettable day', 'text' => 'Marry in The Cart Shed with the fells behind you, dine and dance in The Hayloft, and gather in The Milking Parlour the night before.', 'style' => 'plain', 'items' => [
            $it('The Hayloft', 'Up to 130 guests, oak beams, a sprung floor and its own kitchen.', $pick('hero-barn', 2), '/weddings'),
            $it('The Cart Shed', 'A glazed gable facing Buttermere, a sandstone fireplace and its own bar.', $pick('hero-ceremony', 3), '/weddings'),
            $it('The Milking Parlour', 'An open fire and the original floor, for up to 30 guests.', $pick('info-2', 4), '/weddings'),
        ]]),
        $sec('feature', ['kicker' => 'The House', 'heading' => 'Five bedrooms for you and your family', 'text' => 'Stay in the farmhouse with open fires, roll-top baths and carved four-poster beds, and wake up to a hearty cooked breakfast. No televisions, just the view.', 'photo' => $pick('rooms', 5), 'side' => 'left', 'label' => 'See the rooms', 'link' => '/accommodation']),
        $sec('gallery', ['kicker' => '', 'heading' => '', 'photos' => array_slice($g, 0, 5), 'layout' => 'strip']),
        $sec('icons', ['kicker' => 'At a glance', 'heading' => 'Why couples choose us', 'text' => '', 'items' => [
            ['icon' => 'key'] + $it('Exclusive use'), ['icon' => 'star'] + $it('Up to 130 guests'), ['icon' => 'candle'] + $it('Licensed for ceremonies'), ['icon' => 'list'] + $it('Bring your own caterer'), ['icon' => 'chef'] + $it('Two professional kitchens'), ['icon' => 'clock'] + $it('Bars open until midnight'),
        ]]),
        $cta('Come and see the barns', 'Book a private viewing, or ask about our next open day with a tour of every space.', 'home-draw'),
        $sec('contact', ['heading' => 'Find us', 'text' => 'Lorton, Cockermouth CA13 9UU, in the Lake District National Park.', 'map' => true, 'photo' => '']),
    ]],
    ['slug' => 'weddings', 'title' => 'Weddings', 'nav' => true, 'sections' => [
        $banner('Weddings', 'Your wedding, your way', 'From a small elopement to a celebration packed to the rafters: exclusive use of the barns, the grounds and the house.', 'hero-barn'),
        $sec('feature', ['kicker' => 'Reception', 'heading' => 'The Hayloft', 'text' => "A restored Lakeland barn with oak beams and exposed stone walls, a sprung dance floor and a vintage bar. It seats up to 130 for your wedding breakfast and has its own professional kitchen for your caterer.\n\nSet it out however you like: we have a drawing pack with scaled layouts to help you plan.", 'photo' => $pick('hero-barn', 2), 'side' => 'left', 'label' => '', 'link' => '']),
        $sec('feature', ['kicker' => 'Ceremony and drinks', 'heading' => 'The Cart Shed', 'text' => "The fully glazed gable end looks south towards Buttermere and Haystacks. With a big sandstone fireplace and its own bar, it's licensed for ceremonies inside and out, and wonderful for smaller weddings too.", 'photo' => $pick('hero-ceremony', 3), 'side' => 'right', 'label' => '', 'link' => '']),
        $sec('feature', ['kicker' => 'The night before', 'heading' => 'The Milking Parlour', 'text' => 'Part of an 1886 bank barn with an open fire and its original floor. Gather your closest family and friends here the evening before the wedding, from 6pm to 10pm, or use it for an intimate celebration.', 'photo' => $pick('info-2', 4), 'side' => 'left', 'label' => '', 'link' => '']),
        $sec('spaces', ['kicker' => 'Capacity', 'heading' => 'How many each space holds', 'text' => 'Mid-week weddings are available at a lower rate than weekends.']),
        $sec('gallery', ['kicker' => '', 'heading' => '', 'photos' => array_slice($g, 5, 5), 'layout' => 'strip']),
        $cta('Check your date', 'Tell us the date you have in mind and how many guests, and Hazel will come back to you.', 'hero-couple'),
    ]],
    ['slug' => 'wedding-information', 'title' => 'Wedding information', 'nav' => true, 'sections' => [
        $banner('Planning', 'Wedding information', 'Everything you need to know to plan your day at New House Farm.', 'info-1'),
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
        $banner('The House', 'A country guest house', 'Five double en-suite bedrooms in the farmhouse and its barn, each with its own character.', 'room-dairy'),
        $sec('text', ['kicker' => 'Stay with us', 'heading' => 'Open fires, roll-top baths and four-poster beds', 'text' => "The rooms have no televisions, just views of the fells, and every morning starts with a hearty cooked breakfast. Couples usually book the whole house for their wedding party, and extra nights can be added.\n\nIf you need more beds for guests, we can suggest places to stay nearby."]),
        $sec('cards', ['kicker' => 'The rooms', 'heading' => 'Five bedrooms', 'text' => 'Choose a room to see more photos.', 'style' => 'plain', 'items' => array_map(fn ($rm) => $it($rm[1], $rm[2], $pick('room-' . $rm[0]), '/' . $rm[3]), $rooms)]),
        $cta('Stay for your wedding', 'Ask about taking the house for your wedding party.', 'hero-couple'),
    ]],
    ['slug' => 'special-occasions', 'title' => 'Special occasions', 'nav' => true, 'sections' => [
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
    ['slug' => 'location', 'title' => 'Location', 'nav' => true, 'sections' => [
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
$pages = array_merge($pages, $roomPages);
$site = SB::normalise($r, [
    'template' => 'wellness', 'accent' => '#5f6b52', 'head' => '', 'body' => '', 'hero' => '',
    'social' => [],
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
