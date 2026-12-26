<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppToken;
use App\Models\Booking;
use App\Models\Restaurant;
use App\Models\User;
use App\Support\Modules;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** The BookSuite staff app (Android and iPhone): signing in, the businesses you work at, and bookings. */
class AppController extends Controller
{
    public function login(Request $request)
    {
        $d = $request->validate([
            'email' => 'required|email|max:190',
            'password' => 'required|string|max:200',
            'code' => 'nullable|string|max:12',
            'device' => 'nullable|string|max:120',
            'platform' => 'nullable|in:android,ios,web',
        ]);
        $u = User::where('email', strtolower(trim($d['email'])))->first();
        if (! $u || ! Hash::check($d['password'], (string) $u->password)) {
            return response()->json(['message' => 'That email and password don’t match.'], 422);
        }
        // BookSuite admins with two-step sign-in: a code from their authenticator app as well.
        $twoStep = false;
        if ($u->is_admin && $u->two_factor_confirmed_at) {
            if (empty($d['code'])) {
                return response()->json(['message' => 'Enter the 6-digit code from your authenticator app.', 'two_step' => true], 422);
            }
            if (! Totp::verify($u->two_factor_secret, trim($d['code']))) {
                Log::warning('Wrong two-step code in the staff app', ['user' => $u->id, 'ip' => $request->ip()]);
                return response()->json(['message' => 'That code didn’t match. Try the newest one from your app.', 'two_step' => true], 422);
            }
            $twoStep = true;
        }
        [$plain] = AppToken::issue($u, ['device' => $d['device'] ?? null, 'platform' => $d['platform'] ?? null, 'two_step' => $twoStep]);
        return response()->json(['token' => $plain] + $this->me($request->merge([]), $u)->getData(true));
    }

    public function logout(Request $request)
    {
        $request->attributes->get('app_token')?->delete();
        return response()->json(['ok' => true]);
    }

    public function me(Request $request, ?User $u = null)
    {
        $u ??= $request->user();
        $venues = $u->allRestaurants()->take(200)->map(fn (Restaurant $r) => $this->venue($r, $u))->values();
        return response()->json([
            'user' => ['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'admin' => (bool) $u->is_admin],
            'venues' => $venues,
        ]);
    }

    private function venue(Restaurant $r, User $u): array
    {
        $modules = array_values(array_filter(array_keys(Modules::LIST), fn ($k) => Modules::on($r, $k)));
        return [
            'id' => $r->id, 'slug' => $r->slug, 'name' => $r->name, 'role' => $u->roleAt($r),
            'colour' => $r->brand_colour ?: '#5f6b50', 'ink' => $r->brandInk(),
            'modules' => $modules, 'locked' => ! $r->hasAccess(),
        ];
    }

    /** The home screen: today at a glance. */
    public function summary(Restaurant $restaurant)
    {
        $r = $restaurant;
        $day = $r->wallNow()->startOfDay();
        $tables = Modules::on($r, 'catering');
        $b = $tables ? Booking::where('restaurant_id', $r->id)->whereBetween('starts_at', [$day, $day->endOfDay()])->whereIn('status', array_merge(Booking::HOLDING, ['completed']))->get(['status', 'party']) : collect();
        $live = $b->whereIn('status', Booking::HOLDING);
        $orders = $r->allows('ordering') ? $r->orders()->whereNull('shop_id')->where('type', '!=', 'post')->whereIn('status', ['new', 'preparing', 'ready'])->count() : null;
        return response()->json([
            'date' => $day->format('Y-m-d'),
            'dateLabel' => $day->format('l j F'),
            'now' => $r->wallNow()->format('H:i'),
            'bookings' => $tables ? $live->count() : null,
            'covers' => $tables ? (int) $live->sum('party') : null,
            'toConfirm' => $tables ? $b->where('status', 'pending')->count() : null,
            'seated' => $tables ? $b->whereIn('status', ['arrived', 'seated'])->count() : null,
            'orders' => $orders,
            'modules' => array_values(array_filter(array_keys(Modules::LIST), fn ($k) => Modules::on($r, $k))),
        ]);
    }

    public function booking(Restaurant $restaurant, Booking $booking)
    {
        abort_unless($booking->restaurant_id === $restaurant->id, 404);
        $b = $booking->load('guest');
        return response()->json([
            'id' => $b->id, 'name' => $b->name, 'party' => $b->party, 'who' => $b->who(),
            'date' => $b->starts_at->format('Y-m-d'), 'dateLabel' => $b->starts_at->format('D j M'),
            'start' => $b->starts_at->format('H:i'), 'end' => $b->ends_at->format('H:i'),
            'minutes' => $b->starts_at->diffInMinutes($b->ends_at),
            'table' => $b->tableIds() ? $b->seatName() : null,
            'status' => $b->status, 'statusLabel' => $b->statusLabel(),
            'source' => Booking::SOURCES[$b->source] ?? $b->source,
            'phone' => $b->phone, 'email' => $b->email,
            'notes' => $b->notes, 'staffNotes' => $b->staff_notes,
            'allergies' => $b->guest?->allergies, 'tags' => $b->guest?->tags ?? [], 'visits' => $b->guest?->visits ?? 0,
            'deposit' => $b->deposit_pence ? Booking::money($b->deposit_pence, $restaurant) . ' ' . ($b->paid ?: 'unpaid') : null,
            'guestConfirmed' => (bool) $b->guest_confirmed_at,
            'statuses' => Booking::STATUSES,
        ]);
    }

    public function tables(Restaurant $restaurant)
    {
        return response()->json(['tables' => $restaurant->tables()->get(['id', 'name', 'min_covers', 'max_covers'])->map(fn ($t) => ['id' => $t->id, 'name' => $t->name, 'seats' => $t->min_covers . '–' . $t->max_covers])]);
    }

    /** This phone's push notification address, or notifications off. */
    public function push(Request $request)
    {
        $d = $request->validate(['token' => ['nullable', 'string', 'max:200', 'regex:/^(ExponentPushToken|ExpoPushToken)\[[A-Za-z0-9_-]+\]$/'], 'on' => 'nullable|boolean']);
        $t = $request->attributes->get('app_token');
        if (array_key_exists('token', $d) && $d['token']) {
            // The same phone signed in again, or as someone else: only the newest sign-in gets its notifications.
            AppToken::where('push_token', $d['token'])->where('id', '!=', $t->id)->update(['push_token' => null]);
            $t->push_token = $d['token'];
        }
        if (array_key_exists('on', $d) && $d['on'] !== null) {
            $t->push_on = (bool) $d['on'];
        }
        $t->save();
        return response()->json(['ok' => true, 'on' => $t->push_on]);
    }

    /** A one-time link that opens the full BookSuite website already signed in, for everything the app doesn't do itself. */
    public function webLink(Request $request)
    {
        $to = (string) $request->validate(['to' => ['required', 'string', 'max:300', 'regex:#^/(app|admin|group)(/[A-Za-z0-9/_.?=&%-]*)?$#']])['to'];
        if (str_contains($to, '//') || str_contains($to, '..')) {
            abort(422);
        }
        $t = $request->attributes->get('app_token');
        $key = Str::random(48);
        Cache::put('app-handoff:' . $key, ['user' => $t->user_id, 'two_step' => $t->two_step, 'to' => $to], now()->addMinutes(2));
        return response()->json(['url' => url('/app-handoff/' . $key)]);
    }
}
