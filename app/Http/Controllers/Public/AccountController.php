<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Guest;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\Restaurant;
use App\Services\Memberships;
use App\Services\Notifier;
use App\Services\SpaDiary;
use App\Support\Leisure;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * A guest's own account at one venue: everything they've booked (tables, rooms, spa and leisure, vouchers), their
 * membership, and their details. Protected by a password they set after confirming their email address, so
 * nobody can see someone else's bookings by typing their email.
 */
class AccountController extends Controller
{
    private function key(Restaurant $r): string
    {
        return 'guest_account_' . $r->id;
    }

    public static function accountsOn(Restaurant $r): bool
    {
        // Guests who stay (cottages, rooms) get an account too: their bookings, payments in stages and invoices.
        // So do salon, spa and leisure guests: their appointments, to see, rebook or cancel.
        return $r->allows('members') || $r->allows('loyalty') || $r->allows('stays') || $r->allows('leisure') || \App\Models\Shop::where('restaurant_id', $r->id)->where('visible', true)->exists();
    }

    /** The guest signed in to this business's account, if any (for filling in the checkout). */
    public function current(Request $request, Restaurant $r): ?Guest
    {
        return self::accountsOn($r) ? $this->me($request, $r) : null;
    }

    /** Their address book: where they send orders and gifts, to pick at checkout. */
    public function addresses(Request $request, Restaurant $restaurant)
    {
        $g = $this->guard($request, $restaurant);
        $edit = $request->filled('edit') ? $g->addresses()->find((int) $request->query('edit')) : null;
        return view('public.account.addresses', ['r' => $restaurant, 'g' => $g, 'tab' => 'addresses', 'list' => $g->addresses()->get(), 'edit' => $edit]);
    }

    public function saveAddress(Request $request, Restaurant $restaurant, ?int $address = null)
    {
        $g = $this->guard($request, $restaurant);
        $d = $request->validate(['label' => 'nullable|string|max:40', 'first_name' => 'required|string|max:60', 'last_name' => 'required|string|max:60',
            'line1' => 'required|string|max:100', 'line2' => 'required|string|max:100', 'town' => 'required|string|max:80', 'county' => 'nullable|string|max:60',
            'postcode' => 'required|string|max:12', 'phone' => 'nullable|string|max:40', 'is_default' => 'nullable|boolean'],
            ['first_name.required' => 'Add their first name.', 'last_name.required' => 'Add their surname.', 'line1.required' => 'Add the house number or name.',
             'line2.required' => 'Add the street.', 'town.required' => 'Add the town or city.', 'postcode.required' => 'Add the postcode.']);
        $clean = fn ($k) => trim(strip_tags((string) ($d[$k] ?? '')));
        $d['name'] = $clean('first_name') . ' ' . $clean('last_name');
        $d['address'] = \App\Models\GuestAddress::street($clean('line1'), $clean('line2'));
        $pc = \App\Support\Region::postcode($d['postcode'], $restaurant);
        if (! $pc) { throw ValidationException::withMessages(['postcode' => 'Please check the postcode.']); }
        $a = $address ? $g->addresses()->findOrFail($address) : new \App\Models\GuestAddress();
        if ($g->addresses()->count() >= 50 && ! $a->exists) { return back()->with('ok', 'Your address book is full (50 addresses).'); }
        $a->fill(['label' => $clean('label') ?: null, 'name' => $d['name'], 'address' => $d['address'], 'first_name' => $clean('first_name'), 'last_name' => $clean('last_name'),
            'line1' => $clean('line1'), 'line2' => $clean('line2'), 'county' => $clean('county') ?: null,
            'town' => $clean('town'), 'postcode' => $pc, 'phone' => ($d['phone'] ?? '') ?: null]);
        $a->guest_id = $g->id;
        $first = ! $g->addresses()->exists();
        $a->is_default = $request->boolean('is_default') || $first || ($a->exists && $a->is_default);
        $a->save();
        if ($a->is_default) { $g->addresses()->where('id', '!=', $a->id)->update(['is_default' => false]); }
        return redirect()->route('public.account.addresses', $restaurant)->with('ok', 'Address saved.');
    }

    public function deleteAddress(Request $request, Restaurant $restaurant, int $address)
    {
        $g = $this->guard($request, $restaurant);
        $a = $g->addresses()->findOrFail($address);
        $was = $a->is_default; $a->delete();
        if ($was && ($n = $g->addresses()->first())) { $n->update(['is_default' => true]); }
        return redirect()->route('public.account.addresses', $restaurant)->with('ok', 'Address removed.');
    }

    /** Their online orders: shop and takeaway, newest first, with "order again". */
    public function orders(Request $request, Restaurant $restaurant)
    {
        $g = $this->guard($request, $restaurant);
        $orders = \App\Models\Order::where('restaurant_id', $restaurant->id)->whereRaw('LOWER(email) = ?', [strtolower((string) $g->email)])
            ->whereNotIn('status', ['pending_payment'])->with('items', 'shop')->orderByDesc('id')->limit(60)->get();
        return view('public.account.orders', ['r' => $restaurant, 'g' => $g, 'tab' => 'orders', 'orders' => $orders]);
    }

