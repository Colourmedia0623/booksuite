<?php

namespace App\Http\Middleware;

use App\Models\Restaurant;
use Closure;
use Illuminate\Http\Request;

/** Shows an upgrade page instead of a feature the restaurant's plan doesn't include. */
class Feature
{
    public const NAMES = [
        'stays' => 'The Accommodation module',
        'functions' => 'The Conferencing module',
        'weddings' => 'The Weddings module',
        'occasions' => 'The Conferencing or Weddings module',
        'lets' => 'The Holiday lets module',
        'members' => 'The Memberships module',
        'leisure' => 'The Spa, Golf, Facilities and Activities modules',
        'ordering' => 'The Fulfilment and takeaway module',
        'assistant' => 'The AI assistant',
        'website' => 'The Website module',
        'floor' => 'The live floor plan',
        'guests' => 'Guest profiles',
        'reports' => 'Reports',
        'waitlist' => 'The waitlist',
        'events' => 'Ticketed events',
        'export' => 'Guest data export',
        'deposits' => 'Deposits',
    ];

    public function handle(Request $request, Closure $next, string $feature)
    {
        $r = $request->route('restaurant');
        if ($r instanceof Restaurant && ! $r->allows($feature)) {
            $name = self::NAMES[$feature] ?? (Restaurant::FEATURES[$feature][0] ?? 'This feature');
            return response()->view('app.upgrade', ['feature' => $name, 'plan' => Restaurant::planFor($feature), 'switchedOff' => ! in_array($feature, ['leisure', 'occasions'], true) && $r->featureState($feature) === 'off', 'blurb' => ($mod = \App\Support\Modules::of($feature === 'leisure' ? 'spa' : ($feature === 'occasions' ? 'functions' : $feature))) ? ($feature === 'leisure' ? 'Spa, Golf, Facilities and Activities each add their own calendar, staff, set-up and online booking page.' : \App\Support\Modules::LIST[$mod][1]) : '',
                'bolton' => in_array($feature, ['stays', 'assistant', 'spa', 'golf', 'facilities', 'activities', 'leisure', 'members', 'functions', 'weddings', 'occasions', 'lets', 'loyalty', 'website'], true)]);
        }
        return $next($request);
    }
}
