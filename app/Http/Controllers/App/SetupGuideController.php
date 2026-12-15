<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Support\ModuleSetup;
use App\Support\Modules;
use Illuminate\Http\Request;

/** The step-by-step set-up guide for each module the business has. */
class SetupGuideController extends Controller
{
    public function index(Request $request, Restaurant $restaurant)
    {
        $guides = ModuleSetup::all($restaurant);
        $open = $request->query('m');
        if (! is_string($open) || ! isset($guides[$open])) {
            $open = array_key_first(array_filter($guides, fn ($g) => ! $g['hidden'] && $g['done'] < $g['total'])) ?? array_key_first($guides);
        }
        return view('app.setup', ['guides' => $guides, 'open' => $open]);
    }

    /** Tick a step off by hand (done another way, or not needed), or untick it. */
    public function tick(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate(['m' => 'required|in:' . implode(',', array_keys(Modules::LIST)), 'i' => 'required|integer|min:0|max:20', 'on' => 'required|boolean']);
        $key = $d['m'] . ':' . $d['i'];
        $t = array_values(array_diff((array) ($restaurant->setting('setup_ticked') ?: []), [$key]));
        if ($d['on']) { $t[] = $key; }
        $restaurant->settings = array_merge($restaurant->settings ?? [], ['setup_ticked' => $t]);
        $restaurant->save();
        return redirect()->route('app.setup', [$restaurant, 'm' => $d['m']]);
    }

    /** Hide (or bring back) a module's guide on the Booking hub. */
    public function hide(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate(['m' => 'required|in:' . implode(',', array_keys(Modules::LIST)), 'on' => 'required|boolean']);
        $h = array_values(array_diff((array) ($restaurant->setting('setup_hidden') ?: []), [$d['m']]));
        if ($d['on']) { $h[] = $d['m']; }
        $restaurant->settings = array_merge($restaurant->settings ?? [], ['setup_hidden' => $h]);
        $restaurant->save();
        return back()->with('ok', $d['on'] ? Modules::name($d['m']) . ' set-up guide hidden. You can open it again from Set-up guide.' : 'Guide shown again.');
    }
}
