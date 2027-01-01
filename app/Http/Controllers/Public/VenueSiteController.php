<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Guest;
use App\Models\Restaurant;
use App\Services\Inbox;
use App\Support\SiteBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** A venue's website from the Website module: at its own address, or /r/{venue}/site on booksuite.net. */
class VenueSiteController extends Controller
{
    public function show(Restaurant $restaurant, ?string $page = null)
    {
        $site = SiteBuilder::live($restaurant);
        $draftNote = false;
        if (! $site) {
            // Staff see their draft here before it's published; guests go to the booking page.
            if ($restaurant->allows('website') && auth()->user()?->roleAt($restaurant) !== null) {
                $site = SiteBuilder::draft($restaurant);
                $draftNote = true;
            } else {
                return redirect()->to($restaurant->publicUrl());
            }
        }
        $p = SiteBuilder::page($site, (string) $page) ?? SiteBuilder::bookingPage($restaurant, $site, (string) $page);
        abort_unless($p, 404);
        return response()->view('site.venue', ['r' => $restaurant, 'site' => $site, 'page' => $p, 'draftNote' => $draftNote])
            ->header('Cache-Control', $draftNote ? 'private, no-store' : 'private, max-age=0');
    }

    /**
     * A guest's message from the site's message form: it goes to the venue's inbox, and the team is emailed.
     * Replies from the inbox go back to the guest by email.
     */
    public function message(Request $request, Inbox $inbox, Restaurant $restaurant, ?string $page = null)
    {
        $site = SiteBuilder::live($restaurant);
        abort_unless($site, 404);
        $slug = (string) $page;
        $p = SiteBuilder::page($site, $slug) ?? SiteBuilder::bookingPage($restaurant, $site, $slug);
        abort_unless($p, 404);
        // The account page's forms (sign in, join, sign out, addresses, details).
        if (($p['booking'] ?? '') === 'account' && $request->filled('acc')) {
            return app(AccountController::class)->siteAction($request, $restaurant, SiteBuilder::pageUrl($restaurant, $slug, $request->attributes->get('venue_host') === $restaurant->id), false);
        }
        // A room: BookSuite makes the stay booking (and opens any payment), exactly as from its own room page.
        if (($p['booking'] ?? '') === 'stay') {
            $rooms = SiteBuilder::pageUrl($restaurant, $slug, $request->attributes->get('venue_host') === $restaurant->id);
            // Another room for the same booking (BookSuite's basket); then back to the rooms on the site.
            if ($request->filled('add_room') && $request->filled('type')) {
                $type = $restaurant->stayTypes()->where('active', true)->findOrFail((int) $request->input('type'));
                app()->call([app(StayController::class), 'addToBasket'], ['restaurant' => $restaurant, 'type' => $type]);
                if ($request->input('go') === 'checkout') {
                    return redirect()->to($rooms . '?basket=1');
                }
                return redirect()->to($rooms . '?' . http_build_query(['arrival' => $request->input('arrival'), 'nights' => $request->input('nights'), 'adults' => $request->input('adults'), 'children' => $request->input('children', 0), 'added' => 1]));
            }
            // "Add to your stay" at the site's checkout.
            if ($request->has('basket_extra')) {
                app()->call([app(StayController::class), 'basketExtra'], ['restaurant' => $restaurant]);
                return redirect()->to($rooms . '?basket=1#rc-more');
            }
            // "Book now" on a package: the rooms chosen go into the booking, then the site's checkout.
            if ($request->filled('pkg_add')) {
                $pkg = $restaurant->stayPackages()->where('active', true)->findOrFail((int) $request->input('pkg_add'));
                app()->call([app(StayController::class), 'addPackageRooms'], ['restaurant' => $restaurant, 'package' => $pkg]);
                return redirect()->to($rooms . '?basket=1');
            }
            if ($request->has('basket_remove')) {
                $list = (array) session('stay_basket.' . $restaurant->id, []);
                unset($list[(int) $request->input('basket_remove')]);
                session(['stay_basket.' . $restaurant->id => array_values($list)]);
                return $request->input('then') === 'basket' && $list ? redirect()->to($rooms . '?basket=1') : redirect()->to($rooms);
            }
            if ($request->filled('checkout_basket')) {
                return app()->call([app(StayController::class), 'checkout'], ['restaurant' => $restaurant]);
            }
        }
        if (($p['booking'] ?? '') === 'stay' && $request->filled('type')) {
            $type = $restaurant->stayTypes()->where('active', true)->findOrFail((int) $request->input('type'));
            return app()->call([app(StayController::class), 'book'], ['restaurant' => $restaurant, 'type' => $type]);
        }
        // The one checkout: take something out of the basket, or book and pay for everything in it.
        if (($p['booking'] ?? '') === 'checkout') {
            if ($request->filled('remove')) {
                return app(CheckoutController::class)->remove($request, $restaurant);
            }
            abort_unless($request->expectsJson(), 404);
            return app(CheckoutController::class)->place($request, $restaurant);
        }
        // A gift voucher into the basket.
        if (($p['booking'] ?? '') === 'vouchers' && $request->filled('voucher_add')) {
            return app(CheckoutController::class)->addVoucher($request, $restaurant);
        }
        // The spa basket: add a treatment, take one off, or book them all.
        if (($p['booking'] ?? '') === 'spa' && $request->filled('spa_add_many')) {
            return app()->call([app(LeisureController::class), 'addManyToBasket'], ['restaurant' => $restaurant]);
        }
        if (($p['booking'] ?? '') === 'spa' && $request->filled('spa_add')) {
            return app()->call([app(LeisureController::class), 'addToBasket'], ['restaurant' => $restaurant]);
        }
        if (($p['booking'] ?? '') === 'spa' && $request->has('spa_remove')) {
            app()->call([app(LeisureController::class), 'removeFromBasket'], ['restaurant' => $restaurant]);
            return redirect()->to(SiteBuilder::pageUrl($restaurant, $slug, $request->attributes->get('venue_host') === $restaurant->id) . '?checkout=1');
        }
        if (($p['booking'] ?? '') === 'spa' && $request->filled('spa_checkout')) {
            return app()->call([app(LeisureController::class), 'checkoutBasket'], ['restaurant' => $restaurant]);
        }
        if ($request->expectsJson() && ($p['booking'] ?? '') === 'spa') {
            return app()->call([app(LeisureController::class), 'book'], ['restaurant' => $restaurant]);
        }
        // The next-step pages: BookSuite makes the booking or takes the order, exactly as on its own pages.
        if ($request->expectsJson() && ($p['booking'] ?? '') === 'book') {
            return app()->call([app(BookController::class), 'book'], ['restaurant' => $restaurant]);
        }
        if ($request->expectsJson() && ($p['booking'] ?? '') === 'order') {
            return app()->call([app(OrderController::class), 'place'], ['restaurant' => $restaurant]);
        }
        if (($p['booking'] ?? '') === 'vouchers' && $request->filled('choice')) {
            return app()->call([app(VoucherController::class), 'buy'], ['restaurant' => $restaurant]);
        }
        // A group or party enquiry: BookSuite takes it (staff reply from Enquiries); the guest stays on the site.
        if ($request->filled('gq') && collect($p['sections'])->contains(fn ($s) => $s['type'] === 'groups' && $s['on'])) {
            app()->call([app(EnquiryController::class), 'send'], ['restaurant' => $restaurant]);
            $back = SiteBuilder::pageUrl($restaurant, $slug, $request->attributes->get('venue_host') === $restaurant->id);
            return redirect()->to($back . '?sent=1#enquiry');
        }
        abort_unless(collect($p['sections'])->contains(fn ($s) => $s['type'] === 'form' && $s['on']), 404);
        $back = SiteBuilder::pageUrl($restaurant, $slug, $request->attributes->get('venue_host') === $restaurant->id);
        if ($request->filled('website')) { // bots fill hidden fields
            return redirect()->to($back . '?sent=1#message');
        }
        $d = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:190',
            'phone' => 'nullable|string|max:40',
            'message' => 'required|string|max:3000',
        ]);
        $c = new Conversation(['channel' => 'email', 'name' => mb_substr(strip_tags($d['name']), 0, 120), 'contact' => $d['email'], 'ai_on' => false]);
        $c->restaurant_id = $restaurant->id;
        $c->token = Str::random(40);
        $c->guest_id = Guest::where('restaurant_id', $restaurant->id)->where('email', $d['email'])->value('id');
        $c->save();
        $inbox->fromGuest($c, trim(strip_tags($d['message'])) . (! empty($d['phone']) ? "\n\n" . __('Phone: :v1', ['v1' => strip_tags($d['phone'])]) : '') . "\n\n" . __('Sent from the message form on your website.'));
        return redirect()->to($back . '?sent=1#message');
    }

    /** Demo businesses that show off each template, best fit first. */
    /** Demo businesses found by their address (made after the others). */
    public const DEMO_SLUGS = ['salon' => 'wren-rose-hair', 'home' => 'hollin-farmhouse', 'wellness' => 'still-water-beauty', 'takeaway' => 'stokehold-pizza', 'bakery' => 'larkrise-bakery', 'patisserie' => 'sable-rose-patisserie', 'teahouse' => 'sable-rose-patisserie', 'seafood' => 'harbour-kitchen', 'steakhouse' => 'ironbark-grill', 'sushi' => 'kumo-japanese', 'bistro' => 'maison-rouge', 'elegant' => 'copper-pan', 'grand' => 'copper-pan', 'classic' => 'copper-pan', 'patiofine' => 'copper-pan', 'brasserie' => 'copper-pan', 'patio' => 'copper-pan', 'pub' => 'lantern-inn', 'casual' => 'lantern-inn', 'velvet' => 'copper-pan', 'noir' => 'ironbark-grill', 'archway' => 'maison-rouge', 'gallery' => 'harbour-kitchen', 'summit' => 'foundry-hall', 'pottery' => 'kiln-clay'];

    public const DEMO_VENUES = [
        'fresh' => [17, 8, 16], 'bistro' => [17, 8, 16], 'night' => [17, 8, 16],
        'studio' => [17, 8, 16], 'atelier' => [17, 8, 16], 'suite' => [8, 16, 17], 'country' => [8, 16, 17], 'brasserie' => [17, 8, 57], 'grand' => [57, 17, 8], 'classic' => [17, 57, 8], 'patio' => [17, 8, 57], 'patiofine' => [17, 8, 57], 'seafood' => [17, 8, 57], 'steakhouse' => [17, 8, 57], 'teahouse' => [62, 17, 8], 'sushi' => [17, 8, 57], 'patisserie' => [62, 17, 8], 'pub' => [17, 8, 57], 'coffee' => [62, 17, 8], 'pizzeria' => [61, 17, 8], 'casual' => [17, 8, 57], 'elegant' => [17, 8, 57], 'velvet' => [17, 8, 57], 'noir' => [17, 8, 57], 'archway' => [17, 8, 57], 'gallery' => [17, 8, 57], 'summit' => [8, 17, 16], 'pottery' => [62, 17, 8], 'bold' => [16, 17, 8], 'salon' => [8, 17, 16], 'cottage' => [16, 8], 'home' => [16], 'wellness' => [58], 'takeaway' => [17], 'bakery' => [17],
    ];

    /** The demo business for a template: the first on its list with enough photos already in BookSuite to show it off. */
    public static function demoVenue(string $template): ?Restaurant
    {
        static $cache = [];
        if (isset(self::DEMO_SLUGS[$template])) {
            $byslug = Restaurant::where('slug', self::DEMO_SLUGS[$template])->first();
            if ($byslug) { return $byslug; }
        }
        foreach (self::DEMO_VENUES[$template] ?? [] as $id) {
            $cache[$id] ??= ($r = Restaurant::find($id)) && count(SiteBuilder::library($r)) >= 4 ? $r : false;
            if ($cache[$id]) {
                return $cache[$id];
            }
        }
        return null;
    }

    /** A live demo of a template, built from a demo business's own menu and photos each time. Nothing is saved. */
    /**
     * The demos' "add another room" and "remove": rooms collect in this browser's basket for the demo business, so
     * the multi-room flow can be tried. Nothing is booked (the demos' booking buttons stay switched off).
     */
    public function demoPost(Request $request, string $template, string $page)
    {
        abort_unless(isset(SiteBuilder::TEMPLATES[$template]), 404);
        $r = self::demoVenue($template);
        abort_unless($r && in_array(SiteBuilder::BOOKING_PAGES[$page] ?? '', ['stay', 'spa', 'account', 'vouchers', 'checkout'], true), 404);
        // The demo's basket: gift vouchers go in and things come out, so the one checkout can be tried (nothing is bought).
        if (in_array(SiteBuilder::BOOKING_PAGES[$page] ?? '', ['vouchers', 'checkout'], true)) {
            $co = app(CheckoutController::class);
            if ($request->filled('voucher_add')) {
                $co->addVoucher($request, $r);
            } elseif ($request->filled('remove')) {
                $co->remove($request, $r);
            }
            return redirect()->to(route('site.template', [$template, 'checkout']));
        }
        // The demo's account page: a made-up demo customer to look round, or sign in (no new accounts are made).
        if ((SiteBuilder::BOOKING_PAGES[$page] ?? '') === 'account') {
            return app(AccountController::class)->siteAction($request, $r, route('site.template', [$template, $page]), true);
        }
        // The demo's spa basket: add and remove (the demo books nothing).
        if ((SiteBuilder::BOOKING_PAGES[$page] ?? '') === 'spa') {
            request()->attributes->set('site_rooms_only', $template === 'suite');
            if ($request->filled('spa_add_many')) {
                return app()->call([app(LeisureController::class), 'addManyToBasket'], ['restaurant' => $r]);
            }
            if ($request->filled('spa_add')) {
                return app()->call([app(LeisureController::class), 'addToBasket'], ['restaurant' => $r]);
            }
            if ($request->has('spa_remove')) {
                app()->call([app(LeisureController::class), 'removeFromBasket'], ['restaurant' => $r]);
            }
            return redirect()->to(route('site.template', [$template, $page]) . '?checkout=1');
        }
        request()->attributes->set('site_rooms_only', $template === 'suite');
        $back = route('site.template', [$template, $page]);
        if ($request->filled('add_room') && $request->filled('type')) {
            $type = SiteBuilder::stayTypes($r)->findOrFail((int) $request->input('type'));
            app()->call([app(StayController::class), 'addToBasket'], ['restaurant' => $r, 'type' => $type]);
            if ($request->input('go') === 'checkout') {
                return redirect()->to($back . '?basket=1');
            }
            return redirect()->to($back . '?' . http_build_query(['arrival' => $request->input('arrival'), 'nights' => $request->input('nights'), 'adults' => $request->input('adults'), 'children' => $request->input('children', 0), 'added' => 1]));
        }
        if ($request->has('basket_extra')) {
            app()->call([app(StayController::class), 'basketExtra'], ['restaurant' => $r]);
            return redirect()->to($back . '?basket=1#rc-more');
        }
        if ($request->filled('pkg_add')) {
            $pkg = $r->stayPackages()->where('active', true)->findOrFail((int) $request->input('pkg_add'));
            app()->call([app(StayController::class), 'addPackageRooms'], ['restaurant' => $r, 'package' => $pkg]);
            return redirect()->to($back . '?basket=1');
        }
        if ($request->has('basket_remove')) {
            $list = (array) session('stay_basket.' . $r->id, []);
            unset($list[(int) $request->input('basket_remove')]);
            session(['stay_basket.' . $r->id => array_values($list)]);
            if ($request->input('then') === 'basket' && $list) {
                return redirect()->to($back . '?basket=1');
            }
        }
        return redirect()->to($back);
    }

    public function demo(string $template, ?string $page = null)
    {
        abort_unless(isset(SiteBuilder::TEMPLATES[$template]), 404);
        $r = self::demoVenue($template);
        abort_unless($r, 404);
        // The Suite demo is a hotel: rooms only.
        request()->attributes->set('site_rooms_only', $template === 'suite');
        // A banner chosen for this template's demo only (one business shows several templates), not saved.
        $own = (string) (((array) $r->setting('demo_hero'))[$template] ?? '');
        // Photos chosen for this template's demo only: they come first in its photo library (so its cards use them).
        $ownPics = array_values(array_filter((array) (((array) $r->setting('demo_photos'))[$template] ?? [])));
        request()->attributes->set('demo_pics', $ownPics);
        if ($own !== '' || $ownPics) {
            $s = $r->settings ?? [];
            if ($own !== '') { $s['hero_photos'] = [$own]; }
            $s['site_photos'] = array_values(array_unique(array_merge($own !== '' ? [$own] : [], $ownPics, (array) ($s['site_photos'] ?? []))));
            $r->setRawAttributes(array_merge($r->getAttributes(), ['settings' => json_encode($s)]));
        }
        $site = SiteBuilder::draft($r);
        $site['template'] = $template;
        $site['hero'] = $site['head'] = $site['body'] = $site['accent'] = '';
        // With its own banner photo, the demo shows it full width (Bold's banner is otherwise a band of colour).
        if ($own !== '') {
            $site['hero'] = 'photo';
        }
        $site['topline'] = $r->name . ($r->town ? ' · ' . $r->town : '');
        $site['pages'] = [['slug' => '', 'title' => __('Home'), 'nav' => true, 'sections' => SiteBuilder::layout($r, $template)]];
        // A hotel (Suite with rooms): short menu entries, so the header stays on one line.
        // A place to stay (a hotel, or cottages with no restaurant): no food in the menu unless it serves food.
        $hotel = SiteBuilder::has($r, 'stays') && (in_array($template, ['suite', 'country'], true) || ! $r->takesTables());
        $kinds = $hotel ? SiteBuilder::stayTypes($r)->pluck('kind')->unique()->values()->all() : [];
        $stayLabel = $template === 'home' ? 'Availability' : (count($kinds) === 1 && ($kinds[0] ?? '') !== 'room' ? (\App\Models\StayType::GROUPS[$kinds[0]] ?? 'Rooms') : ($r->takesTables() ? 'Rooms' : 'Places to stay'));
        // A salon (all appointments): book, the shop, gift vouchers, contact; the header button books.
        if ($template === 'bakery' && ! $hotel) {
            $keys = ['menu' => 'Café menu', 'shop' => 'Shop', 'vouchers' => 'Gift vouchers', 'contact' => 'Contact'];
        } elseif ($template === 'takeaway' && ! $hotel && SiteBuilder::has($r, 'ordering')) {
            $keys = ['menu' => 'Menu', 'order' => 'Order online', 'vouchers' => 'Gift vouchers', 'contact' => 'Contact'];
        } elseif ($template === 'wellness' && ! $hotel && SiteBuilder::has($r, 'leisure')) {
            $keys = ['spa' => 'Treatments', 'vouchers' => 'Gift vouchers', 'contact' => 'Contact'];
        } elseif ($template === 'patisserie' && ! $hotel) {
            // The name in the middle and the menu on its own row underneath, with room for the shop and a table.
            $keys = ['menu' => 'See the menu', 'book' => 'Book a table', 'shop' => 'Shop', 'order' => 'Order online', 'vouchers' => 'Gift vouchers', 'groups' => 'Groups & parties', 'contact' => 'Contact us'];
        } elseif ($template === 'pottery' && ! $hotel) {
            $keys = ['shop' => 'Shop', 'vouchers' => 'Gift vouchers', 'contact' => 'Contact'];
        } elseif (SiteBuilder::salonOnly($r)) {
            $keys = ['shop' => 'Shop', 'vouchers' => 'Gift vouchers', 'contact' => 'Contact'];
        } else
        if ($template === 'country' && $hotel) {
            $keys = array_filter(['stay' => 'Rooms', 'menu' => $r->takesTables() ? 'Food' : null, 'spa' => 'Spa', 'packages' => 'Offers', 'vouchers' => 'Gift vouchers', 'contact' => 'Contact']);
        } else
        $keys = $hotel ? array_filter(['stay' => $stayLabel, 'packages' => 'Packages', 'spa' => 'Spa', 'menu' => $r->takesTables() ? 'Restaurant' : null, 'vouchers' => 'Gift vouchers', 'contact' => 'Contact'])
            : array_combine($k5 = ['menu', 'order', 'vouchers', 'groups', 'contact'], array_map(fn ($k) => SiteBuilder::BUTTONS[$k], $k5)); // "Book a table" is the button in the header
        foreach ($keys as $k => $label) {
            if (SiteBuilder::offers($r, $k)) {
                $site['pages'][] = ['slug' => 'go-' . $k, 'title' => __($label), 'nav' => true, 'link' => $k, 'sections' => []];
                // Cottage: holidays through the year (a drop-down) after the places to stay.
                if ($template === 'cottage' && $k === 'stay') {
                    $site['pages'][] = ['slug' => 'go-holidays', 'title' => __('Holidays'), 'nav' => true, 'link' => 'stay', 'sections' => []];
                }
            }
        }
        // Takeaway: a deals page after ordering.
        if ($template === 'takeaway' && SiteBuilder::has($r, 'ordering') && ! $hotel) {
            $at = collect($site['pages'])->search(fn ($p) => ($p['link'] ?? '') === 'order');
            array_splice($site['pages'], $at === false ? count($site['pages']) : $at + 1, 0, SiteBuilder::takeawayPages($r));
        }
        // Wellness: about us, packages and the team, between the home page and booking.
        if ($template === 'wellness' && SiteBuilder::has($r, 'leisure') && ! $hotel) {
            $extra = SiteBuilder::wellnessPages($r);
            $site['pages'] = array_merge([$site['pages'][0], $extra[0]], array_filter(array_slice($site['pages'], 1), fn ($p) => ($p['link'] ?? '') === 'spa'), [$extra[1], $extra[2]],
                array_filter(array_slice($site['pages'], 1), fn ($p) => in_array($p['link'] ?? '', ['vouchers', 'contact'], true)));
        }
        // Country house: discover (about the house) first, events after the offers.
        if ($template === 'country' && $hotel) {
            [$disc, $evp] = SiteBuilder::countryPages($r);
            $at = collect($site['pages'])->search(fn ($p) => ($p['link'] ?? '') === 'packages');
            array_splice($site['pages'], $at === false ? count($site['pages']) - 1 : $at + 1, 0, [$evp]);
            array_splice($site['pages'], 1, 0, [$disc]);
        }
        // Pâtisserie: About us after the home page.
        if ($template === 'patisserie' && ! $hotel) {
            array_splice($site['pages'], 1, 0, [SiteBuilder::aboutPage($r)]);
        }
        // Maker's shop: Classes after the shop, About before Contact.
        if ($template === 'pottery') {
            [$first, $last] = array_pad(SiteBuilder::makerPages($r), 2, null);
            $mp = array_values(array_filter([$first, $last]));
            $about = array_pop($mp);
            $at = collect($site['pages'])->search(fn ($p) => ($p['link'] ?? '') === 'contact');
            array_splice($site['pages'], $at === false ? count($site['pages']) : $at, 0, array_merge($mp, [$about]));
        }
        // Conference & events: About after the home page; Spaces, Schedule and Gallery before Contact.
        if ($template === 'summit') {
            $sp = SiteBuilder::summitPages($r);
            array_splice($site['pages'], 1, 0, [array_shift($sp)]);
            $at = collect($site['pages'])->search(fn ($p) => ($p['link'] ?? '') === 'contact');
            array_splice($site['pages'], $at === false ? count($site['pages']) : $at, 0, $sp);
        }
        // Velvet, Noir, Archway, Gallery: About after the home page, Gallery before Contact.
        if (! empty(SiteBuilder::TEMPLATES[$template]['arm']) && ! $hotel) {
            [$ab, $ga] = SiteBuilder::armPages($r);
            array_splice($site['pages'], 1, 0, [$ab]);
            $at = collect($site['pages'])->search(fn ($p) => ($p['link'] ?? '') === 'contact');
            array_splice($site['pages'], $at === false ? count($site['pages']) : $at, 0, [$ga]);
        }
        // Cottage: a page for owners thinking of letting their place.
        if ($template === 'cottage' && $hotel) {
            $site['pages'][] = ['slug' => 'let-your-cottage', 'title' => __('Let your cottage'), 'nav' => true, 'sections' => SiteBuilder::ownersPage($r)];
            foreach (SiteBuilder::journalPages($r) as $jp) { $site['pages'][] = $jp; }
        }
        $site = SiteBuilder::normalise($r, $site);
        // The demos: bookings on their own page, or in the side panel (chosen in the bar at the top, kept for the visit).
        if (in_array(request('booking'), ['page', 'panel'], true)) { session(['demo_booking' => request('booking')]); }
        $site['booking_open'] = session('demo_booking') === 'panel' ? 'panel' : '';
        $p = $page === null ? $site['pages'][0] : (collect($site['pages'])->first(fn ($x) => empty($x['link']) && $x['slug'] === $page) ?? SiteBuilder::bookingPage($r, $site, $page));
        abort_unless($p, 404);
        return response()->view('site.venue', ['r' => $r, 'site' => $site, 'page' => $p, 'demo' => $template])
            ->header('X-Robots-Tag', 'noindex')->header('Cache-Control', 'private, max-age=0');
    }
}
