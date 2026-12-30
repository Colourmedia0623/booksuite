<?php

namespace App\Support;

use App\Http\Controllers\Public\AccountController;
use App\Models\Restaurant;
use Illuminate\Support\Facades\Cache;

/**
 * The pages customers see, by module: the booking page, the ordering page, each shop, the room search, the
 * enquiry forms, the leisure calendars. Used for "Your pages" in the admin, and to find a demo business's
 * version of the same pages.
 */
class PublicPages
{
    /**
     * Each module this business has, with its customer pages and the admin places that hand out their own links.
     * [key => ['name', 'icon', 'pages' => [[label, url, note?]], 'admin' => [[label, url]]]]
     */
    public static function for(Restaurant $r): array
    {
        $out = [];
        foreach (Modules::LIST as $key => $m) {
            if (! Modules::on($r, $key)) { continue; }
            [$pages, $admin] = self::pages($r, $key);
            if (! $pages && ! $admin) { continue; }
            $out[$key] = ['name' => $m[0], 'icon' => $m[2], 'about' => $m[1], 'pages' => $pages, 'admin' => $admin];
        }
        if (AccountController::accountsOn($r)) {
            $out['account'] = ['name' => 'Customer account', 'icon' => 'users', 'about' => 'Where customers sign in for their orders, addresses, loyalty card and membership.',
                'pages' => [['Sign in or create an account', route('public.account', $r)]], 'admin' => []];
        }
        return $out;
    }

    /**
     * The links to put on the business's Google profile (Search and Maps), by the box Google asks for each in:
     * [[google box, what it does, url]]. Only for the modules switched on.
     */
    public static function google(Restaurant $r): array
    {
        $out = [];
        $first = fn (string $key) => Modules::on($r, $key) ? (self::pages($r, $key)[0][0][1] ?? null) : null;
        if ($u = $first('catering')) {
            $out[] = ['Reservations', 'Diners tap “Reserve a table” and land on your booking page.', $u];
            if (self::hasMenuPage($r)) {
                $out[] = ['Menu', 'Your menu, from Google’s “Menu” button.', route('public.menu', $r)];
            }
        }
        if ($u = $first('fulfilment')) {
            $out[] = ['Order ahead', 'For collection orders. If you deliver, put the same link under Delivery too.', $u];
        }
        foreach (['spa', 'golf', 'facilities', 'activities'] as $k) {
            if ($u = $first($k)) {
                $out[] = ['Appointments: ' . Modules::name($k), 'Customers book ' . strtolower(Modules::name($k)) . ' times from Google. If Google asks which appointments link to show first, choose the one you most want booked.', $u];
            }
        }
        if ($u = $first('accommodation')) {
            $out[] = ['Website, or a post', 'Google shows hotel room prices through its own booking partners, so put your room booking page as your website link or in a Google post.', $u];
        }
        if ($u = $first('lets')) {
            $out[] = ['Website, or a post', 'For holiday lets, use your property search as your website link or in a Google post.', $u];
        }
        if ($u = $first('shop')) {
            $out[] = ['Website, or Products', 'Your shop: as your website link, or a link on each product you add to Google.', $u];
        }
        return $out;
    }

    /** @return array{0: array, 1: array} customer pages, admin links */
    /** $demo: for showing off, only pages with something on them, and account pages opened as a made-up customer. */
    /** The menu page has something to show (the same test the page itself uses). */
    public static function hasMenuPage(Restaurant $r): bool
    {
        return \App\Models\MenuItem::where('on_menu_page', true)
            ->whereHas('section.menu', fn ($q) => $q->where('restaurant_id', $r->id)->where('visible', true)->where('kind', '!=', 'products'))->exists();
    }

