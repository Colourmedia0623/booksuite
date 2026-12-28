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
}
