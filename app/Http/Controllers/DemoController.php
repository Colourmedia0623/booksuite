<?php

namespace App\Http\Controllers;

use App\Models\Restaurant;
use App\Support\DemoReset;
use Illuminate\Http\Request;

/** Demo businesses: BookSuite admin saves the starting point; anyone on the venue's team can put it back. */
class DemoController extends Controller
{
    public function save(Restaurant $restaurant)
    {
        $n = DemoReset::save($restaurant);
        return back()->with('ok', $restaurant->name . ' is now a demo business. Its starting point is saved (' . number_format($n) . ' records), and its team can reset it to this point.');
    }

    public function forget(Restaurant $restaurant)
    {
        \Illuminate\Support\Facades\Storage::disk('local')->delete('demo/venue-' . $restaurant->id . '.json.gz');
        return back()->with('ok', $restaurant->name . ' is no longer a demo business.');
    }

    public function reset(Request $request, Restaurant $restaurant)
    {
        abort_unless(DemoReset::has($restaurant), 404);
        $lock = \Illuminate\Support\Facades\Cache::lock('demo-reset:' . $restaurant->id, 120);
        if (! $lock->get()) {
            return back()->with('ok', 'The demo is already being reset. Give it a moment.');
        }
        try {
            DemoReset::restore($restaurant);
        } finally {
            $lock->release();
        }
        return redirect()->route('app.home', $restaurant)->with('ok', 'The demo is back to its starting point.');
    }
}
