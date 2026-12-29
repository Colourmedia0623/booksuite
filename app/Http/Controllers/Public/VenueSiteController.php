<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Support\SiteBuilder;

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

    /** Demo businesses that show off each template, best fit first. */
    public const DEMO_VENUES = [
        'fresh' => [17, 8, 16], 'bistro' => [17, 8, 16], 'garden' => [8, 16, 17], 'night' => [17, 8, 16], 'kitchen' => [57, 8, 17, 16],
        'studio' => [17, 8, 16], 'atelier' => [17, 8, 16], 'suite' => [8, 16, 17], 'bold' => [16, 17, 8],
    ];

    /** The demo business for a template: the first on its list with enough photos already in BookSuite to show it off. */
    public static function demoVenue(string $template): ?Restaurant
    {
        static $cache = [];
        foreach (self::DEMO_VENUES[$template] ?? [] as $id) {
            $cache[$id] ??= ($r = Restaurant::find($id)) && count(SiteBuilder::library($r)) >= 4 ? $r : false;
            if ($cache[$id]) {
                return $cache[$id];
            }
        }
        return null;
    }

    /** A live demo of a template, built from a demo business's own menu and photos each time. Nothing is saved. */
    public function demo(string $template, ?string $page = null)
    {
        abort_unless(isset(SiteBuilder::TEMPLATES[$template]), 404);
        $r = self::demoVenue($template);
        abort_unless($r, 404);
        $site = SiteBuilder::draft($r);
        $site['template'] = $template;
        $site['hero'] = $site['head'] = $site['body'] = $site['accent'] = '';
        $site['topline'] = $r->name . ($r->town ? ' · ' . $r->town : '');
        $site['pages'] = [['slug' => '', 'title' => __('Home'), 'nav' => true, 'sections' => SiteBuilder::layout($r, $template)]];
        foreach (['menu', 'order', 'book', 'vouchers'] as $k) {
            if (SiteBuilder::offers($r, $k)) {
                $site['pages'][] = ['slug' => 'go-' . $k, 'title' => __(SiteBuilder::BUTTONS[$k]), 'nav' => true, 'link' => $k, 'sections' => []];
            }
        }
        $site = SiteBuilder::normalise($r, $site);
        $p = $page === null ? $site['pages'][0] : SiteBuilder::bookingPage($r, $site, $page);
        abort_unless($p, 404);
        return response()->view('site.venue', ['r' => $r, 'site' => $site, 'page' => $p, 'demo' => $template])
            ->header('X-Robots-Tag', 'noindex')->header('Cache-Control', 'public, max-age=60');
    }
}
