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
        $restaurant->markSetting('lets_widget_seen');
        return view('app.lets.widgets', ['types' => $restaurant->stayTypes()->where('active', true)->get(), 'areas' => $restaurant->stayTypes()->whereNotNull('area')->distinct()->pluck('area')]);
    }
}
