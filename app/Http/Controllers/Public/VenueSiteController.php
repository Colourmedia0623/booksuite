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
        $p = SiteBuilder::page($site, (string) $page);
        abort_unless($p, 404);
        return response()->view('site.venue', ['r' => $restaurant, 'site' => $site, 'page' => $p, 'draftNote' => $draftNote])
            ->header('Cache-Control', $draftNote ? 'private, no-store' : 'private, max-age=0');
    }

    /** Demo businesses that show off each template, best fit first. */
    public const DEMO_VENUES = [
        'fresh' => [57, 17, 16, 8], 'bistro' => [17, 16, 57, 8], 'garden' => [57, 8, 16, 17], 'night' => [17, 16, 8, 57], 'kitchen' => [57, 16, 8, 17],
        'studio' => [16, 17, 57, 8], 'atelier' => [17, 16, 57, 8], 'suite' => [8, 16, 17, 57], 'bold' => [16, 17, 57, 8],
    ];

    /** The demo business for a template: the first on its list that is still a demo. */
    public static function demoVenue(string $template): ?Restaurant
    {
        foreach (self::DEMO_VENUES[$template] ?? [] as $id) {
            $r = Restaurant::find($id);
            if ($r && \App\Support\DemoReset::has($r)) {
                return $r;
            }
        }
        return null;
    }

    /** A live demo of a template, built from a demo business's own menu and photos each time. Nothing is saved. */
    public function demo(string $template)
    {
        abort_unless(isset(SiteBuilder::TEMPLATES[$template]), 404);
        $r = self::demoVenue($template);
        abort_unless($r, 404);
        $site = SiteBuilder::draft($r);
        $site['template'] = $template;
        $site['hero'] = $site['head'] = $site['body'] = $site['accent'] = '';
        $site['topline'] = $r->name . ($r->town ? ' · ' . $r->town : '');
        $site['pages'] = [['slug' => '', 'title' => __('Home'), 'nav' => true, 'sections' => SiteBuilder::layout($r, $template)]];
        foreach (['menu', 'book', 'vouchers'] as $k) {
            if (SiteBuilder::target($r, $k)) {
                $site['pages'][] = ['slug' => 'go-' . $k, 'title' => __(SiteBuilder::BUTTONS[$k]), 'nav' => true, 'link' => $k, 'sections' => []];
            }
        }
        $site = SiteBuilder::normalise($r, $site);
        return response()->view('site.venue', ['r' => $r, 'site' => $site, 'page' => $site['pages'][0], 'demo' => $template])
            ->header('X-Robots-Tag', 'noindex')->header('Cache-Control', 'public, max-age=300');
    }
}
