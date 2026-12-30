{{--
  The customer's account on the website itself, in the site's own look. Signed out: sign in, or create an account
  (and on a demo, look round a made-up one). Signed in: a menu down the side (bookings, orders, addresses, details,
  sign out) and the chosen page beside it. Every form posts to this page, so they stay on the website.
--}}
@php
  $acTab = in_array(request('tab'), ['orders', 'addresses', 'details'], true) ? request('tab') : 'home';
  $acD = app(\App\Http\Controllers\Public\AccountController::class)->sitePage(request(), $r, $acTab);
  $acG = $acD['g'];
  $acUrl = $bookingUrl('account') ?? '#';
  $acTo = fn (string $t) => $acUrl . ($t === 'home' ? '' : '?tab=' . $t);
  $acPost = $preview ? '#' : ($demo ? route('site.template.post', [$demo, 'account']) : \App\Support\SiteBuilder::pageUrl($r, $page['slug'], $onHost));
  $acMoney = fn ($p) => \App\Models\Booking::money((int) $p);
  $acDemo = $demo || \App\Support\DemoReset::has($r) || $r->setting('stripe_test');
  $acFirst = $acG ? \Illuminate\Support\Str::before(trim((string) $acG->name) . ' ', ' ') : '';
  $acOrderGo = $bookingUrl('order') ? $bookingUrl('order') . '?checkout=1' : null;
  // The template demos: examples to show what a customer sees (nothing here is booked or saved).
  $acSample = [];
  if ($demo && $acG && $acTab === 'home' && ! $acD['up']->count() && ! $acD['past']->count()) {
      $acSv = $r->spaServices()->where('active', true)->orderBy('id')->limit(3)->get();
      $acNow = \Carbon\CarbonImmutable::now();
      foreach ($acSv as $n => $sv) {
          $acSample[] = ['kind' => $n === 2 ? 'past' : 'up', 'when' => $n === 2 ? $acNow->subWeeks(5)->setTime(10, 30) : $acNow->addDays(6 + $n * 9)->setTime(11 + $n, 0), 'title' => $sv->name, 'sub' => ($n === 2 ? '10:30' : (11 + $n) . ':00')];
      }
      if (\App\Support\SiteBuilder::has($r, 'stays') && ($st = \App\Support\SiteBuilder::stayTypes($r)->first())) {
          $acSample[] = ['kind' => 'up', 'when' => $acNow->addDays(20), 'title' => $st->name . ', ' . __('2 nights'), 'sub' => $acNow->addDays(20)->format('j M') . ' – ' . $acNow->addDays(22)->format('j M')];
      }
  }
  // A made-up stay for the demos, to show the booking card (dates, deposit paid, balance and payments).
  $acSampleStay = null;
  if ($demo && $acG && $acTab === 'home' && ! $acD['up']->count() && \App\Support\SiteBuilder::has($r, 'stays') && ($st = \App\Support\SiteBuilder::stayTypes($r)->where('price_pence', '>', 0)->first())) {
      $acA = \Carbon\CarbonImmutable::now()->addDays(46)->startOfDay(); $acN = 4; $acTot = (int) $st->price_pence * $acN + 4500;
      $acSampleStay = new \App\Models\Stay(['arrival' => $acA, 'departure' => $acA->addDays($acN), 'adults' => 2, 'children' => 1, 'status' => 'confirmed', 'pay_mode' => 'deposit',
          'total_pence' => $acTot, 'deposit_pence' => (int) round($acTot * 0.3), 'balance_due_on' => $acA->subWeeks(6)->max(\Carbon\CarbonImmutable::now()->addDays(14)), 'ref' => 'FD' . strtoupper(substr(md5((string) $acG->id), 0, 5)), 'damage_pence' => (int) ($st->damage_pence ?: 15000), 'damage_status' => 'due']);
      $acSampleStay->setRelation('type', $st); $acSampleStay->setRelation('restaurant', $r);
      $acSampleStay->setRelation('charges', collect([
          new \App\Models\StayCharge(['kind' => 'payment', 'description' => 'Deposit', 'amount_pence' => (int) round($acTot * 0.3), 'method' => 'stripe', 'created_at' => \Carbon\CarbonImmutable::now()->subDays(12)]),
          new \App\Models\StayCharge(['kind' => 'payment', 'description' => 'Part payment', 'amount_pence' => 20000, 'method' => 'stripe', 'created_at' => \Carbon\CarbonImmutable::now()->subDays(3)]),
      ]));
  }
  $acSampleOrder = $demo && $acG && $acTab === 'orders' && ! $acD['orders']->count()
      ? \App\Models\MenuItem::whereIn('menu_section_id', \App\Models\MenuSection::whereIn('menu_id', $r->menus()->where('visible', true)->pluck('id'))->pluck('id'))->whereNotNull('price_pence')->orderBy('id')->limit(2)->get()
      : collect();
