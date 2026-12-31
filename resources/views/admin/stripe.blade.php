@extends('layouts.bare')
@section('title', 'Stripe set-up')
@section('content')
<div style="max-width:860px;margin:30px auto;padding:0 20px">
  <div class="row" style="justify-content:space-between;margin-bottom:18px"><a class="brand" href="{{ route('admin.index') }}">@include('partials.logo') Stripe set-up</a><a class="btn btn-ghost" href="{{ route('admin.index') }}">Back to admin</a></div>
  @include('partials.flash')
  @if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
  @if ($account)<div class="notice notice-ok">Connected to Stripe account “{{ $account }}”.</div>@endif

  <div class="card">
    <h2>1. Your Stripe keys</h2>
    <p>In Stripe, open <b>Developers → API keys</b>. Copy the publishable key and the secret key and paste them here. Start with your <b>test</b> keys; swap in live keys when you’re ready to take real payments. Keys are stored encrypted and never shown again.</p>
    <p>Status: @if ($mode)<span class="badge badge-{{ $mode === 'live' ? 'seated' : 'pending' }}">{{ $mode === 'live' ? 'Live mode' : 'Test mode' }}</span> secret key {{ $skHint }}@else <span class="badge badge-cancelled">Not connected</span>@endif</p>
    <form method="post" action="{{ route('admin.stripe.keys') }}" autocomplete="off">@csrf
      <label class="field"><span>Publishable key</span><input name="stripe_key" value="{{ old('stripe_key', $pk) }}" placeholder="pk_test_…" spellcheck="false"></label>
      <label class="field"><span>Secret key <small>(leave blank to keep the saved one)</small></span><input type="password" name="stripe_secret" placeholder="{{ $skHint ? 'Saved ' . $skHint : 'sk_test_…' }}" autocomplete="new-password" spellcheck="false"></label>
      <button class="btn btn-primary">Save keys</button>
    </form>
  </div>

  <div class="card">
    <h2>2. Plans and prices</h2>
    <p>BookSuite can create its three plans in your Stripe account for you, with monthly and yearly prices in pounds (excluding VAT).</p>
    <table class="dtable">
      <thead><tr><th>Plan</th><th>Billing</th><th>Price</th><th>Stripe price</th></tr></thead>
      @foreach ($prices as $p)
        <tr><td>{{ $p['plan'] }}</td><td>{{ $p['interval'] === 'month' ? 'Monthly' : 'Yearly' }}</td><td>£{{ $p['amount'] }}</td><td>@if ($p['id'])<code>{{ $p['id'] }}</code>@else<span class="muted">Not set</span>@endif</td></tr>
      @endforeach
      @php $adP = \App\Support\Addons::prices(); $adIds = collect($adP)->sum(fn ($p) => (int) ! empty($p['month']) + (int) ! empty($p['year']));
        // The website's own price (£20): made again when the one in Stripe was made at the usual add-on price.
        $webStale = ! empty($adP['website']['month']) && (int) ($adP['website']['month_gbp'] ?? config('booksuite.addons.month')) !== \App\Support\Addons::each('website');
        $adWant = (count(\App\Support\Modules::LIST) - count(\App\Support\Addons::included()) + 1) * 2; @endphp
      <tr><td>Add-on modules</td><td>Monthly / yearly</td><td>£{{ config('booksuite.addons.month') }} / £{{ config('booksuite.addons.year') }} each (Website £{{ \App\Support\Addons::each('website') }} / £{{ \App\Support\Addons::each('website', 'year') }}), all £{{ config('booksuite.addons.all_month') }} / £{{ config('booksuite.addons.all_year') }}</td><td>@if ($webStale)<span style="color:#9a5b16">Website price to update: press Create plans in Stripe</span>@elseif ($adIds >= $adWant)<span style="color:#3f6b52">All {{ $adIds }} set</span>@elseif ($adIds){{ $adIds }} of {{ $adWant }} set @else<span class="muted">Not set</span>@endif</td></tr>
      @php $vpp = \App\Support\Addons::venuePrices(); @endphp
      <tr><td>Pro extra venue</td><td>Monthly / yearly</td><td>£{{ config('booksuite.extra_venue.month') }} / £{{ config('booksuite.extra_venue.year') }} each</td><td>@if (! empty($vpp['month']) && ! empty($vpp['year']))<code>{{ $vpp['month'] }}</code>@else<span class="muted">Not set</span>@endif</td></tr>
      <tr><td>Pro setup</td><td>One-off</td><td>£{{ config('booksuite.setup.pro.price') }}</td><td>@if (config('booksuite.setup_price'))<code>{{ config('booksuite.setup_price') }}</code>@else<span class="muted">Not set</span>@endif</td></tr>
    </table>
    <form method="post" action="{{ route('admin.stripe.products') }}" style="margin-top:14px">@csrf<button class="btn btn-primary" @disabled(! $mode)>Create plans in Stripe</button></form>
  </div>

  <div class="card">
    <h2>3. Demo payments (test mode)</h2>
    <p>Demo businesses take <b>test</b> payments while every other business stays on the keys above. In your Stripe test account (or sandbox), open <b>Developers → API keys</b> and paste the test keys here. Sales staff can then pay with the test card <code>4242 4242 4242 4242</code>, any future date and any 3 digits.</p>
    <p>Status: @if ($testSkHint)<span class="badge badge-pending">Test keys saved</span> secret key {{ $testSkHint }}@else<span class="badge badge-cancelled">Not set</span>@endif</p>
    <form method="post" action="{{ route('admin.stripe.test') }}" autocomplete="off">@csrf
      <label class="field"><span>Test publishable key</span><input name="stripe_test_key" value="{{ old('stripe_test_key', $testPk) }}" placeholder="pk_test_…" spellcheck="false"></label>
      <label class="field"><span>Test secret key <small>(leave blank to keep the saved one)</small></span><input type="password" name="stripe_test_secret" placeholder="{{ $testSkHint ? 'Saved ' . $testSkHint : 'sk_test_…' }}" autocomplete="new-password" spellcheck="false"></label>
      <button class="btn btn-primary">Save test keys</button>
    </form>
    @if ($demos->isNotEmpty())<p class="muted" style="font-size:13px;margin:12px 0 0">Demo businesses: {{ $demos->pluck('name')->implode(', ') }}.</p>@endif
    @if ($demoAccount)<p class="muted" style="font-size:13px;margin:6px 0 0">Shared demo Stripe account: <code>{{ $demoAccount }}</code>. Demos and test properties use it unless they connect their own. Mark businesses as demo or test from <a href="{{ route('admin.index') }}">All businesses</a>.</p>@endif
  </div>

  <div class="card">
    <h2>4. Venues’ own Stripe accounts (Connect)</h2>
    <p>Each business takes payments into <b>its own</b> Stripe account: one it already has, or a new one made through BookSuite. The money, Stripe’s fees, refunds and disputes are all on the business’s account.</p>
    <ol style="line-height:1.7">
      <li>In Stripe, open <b>Connect</b> and click <b>Get started</b> once (choose the “platform” option), in test and in live.</li>
      <li>Open <b>Settings → Connect → Onboarding options → OAuth</b>, turn on OAuth, and add this redirect address: <code>{{ $oauthUrl }}</code></li>
      <li>Copy the <b>client ID</b> (it starts <code>ca_</code>) from the same page, for test and for live, into the boxes below.</li>
    </ol>
    <form method="post" action="{{ route('admin.stripe.connect') }}" autocomplete="off">@csrf
      <div class="grid-2">
        <label class="field"><span>Live client ID</span><input name="stripe_client_id" value="{{ old('stripe_client_id', $clientId) }}" placeholder="ca_…" spellcheck="false"></label>
        <label class="field"><span>Test client ID <small>(for demo businesses)</small></span><input name="stripe_test_client_id" value="{{ old('stripe_test_client_id', $testClientId) }}" placeholder="ca_…" spellcheck="false"></label>
      </div>
      <button class="btn btn-primary">Save Connect settings</button>
    </form>
    <p class="muted" style="font-size:13px;margin:12px 0 0">Without a client ID, businesses can still make a new Stripe account through BookSuite; they just can’t connect one they already have.</p>
  </div>

  <div class="card">
    <h2>5. Webhooks</h2>
    <p>Stripe tells BookSuite when a subscription starts, renews or ends, and when a payment goes through on a business’s account, by calling <code>{{ $webhookUrl }}</code>. One button sets up all of them, for live and (when saved) test.</p>
    @if ($sameTest)<div class="notice notice-info">Section 1 has your <b>test</b> keys too, so every business is in test mode for now and one set of webhooks covers them all. When you put live keys in section 1, press the button again to add the live webhooks.</div>@endif
    <table class="dtable" style="margin-bottom:12px">
      @if ($sameTest)
      <tr><td>BookSuite’s own account (test)</td><td>{!! $hooks['live'] ? '<span class="badge badge-seated">Set up</span>' : '<span class="badge badge-cancelled">Not set up</span>' !!}</td></tr>
      <tr><td>Businesses’ accounts (test)</td><td>{!! $hooks['live_connect'] ? '<span class="badge badge-seated">Set up</span>' : '<span class="badge badge-cancelled">Not set up</span>' !!}</td></tr>
      @else
      <tr><td>BookSuite’s own account (live)</td><td>{!! $hooks['live'] ? '<span class="badge badge-seated">Set up</span>' : '<span class="badge badge-cancelled">Not set up</span>' !!}</td></tr>
      <tr><td>Businesses’ accounts (live)</td><td>{!! $hooks['live_connect'] ? '<span class="badge badge-seated">Set up</span>' : '<span class="badge badge-cancelled">Not set up</span>' !!}</td></tr>
      <tr><td>BookSuite’s own account (test)</td><td>{!! $hooks['test'] ? '<span class="badge badge-seated">Set up</span>' : '<span class="badge badge-cancelled">Not set up</span>' !!}</td></tr>
      <tr><td>Businesses’ accounts (test)</td><td>{!! $hooks['test_connect'] ? '<span class="badge badge-seated">Set up</span>' : '<span class="badge badge-cancelled">Not set up</span>' !!}</td></tr>
      @endif
    </table>
    <form method="post" action="{{ route('admin.stripe.webhook') }}">@csrf<button class="btn btn-primary" @disabled(! $mode && ! $testSkHint)>Set up webhooks in Stripe</button></form>
  </div>
</div>
@endsection