    private static function pages(Restaurant $r, string $key, bool $demo = false): array
    {
        $p = []; $a = [];
        switch ($key) {
            case 'catering':
                $p[] = ['Book a table', route('public.book', $r)];
                $p[] = ['Menu', route('public.menu', $r), self::hasMenuPage($r) ? null : 'Not working yet: no menu has dishes shown on the menu page. Add them under Menus.'];
                if ($r->allows('waitlist')) { $p[] = ['Join the waitlist', route('public.waitlist', $r), $r->isLive() ? null : 'Not working yet: it opens once online bookings are on, with at least one table bookable online.']; }
                $p[] = ['Group and private dining enquiries', route('public.groups', $r)];
                if ($r->allows('events') && (! $demo || $r->events()->where('published', true)->where('starts_at', '>', $r->wallNow())->exists())) { $p[] = ['What’s on: events and tickets', route('public.events', $r)]; }
                if ($r->showsVouchers()) { $p[] = ['Gift vouchers', route('public.vouchers', $r)]; }
                if ($r->takesTips()) { $p[] = ['Leave a tip', route('public.tip', $r)]; }
                break;
            case 'fulfilment':
                $p[] = ['Order for collection or delivery', route('public.order', $r)];
                $a[] = ['QR codes for ordering at the table', route('app.orders.qr', $r)];
                if ($r->allows('kiosk')) { $a[] = ['Self-serve kiosks', route('app.settings.devices', $r)]; }
                break;
            case 'accommodation':
                $p[] = ['Book a room', route('public.stay.search', $r)];
                break;
            case 'packages':
                $p[] = ['Packages', route('public.packages', $r)];
                $a[] = ['Your packages', route('app.stays.offers', $r) . '#packages'];
                break;
            case 'lets':
                $p[] = ['Search the properties', route('public.properties', $r)];
                $a[] = ['Website and widgets', route('app.lets.widgets', $r)];
                break;
            case 'conferencing':
                $p[] = ['Conference and event enquiries', route('public.groups', [$r, 'kind' => 'conference'])];
                break;
            case 'weddings':
                $p[] = ['Wedding enquiries', route('public.groups', [$r, 'kind' => 'wedding'])];
                if ($demo) { $p[] = ['A couple’s wedding account', route('demo.wedding')]; }
                break;
            case 'shop':
                foreach ($r->shops()->get() as $s) {
                    $p[] = [$s->name, $s->url(), $s->visible ? null : 'Hidden: customers can’t see it yet'];
                }
                if (! $p) { $p[] = ['The shop', route('public.shop', $r)]; }
                $a[] = ['Shops and collections', route('app.products', $r)];
                break;
            case 'loyalty':
                $p[] = ['Loyalty card', $demo ? route('public.account.demo', [$r, 'to' => 'loyalty']) : route('public.account.loyalty', $r)];
                break;
            case 'memberships':
                $p[] = ['Membership', $demo ? route('public.account.demo', [$r, 'to' => 'membership']) : route('public.account.membership', $r)];
                break;
            default:
                // Spa, golf, facilities, activities: one booking calendar per area the module opens.
                foreach (Modules::LIST[$key][4] ?? [] as $area) {
                    if (in_array($area, Leisure::enabled($r), true)) {
                        $p[] = ['Book ' . strtolower(Leisure::AREAS[$area][0]), route('public.leisure', [$r, $area])];
                    }
                }
        }
        return [$p, $a];
    }

    /**
     * The business that shows each module off: the super admin's choice, or else the first demo business
     * (one with a saved starting point) that has the module. [module => Restaurant|null]
     */
    public static function demos(): array
    {
        $ids = Cache::remember('module_demo_ids', 600, function () {
            $chosen = json_decode((string) Platform::get('module_demos'), true) ?: [];
            $all = Restaurant::orderBy('id')->get();
            $demoBiz = $all->filter(fn ($x) => DemoReset::has($x));
            // Then businesses marked as test properties, for modules no demo business has.
            $testBiz = $all->filter(fn ($x) => ! DemoReset::has($x) && $x->setting('stripe_test') && $x->isLive())
                ->sortByDesc(fn ($x) => collect(array_keys(Modules::LIST))->filter(fn ($k) => Modules::on($x, $k))->count())->values();
            $out = [];
            foreach (array_keys(Modules::LIST) as $key) {
                $pick = isset($chosen[$key]) ? (int) $chosen[$key] : null;
                if ($pick === null) { $pick = $demoBiz->first(fn ($x) => Modules::on($x, $key))?->id ?? $testBiz->first(fn ($x) => Modules::on($x, $key))?->id; }
                $out[$key] = $pick ?: null;
            }
            return $out;
        });
        $biz = Restaurant::whereIn('id', array_filter($ids))->get()->keyBy('id');
        return array_map(fn ($id) => $id ? $biz->get($id) : null, $ids);
    }

