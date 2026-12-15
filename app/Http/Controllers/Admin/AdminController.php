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
            'note' => 'nullable|string|max:500',
        ]);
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
        \Illuminate\Support\Facades\Log::info('Admin features changed', ['restaurant' => $restaurant->id, 'by' => $request->user()->email, 'from' => $old, 'to' => $restaurant->features]);
        return back()->with('ok', 'Modules saved for ' . $restaurant->name . '.');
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
}