    /** Order again: the same things (at today's prices, what's still on sale) back in the basket. */
    public function again(Request $request, Restaurant $restaurant, int $order)
    {
        $g = $this->guard($request, $restaurant);
        $o = \App\Models\Order::where('restaurant_id', $restaurant->id)->whereRaw('LOWER(email) = ?', [strtolower((string) $g->email)])->with('items', 'shop')->findOrFail($order);
        $cart = [];
        $missing = [];
        foreach ($o->items as $i) {
            $m = $i->menu_item_id ? \App\Models\MenuItem::find($i->menu_item_id) : null;
            if (! $m || ! $m->available || $m->price_pence === null) { $missing[] = $i->name; continue; }
            // Find the same choices by name; anything no longer offered is left out.
            $opts = []; $labels = []; $extra = 0;
            foreach ((array) ($i->options ?? []) as $name) {
                foreach ((array) $m->options as $gi => $grp) {
                    foreach ($grp['choices'] ?? [] as $ci => $c) {
                        if (($c['name'] ?? '') === $name && ! in_array([$gi, $ci], $opts, true)) { $opts[] = [$gi, $ci]; $labels[] = $name; $extra += (int) ($c['price_pence'] ?? 0); continue 3; }
                    }
                }
            }
            $cart[] = ['id' => $m->id, 'name' => $m->name, 'unit' => (int) $m->price_pence + $extra, 'qty' => (int) $i->qty, 'opts' => $opts, 'labels' => $labels, 'notes' => (string) ($i->notes ?? '')];
        }
        $shop = $o->shop && $o->shop->visible ? $o->shop : null;
        $key = 'bs-cart-' . $restaurant->id . '-' . ($o->shop_id ? 'shop' . ($shop ? '-' . $shop->id : '') : 'collection');
        $to = $shop ? $shop->url() : ($o->shop_id ? route('public.shop', $restaurant) : route('public.order', $restaurant));
        return response()->view('public.account.again', ['r' => $restaurant, 'cart' => $cart, 'key' => $key, 'to' => $to, 'missing' => $missing]);
    }

    private function me(Request $request, Restaurant $r): ?Guest
    {
        $id = $request->session()->get($this->key($r));
        $g = $id ? Guest::where('restaurant_id', $r->id)->find($id) : null;
        // Signed out everywhere when the password changes.
        if ($g && $request->session()->get('guest_account_pw_' . $r->id) !== substr((string) $g->password, -12)) {
            $request->session()->forget($this->key($r));
            return null;
        }
        return $g && $g->hasAccount() ? $g : null;
    }

    private function signIn(Request $request, Restaurant $r, Guest $g): void
    {
        $request->session()->regenerate();
        $request->session()->put($this->key($r), $g->id);
        $request->session()->put('guest_account_pw_' . $r->id, substr((string) $g->password, -12));
        $g->forceFill(['last_login_at' => now()])->save();
    }

    private function on(Restaurant $r): void
    {
        // Accounts come with Memberships, with Loyalty (where the guest's card lives), and with online shops.
        abort_unless(self::accountsOn($r), 404);
    }

    private function members(Restaurant $r): void
    {
        abort_unless($r->allows('members'), 404);
    }

    // ---- Signing in ----------------------------------------------------

    /**
     * Demo and test businesses only: look round a customer account without signing up. Each visitor gets their own
     * made-up account (so nobody sees what another typed), with a few stamps on their loyalty card.
     */
    public function demo(Request $request, Restaurant $restaurant)
    {
        abort_unless(\App\Support\DemoReset::has($restaurant) || $restaurant->setting('stripe_test'), 404);
        $this->on($restaurant);
        $to = in_array($request->query('to'), ['loyalty', 'membership', 'orders', 'addresses'], true) ? $request->query('to') : null;
        $g = $this->demoGuest($request, $restaurant);
        if ($restaurant->allows('loyalty')) {
            $card = app(\App\Services\Loyalty::class)->accountCard($restaurant, $g);
            if (! $card->stamps && ! $card->points && ! $card->lifetime_stamps) {
                $card->forceFill(['stamps' => 4, 'points' => 120, 'lifetime_stamps' => 4, 'lifetime_points' => 120])->save();
            }
        }
        return redirect()->route($to ? 'public.account.' . $to : 'public.account', $restaurant);
    }