@endphp
<div class="ac">
  @if (session('ok'))<p class="mform-ok ac-flash" role="status">{{ session('ok') }}</p>@endif
  @if ($errors->any())<p class="mform-err ac-flash" role="alert">{{ $errors->first() }}</p>@endif

  @if (! $acG)
    @if ($acDemo)
      <div class="ac-demo">
        <p><b>{{ __('This is a demo.') }}</b> {{ __('Look round a customer account without signing up.') }}</p>
        <form method="post" action="{{ $acPost }}">@csrf<input type="hidden" name="acc" value="demo"><button class="btn" type="submit">{{ __('Look round a demo account') }}</button></form>
      </div>
    @endif
    <div class="ac-two">
      <section class="ac-card">
        <h3>{{ __('Sign in') }}</h3>
        <p class="ac-muted">{{ __('See your bookings and orders, and check out faster with your saved addresses.') }}</p>
        <form class="mform" method="post" action="{{ $acPost }}">@csrf<input type="hidden" name="acc" value="login">
          <label><span>{{ __('Email') }}</span><input type="email" name="email" value="{{ old('acc') === 'login' ? old('email') : '' }}" required maxlength="190" autocomplete="email"></label>
          <label><span>{{ __('Password') }}</span><input type="password" name="password" required maxlength="200" autocomplete="current-password"></label>
          <button class="btn" type="submit">{{ __('Sign in') }}</button>
          <a class="ac-small" href="{{ route('public.account.forgot', $r) }}">{{ __('Forgotten your password?') }}</a>
        </form>
      </section>
      <section class="ac-card" id="join">
        <h3>{{ __('New here?') }}</h3>
        <p class="ac-muted">{{ __('Create an account with the email you booked or ordered with, and everything will be waiting.') }}</p>
        <form class="mform" method="post" action="{{ $acPost }}">@csrf<input type="hidden" name="acc" value="join">
          <label><span>{{ __('Your name') }}</span><input name="name" value="{{ old('acc') === 'join' ? old('name') : '' }}" required maxlength="120" autocomplete="name"></label>
          <div class="mform-row">
            <label><span>{{ __('Email') }}</span><input type="email" name="email" value="{{ old('acc') === 'join' ? old('email') : '' }}" required maxlength="190" autocomplete="email"></label>
            <label><span>{{ __('Mobile (optional)') }}</span><input type="tel" name="phone" value="{{ old('acc') === 'join' ? old('phone') : '' }}" maxlength="40" autocomplete="tel"></label>
          </div>
          <div class="mform-row">
            <label><span>{{ __('Choose a password') }}</span><input type="password" name="password" required autocomplete="new-password"></label>
            <label><span>{{ __('Type it again') }}</span><input type="password" name="password_confirmation" required autocomplete="new-password"></label>
          </div>
          <p class="ac-small ac-muted">{{ __('8 or more characters, with letters and numbers.') }}</p>
          <label class="mform-check"><input type="checkbox" name="marketing" value="1"> <span>{{ __('Send me news and offers from :v1', ['v1' => $r->name]) }}</span></label>
          <button class="btn" type="submit">{{ __('Create my account') }}</button>
        </form>
      </section>
    </div>
  @else
    <div class="ac-grid">
      <aside class="ac-side">
        <p class="ac-hello">{{ __('Hello, :v1', ['v1' => $acFirst]) }}</p>
        <p class="ac-muted ac-mail">{{ $acG->email }}</p>
        <nav>
          <a href="{{ $acTo('home') }}" @class(['on' => $acTab === 'home'])>{{ __('Bookings') }}</a>
          <a href="{{ $acTo('orders') }}" @class(['on' => $acTab === 'orders'])>{{ __('Orders') }}</a>
          <a href="{{ $acTo('addresses') }}" @class(['on' => $acTab === 'addresses'])>{{ __('Addresses') }}</a>
          <a href="{{ $acTo('details') }}" @class(['on' => $acTab === 'details'])>{{ __('Your details') }}</a>
        </nav>
        <form method="post" action="{{ $acPost }}">@csrf<input type="hidden" name="acc" value="logout"><button class="ac-out" type="submit">{{ __('Sign out') }}</button></form>
      </aside>
      <div class="ac-main">
        @if ($acTab === 'home')
          @if (! empty($acD['m']))
            <div class="ac-card ac-member"><span class="ac-muted">{{ __(':v1 member', ['v1' => $acD['m']->plan->name]) }}</span><b>{{ $acG->name }}</b><span class="ac-muted">{{ __('No. :v1', ['v1' => $acD['m']->number]) }}</span></div>
          @endif
          <h3 class="ac-h">{{ __('Coming up') }}</h3>
          @forelse ($acD['up'] as $x)
            @if (! empty($x['stay']))
              @include('site.partials.nstaycard', ['sc' => $x['stay'], 'scSample' => false])
              @continue
            @endif
            <div class="ac-row">
              <span class="ac-date"><b>{{ $x['when']->format('j') }}</b><small>{{ $x['when']->format('M') }}</small></span>
              <span class="ac-what"><small>{{ __($x['kind']) }}</small><b>{{ $x['title'] }}</b><span>{{ $x['when']->translatedFormat('l') }}{{ $x['sub'] ? ' · ' . $x['sub'] : '' }}</span></span>
              @if ($x['url'])<a class="btn line ac-btn" href="{{ $x['url'] }}">{{ __('View or change') }}</a>@endif
            </div>
          @empty
            @if ($acSample)
              @if ($acSampleStay)@include('site.partials.nstaycard', ['sc' => $acSampleStay, 'scSample' => true])@endif
              @foreach (collect($acSample)->where('kind', 'up')->reject(fn ($x) => $acSampleStay && str_contains($x['title'], ',')) as $x)
                <div class="ac-row">
                  <span class="ac-date"><b>{{ $x['when']->format('j') }}</b><small>{{ $x['when']->format('M') }}</small></span>
                  <span class="ac-what"><small>{{ \App\Support\SiteBuilder::has($r, 'stays') && str_contains($x['title'], ',') ? __('Stay') : __('Appointment') }}</small><b>{{ $x['title'] }}</b><span>{{ $x['when']->translatedFormat('l') }} · {{ $x['sub'] }}</span></span>
                  <span class="btn line ac-btn">{{ __('View or change') }}</span>
                </div>
              @endforeach
              @foreach (collect($acSample)->where('kind', 'past') as $x)
                @once<h3 class="ac-h">{{ __('Before') }}</h3>@endonce
                <div class="ac-row ac-past">
                  <span class="ac-date"><b>{{ $x['when']->format('j') }}</b><small>{{ $x['when']->format('M y') }}</small></span>
                  <span class="ac-what"><small>{{ __('Appointment') }}</small><b>{{ $x['title'] }}</b><span>{{ $x['sub'] }}</span></span>
                </div>
              @endforeach
              <p class="ac-small ac-muted ac-note">{{ __('Examples for this demo: a customer sees their own bookings here.') }}</p>
            @else
            <p class="ac-empty">{{ __('Nothing booked yet.') }} @if ($u = $bookingUrl('spa') ?? $bookingUrl('stay') ?? $bookingUrl('book'))<a href="{{ $u }}">{{ __('Book now') }}</a>@endif</p>
            @endif
          @endforelse
          @if ($acD['past']->count())
            <h3 class="ac-h">{{ __('Before') }}</h3>
            @foreach ($acD['past']->take(10) as $x)
              <div class="ac-row ac-past">
                <span class="ac-date"><b>{{ $x['when']->format('j') }}</b><small>{{ $x['when']->format('M y') }}</small></span>
                <span class="ac-what"><small>{{ __($x['kind']) }}</small><b>{{ $x['title'] }}</b><span>{{ $x['sub'] }}</span></span>
              </div>
            @endforeach
          @endif
          @if ($acD['vouchers']->count())
            <h3 class="ac-h">{{ __('Gift vouchers') }}</h3>
            @foreach ($acD['vouchers'] as $v)
              <div class="ac-row"><span class="ac-what"><b>{{ $v->label() }}</b><span>{{ __(':v1 · :v2 left · code :v3', ['v1' => ucfirst($v->status), 'v2' => $acMoney($v->balance_pence), 'v3' => $v->code]) }}</span></span><a class="btn line ac-btn" href="{{ $v->url() }}">{{ __('Open') }}</a></div>
            @endforeach
          @endif
          @if ($r->allows('loyalty') || $r->allows('members'))
            <p class="ac-small ac-links">@if ($r->allows('loyalty'))<a href="{{ route('public.account.loyalty', $r) }}">{{ __('Your loyalty card') }}</a>@endif @if ($r->allows('members'))<a href="{{ route('public.account.membership', $r) }}">{{ __('Membership') }}</a>@endif</p>
          @endif

        @elseif ($acTab === 'orders')
          <h3 class="ac-h">{{ __('Your orders') }}</h3>
          @forelse ($acD['orders'] as $o)
            @php $acLines = $o->status !== 'cancelled' && $acOrderGo ? app(\App\Http\Controllers\Public\AccountController::class)->againLines($r, $o) : []; @endphp
            <div class="ac-card ac-order">
              <div class="ac-order-top">
                <div><b>{{ __('Order #:v1', ['v1' => $o->number]) }}</b><span class="ac-muted"> · {{ ($o->placed_at ?? $o->created_at)->translatedFormat('j M Y') }} · {{ $o->type === 'post' ? ($o->dispatched_at ? __('Sent') : __('To be posted')) : $o->statusLabel() }}</span></div>
                <b>{{ $acMoney($o->total_pence) }}</b>
              </div>
              <p class="ac-items">{{ $o->items->map(fn ($i) => $i->qty . ' × ' . $i->name)->implode(', ') }}</p>
              @if ($o->type === 'post' || $o->type === 'delivery')<p class="ac-small ac-muted">{{ $o->type === 'post' ? __('Sent to') : __('Delivered to') }} {{ implode(', ', array_filter([$o->address, $o->town, $o->postcode])) }}</p>@endif
              <div class="ac-acts">
                <a class="btn line ac-btn" href="{{ $o->url() }}">{{ __('See the order') }}</a>
                @if ($acLines)<button class="btn ac-btn" type="button" data-again="{{ json_encode($acLines) }}" data-go="{{ $acOrderGo }}">{{ __('Order again') }}</button>@endif
              </div>
            </div>
          @empty
            @if ($acSampleOrder->count())
              <div class="ac-card ac-order">
                <div class="ac-order-top">
                  <div><b>{{ __('Order #:v1', ['v1' => 1042]) }}</b><span class="ac-muted"> · {{ now()->subDays(12)->translatedFormat('j M Y') }} · {{ __('Collected') }}</span></div>
                  <b>{{ $acMoney($acSampleOrder->sum('price_pence')) }}</b>
                </div>
                <p class="ac-items">{{ $acSampleOrder->map(fn ($i) => '1 × ' . $i->name)->implode(', ') }}</p>
                <div class="ac-acts">
                  <span class="btn line ac-btn">{{ __('See the order') }}</span>
                  @if ($acOrderGo)<button class="btn ac-btn" type="button" data-again="{{ json_encode($acSampleOrder->map(fn ($i) => ['id' => $i->id, 'name' => $i->name, 'unit' => (int) $i->price_pence, 'qty' => 1, 'opts' => [], 'labels' => [], 'notes' => ''])->values()) }}" data-go="{{ $acOrderGo }}">{{ __('Order again') }}</button>@endif
                </div>
              </div>
              <p class="ac-small ac-muted ac-note">{{ __('An example for this demo: a customer sees their own orders here, and can order them again.') }}</p>
            @else
            <p class="ac-empty">{{ __('No orders yet. Anything you order online with :v1 shows here.', ['v1' => $acG->email]) }} @if ($u = $bookingUrl('shop') ?? $bookingUrl('order'))<a href="{{ $u }}">{{ $bookingUrl('shop') ? __('Visit the shop') : __('Order online') }}</a>@endif</p>
            @endif
          @endforelse

        @elseif ($acTab === 'addresses')
          @php $acE = $acD['edit']; $acOld = fn ($k, $v = '') => old($k, $acE?->{$k} ?? $v); @endphp
          <h3 class="ac-h">{{ __('Your addresses') }}</h3>
          @if ($acD['list']->count())
            <div class="ac-addrs">
              @foreach ($acD['list'] as $a)
                <div class="ac-card ac-addr">
                  <b>{{ $a->label ?: $a->name }}</b>@if ($a->is_default) <span class="ac-pill">{{ __('Usual address') }}</span>@endif
                  <p class="ac-muted">@if ($a->label){{ $a->name }}<br>@endif{{ $a->address }}<br>{{ $a->town }}@if ($a->county), {{ $a->county }}@endif<br>{{ $a->postcode }}@if ($a->phone)<br>{{ $a->phone }}@endif</p>
                  <div class="ac-acts">
                    <a class="btn line ac-btn" href="{{ $acTo('addresses') }}&amp;edit={{ $a->id }}#ac-addr-form">{{ __('Edit') }}</a>
                    <form method="post" action="{{ $acPost }}">@csrf<input type="hidden" name="acc" value="address_delete"><input type="hidden" name="address_id" value="{{ $a->id }}"><button class="btn line ac-btn" type="submit">{{ __('Remove') }}</button></form>
                  </div>
                </div>
              @endforeach
            </div>
          @else
            <p class="ac-empty">{{ __('No saved addresses yet. Add one below and it’s ready to pick when you check out.') }}</p>
          @endif
          <h3 class="ac-h" id="ac-addr-form">{{ $acE ? __('Change this address') : __('Add an address') }}</h3>
          <form class="mform ac-form" method="post" action="{{ $acPost }}">@csrf<input type="hidden" name="acc" value="address">@if ($acE)<input type="hidden" name="address_id" value="{{ $acE->id }}">@endif
            <div class="mform-row">
              <label><span>{{ __('First name') }}</span><input name="first_name" maxlength="60" required value="{{ $acOld('first_name', $acD['list']->count() ? '' : $acFirst) }}"></label>
              <label><span>{{ __('Surname') }}</span><input name="last_name" maxlength="60" required value="{{ $acOld('last_name', $acD['list']->count() ? '' : trim(\Illuminate\Support\Str::after((string) $acG->name, ' '))) }}"></label>
            </div>
            <div class="mform-row">
              <label><span>{{ __('House number or name') }}</span><input name="line1" maxlength="100" required value="{{ $acOld('line1') }}"></label>
              <label><span>{{ __('Street') }}</span><input name="line2" maxlength="100" required value="{{ $acOld('line2') }}"></label>
            </div>
            <div class="mform-row">
              <label><span>{{ __('Town or city') }}</span><input name="town" maxlength="80" required value="{{ $acOld('town') }}"></label>
              <label><span>{{ __('County (optional)') }}</span><input name="county" maxlength="60" value="{{ $acOld('county') }}"></label>
            </div>
            <div class="mform-row">
              <label><span>{{ __('Postcode') }}</span><input name="postcode" maxlength="12" required value="{{ $acOld('postcode') }}"></label>
              <label><span>{{ __('Phone (optional)') }}</span><input type="tel" name="phone" maxlength="40" value="{{ $acOld('phone') }}"></label>
            </div>
            <label><span>{{ __('A name for it (optional), like Home or Mum’s') }}</span><input name="label" maxlength="40" value="{{ $acOld('label') }}"></label>
            <label class="mform-check"><input type="checkbox" name="is_default" value="1" @checked($acE?->is_default)> <span>{{ __('Make this my usual address') }}</span></label>
            <div class="ac-acts"><button class="btn" type="submit">{{ __('Save address') }}</button>@if ($acE)<a class="btn line" href="{{ $acTo('addresses') }}">{{ __('Cancel') }}</a>@endif</div>
          </form>

        @else
          <h3 class="ac-h">{{ __('Your details') }}</h3>
          <form class="mform ac-form" method="post" action="{{ $acPost }}">@csrf<input type="hidden" name="acc" value="details">
            <div class="mform-row">
              <label><span>{{ __('Name') }}</span><input name="name" maxlength="120" required value="{{ old('name', $acG->name) }}"></label>
              <label><span>{{ __('Email') }}</span><input value="{{ $acG->email }}" disabled></label>
            </div>
            <div class="mform-row">
              <label><span>{{ __('Mobile') }}</span><input type="tel" name="phone" maxlength="40" value="{{ old('phone', $acG->phone) }}"></label>
              <label><span>{{ __('Birthday (optional)') }}</span><input type="date" name="birthday" value="{{ $acG->birthday?->format('Y-m-d') }}"></label>
            </div>
            <label><span>{{ __('Address') }}</span><input name="address" maxlength="300" value="{{ old('address', $acG->address) }}"></label>
            <div class="mform-row">
              <label><span>{{ __('Town') }}</span><input name="town" maxlength="80" value="{{ old('town', $acG->town) }}"></label>
              <label><span>{{ __('Postcode') }}</span><input name="postcode" maxlength="20" value="{{ old('postcode', $acG->postcode) }}"></label>
            </div>
            <label><span>{{ __('Allergies or anything we should know') }}</span><input name="allergies" maxlength="500" value="{{ old('allergies', $acG->allergies) }}"></label>
            <label class="mform-check"><input type="checkbox" name="marketing" value="1" @checked($acG->marketing_opt_in)> <span>{{ __('Send me news and offers') }}</span></label>
            <p class="ac-small ac-muted">{{ __('To change your email, please get in touch.') }}</p>
            <button class="btn" type="submit">{{ __('Save my details') }}</button>
          </form>
          <h3 class="ac-h">{{ __('Change your password') }}</h3>
          <form class="mform ac-form" method="post" action="{{ $acPost }}">@csrf<input type="hidden" name="acc" value="password">
            <label><span>{{ __('Your current password') }}</span><input type="password" name="current" required autocomplete="current-password"></label>
            <div class="mform-row">
              <label><span>{{ __('New password') }}</span><input type="password" name="password" required autocomplete="new-password"></label>
              <label><span>{{ __('Type it again') }}</span><input type="password" name="password_confirmation" required autocomplete="new-password"></label>
            </div>
            <button class="btn line" type="submit">{{ __('Change password') }}</button>
          </form>
        @endif
      </div>
    </div>
  @endif
