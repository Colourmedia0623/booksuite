<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Services\ChannexSync;
use App\Support\Channex;
use App\Support\Modules;
use App\Support\Platform;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Admin, Channels: the Channex key, the bookings webhook, and which businesses are connected to the booking sites. */
class ChannexController extends Controller
{
    public function index()
    {
        $rs = Restaurant::orderBy('name')->get()->filter(fn ($r) => Modules::on($r, 'accommodation') || Modules::on($r, 'lets'))->values();
        return view('admin.channels', [
            'ready' => Channex::ready(),
            'env' => Channex::env(),
            'hook' => Platform::get('channex_webhook_id'),
            'businesses' => $rs,
            'log' => DB::table('channex_log')->orderByDesc('id')->limit(40)->get(),
            'names' => Restaurant::pluck('name', 'id'),
        ]);
    }

    public function saveKey(Request $request)
    {
        $d = $request->validate(['channex_key' => 'nullable|string|min:20|max:200', 'channex_env' => 'required|in:staging,production']);
        Platform::put('channex_env', $d['channex_env']);
        if (! empty($d['channex_key'])) {
            $old = Platform::get('channex_key');
            Platform::put('channex_key', trim($d['channex_key']));
            [$st, $j] = Channex::call('GET', 'properties', [], ['pagination[page]' => 1, 'pagination[limit]' => 1]);
            if ($st !== 200) {
                Platform::put('channex_key', $old);
                return back()->withErrors(['channex_key' => 'Channex didn’t accept that key on its ' . $d['channex_env'] . ' server (' . $st . '). Check the key and which server it’s for.']);
            }
            Platform::put('channex_webhook_id', null);
            return back()->with('ok', 'Channex key saved and checked. Next, set up the bookings link (webhook).');
        }
        return back()->with('ok', 'Saved.');
    }

    /** One webhook for all properties: Channex tells BookSuite when a booking arrives, and BookSuite fetches it. */
    public function webhook()
    {
        abort_unless(Channex::ready(), 422);
        $secret = Str::random(48);
        [$st, $j] = Channex::call('POST', 'webhooks', ['webhook' => [
            'callback_url' => self::hookUrl(),
            'event_mask' => 'booking',
            'is_global' => true,
            'property_id' => null,
            'is_active' => true,
            'send_data' => false,
            'headers' => ['X-BookSuite-Secret' => $secret],
        ]]);
        if ($st >= 300) {
            return back()->withErrors(['hook' => 'Channex didn’t accept the webhook: ' . Channex::error($j)]);
        }
        Platform::put('channex_webhook_secret', $secret);
        Platform::put('channex_webhook_id', $j['data']['id'] ?? 'set');
        return back()->with('ok', 'Bookings link set up. New bookings now arrive straight away (and every minute as a backstop).');
    }

    /** The public https address Channex calls (never localhost, even when run from the server's command line). */
    public static function hookUrl(): string
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST);
        $host = $host && str_contains($host, '.') && $host !== 'localhost' ? $host : 'booksuite.net';
        return 'https://' . $host . '/hooks/channex';
    }

    public function toggle(Restaurant $restaurant, ChannexSync $sync)
    {
        $on = ! Channex::on($restaurant);
        Channex::save($restaurant, ['on' => $on]);
        $restaurant->refresh();
        if (! $on) {
            Channex::log($restaurant, 'setup', 'Switched off.');
            return back()->with('ok', $restaurant->name . ' is off: nothing more is sent to the booking sites. Their rooms stay in Channex.');
        }
        return $this->sync($restaurant, $sync, 'is on');
    }

    public function sync(Restaurant $restaurant, ChannexSync $sync, string $did = 'is up to date')
    {
        abort_unless(Channex::on($restaurant), 422);
        if ($problem = $sync->setup($restaurant->refresh())) {
            return back()->withErrors(['sync' => $restaurant->name . ': ' . $problem]);
        }
        $sent = $sync->fullSync($restaurant->refresh());
        return back()->with('ok', $restaurant->name . ' ' . $did . ' in Channex.' . ($sent ? ' Availability and prices sent for the next ' . ChannexSync::DAYS . ' days.' : ' Prices will follow within a minute (Channex’s rate limit).'));
    }
}
