<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\CardReader;
use App\Models\Restaurant;
use App\Services\CardMachines\CardMachineException;
use App\Services\CardMachines\CardMachines;
use App\Services\CardMachines\Dojo;
use App\Services\CardMachines\StripeTerminal;
use Illuminate\Http\Request;

/** Settings → Card machines: which provider, its keys, and which card machine goes with which till. */
class CardMachinesController extends Controller
{
    public function index(Restaurant $restaurant, CardMachines $cm)
    {
        $provider = $restaurant->setting('card_provider');
        $dojoTerminals = [];
        $dojoError = null;
        if ($provider === 'dojo' && $cm->driver('dojo')->ready($restaurant)) {
            try {
                $dojoTerminals = app(Dojo::class)->terminals($restaurant);
            } catch (CardMachineException $e) {
                $dojoError = $e->getMessage();
            }
        }
        $restaurant->mainTill();
        return view('app.card-machines', [
            'provider' => $provider, 'providers' => CardMachines::PROVIDERS,
            'readers' => CardReader::where('restaurant_id', $restaurant->id)->with('till')->get(),
            'tills' => $restaurant->tills()->where('active', true)->get(),
            'has' => fn ($k) => (bool) $restaurant->setting($k),
            'ready' => $provider ? $cm->driver($provider)->ready($restaurant) : false,
            'stripeTest' => app(StripeTerminal::class)->testMode($restaurant),
            'dojoTerminals' => $dojoTerminals, 'dojoError' => $dojoError,
        ]);
    }

    /** Provider and keys. Keys are stored encrypted; a blank box keeps the key already saved. */
    public function save(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate([
            'card_provider' => 'nullable|in:,stripe,sumup,dojo',
            'card_sumup_key' => 'nullable|string|max:300', 'card_sumup_merchant' => 'nullable|string|max:40',
            'card_sumup_app_id' => 'nullable|string|max:120', 'card_sumup_affiliate' => 'nullable|string|max:300',
            'card_dojo_key' => 'nullable|string|max:300', 'card_dojo_software_house' => 'nullable|string|max:120', 'card_dojo_reseller' => 'nullable|string|max:120',
        ]);
        $s = $restaurant->settings ?? [];
        foreach (['card_provider', 'card_sumup_merchant', 'card_sumup_app_id', 'card_dojo_software_house', 'card_dojo_reseller'] as $k) {
            if (array_key_exists($k, $d)) {
                $s[$k] = $d[$k] ? trim($d[$k]) : null;
            }
        }
        $restaurant->settings = $s;
        foreach (CardMachines::SECRETS as $k) {
            if (! empty($d[$k])) {
                CardMachines::setSecret($restaurant, $k, $d[$k]);
            }
            if ($request->boolean('forget_' . $k)) {
                CardMachines::setSecret($restaurant, $k, null);
            }
        }
        $restaurant->save();
        return back()->with('ok', 'Saved.');
    }

    public function pair(Request $request, Restaurant $restaurant, CardMachines $cm)
    {
        $d = $request->validate(['code' => 'required|string|max:100', 'name' => 'required|string|max:60', 'till_id' => 'nullable|integer']);
        $provider = $restaurant->setting('card_provider');
        abort_unless($provider, 422);
        try {
            [$ext, $name, $meta] = $cm->driver($provider)->pair($restaurant, $d['code'], $d['name']);
        } catch (CardMachineException $e) {
            return back()->withErrors(['code' => $e->getMessage()])->withInput();
        }
        $reader = new CardReader(['provider' => $provider, 'name' => $name, 'external_id' => $ext, 'meta' => $meta,
            'till_id' => ! empty($d['till_id']) ? $restaurant->tills()->find($d['till_id'])?->id : null]);
        $reader->restaurant_id = $restaurant->id;
        $reader->save();
        return back()->with('ok', $name . ' is linked. Take a payment on the till to try it.');
    }

    public function update(Request $request, Restaurant $restaurant, CardReader $reader)
    {
        abort_unless($reader->restaurant_id === $restaurant->id, 404);
        $d = $request->validate(['name' => 'required|string|max:60', 'till_id' => 'nullable|integer']);
        $reader->update(['name' => $d['name'], 'till_id' => ! empty($d['till_id']) ? $restaurant->tills()->find($d['till_id'])?->id : null]);
        return back()->with('ok', 'Saved.');
    }

    public function remove(Restaurant $restaurant, CardReader $reader)
    {
        abort_unless($reader->restaurant_id === $restaurant->id, 404);
        $reader->delete();
        return back()->with('ok', $reader->name . ' is no longer linked to BookSuite. You can still use it on its own.');
    }
}
