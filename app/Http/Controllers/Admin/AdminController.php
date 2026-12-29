<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Restaurant;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        return view('admin.index', [
            'restaurants' => Restaurant::withCount('bookings')->with('subscriptions')
                ->when($q !== '', fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('town', 'like', "%{$q}%"))
                ->orderByDesc('created_at')->paginate(50)->withQueryString(),
            'q' => $q,
            'stats' => [
                'restaurants' => Restaurant::count(),
                'live' => Restaurant::where('online_enabled', true)->count(),
                'bookings30' => Booking::where('created_at', '>=', now()->subDays(30))->count(),
                'covers30' => (int) Booking::where('created_at', '>=', now()->subDays(30))->whereNotIn('status', ['cancelled', 'expired'])->sum('party'),
            ],
        ]);
    }

    /** Switch features on or off for one restaurant, whatever its plan. */
    public function features(Restaurant $restaurant)
    {
        return view('admin.features', ['r' => $restaurant]);
    }

    public function saveFeatures(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate([
            'f' => 'nullable|array', 'f.*' => 'in:plan,on,off',
            'limits.tables' => 'nullable|integer|min:0|max:1000', 'limits.staff' => 'nullable|integer|min:0|max:1000', 'limits.tills' => 'nullable|integer|min:0|max:1000',
            'note' => 'nullable|string|max:500', 'tables' => 'nullable|in:on,off',
        ]);
        if (isset($d['tables'])) {
            $restaurant->settings = array_merge($restaurant->settings ?? [], ['tables_off' => $d['tables'] === 'off']);
        }
        $on = $off = [];
        foreach (Restaurant::FEATURES as $k => $_) {
            $v = $d['f'][$k] ?? 'plan';
            if ($v === 'on') { $on[] = $k; }
            if ($v === 'off') { $off[] = $k; }
        }
        $limits = array_filter(['tables' => $d['limits']['tables'] ?? null, 'staff' => $d['limits']['staff'] ?? null, 'tills' => $d['limits']['tills'] ?? null], fn ($v) => $v !== null && $v !== '');
        $old = $restaurant->features;
        $restaurant->features = ($on || $off || $limits || ! empty($d['note'])) ? ['on' => $on, 'off' => $off, 'limits' => array_map('intval', $limits), 'note' => (string) ($d['note'] ?? ''), 'by' => $request->user()->email, 'at' => now()->toIso8601String()] : null;
        $restaurant->save();
        \App\Support\Addons::sync($restaurant);
        \Illuminate\Support\Facades\Log::info('Admin features changed', ['restaurant' => $restaurant->id, 'by' => $request->user()->email, 'from' => $old, 'to' => $restaurant->features]);
        return back()->with('ok', 'Modules saved for ' . $restaurant->name . '.');
    }

    /** Add a business for a customer and email the owner a link to choose a password. */
    public function newBusiness()
    {
        return view('admin.new-business');
    }

    public function createBusiness(Request $request, \App\Services\Notifier $notify)
    {
        $mods = array_keys(\App\Support\Modules::LIST);
        $d = $request->validate([
            'name' => 'required|string|max:120', 'town' => 'nullable|string|max:80',
            'owner_name' => 'required|string|max:120', 'owner_email' => 'required|email|max:190',
            'modules' => 'required|array|min:1', 'modules.*' => 'in:' . implode(',', $mods),
            'comped' => 'nullable|boolean', 'send' => 'nullable|boolean', 'phone' => 'nullable|string|max:40',
        ]);
        $email = strtolower(trim($d['owner_email']));
        $chosen = array_values(array_unique($d['modules']));
        [$r, $user, $new] = \Illuminate\Support\Facades\DB::transaction(function () use ($d, $email, $chosen, $request) {
            $r = Restaurant::create(['name' => $d['name'], 'town' => $d['town'] ?? null, 'email' => $email, 'phone' => $d['phone'] ?? null, 'trial_ends_at' => now()->addDays((int) config('booksuite.trial_days', 14))]);
            // Switch on the chosen modules' features; the rest follow the plan.
            $on = [];
            foreach ($chosen as $k) { if ($k !== 'catering') { $on = array_merge($on, \App\Support\Modules::LIST[$k][3]); } }
            $r->forceFill(['features' => $on ? ['on' => array_values(array_unique($on)), 'off' => [], 'limits' => [], 'note' => 'Set up by BookSuite', 'by' => $request->user()->email, 'at' => now()->toIso8601String()] : null, 'comped' => (bool) ($d['comped'] ?? false)])->save();
            if (! in_array('catering', $chosen, true)) {
                $r->settings = array_merge($r->settings ?? [], ['tables_off' => true]);
                $r->save();
            }
            if (in_array('lets', $chosen, true) && ! in_array('accommodation', $chosen, true)) {
                // A letting agency: holiday lets without the hotel rooms side.
                $r->settings = array_merge($r->settings ?? [], ['stays_index' => 'properties']);
                $r->save();
            }
            $user = \App\Models\User::where('email', $email)->first();
            $new = ! $user;
            if ($new) { $user = \App\Models\User::create(['name' => $d['owner_name'], 'email' => $email, 'password' => \Illuminate\Support\Str::random(40)]); }
            $r->users()->syncWithoutDetaching([$user->id => ['role' => 'owner']]);
            app(\App\Services\Setup::class)->starter($r);
            return [$r, $user, $new];
        });
        \Illuminate\Support\Facades\Log::info('Admin added a business', ['restaurant' => $r->id, 'owner' => $email, 'by' => $request->user()->email, 'modules' => $chosen]);
        if ($request->boolean('send')) {
            $this->sendWelcome($r, $user, $request->user(), $notify);
            return redirect()->route('admin.index')->with('ok', $r->name . ' is set up. We’ve emailed ' . $email . ' a link to choose a password' . ($new ? '' : ' (they already had a BookSuite login, so it’s also on their list)') . '.');
        }
        return redirect()->route('admin.index')->with('ok', $r->name . ' is set up. No email sent yet: use “Email login link” when you’re ready.');
    }

    /** Email (or re-email) each owner a welcome link to choose a password and log in. */
    public function welcome(Request $request, Restaurant $restaurant, \App\Services\Notifier $notify)
    {
        $owners = $restaurant->users()->wherePivot('role', 'owner')->get();
        abort_if($owners->isEmpty(), 422, 'This business has no owner yet.');
        foreach ($owners as $u) { $this->sendWelcome($restaurant, $u, $request->user(), $notify); }
        return back()->with('ok', 'Login link emailed to ' . $owners->pluck('email')->implode(', ') . '.');
    }

    private function sendWelcome(Restaurant $r, \App\Models\User $u, \App\Models\User $by, \App\Services\Notifier $notify): void
    {
        $link = \App\Http\Controllers\WelcomeController::link($u, $r);
        $mods = collect(\App\Support\Modules::LIST)->keys()->filter(fn ($k) => \App\Support\Modules::on($r, $k))->map(fn ($k) => \App\Support\Modules::name($k))->values()->all();
        $notify->mail($u->email, 'Your BookSuite account for ' . $r->name . ' is ready', 'mail.welcome-business', ['r' => $r, 'u' => $u, 'by' => $by, 'link' => $link, 'mods' => $mods]);
    }

    /** The venue's own address, e.g. saffronandember.booksuite.net. */
    public function subdomain(Request $request, Restaurant $restaurant)
    {
        $reserved = ['www', 'app', 'api', 'admin', 'mail', 'email', 'smtp', 'ftp', 'booksuite', 'staging', 'dev', 'test', 'static', 'assets', 'cdn', 'help', 'support', 'status', 'blog', 'shop', 'm'];
        $d = $request->validate(['subdomain' => ['nullable', 'string', 'regex:/^[a-z0-9](?:[a-z0-9-]{0,38}[a-z0-9])?$/', 'not_in:' . implode(',', $reserved)]],
            ['subdomain.regex' => 'Use lower-case letters, numbers and hyphens (not at the start or end).', 'subdomain.not_in' => 'That name is kept for BookSuite. Please choose another.']);
        $sub = strtolower(trim((string) ($d['subdomain'] ?? '')));
        if ($sub !== '' && Restaurant::where('id', '!=', $restaurant->id)->where('settings->subdomain', $sub)->exists()) {
            return back()->withInput()->withErrors(['subdomain' => 'Another venue already has that address.']);
        }
        $restaurant->settings = array_merge($restaurant->settings ?? [], ['subdomain' => $sub]);
        $restaurant->save();
        return back()->with('ok', $sub === '' ? 'Address removed.' : 'Address saved: ' . $restaurant->ownAddress());
    }

    /** Free access, e.g. when included with a Green Dining Guide Premium plan. */
    public function comp(Request $request, Restaurant $restaurant)
    {
        $restaurant->comped = $request->boolean('comped');
        $restaurant->source = $request->input('source') ?: $restaurant->source;
        $restaurant->save();
        return back()->with('ok', $restaurant->name . ($restaurant->comped ? ' now has free access.' : ' no longer has free access.'));
    }

    /** Why a business can't be removed from the admin list, or null if it can. */
    public static function cantRemove(Restaurant $restaurant): ?string
    {
        return match (true) {
            $restaurant->subscribed('default') => 'is paying for a plan. Cancel the plan first.',
            in_array($restaurant->id, array_merge(...array_values(\App\Http\Controllers\Public\VenueSiteController::DEMO_VENUES)), true) => 'shows the website templates.',
            \App\Support\DemoReset::has($restaurant) => 'is a demo. Stop the demo first (Change).',
            $restaurant->id === 30 => 'is the channel manager’s test property.',
            default => null,
        };
    }

    /**
     * Removes a business and everything in it (bookings, guests, menus, settings, website). Can't be undone.
     * The admin types the business's name to confirm. Not for a paying business (cancel its plan first),
     * the template demos, the demo that resets itself, or the channel manager's test property.
     */
    public function destroy(Request $request, Restaurant $restaurant)
    {
        $why = self::cantRemove($restaurant);
        if ($why) {
            return back()->withErrors(['remove' => $restaurant->name . ' can’t be removed: it ' . $why]);
        }
        if (trim((string) $request->input('confirm_name')) !== $restaurant->name) {
            return back()->withErrors(['remove' => 'Type the business’s name exactly to remove it. Nothing was removed.']);
        }
        $name = $restaurant->name;
        try {
            \Illuminate\Support\Facades\DB::transaction(fn () => $restaurant->delete());
        } catch (\Throwable $e) {
            report($e);
            return back()->withErrors(['remove' => 'Couldn’t remove ' . $name . ': something else still uses it. Nothing was removed.']);
        }
        \Illuminate\Support\Facades\Log::info('Admin removed a business', ['id' => $restaurant->id, 'name' => $name, 'by' => $request->user()?->id]);
        return redirect()->route('admin.index')->with('ok', $name . ' has been removed.');
    }
}
