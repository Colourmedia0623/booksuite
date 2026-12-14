<?php

namespace App\Http\Middleware;

use App\Models\Restaurant;
use Closure;
use Illuminate\Http\Request;

/** Shows an upgrade page instead of a feature the restaurant's plan doesn't include. */
class Feature
{
    public const NAMES = [
        'stays' => 'Rooms & stays',
        'assistant' => 'The AI assistant',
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
            return response()->view('app.upgrade', ['feature' => $name, 'plan' => Restaurant::planFor($feature), 'switchedOff' => $r->featureState($feature) === 'off', 'bolton' => in_array($feature, ['stays', 'assistant', 'spa', 'members', 'functions'], true)]);
        }
        return $next($request);
    }
}
