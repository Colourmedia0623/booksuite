<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Guest;
use App\Models\Restaurant;
use Illuminate\Http\Request;

/** A restaurant's own privacy notice and booking terms (when written in BookSuite), and unsubscribing. */
class LegalController extends Controller
{
    public function show(Restaurant $restaurant, string $page)
    {
        $text = (string) $restaurant->setting($page === 'privacy' ? 'privacy_text' : 'terms_text');
        $url = $restaurant->setting($page === 'privacy' ? 'privacy_url' : 'terms_url');
        if ($url) {
            return redirect()->away($url);
        }
        // No terms written yet: standard terms from how the business takes bookings.
        if ($page === 'terms' && trim($text) === '') {
            $text = $restaurant->standardTerms();
        }
        abort_if(trim($text) === '', 404);
        return view('public.legal', ['r' => $restaurant, 'title' => $page === 'privacy' ? 'Privacy notice' : 'Booking terms', 'text' => $text]);
    }

    /** Signed link in emails. GET shows a button (so link-checking robots can't unsubscribe people); POST does it. */
    public function unsubscribe(Request $request, Guest $guest)
    {
        $r = $guest->restaurant;
        if ($request->isMethod('post')) {
            if ($guest->marketing_opt_in) {
                $guest->update(['marketing_opt_in' => false]);
                $r->recordConsent($guest, $guest->email, false, 'unsubscribe', $request->ip());
            }
            return view('public.unsubscribe', ['r' => $r, 'done' => true]);
        }
        return view('public.unsubscribe', ['r' => $r, 'done' => ! $guest->marketing_opt_in]);
    }
}