</div>
<style>
.ac { text-align: left; }
.ac-flash { margin: 0 0 22px; }
.ac-muted { color: var(--muted); }
.ac-small { font-size: 14px; }
.ac-card { background: var(--surface); border: 1px solid var(--line); border-radius: var(--r); padding: 26px 28px; }
.ac-card h3 { font-size: 26px; margin: 0 0 6px; }
.ac-card .mform { margin-top: 18px; max-width: none; }
.ac-card .mform input { background: var(--bg); }
.ac-note { margin-top: 14px; }
.ac-two { display: grid; grid-template-columns: 1fr 1.25fr; gap: 28px; align-items: start; }
.ac-demo { display: flex; flex-wrap: wrap; gap: 14px 24px; align-items: center; justify-content: space-between; padding: 18px 24px; margin-bottom: 28px; border: 1px dashed var(--accent); border-radius: var(--r); }
.ac-demo p { margin: 0; }
.ac-grid { display: grid; grid-template-columns: 240px 1fr; gap: 48px; align-items: start; }
.ac-side { position: sticky; top: 96px; }
.ac-hello { font-family: var(--head); font-size: 26px; margin: 0; line-height: 1.2; }
.ac-mail { font-size: 14px; margin: 4px 0 18px; overflow-wrap: anywhere; }
.ac-side nav { display: grid; border-top: 1px solid var(--line); }
.ac-side nav a { padding: 13px 2px; border-bottom: 1px solid var(--line); text-decoration: none; font-size: 15.5px; }
.ac-side nav a.on { color: var(--accent); font-weight: 600; }
.ac-side nav a:hover { color: var(--accent); }
.ac-out { margin-top: 14px; background: none; border: 0; padding: 0; font: inherit; font-size: 14.5px; color: var(--muted); cursor: pointer; text-decoration: underline; }
.ac-main { min-width: 0; }
.ac-h { font-size: 24px; margin: 0 0 16px; }
.ac-main .ac-h:not(:first-child) { margin-top: 40px; }
.ac-row { display: flex; align-items: center; gap: 18px; padding: 16px 0; border-bottom: 1px solid var(--line); }
.ac-row:first-of-type { border-top: 1px solid var(--line); }
.ac-date { flex: 0 0 56px; height: 60px; display: grid; place-content: center; text-align: center; background: var(--surface); border-radius: min(var(--r), 10px); line-height: 1.1; }
.ac-date b { font-family: var(--head); font-size: 22px; }
.ac-date small { font-size: 12px; color: var(--muted); text-transform: uppercase; letter-spacing: .06em; }
.ac-what { flex: 1; display: grid; gap: 2px; min-width: 0; }
.ac-what small { font-size: 12px; text-transform: uppercase; letter-spacing: .08em; color: var(--accent); }
.ac-what span { font-size: 14.5px; color: var(--muted); }
.ac-past { opacity: .75; }
.ac .ac-btn { padding: 9px 16px; font-size: 13.5px; cursor: pointer; }
.ac-empty { color: var(--muted); padding: 18px 0; border-top: 1px solid var(--line); border-bottom: 1px solid var(--line); }
.ac-empty a, .ac-links a { color: var(--accent); }
.ac-links { margin-top: 28px; display: flex; gap: 18px; }
.ac-member { display: grid; gap: 2px; margin-bottom: 32px; }
.ac-order { margin-bottom: 14px; padding: 20px 24px; }
.ac-order-top { display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
.ac-items { margin: 8px 0 4px; font-size: 15px; }
.ac-acts { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 14px; align-items: center; }
.ac-acts form { margin: 0; }
.ac-addrs { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 16px; }
.ac-addr { padding: 20px 22px; }
.ac-addr p { margin: 8px 0 0; font-size: 14.5px; }
.ac-pill { display: inline-block; margin-left: 6px; padding: 2px 9px; border-radius: 99px; background: var(--accent); color: var(--on-accent); font-size: 11.5px; vertical-align: 2px; }
.ac-form { max-width: 720px; }
.mform-check { display: flex !important; gap: 10px; align-items: flex-start; grid-template-columns: none; }
.mform-check input { width: auto !important; margin-top: 4px; }
@media (max-width: 900px) { .ac-two, .ac-grid { grid-template-columns: 1fr; gap: 28px; } .ac-side { position: static; } .ac-card { padding: 22px 20px; } }
</style>
<script>
(function () {
  document.querySelectorAll('[data-again]').forEach(function (b) {
    b.addEventListener('click', function () {
      var key = 'bs-site-cart-{{ $r->id }}', lines = [], add = JSON.parse(b.dataset.again);
      try { lines = JSON.parse(localStorage.getItem(key) || '[]'); } catch (e) {} if (!Array.isArray(lines)) lines = [];
      add.forEach(function (n) { var s = lines.find(function (l) { return l.id === n.id && JSON.stringify(l.opts || []) === JSON.stringify(n.opts || []); }); if (s) { s.qty = Math.min(50, s.qty + n.qty); } else { lines.push(n); } });
      try { localStorage.setItem(key, JSON.stringify(lines)); } catch (e) {}
      location.href = b.dataset.go;
    });
  });
})();
</script>