    /** The demo business's own pages for one module, or [] when there's no demo for it. */
    public static function demoPages(string $key, ?Restaurant $demo): array
    {
        if (! $demo || ! Modules::on($demo, $key)) { return []; }
        return array_values(array_filter(self::pages($demo, $key, true)[0], fn ($x) => empty($x[2])));
    }

    /**
     * For the marketing site: each module on the site with the demo business's pages for it.
     * [site slug => ['module' => site module, 'biz' => Restaurant|null, 'pages' => [[label, url]]]]
     */
    public static function siteDemos(): array
    {
        $demos = self::demos();
        $others = Restaurant::orderBy('id')->get()->filter(fn ($x) => (DemoReset::has($x) || $x->setting('stripe_test')) && $x->isLive());
        // Links always on the booking site, even when this page is on the marketing site.
        $root = url('/');
        \Illuminate\Support\Facades\URL::forceRootUrl(config('booksuite.app_url'));
        try {
            $out = [];
            foreach (SiteModules::MODULES as $slug => $m) {
                $key = $slug === 'tables' ? 'catering' : $slug;
                $biz = $demos[$key] ?? null;
                $pages = $biz ? self::demoPages($key, $biz) : [];
                $have = array_column($pages, 0);
                foreach ($others as $o) {
                    if ($biz && $o->id === $biz->id) { continue; }
                    foreach (self::demoPages($key, $o) as $pg) {
                        if (! in_array($pg[0], $have, true)) { $pages[] = [$pg[0], $pg[1], $o->name]; $have[] = $pg[0]; }
                    }
                }
                // The till: open to try, with a demo PIN, on Tables and Fulfilment (both include it).
                if (in_array($slug, ['tables', 'fulfilment'], true) && ($till = TillDemo::restaurant())) {
                    $pages[] = ['Try the till (PIN ' . TillDemo::PIN . ')', route('demo.till'), $till->name];
                }
                // Website: every template, each shown live with one of the demo businesses.
                if ($slug === 'website' && ! $pages) {
                    $siteUrl = rtrim(config('booksuite.site_url'), '/');
                    $pages[] = [__('All website templates'), $siteUrl . '/templates'];
                    foreach (SiteBuilder::TEMPLATES as $tk => $t) {
                        $tv = \App\Http\Controllers\Public\VenueSiteController::demoVenue($tk);
                        if ($tv) {
                            $pages[] = [__(':v1 template', ['v1' => __($t['name'])]), $siteUrl . '/templates/' . $tk, $tv->name];
                            $biz ??= $tv;
                        }
                    }
                }
                $out[$slug] = ['module' => $m, 'biz' => $biz, 'pages' => $pages];
            }
            return $out;
        } finally {
            \Illuminate\Support\Facades\URL::forceRootUrl($root);
        }
    }

    /** A feature page's live demo: [label, url], from the Live demos list; null for features staff use behind sign-in. */
    public static function featureDemo(string $feature): ?array
    {
        if ($feature === 'till') {
            $r = TillDemo::restaurant();
            if (! $r) { return null; }
            $root = url('/');
            \Illuminate\Support\Facades\URL::forceRootUrl(config('booksuite.app_url'));
            try { return ['Try the till (PIN ' . TillDemo::PIN . ')', route('demo.till')]; } finally { \Illuminate\Support\Facades\URL::forceRootUrl($root); }
        }
        $map = [
            'online-bookings' => ['tables', 'Book a table'], 'deposits' => ['tables', 'Book a table'], 'availability-rules' => ['tables', 'Book a table'],
            'waitlist' => ['tables', 'waitlist'], 'events' => ['tables', 'events'], 'gift-vouchers' => ['tables', 'Gift vouchers'],
            'menus' => ['tables', 'Menu'], 'self-serve-ordering' => ['fulfilment', 'Order'],
        ];
        if (! isset($map[$feature])) { return null; }
        [$mod, $want] = $map[$feature];
        foreach (self::siteDemos()[$mod]['pages'] ?? [] as $pg) {
            if (stripos($pg[0], $want) !== false) { return [$pg[0], $pg[1]]; }
        }
        return null;
    }

    public static function forgetDemos(): void { Cache::forget('module_demo_ids'); }
}
