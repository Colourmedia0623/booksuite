<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Support\Modules;
use App\Support\Platform;
use App\Support\PublicPages;
use Illuminate\Http\Request;

/** "Your pages": every page customers use, by module, with a demo of each to show people. */
class PagesController extends Controller
{
    public function index(Request $request, Restaurant $restaurant)
    {
        $mine = PublicPages::for($restaurant);
        $demos = PublicPages::demos();
        $demoPages = [];
        foreach (array_keys($mine) as $key) {
            if (isset(Modules::LIST[$key]) && ($demos[$key] ?? null) && $demos[$key]->id !== $restaurant->id) {
                $demoPages[$key] = ['biz' => $demos[$key], 'pages' => PublicPages::demoPages($key, $demos[$key])];
            }
        }
        $super = (bool) $request->user()?->is_admin;
        return view('app.pages', [
            'restaurant' => $restaurant, 'mine' => $mine, 'demoPages' => $demoPages, 'super' => $super,
            'demos' => $super ? $demos : [], 'allBiz' => $super ? Restaurant::orderBy('name')->get(['id', 'name']) : collect(),
        ]);
    }

    /** Super admin: which business shows each module off. */
    public function demos(Request $request, Restaurant $restaurant)
    {
        abort_unless($request->user()?->is_admin, 403);
        $d = $request->validate(['demo' => 'array', 'demo.*' => 'nullable|integer|exists:restaurants,id']);
        $map = [];
        foreach (array_keys(Modules::LIST) as $key) {
            if (! empty($d['demo'][$key])) { $map[$key] = (int) $d['demo'][$key]; }
        }
        Platform::put('module_demos', $map ? json_encode($map) : null);
        PublicPages::forgetDemos();
        return redirect()->route('app.pages', $restaurant)->with('status', 'Saved which business shows each module.');
    }
}
