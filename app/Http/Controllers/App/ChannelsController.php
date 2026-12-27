<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use App\Support\Channex;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Rooms & prices, Booking sites: connect Booking.com, Airbnb, Expedia and others, inside BookSuite (Channex's own screens). */
class ChannelsController extends Controller
{
    public function index(Request $request, Restaurant $restaurant)
    {
        $r = $restaurant;
        $on = Channex::on($r) && Channex::propertyId($r);
        $frame = null;
        $problem = null;
        if ($on) {
            [$st, $j] = Channex::call('POST', 'auth/one_time_token', ['one_time_token' => ['property_id' => Channex::propertyId($r), 'username' => mb_substr($request->user()->name, 0, 60)]]);
            $token = $j['data']['token'] ?? null;
            if ($token) {
                $frame = Channex::host() . '/auth/exchange?' . http_build_query(['oauth_session_key' => $token, 'app_mode' => 'headless', 'redirect_to' => '/channels', 'property_id' => Channex::propertyId($r), 'lng' => 'en']);
            } else {
                $problem = 'The booking sites screen couldn’t be opened just now. Please try again in a minute.';
                Channex::log($r, 'error', 'Channel screen token: ' . Channex::error($j));
            }
        }
        $set = (array) $r->setting('channex');
        return view('app.stays.channels', [
            'on' => $on, 'frame' => $frame, 'problem' => $problem,
            'synced' => $set['synced_at'] ?? null,
            'updates' => $on ? DB::table('channex_log')->where('restaurant_id', $r->id)->where('kind', 'ari')->orderByDesc('id')->limit(15)->get() : collect(),
            'log' => $on ? DB::table('channex_log')->where('restaurant_id', $r->id)->whereIn('kind', ['booking', 'error'])->orderByDesc('id')->limit(10)->get() : collect(),
            'calendars' => $r->stayUnits()->whereNotNull('ical_imports')->get()->filter(fn ($u) => count((array) $u->ical_imports) > 0)->count(),
        ]);
    }
}