    /** A made-up demo customer for this visitor (their own, so nobody sees what another typed), signed in. */
    private function demoGuest(Request $request, Restaurant $restaurant): Guest
    {
        $g = $this->me($request, $restaurant);
        if (! $g) {
            $id = $request->session()->get('demo_guest.' . $restaurant->id);
            $g = $id ? Guest::where('restaurant_id', $restaurant->id)->find($id) : null;
            if (! $g || ! $g->hasAccount()) {
                $g = Guest::match($restaurant, 'Sam Taylor', 'demo+' . \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(10)) . '@booksuite.net', null);
                $g->forceFill(['password' => Hash::make(\Illuminate\Support\Str::random(40)), 'email_verified_at' => now()])->save();
                $request->session()->put('demo_guest.' . $restaurant->id, $g->id);
            }
            $this->signIn($request, $restaurant, $g);
        }
        return $g;
    }

    // ---- The website's own account page ---------------------------------

    /** What the website's account page shows: who's signed in and, for the chosen tab, their bookings, orders or addresses. */
    public function sitePage(Request $request, Restaurant $r, string $tab): array
    {
        $g = self::accountsOn($r) ? $this->me($request, $r) : null;
        if (! $g) {
            return ['g' => null];
        }
        return match ($tab) {
            'orders' => ['g' => $g, 'orders' => \App\Models\Order::where('restaurant_id', $r->id)->whereRaw('LOWER(email) = ?', [strtolower((string) $g->email)])
                ->whereNotIn('status', ['pending_payment'])->with('items', 'shop')->orderByDesc('id')->limit(60)->get()],
            'addresses' => ['g' => $g, 'list' => $g->addresses()->get(), 'edit' => $request->filled('edit') ? $g->addresses()->find((int) $request->query('edit')) : null],
            'details' => ['g' => $g],
            default => ['g' => $g, 'm' => $r->allows('members') ? $g->membership() : null] + $this->everything($r, $g),
        };
    }

    /**
     * The website account page's forms: sign in, join, a demo account, sign out, addresses and details. They work
     * exactly as on BookSuite's own account pages; the guest then comes back to the website (on its own address,
     * so they stay signed in there). The template demos make no new real accounts.
     */
    public function siteAction(Request $request, Restaurant $r, string $back, bool $demo)
    {
        $this->on($r);
        $act = (string) $request->input('acc');
        $tab = fn (string $t) => redirect()->to($back . '?tab=' . $t);
        // The newsletter sign-up section: onto the business's mailing list (a guest with marketing on).
        if ($act === 'newsletter') {
            $email = strtolower(trim((string) $request->validate(['email' => 'required|email|max:190'])['email']));
            $to = (string) $request->input('back');
            $to = str_starts_with($to, url('/')) || ($request->getSchemeAndHttpHost() && str_starts_with($to, $request->getSchemeAndHttpHost())) ? $to : $back;
            if ($demo) {
                return redirect()->to($to)->with('nl_ok', __('This is a demo, so nothing was saved. On your own website, they’re added to your mailing list.'));
            }
            $g = Guest::where('restaurant_id', $r->id)->whereRaw('LOWER(email) = ?', [$email])->first();
            if (! $g) {
                $g = new Guest(['name' => \Illuminate\Support\Str::before($email, '@'), 'email' => $email]);
                $g->restaurant_id = $r->id;
            }
            $g->marketing_opt_in = true;
            $g->save();
            return redirect()->to($to)->with('nl_ok', __('Thank you — you’re signed up.'));
        }
        if ($act === 'login') {
            $this->doLogin($request, $r);
            $request->session()->forget('url.intended');
            return redirect()->to($back);
        }
        if ($act === 'join') {
            if ($demo) {
                throw ValidationException::withMessages(['email' => __('This is a demo, so no account was made. On your own website, customers join here.')]);
            }
            $this->register($request, $r);
            return redirect()->to($back);
        }
        if ($act === 'demo') {
            abort_unless($demo || \App\Support\DemoReset::has($r) || $r->setting('stripe_test'), 404);
            $g = $this->demoGuest($request, $r);
            // A saved address to look at (theirs alone, and made up).
            if (! $g->addresses()->exists()) {
                $a = new \App\Models\GuestAddress(['label' => 'Home', 'name' => 'Sam Taylor', 'first_name' => 'Sam', 'last_name' => 'Taylor', 'line1' => '14', 'line2' => 'Mill Lane',
                    'address' => '14 Mill Lane', 'town' => $r->town ?: 'York', 'postcode' => $r->postcode ?: 'YO1 7HH', 'is_default' => true]);
                $a->guest_id = $g->id;
                $a->save();
            }
            return redirect()->to($back);
        }
        if ($act === 'logout') {
            $this->logout($request, $r);
            return redirect()->to($back);
        }
        if (! $this->me($request, $r)) {
            return redirect()->to($back);
        }
        // Agreeing to the rental agreement for a booked stay.
        if ($act === 'stay_agree') {
            $g = $this->me($request, $r);
            $d = $request->validate(['agree' => 'accepted', 'agreed_name' => 'required|string|max:120']);
            $st = \App\Models\Stay::where('restaurant_id', $r->id)->whereKey((int) $request->input('stay'))
                ->where(fn ($w) => $w->where('guest_id', $g->id)->orWhereRaw('LOWER(email) = ?', [strtolower((string) $g->email)]))->first();
            if (! $st || ! $st->holds()) {
                throw ValidationException::withMessages(['agree' => __('That booking can’t be changed now.')]);
            }
            if (! $st->agreed_at) {
                $st->forceFill(['agreed_at' => now(), 'agreed_name' => trim($d['agreed_name'])])->save();
            }
            return redirect()->to($back)->with('ok', __('Thank you — the agreement is signed.'));
        }
        // Adding an extra to a booked stay from the account (logs, a hamper…): it goes on the bill, paid with the balance.
        if ($act === 'stay_extra') {
            $g = $this->me($request, $r);
            $st = \App\Models\Stay::where('restaurant_id', $r->id)->whereKey((int) $request->input('stay'))
                ->where(fn ($w) => $w->where('guest_id', $g->id)->orWhereRaw('LOWER(email) = ?', [strtolower((string) $g->email)]))->with('type')->first();
            $x = $r->stayExtras()->where('active', true)->find((int) $request->input('extra'));
            $qty = max(1, min(4, (int) $request->input('qty', 1)));
            if (! $st || ! $x || ! $st->holds() || ! $st->arrival->gt($r->wallNow()->startOfDay()->addDay()) || ! $x->fits($st->type)) {
                throw ValidationException::withMessages(['extra' => __('That can’t be added to this booking now. Please get in touch with us.')]);
            }
            $pence = (int) $x->price_pence * $x->units($st->nightCount(), $st->guests(), $qty);
            $c = new \App\Models\StayCharge(['kind' => 'charge', 'description' => $x->name . ($qty > 1 ? ' × ' . $qty : '') . ' (added online)', 'amount_pence' => $pence, 'method' => null]);
            $c->stay_id = $st->id;
            $c->save();
            if ($r->email) {
                app(\App\Services\Notifier::class)->mail($r->email, 'Extra added: ' . $x->name . ' for ' . $st->name . ', ' . $st->dates(), 'mail.stay', ['s' => $st->fresh(), 'r' => $r, 'kind' => 'venue'], $st->email);
            }
            return redirect()->to($back)->with('ok', __(':v1 added to your stay.', ['v1' => $x->name]));
        }
        // Paying for a stay from the account: the whole balance, or a part of it (paying in stages).
        if ($act === 'stay_pay') {
            $g = $this->me($request, $r);
            $st = \App\Models\Stay::where('restaurant_id', $r->id)->whereKey((int) $request->input('stay'))
                ->where(fn ($w) => $w->where('guest_id', $g->id)->orWhereRaw('LOWER(email) = ?', [strtolower((string) $g->email)]))->with('restaurant', 'charges')->first();
            $sc = app(\App\Http\Controllers\Public\StayController::class);
            if (! $st || ! $st->holds() || $st->balance() <= 0 || ! $sc->canPay($st)) {
                throw ValidationException::withMessages(['amount' => __('That booking can’t be paid online just now. Please get in touch with us.')]);
            }
            $bal = $st->balance();
            $amt = $request->input('amount') === 'all' ? $bal : (int) round(((float) str_replace([',', '£', ' '], '', (string) $request->input('amount'))) * 100);
            if ($amt < min(2000, $bal) || $amt > $bal) {
                throw ValidationException::withMessages(['amount' => __('Choose an amount between :v1 and :v2.', ['v1' => \App\Models\Booking::money(min(2000, $bal), $r), 'v2' => \App\Models\Booking::money($bal, $r)])]);
            }
            return redirect()->away(app(\App\Services\Payments::class)->stayCheckout($st, $amt, $amt >= $bal ? 'Balance' : 'Part payment'));
        }
        if ($act === 'address') {
            $this->saveAddress($request, $r, $request->filled('address_id') ? (int) $request->input('address_id') : null);
            return $tab('addresses');
        }
        if ($act === 'address_delete') {
            $this->deleteAddress($request, $r, (int) $request->input('address_id'));
            return $tab('addresses');
        }
        if ($act === 'details' || $act === 'password') {
            $request->merge(['form' => $act === 'password' ? 'password' : null]);
            $this->details($request, $r);
            return $tab('details');
        }
        return redirect()->to($back);
    }

    /** "Order again" on the website: the same things at today's prices, for the website's own basket. */
    public function againLines(Restaurant $restaurant, \App\Models\Order $o): array
    {
        $cart = [];
        foreach ($o->items as $i) {
            $m = $i->menu_item_id ? \App\Models\MenuItem::find($i->menu_item_id) : null;
            if (! $m || ! $m->available || $m->price_pence === null) { continue; }
            $opts = []; $labels = []; $extra = 0;
            foreach ((array) ($i->options ?? []) as $name) {
                foreach ((array) $m->options as $gi => $grp) {
                    foreach ($grp['choices'] ?? [] as $ci => $c) {
                        if (($c['name'] ?? '') === $name && ! in_array([$gi, $ci], $opts, true)) { $opts[] = [$gi, $ci]; $labels[] = $name; $extra += (int) ($c['price_pence'] ?? 0); continue 3; }
                    }
                }
            }
            $cart[] = ['id' => $m->id, 'name' => $m->name, 'unit' => (int) $m->price_pence + $extra, 'qty' => (int) $i->qty, 'opts' => $opts, 'labels' => $labels, 'notes' => (string) ($i->notes ?? '')];
        }
        return $cart;
    }

    public function login(Request $request, Restaurant $restaurant)
    {
        $this->on($restaurant);
        if ($this->me($request, $restaurant)) {
            return redirect()->route('public.account', $restaurant);
        }
        return view('public.account.login', ['r' => $restaurant, 'mode' => $request->query('mode') === 'join' ? 'join' : 'in']);
    }

    public function doLogin(Request $request, Restaurant $restaurant)
    {
        $this->on($restaurant);
        $d = $request->validate(['email' => 'required|email|max:190', 'password' => 'required|string|max:200']);
        $g = Guest::where('restaurant_id', $restaurant->id)->whereRaw('LOWER(email) = ?', [strtolower($d['email'])])->whereNotNull('password')->first();
        if (! $g || ! Hash::check($d['password'], $g->password)) {
            throw ValidationException::withMessages(['email' => 'That email and password don’t match. Try again, or reset your password.']);
        }
        if (! $g->email_verified_at) {
            $this->sendVerify($restaurant, $g);
            throw ValidationException::withMessages(['email' => 'Please confirm your email first: we’ve sent the link again.']);
        }
        $this->signIn($request, $restaurant, $g);
        return redirect()->intended(route('public.account', $restaurant));
    }

    /**
     * New account. If the email is already known (they've booked before), the password only takes effect once they
     * click the link we email, so no one else can claim their bookings.
     */
    public function register(Request $request, Restaurant $restaurant)
    {
        $this->on($restaurant);
        $d = $request->validate(['name' => 'required|string|max:120', 'email' => 'required|email|max:190', 'phone' => 'nullable|string|max:40',
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()], 'marketing' => 'nullable|boolean']);
        $g = Guest::where('restaurant_id', $restaurant->id)->whereRaw('LOWER(email) = ?', [strtolower($d['email'])])->first();
        if ($g && $g->hasAccount()) {
            throw ValidationException::withMessages(['email' => 'There’s already an account with this email. Sign in, or reset your password.']);
        }
        $g ??= Guest::match($restaurant, $d['name'], $d['email'], $d['phone'] ?? null);
        // Held until the email is confirmed: stored only as a hash, and the link carries a check of it.
        $g->forceFill(['password' => Hash::make($d['password']), 'email_verified_at' => null, 'marketing_opt_in' => $request->boolean('marketing') || $g->marketing_opt_in])->save();
        if (! $g->name || $g->name === 'Guest') {
            $g->update(['name' => $d['name']]);
        }
        $this->sendVerify($restaurant, $g);
        return redirect()->route('public.account.login', $restaurant)->with('ok', 'Nearly done: we’ve emailed a link to ' . $g->email . '. Click it to confirm your email and open your account.');
    }

    /**
     * An account made at checkout: the same as joining (password kept as a hash, the account opens once they confirm
     * their email). Null when there's nothing to make; a ValidationException when the email already has an account.
     */
    public function fromCheckout(Restaurant $r, string $name, string $email, ?string $phone, string $password, bool $marketing): ?Guest
    {
        if (! self::accountsOn($r) || $email === '') { return null; }
        $g = Guest::where('restaurant_id', $r->id)->whereRaw('LOWER(email) = ?', [strtolower($email)])->first();
        if ($g && $g->hasAccount()) {
            throw ValidationException::withMessages(['email' => 'There’s already an account with this email. Sign in to use it, or untick “Create an account”.']);
        }
        $g ??= Guest::match($r, $name, $email, $phone);
        $g->forceFill(['password' => Hash::make($password), 'email_verified_at' => null, 'marketing_opt_in' => $marketing || $g->marketing_opt_in])->save();
        if (! $g->name || $g->name === 'Guest') { $g->update(['name' => $name]); }
        $this->sendVerify($r, $g);
        return $g;
    }

    /** Is there already an account for this email? (For checking before an order is taken.) */
    public static function taken(Restaurant $r, string $email): bool
    {
        $g = Guest::where('restaurant_id', $r->id)->whereRaw('LOWER(email) = ?', [strtolower($email)])->first();
        return (bool) ($g && $g->hasAccount());
    }

    private function sendVerify(Restaurant $r, Guest $g): void
    {
        $url = URL::temporarySignedRoute('public.account.verify', now()->addDay(), ['restaurant' => $r, 'guest' => $g->id, 'h' => substr(sha1((string) $g->password), 0, 16)]);
        app(Notifier::class)->mail($g->email, 'Confirm your email for your ' . $r->name . ' account', 'mail.account', ['r' => $r, 'g' => $g, 'kind' => 'verify', 'url' => $url]);
    }

    public function verify(Request $request, Restaurant $restaurant, int $guest)
    {
        $this->on($restaurant);
        abort_unless($request->hasValidSignature(), 403, 'This link has expired. Sign in to get a new one.');
        $g = Guest::where('restaurant_id', $restaurant->id)->findOrFail($guest);
        abort_unless(hash_equals(substr(sha1((string) $g->password), 0, 16), (string) $request->query('h')), 403, 'This link has already been used or replaced.');
        $g->forceFill(['email_verified_at' => now()])->save();
        $this->signIn($request, $restaurant, $g);
        return redirect()->route('public.account', $restaurant)->with('ok', 'Email confirmed. Welcome to your account.');
    }

    public function forgot(Request $request, Restaurant $restaurant)
    {
        $this->on($restaurant);
        if ($request->isMethod('get')) {
            return view('public.account.forgot', ['r' => $restaurant]);
        }
        $d = $request->validate(['email' => 'required|email|max:190']);
        $g = Guest::where('restaurant_id', $restaurant->id)->whereRaw('LOWER(email) = ?', [strtolower($d['email'])])->first();
        if ($g) {
            $url = URL::temporarySignedRoute('public.account.reset', now()->addHour(), ['restaurant' => $restaurant, 'guest' => $g->id, 'h' => substr(sha1((string) $g->password . $g->id), 0, 16)]);
            app(Notifier::class)->mail($g->email, 'Reset your password for ' . $restaurant->name, 'mail.account', ['r' => $restaurant, 'g' => $g, 'kind' => 'reset', 'url' => $url]);
        }
        // The same answer either way, so this can't be used to find out who has booked here.
        return back()->with('ok', 'If there’s an account for ' . $d['email'] . ', we’ve emailed a link to set a new password. It works for an hour.');
    }

    public function reset(Request $request, Restaurant $restaurant, int $guest)
    {
        $this->on($restaurant);
        abort_unless($request->hasValidSignature(), 403, 'This link has expired. Ask for a new one.');
        $g = Guest::where('restaurant_id', $restaurant->id)->findOrFail($guest);
        abort_unless(hash_equals(substr(sha1((string) $g->password . $g->id), 0, 16), (string) $request->query('h')), 403, 'This link has already been used.');
        if ($request->isMethod('get')) {
            return view('public.account.reset', ['r' => $restaurant, 'g' => $g]);
        }
        $request->validate(['password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()]]);
        // Clicking an emailed link also proves the email is theirs.
        $g->forceFill(['password' => Hash::make($request->input('password')), 'email_verified_at' => $g->email_verified_at ?? now()])->save();
        $this->signIn($request, $restaurant, $g);
        return redirect()->route('public.account', $restaurant)->with('ok', 'Password changed. You’re signed in.');
    }

    public function logout(Request $request, Restaurant $restaurant)
    {
        $request->session()->forget([$this->key($restaurant), 'guest_account_pw_' . $restaurant->id]);
        return redirect()->route('public.account.login', $restaurant)->with('ok', 'You’ve signed out.');
    }

    // ---- The account ---------------------------------------------------

    private function guard(Request $request, Restaurant $r): Guest
    {
        $this->on($r);
        $g = $this->me($request, $r);
        if (! $g) {
            throw new \Illuminate\Http\Exceptions\HttpResponseException(redirect()->guest(route('public.account.login', $r)));
        }
        return $g;
    }

    /** Everything this guest has booked: by their guest record, or by their (confirmed) email. */
    private function everything(Restaurant $r, Guest $g): array
    {
        $email = strtolower((string) $g->email);
        $mine = fn ($q) => $q->where(fn ($w) => $w->where('guest_id', $g->id)->orWhereRaw('LOWER(email) = ?', [$email]));
        $now = $r->wallNow();
        $tables = $mine(\App\Models\Booking::where('restaurant_id', $r->id))->orderByDesc('starts_at')->limit(100)->get();
        $stays = $r->allows('stays') ? $mine(\App\Models\Stay::where('restaurant_id', $r->id))->whereNotIn('status', ['expired'])->with('unit', 'type', 'charges', 'restaurant')->orderByDesc('arrival')->limit(100)->get() : collect();
        $leisure = $r->allows('leisure') ? $mine(\App\Models\SpaAppointment::where('restaurant_id', $r->id))->with('service', 'staff')->orderByDesc('starts_at')->limit(100)->get() : collect();
        $vouchers = \App\Models\Voucher::where('restaurant_id', $r->id)->whereRaw('(LOWER(buyer_email) = ? OR LOWER(recipient_email) = ?)', [$email, $email])->whereNotIn('status', ['pending_payment'])->orderByDesc('id')->limit(50)->get();
        $up = collect();
        $past = collect();
        foreach ($tables as $b) {
            $row = ['kind' => 'Table', 'when' => $b->starts_at, 'title' => 'Table for ' . $b->party, 'sub' => $b->starts_at->format('H:i'), 'status' => $b->status, 'url' => $b->manageUrl()];
            ($b->starts_at->gte($now->startOfDay()) && in_array($b->status, ['confirmed', 'pending', 'awaiting_payment'], true) ? $up : $past)->push($row);
        }
        foreach ($stays as $s) {
            $row = ['kind' => 'Stay', 'when' => $s->arrival, 'title' => ($s->type?->name ?? 'Room') . ', ' . $s->nightCount() . ' night' . ($s->nightCount() === 1 ? '' : 's'), 'sub' => $s->dates(), 'status' => $s->status, 'url' => $s->manageUrl(), 'stay' => $s];
            ($s->departure->gte($now->startOfDay()) && in_array($s->status, ['confirmed', 'checked_in', 'awaiting_payment'], true) ? $up : $past)->push($row);
        }
        foreach ($leisure as $a) {
            $row = ['kind' => Leisure::AREAS[$a->area][0] ?? 'Spa', 'when' => $a->starts_at, 'title' => $a->service?->name . ($a->people > 1 ? ' · ' . $a->people . ' people' : ''), 'sub' => $a->starts_at->format('H:i') . ($a->staff ? ' with ' . $a->staff->name : ''), 'status' => $a->status, 'url' => null, 'id' => $a->id, 'free' => $a->price_pence === 0];
            ($a->starts_at->gte($now) && in_array($a->status, ['booked', 'arrived'], true) ? $up : $past)->push($row);
        }
        return ['up' => $up->sortBy('when')->values(), 'past' => $past->sortByDesc('when')->values(), 'vouchers' => $vouchers];
    }

    public function home(Request $request, Restaurant $restaurant)
    {
        $g = $this->guard($request, $restaurant);
        return view('public.account.home', ['r' => $restaurant, 'g' => $g, 'tab' => 'home', 'm' => $g->membership(), 'pending' => $g->memberships()->where('status', 'pending')->with('plan')->first()] + $this->everything($restaurant, $g));
    }

    public function details(Request $request, Restaurant $restaurant)
    {
        $g = $this->guard($request, $restaurant);
        if ($request->isMethod('get')) {
            return view('public.account.details', ['r' => $restaurant, 'g' => $g, 'tab' => 'details']);
        }
        if ($request->input('form') === 'password') {
            $request->validate(['current' => 'required|string', 'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()]]);
            if (! Hash::check($request->input('current'), $g->password)) {
                throw ValidationException::withMessages(['current' => 'Your current password isn’t right.']);
            }
            $g->forceFill(['password' => Hash::make($request->input('password'))])->save();
            $this->signIn($request, $restaurant, $g);
            return back()->with('ok', 'Password changed.');
        }
        $d = $request->validate(['name' => 'required|string|max:120', 'phone' => 'nullable|string|max:40', 'address' => 'nullable|string|max:300', 'postcode' => 'nullable|string|max:20',
            'town' => 'nullable|string|max:80', 'birthday' => 'nullable|date', 'allergies' => 'nullable|string|max:500', 'marketing' => 'nullable|boolean']);
        $g->update(['name' => $d['name'], 'phone' => $d['phone'] ?? null, 'address' => $d['address'] ?? null, 'postcode' => $d['postcode'] ?? null, 'town' => $d['town'] ?? null,
            'birthday' => $d['birthday'] ?? null, 'allergies' => $d['allergies'] ?? null, 'marketing_opt_in' => $request->boolean('marketing')]);
        return back()->with('ok', 'Your details are saved.');
    }

    /** Their loyalty card: a QR code staff scan at the till, and what they've collected. */
    public function loyalty(Request $request, Restaurant $restaurant, \App\Services\Loyalty $loyalty)
    {
        $g = $this->guard($request, $restaurant);
        abort_unless($restaurant->allows('loyalty'), 404);
        $card = $loyalty->accountCard($restaurant, $g);
        return view('public.account.loyalty', ['r' => $restaurant, 'g' => $g, 'tab' => 'loyalty', 'card' => $card, 'x' => $loyalty->scheme($restaurant),
            'summary' => $loyalty->summary($restaurant), 'moves' => $card->moves()->limit(12)->get()]);
    }

    public function membership(Request $request, Restaurant $restaurant, Memberships $members)
    {
        $g = $this->guard($request, $restaurant);
        $this->members($restaurant);
        $m = $g->memberships()->whereIn('status', ['active', 'past_due', 'pending'])->with('plan', 'payments')->first();
        if ($request->query('paid') && $m && $m->stripe_session && $request->query('session_id') === $m->stripe_session && app(\App\Services\Payments::class)->enabled($restaurant)) {
            // Back from paying: check with Stripe straight away rather than waiting for the webhook.
            try {
                $members->markPaid(app(\App\Services\Payments::class)->stripe($restaurant)->checkout->sessions->retrieve($m->stripe_session));
                $m->refresh();
            } catch (\Throwable $e) {
                report($e);
            }
        }
        return view('public.account.membership', ['r' => $restaurant, 'g' => $g, 'tab' => 'membership', 'm' => $m,
            'history' => $g->memberships()->whereIn('status', ['lapsed', 'cancelled'])->with('plan')->get(),
            'plans' => $restaurant->membershipPlans()->where('active', true)->where('public', true)->get(),
            'online' => $restaurant->connect_ready && app(\App\Services\Payments::class)->enabled($restaurant)]);
    }

    public function join(Request $request, Restaurant $restaurant, MembershipPlan $plan, Memberships $members)
    {
        $g = $this->guard($request, $restaurant);
        $this->members($restaurant);
        abort_unless($plan->restaurant_id === $restaurant->id && $plan->active && $plan->public, 404);
        $pay = $request->input('pay') === 'link' ? 'link' : 'card';
        $members->join($restaurant, $g, $plan, $pay);
        return redirect()->route('public.account.membership.checkout', $restaurant);
    }

    /** Pay now: a pending membership's first payment, or renewing one that's paid by link. */
    public function pay(Request $request, Restaurant $restaurant, Memberships $members)
    {
        $g = $this->guard($request, $restaurant);
        $this->members($restaurant);
        $g->memberships()->whereIn('status', ['pending', 'active', 'past_due'])->firstOrFail();
        return redirect()->route('public.account.membership.checkout', $restaurant);
    }

    /** Paying for a membership on our own page, in the account's look; Stripe's own page if that can't be made. */
    public function membershipCheckout(Request $request, Restaurant $restaurant, Memberships $members)
    {
        $g = $this->guard($request, $restaurant);
        $this->members($restaurant);
        $m = $g->memberships()->whereIn('status', ['pending', 'active', 'past_due'])->with('plan')->firstOrFail();
        $back = route('public.account.membership', $restaurant);
        $el = $members->checkoutElements($m, $back);
        if (! $el || ! $el['secret'] || ! $el['pk']) {
            return redirect()->away($members->checkout($m, $back));
        }
        $D = \App\Support\DesignKit::resolve($restaurant, 'booking');
        return response()->view('public.account.membership-pay', ['r' => $restaurant, 'g' => $g, 'tab' => 'membership', 'm' => $m, 'el' => $el, 'ds' => $D['style']])
            ->header('X-Robots-Tag', 'noindex')->header('Referrer-Policy', 'no-referrer');
    }

    public function card(Request $request, Restaurant $restaurant, Memberships $members)
    {
        $g = $this->guard($request, $restaurant);
        $this->members($restaurant);
        $m = $g->membership() ?? abort(404);
        return redirect()->away($members->cardPortal($m, route('public.account.membership', $restaurant)));
    }

    public function cancel(Request $request, Restaurant $restaurant, Memberships $members)
    {
        $g = $this->guard($request, $restaurant);
        $this->members($restaurant);
        $m = $g->memberships()->whereIn('status', ['pending', 'active', 'past_due'])->firstOrFail();
        $members->cancel($m);
        return back()->with('ok', $m->fresh()->status === 'cancelled' ? 'Your membership is cancelled.' : 'Your membership won’t renew. You keep your benefits until ' . $m->renews_on->format(\App\Support\Region::fmt('j F Y')) . '.');
    }

    // ---- Members booking the spa, golf, courts… ------------------------

    public function book(Request $request, Restaurant $restaurant, SpaDiary $diary, Memberships $members)
    {
        $g = $this->guard($request, $restaurant);
        abort_unless($restaurant->allows('leisure'), 404);
        $m = $g->membership();
        $areas = Leisure::enabled($restaurant);
        $services = $restaurant->spaServices()->where('active', true)->whereIn('area', $areas)
            ->orderByRaw('FIELD(area, ' . implode(',', array_map(fn ($k) => "'" . $k . "'", $areas)) . ')')->orderBy('category')->orderBy('sort')->get()->filter(fn ($s) => ! $s->members_only || ($m && $m->plan->covers($s->area)))->values();
        $svc = $services->firstWhere('id', (int) $request->query('service')) ?? $services->first();
        $today = $restaurant->wallNow()->startOfDay();
        $ahead = $svc ? $members->bookAhead($restaurant, $m, $svc->area) : 14;
        $day = $today;
        try { $day = $request->query('day') ? CarbonImmutable::createFromFormat('!Y-m-d', $request->query('day'), 'UTC') : $today; } catch (\Throwable) {}
        $day = $day->lt($today) ? $today : ($day->gt($today->addDays($ahead)) ? $today->addDays($ahead) : $day);
        $people = $svc ? max(1, min((int) $svc->max_people, (int) $request->query('people', 1))) : 1;
        $slots = $svc ? $diary->slots($restaurant, $svc, $day->format('Y-m-d'), $people) : [];
        [$price, $why] = $svc ? $members->price($m, $svc, (int) $svc->price_pence) : [0, null];
        return view('public.account.book', ['r' => $restaurant, 'g' => $g, 'tab' => 'book', 'm' => $m, 'services' => $services, 'svc' => $svc, 'day' => $day, 'today' => $today,
            'ahead' => $ahead, 'people' => $people, 'slots' => $slots, 'price' => $price, 'why' => $why]);
    }

    public function doBook(Request $request, Restaurant $restaurant, SpaDiary $diary)
    {
        $g = $this->guard($request, $restaurant);
        $d = $request->validate(['service_id' => 'required|integer', 'start' => 'required|date_format:Y-m-d H:i', 'people' => 'nullable|integer|min:1|max:50', 'staff_id' => 'nullable|integer', 'notes' => 'nullable|string|max:500', 'medical' => 'nullable|string|max:500']);
        $s = $restaurant->spaServices()->where('active', true)->findOrFail((int) $d['service_id']);
        $m = $g->membership();
        $ahead = app(Memberships::class)->bookAhead($restaurant, $m, $s->area);
        $at = CarbonImmutable::createFromFormat('!Y-m-d H:i', $d['start'], 'UTC');
        if ($at->gt($restaurant->wallNow()->startOfDay()->addDays($ahead + 1))) {
            throw ValidationException::withMessages(['start' => 'You can book up to ' . $ahead . ' days ahead.']);
        }
        $ok = collect($diary->slots($restaurant, $s, $at->format('Y-m-d'), (int) ($d['people'] ?? 1)))->firstWhere('time', $at->format('H:i'));
        if (! $ok) {
            throw ValidationException::withMessages(['start' => 'Sorry, that time has just gone. Please pick another.']);
        }
        $staff = $s->needs === 'facility' ? null : (collect($ok['staff'])->firstWhere('id', (int) ($d['staff_id'] ?? 0)) ?? $ok['staff'][0] ?? null);
        $a = $diary->book($restaurant, $s, ['start' => $d['start'], 'staff_id' => $staff['id'] ?? null, 'people' => $d['people'] ?? 1, 'name' => $g->name, 'email' => $g->email, 'phone' => $g->phone,
            'guest_id' => $g->id, 'notes' => $d['notes'] ?? null, 'medical' => $d['medical'] ?? null], null, 'online');
        return redirect()->route('public.account', $restaurant)->with('ok', $s->name . ' booked for ' . $a->starts_at->format(\App\Support\Region::fmt('l j F')) . ' at ' . $a->starts_at->format('H:i') . '.' . ($a->price_pence ? ' Pay when you arrive.' : ''));
    }

    public function cancelBooking(Request $request, Restaurant $restaurant, int $appointment, SpaDiary $diary)
    {
        $g = $this->guard($request, $restaurant);
        $a = \App\Models\SpaAppointment::where('restaurant_id', $restaurant->id)->where(fn ($q) => $q->where('guest_id', $g->id)->orWhereRaw('LOWER(email) = ?', [strtolower((string) $g->email)]))->findOrFail($appointment);
        $hours = (int) ($restaurant->setting('leisure_cancel_hours') ?? 24);
        if ($a->status !== 'booked' || $a->starts_at->lt($restaurant->wallNow()->addHours($hours))) {
            throw ValidationException::withMessages(['cancel' => 'This can’t be cancelled online now. Please call us.']);
        }
        $diary->status($a, 'cancelled');
        return back()->with('ok', 'Cancelled.');
    }
}
