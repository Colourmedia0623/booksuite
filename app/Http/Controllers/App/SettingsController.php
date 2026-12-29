<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Closure;
use App\Models\Restaurant;
use App\Models\ServicePeriod;
use App\Services\Payments;
use App\Services\Setup;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function newRestaurant()
    {
        return view('app.new');
    }

    public function createRestaurant(Request $request)
    {
        $d = $request->validate(['name' => 'required|string|max:120', 'town' => 'nullable|string|max:80', 'type' => 'required|in:' . implode(',', \App\Support\BusinessTypes::keys())], ['type.required' => 'Choose the type of business.']);
        $type = $d['type'];
        unset($d['type']);
        $r = Restaurant::create($d + ['email' => $request->user()->email, 'trial_ends_at' => now()->addDays((int) config('booksuite.trial_days', 14))]);
        $r->users()->attach($request->user()->id, ['role' => 'owner']);
        \App\Support\BusinessTypes::apply($r, $type);
        [$to] = \App\Support\BusinessTypes::welcome($r->fresh());
        return redirect()->to($to)->with('ok', $r->name . ' is set up.' . ($r->takesTables() ? ' Arrange your tables, then set your hours.' : ' Work through the set-up guide to start taking bookings.'));
    }

    /** The modules this venue has, and what each would add. */
    public function modules(Restaurant $restaurant)
    {
        return view('app.settings.modules');
    }

    /** Demo businesses only: switch any module on or off straight away, for sales demos. */
    public function toggleModule(Request $request, Restaurant $restaurant)
    {
        $demo = \App\Support\DemoReset::has($restaurant);
        // Demos: anyone here, to show it off. Otherwise the owner, as it changes what they pay.
        abort_unless($demo || $request->user()->is_admin || $request->user()->can_($restaurant, 'owner'), 403, 'Ask the owner to add or remove modules.');
        $d = $request->validate(['module' => 'required|in:' . implode(',', array_keys(\App\Support\Modules::LIST)), 'on' => 'required|boolean']);
        $k = $d['module']; $on = (bool) $d['on'];
        $f = $restaurant->features ?? [];
        $fOn = (array) ($f['on'] ?? []); $fOff = (array) ($f['off'] ?? []);
        if ($k === 'catering') {
            $restaurant->settings = array_merge($restaurant->settings ?? [], ['tables_off' => ! $on]);
            $keys = $on ? \App\Support\Modules::LIST[$k][3] : []; // switching tables off leaves the shared parts (till, vouchers…) alone
        } else {
            $keys = \App\Support\Modules::LIST[$k][3] ?: [];
        }
        foreach ($keys as $key) {
            $fOn = array_values(array_diff($fOn, [$key])); $fOff = array_values(array_diff($fOff, [$key]));
            if ($on) { $fOn[] = $key; } else { $fOff[] = $key; }
        }
        $restaurant->features = array_merge($f, ['on' => $fOn, 'off' => $fOff, 'by' => $request->user()->email, 'at' => now()->toIso8601String()]);
        $restaurant->save();
        $msg = \App\Support\Modules::LIST[$k][0] . ($on ? ' is switched on.' : ' is switched off.');
        if (! $demo && ! in_array($k, \App\Support\Addons::included(), true) && \App\Support\Addons::coversAll($restaurant->subscribedPlan())) {
            // Pro includes every module: nothing changes on the bill, but any old add-on lines come off.
            \App\Support\Addons::sync($restaurant);
            $msg .= $on ? ' It’s included in your ' . config('booksuite.plans.' . $restaurant->subscribedPlan() . '.name') . ' plan.' : '';
        } elseif (! $demo && ! in_array($k, \App\Support\Addons::included(), true)) {
            // Paying: the subscription changes with it. On a trial, it's added when they choose a plan.
            $n = count(\App\Support\Addons::paid($restaurant));
            $synced = \App\Support\Addons::sync($restaurant);
            $msg .= $restaurant->subscribed('default')
                ? ($synced ? ' Your add-on modules are now £' . \App\Support\Addons::cost($n) . ' a month.' : ' We couldn’t update your subscription just now; we’ll sort it and let you know.')
                : ($n ? ' Add-on modules: £' . \App\Support\Addons::cost($n) . ' a month once you choose a plan.' : '');
        }
        return back()->with('ok', $msg);
    }

    public function general(Restaurant $restaurant)
    {
        return view('app.settings.general');
    }

    public function saveGeneral(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'nullable|email|max:190',
            'phone' => 'nullable|string|max:40',
            'address' => 'nullable|string|max:190',
            'town' => 'nullable|string|max:80',
            'postcode' => 'nullable|string|max:12',
            'website' => 'nullable|url|max:190',
            'brand_colour' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'timezone' => 'required|timezone',
            'online_enabled' => 'boolean',
            'country' => 'nullable|in:' . implode(',', array_keys(\App\Support\Region::COUNTRIES)),
            'currency' => 'nullable|in:' . implode(',', array_keys(\App\Support\Region::CURRENCIES)),
            'date_order' => 'nullable|in:dmy,mdy', 'clock' => 'nullable|in:12,24', 'week_start' => 'nullable|in:1,6,7',
        ]);
        $region = array_filter(collect($d)->only(['country', 'currency', 'date_order', 'clock', 'week_start'])->all(), fn ($v) => $v !== null);
        $restaurant->settings = array_merge($restaurant->settings ?? [], $region);
        $restaurant->fill(collect($d)->except(['country', 'currency', 'date_order', 'clock', 'week_start', 'tax_rates'])->all() + ['online_enabled' => false])->save();
        if ($restaurant->online_enabled && ! $restaurant->isLive()) {
            return back()->with('warn', 'Saved. Online booking needs at least one table marked “bookable online” before diners can book.');
        }
        return back()->with('ok', 'Saved.');
    }

    public function hours(Restaurant $restaurant)
    {
        return view('app.settings.hours', [
            'periods' => $restaurant->periods->groupBy('weekday'),
            'closures' => $restaurant->closures()->whereDate('date', '>=', $restaurant->wallNow()->format('Y-m-d'))->get(),
        ]);
    }

    public function saveHours(Request $request, Restaurant $restaurant)
    {
        $rows = (array) $request->input('periods', []);
        $clean = [];
        foreach ($rows as $day => $list) {
            if (! isset(ServicePeriod::DAYS[(int) $day])) {
                continue;
            }
            foreach ((array) $list as $p) {
                $a = $this->hm($p['first'] ?? '');
                $b = $this->hm($p['last'] ?? '');
                if ($a && $b && $a <= $b) {
                    $clean[] = ['weekday' => (int) $day, 'name' => mb_substr(trim((string) ($p['name'] ?? '')), 0, 40), 'first_booking' => $a, 'last_booking' => $b];
                }
            }
        }
        $restaurant->periods()->delete();
        foreach ($clean as $c) {
            $restaurant->periods()->create($c);
        }
        return back()->with('ok', 'Booking hours saved.');
    }

    private function hm($v): ?string
    {
        return preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', trim((string) $v), $m) ? sprintf('%02d:%s', $m[1], $m[2]) : null;
    }

    public function addClosure(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate([
            'date' => 'required|date_format:Y-m-d',
            'to_date' => 'nullable|date_format:Y-m-d|after_or_equal:date',
            'from_time' => 'nullable|date_format:H:i',
            'until_time' => 'nullable|date_format:H:i',
            'note' => 'nullable|string|max:120',
        ]);
        $from = CarbonImmutable::parse($d['date']);
        $to = CarbonImmutable::parse($d['to_date'] ?? $d['date']);
        for ($day = $from, $i = 0; $day->lte($to) && $i < 120; $day = $day->addDay(), $i++) {
            $restaurant->closures()->create(['date' => $day->format('Y-m-d'), 'from_time' => $d['from_time'] ?? null, 'until_time' => $d['until_time'] ?? null, 'note' => $d['note'] ?? '']);
        }
        return back()->with('ok', 'Closure added.');
    }

    public function deleteClosure(Restaurant $restaurant, Closure $closure)
    {
        abort_unless($closure->restaurant_id === $restaurant->id, 404);
        $closure->delete();
        return back()->with('ok', 'Closure removed.');
    }

    public function rules(Restaurant $restaurant)
    {
        return view('app.settings.rules', ['s' => $restaurant->allSettings(), 'payments' => app(Payments::class)->enabled($restaurant)]);
    }

    public function saveRules(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate([
            'interval' => 'required|integer|min:5|max:120|multiple_of:5',
            'bands' => 'required|array|min:1|max:12',
            'bands.*.upto' => 'nullable|integer|min:1|max:200',
            'bands.*.minutes' => 'required|integer|min:15|max:720',
            'max_party' => 'required|integer|min:1|max:50',
            'lead' => 'required|integer|min:0|max:10080',
            'days_ahead' => 'required|integer|min:1|max:365',
            'pacing' => 'required|integer|min:0|max:999',
            'policy' => 'nullable|string|max:600',
            'notify_email' => 'nullable|email|max:190',
            'reminder_hours' => 'required|integer|in:0,3,6,12,24,48',
            'deposit_pp' => 'nullable|numeric|min:1|max:200',
            'deposit_from' => 'nullable|integer|min:1|max:50',
            'refund_hours' => 'nullable|integer|min:0|max:336',
            'review_url' => 'nullable|url|max:300',
        ]);
        $s = $restaurant->allSettings();
        $bands = [];
        foreach (array_values($d['bands']) as $b) {
            $bands[] = ['upto' => isset($b['upto']) && $b['upto'] !== '' ? (int) $b['upto'] : null, 'minutes' => (int) $b['minutes']];
        }
        // Sorted smallest group first; one "and more" row at the end.
        $sized = array_values(array_filter($bands, fn ($b) => $b['upto'] !== null));
        usort($sized, fn ($a, $b) => $a['upto'] <=> $b['upto']);
        $sized = array_values(array_reduce($sized, function ($c, $b) { $c[$b['upto']] = $b; return $c; }, []));
        $rest = array_values(array_filter($bands, fn ($b) => $b['upto'] === null));
        $s['durations'] = array_merge($sized, [['upto' => null, 'minutes' => $rest ? $rest[0]['minutes'] : (end($sized)['minutes'] ?? 120)]]);
        foreach (['interval', 'max_party', 'lead', 'days_ahead', 'pacing', 'reminder_hours', 'deposit_from', 'refund_hours'] as $k) {
            if (isset($d[$k])) {
                $s[$k] = (int) $d[$k];
            }
        }
        $s['policy'] = (string) ($d['policy'] ?? '');
        $s['notify_email'] = (string) ($d['notify_email'] ?? '');
        $s['review_url'] = (string) ($d['review_url'] ?? '');
        if (isset($d['deposit_pp'])) {
            $s['deposit_pp'] = (int) round($d['deposit_pp'] * 100);
        }
        foreach (['auto_confirm', 'email_reminders', 'sms_reminders', 'deposit_on', 'ask_marketing', 'after_visit'] as $k) {
            $s[$k] = $request->boolean($k);
        }
        $s['rules_saved'] = true;
        $restaurant->settings = $s;
        $restaurant->save();
        return back()->with('ok', 'Booking rules saved.');
    }

    public function widget(Restaurant $restaurant)
    {
        $restaurant->markSetting('widget_seen');
        return view('app.settings.widget', ['s' => $restaurant->allSettings()]);
    }

    /** Takeaway: the order page link, the order widget for the venue's own website, and how the page looks. */
    public function takeaway(Restaurant $restaurant)
    {
        abort_unless($restaurant->allows('ordering'), 404);
        $restaurant->markSetting('takeaway_seen');
        return view('app.settings.takeaway', ['s' => $restaurant->allSettings()]);
    }

    public function saveTakeaway(Request $request, Restaurant $restaurant)
    {
        abort_unless($restaurant->allows('ordering'), 404);
        if ($request->input('part') === 'times') {
            $restaurant->settings = array_merge($restaurant->settings ?? [], \App\Support\OrderTimes::fromRequest($request));
            $restaurant->save();
            return back()->with('ok', 'Collection times saved.');
        }
        $d = $request->validate(['order_layout' => 'required|in:auto,wide,standard,modern', 'order_note' => 'nullable|string|max:300', 'order_button' => 'nullable|string|max:40']);
        $restaurant->settings = array_merge($restaurant->settings ?? [], ['order_layout' => $d['order_layout'], 'order_note' => (string) ($d['order_note'] ?? ''), 'order_button' => trim((string) ($d['order_button'] ?? '')) ?: 'Order online']);
        $restaurant->save();
        return back()->with('ok', 'Takeaway page saved.');
    }

    public function legal(Restaurant $restaurant)
    {
        return view('app.settings.legal', ['s' => $restaurant->allSettings()]);
    }

    public function saveLegal(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate([
            'privacy_url' => 'nullable|url:https,http|max:300', 'privacy_text' => 'nullable|string|max:20000',
            'terms_url' => 'nullable|url:https,http|max:300', 'terms_text' => 'nullable|string|max:20000',
            'policy_agree' => 'required|in:never,deposit,always', 'marketing_wording' => 'nullable|string|max:250',
            'legal_name' => 'nullable|string|max:150', 'company_no' => 'nullable|string|max:20',
            'registered_address' => 'nullable|string|max:250', 'allergy_statement' => 'nullable|string|max:600',
            'access' => 'array', 'access.*' => 'in:' . implode(',', array_keys(Restaurant::ACCESS)), 'access_notes' => 'nullable|string|max:300',
        ]);
        $clean = [];
        foreach (['privacy_url', 'privacy_text', 'terms_url', 'terms_text', 'marketing_wording', 'legal_name', 'company_no', 'registered_address', 'allergy_statement', 'access_notes'] as $k) {
            $clean[$k] = trim(strip_tags((string) ($d[$k] ?? '')));
        }
        $clean['policy_agree'] = $d['policy_agree'];
        $clean['access'] = array_values($d['access'] ?? []);
        $restaurant->settings = array_merge($restaurant->settings ?? [], $clean);
        $restaurant->save();
        return back()->with('ok', 'Policies and details saved.');
    }

    /** BookSuite's data processing agreement, accepted by an owner. */
    public function acceptDpa(Request $request, Restaurant $restaurant)
    {
        $restaurant->forceFill(['dpa_accepted_at' => now(), 'dpa_version' => Restaurant::DPA_VERSION, 'dpa_accepted_by' => $request->user()->name . ' <' . $request->user()->email . '>'])->save();
        return back()->with('ok', 'Thank you. The data processing agreement is accepted.');
    }

    public function google(Restaurant $restaurant)
    {
        $restaurant->markSetting('widget_seen');
        return view('app.settings.google');
    }

    /** The business's own Google Analytics (GA4), on its public pages, after visitors agree. */
    public function saveAnalytics(Request $request, Restaurant $restaurant)
    {
        $request->merge(['ga4_id' => strtoupper(trim((string) $request->input('ga4_id')))]);
        $id = $request->validate(['ga4_id' => ['nullable', 'regex:/^G-[A-Z0-9]{4,14}$/']], ['ga4_id.regex' => 'That doesn’t look like a Measurement ID. It starts with G-, for example G-AB12CD34EF.'])['ga4_id'] ?? null;
        $restaurant->markSetting('ga4_id', $id ?: null);
        return redirect()->to(route('app.settings.google', $restaurant) . '#analytics')->with('ok', $id ? 'Google Analytics is on for your public pages. Visitors are asked first.' : 'Google Analytics is off.');
    }

    public function hideSetup(Restaurant $restaurant)
    {
        $restaurant->markSetting('setup_hidden');
        return back();
    }

    public function saveWidget(Request $request, Restaurant $restaurant)
    {
        $hex = ['regex:/^#[0-9a-fA-F]{6}$/'];
        $d = $request->validate([
            'brand_colour' => array_merge(['required'], $hex),
            'w_on_brand' => array_merge(['nullable'], $hex),
            'w_text' => array_merge(['required'], $hex),
            'w_muted' => array_merge(['required'], $hex),
        ]);
        $restaurant->brand_colour = $d['brand_colour'];
        $restaurant->settings = array_merge($restaurant->settings ?? [], [
            'w_on_brand' => $request->boolean('auto_on_brand') ? '' : ($d['w_on_brand'] ?? ''),
            'w_text' => $d['w_text'],
            'w_muted' => $d['w_muted'],
        ]);
        $restaurant->save();
        return back()->with('ok', 'Widget colours saved.');
    }

    /** Tax & VAT: registered or not, the VAT number, the rates and the rates new things start with. */
    public function tax(Restaurant $restaurant)
    {
        $g = \App\Support\Region::of($restaurant);
        return view('app.settings.tax', ['g' => $g, 's' => $restaurant->allSettings(),
            'counts' => ['products' => $restaurant->menuItems()->whereIn('kind', ['product', 'hamper'])->count(), 'dishes' => $restaurant->menuItems()->where('kind', 'dish')->where('course', '!=', 9)->count(), 'drinks' => $restaurant->menuItems()->where('kind', 'dish')->where('course', 9)->count()],
            'mix' => $restaurant->menuItems()->selectRaw('vat_rate, count(*) n')->groupBy('vat_rate')->pluck('n', 'vat_rate')]);
    }

    public function saveTax(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate([
            'vat_registered' => 'required|in:0,1',
            'vat_number' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z]{0,2}[\d\s]{8,12}[A-Za-z0-9]{0,3}$/'],
            'tax_rates' => ['nullable', 'string', 'max:60', 'regex:/^[\d\s,.;]*$/'],
            'tax_default_food' => 'nullable|numeric|min:0|max:99', 'tax_default_drink' => 'nullable|numeric|min:0|max:99',
            'tax_default_product' => 'nullable|numeric|min:0|max:99', 'tax_default_post' => 'nullable|numeric|min:0|max:99',
            'receipt_vat' => 'nullable|boolean',
            'tax_display' => 'required|in:inc,ex,both', 'tax_entry' => 'required|in:inc,ex',
        ], ['vat_number.regex' => 'That doesn’t look like a VAT number (e.g. GB123456789).']);
        $key = fn ($v) => $v === null || $v === '' ? null : \App\Support\Region::rateKey((float) $v);
        $restaurant->settings = array_merge($restaurant->settings ?? [], [
            'vat_registered' => (bool) $d['vat_registered'],
            'vat_number' => strtoupper(str_replace(' ', '', (string) ($d['vat_number'] ?? ''))),
            'tax_rates' => trim((string) ($d['tax_rates'] ?? '')),
            'tax_default_food' => $key($d['tax_default_food'] ?? null), 'tax_default_drink' => $key($d['tax_default_drink'] ?? null),
            'tax_default_product' => $key($d['tax_default_product'] ?? null), 'tax_default_post' => $key($d['tax_default_post'] ?? null),
            'receipt_vat' => $request->boolean('receipt_vat'),
            'tax_display' => $d['tax_display'], 'tax_entry' => $d['tax_entry'],
        ]);
        $restaurant->save();
        return back()->with('ok', 'Tax settings saved.');
    }

    /** Put one rate on everything of a kind: every product, every dish, or every drink. */
    public function applyTax(Request $request, Restaurant $restaurant)
    {
        $d = $request->validate(['what' => 'required|in:products,dishes,drinks', 'rate' => 'required|numeric|min:0|max:99']);
        $q = $restaurant->menuItems();
        match ($d['what']) {
            'products' => $q->whereIn('kind', ['product', 'hamper']),
            'dishes' => $q->where('kind', 'dish')->where('course', '!=', 9),
            'drinks' => $q->where('kind', 'dish')->where('course', 9),
        };
        $n = $q->update(['vat_rate' => (float) $d['rate']]);
        return back()->with('ok', $n . ' ' . ['products' => 'products', 'dishes' => 'dishes', 'drinks' => 'drinks'][$d['what']] . ' now at ' . \App\Support\Region::rateKey((float) $d['rate']) . '%.');
    }

    public function deposits(Request $request, Restaurant $restaurant, Payments $payments)
    {
        if ($request->has('connect')) {
            $payments->refreshConnect($restaurant);
        }
        return view('app.settings.deposits', ['enabled' => $payments->enabled($restaurant), 'direct' => $payments->direct($restaurant), 'test' => $payments->testFor($restaurant), 'canOauth' => (bool) \App\Support\Platform::get($payments->testFor($restaurant) ? 'stripe_test_client_id' : 'stripe_client_id'), 's' => $restaurant->allSettings()]);
    }

    public function connect(Restaurant $restaurant, Payments $payments)
    {
        try {
            return redirect()->away($payments->connectLink($restaurant, route('app.settings.deposits', $restaurant)));
        } catch (\Throwable $e) {
            return back()->with('warn', 'Stripe: ' . $e->getMessage());
        }
    }

    /** A venue that already has a Stripe account: off to Stripe to sign in and approve BookSuite. */
    public function connectExisting(Request $request, Restaurant $restaurant, Payments $payments)
    {
        $state = \Illuminate\Support\Str::random(40);
        $request->session()->put('stripe_oauth', ['state' => $state, 'restaurant' => $restaurant->id]);
        $url = $payments->oauthLink($restaurant, $state);
        if (! $url) {
            return back()->with('warn', 'Connecting an existing Stripe account isn’t switched on yet. You can make a new Stripe account instead, or ask BookSuite support.');
        }
        return redirect()->away($url);
    }

    /** /stripe/oauth: Stripe sends the venue back here with a code (or an error if they said no). */
    public function connectReturn(Request $request, Payments $payments)
    {
        $want = $request->session()->pull('stripe_oauth');
        $r = $want ? Restaurant::find($want['restaurant']) : null;
        abort_unless($r && hash_equals((string) $want['state'], (string) $request->query('state')), 403, 'That link has expired. Please try connecting Stripe again.');
        abort_unless(auth()->user()->can_($r, 'owner') || auth()->user()->can_($r, 'manager'), 403);
        $back = route('app.settings.deposits', $r);
        if ($request->filled('error')) {
            return redirect($back)->with('warn', 'Stripe wasn’t connected: ' . mb_substr((string) $request->query('error_description', 'you chose not to connect'), 0, 200));
        }
        try {
            $payments->oauthFinish($r, (string) $request->query('code'));
        } catch (\Throwable $e) {
            report($e);
            return redirect($back)->with('warn', 'Stripe: ' . $e->getMessage());
        }
        return redirect($back)->with('ok', $r->fresh()->connect_ready ? 'Your Stripe account is connected. Payments now go straight into it.' : 'Your Stripe account is connected. Stripe still needs a few details before it can take payments: open your Stripe dashboard to finish.');
    }

    /** Stop taking card payments through this Stripe account (the account stays the venue's own). */
    public function disconnectStripe(Restaurant $restaurant, Payments $payments)
    {
        $payments->disconnect($restaurant);
        return back()->with('ok', 'Stripe is disconnected. Bookings go through without card payments until you connect again.');
    }

    /** The venue's own PayPal account: the Client ID and Secret of a PayPal REST app (the Secret is kept encrypted). */
    public function savePayPal(Request $request, Restaurant $restaurant, \App\Services\PayPal $paypal)
    {
        $d = $request->validate(['client_id' => 'required|string|max:200', 'secret' => 'required|string|max:200', 'live' => 'nullable|boolean']);
        $live = $request->boolean('live');
        try {
            $ok = $paypal->check(trim($d['client_id']), trim($d['secret']), $live);
        } catch (\Throwable $e) {
            $ok = false;
        }
        if (! $ok) {
            return back()->with('warn', __('PayPal didn’t accept those details. Check the Client ID and Secret, and whether they’re for live or sandbox (test) payments.'));
        }
        $settings = $restaurant->settings ?? [];
        $settings['paypal_client_id'] = trim($d['client_id']);
        $settings['paypal_secret'] = \Illuminate\Support\Facades\Crypt::encryptString(trim($d['secret']));
        $settings['paypal_live'] = $live;
        $restaurant->forceFill(['settings' => $settings])->save();
        return back()->with('ok', __('PayPal connected. Guests can now pay with PayPal at checkout.'));
    }

    public function removePayPal(Restaurant $restaurant)
    {
        $settings = $restaurant->settings ?? [];
        unset($settings['paypal_client_id'], $settings['paypal_secret'], $settings['paypal_live']);
        $restaurant->forceFill(['settings' => $settings])->save();
        return back()->with('ok', __('PayPal disconnected.'));
    }

    public function stripeDashboard(Restaurant $restaurant, Payments $payments)
    {
        try {
            return redirect()->away($payments->dashboardLink($restaurant));
        } catch (\Throwable $e) {
            return back()->with('warn', 'Stripe: ' . $e->getMessage());
        }
    }
}
