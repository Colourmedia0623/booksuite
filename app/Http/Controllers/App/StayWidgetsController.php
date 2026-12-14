<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use Illuminate\Http\Request;

/** Putting rooms and holiday properties on your own website: links to the booking pages, and widgets to paste in. */
class StayWidgetsController extends Controller
{
    public function index(Restaurant $restaurant)
    {
        return view('app.stays.widgets', ['types' => $restaurant->stayTypes()->where('active', true)->get(), 'areas' => $restaurant->stayTypes()->whereNotNull('area')->distinct()->pluck('area')]);
    }

    public function save(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate(['stays_index' => 'required|in:rooms,properties']);
        $restaurant->settings = array_merge($restaurant->settings ?? [], ['stays_index' => $d['stays_index']]);
        $restaurant->save();
        return back()->with('ok', 'Saved.');
    }
}
