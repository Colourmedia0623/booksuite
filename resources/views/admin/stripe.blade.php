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
    <p>BookSuite can create its three plans in your Stripe account for you, with monthly and yearly prices in pounds (VAT inclusive).</p>
    <table class="dtable">
      <thead><tr><th>Plan</th><th>Billing</th><th>Price</th><th>Stripe price</th></tr></thead>
      @foreach ($prices as $p)
        <tr><td>{{ $p['plan'] }}</td><td>{{ $p['interval'] === 'month' ? 'Monthly' : 'Yearly' }}</td><td>£{{ $p['amount'] }}</td><td>@if ($p['id'])<code>{{ $p['id'] }}</code>@else<span class="muted">Not set</span>@endif</td></tr>
      @endforeach
    </table>
    <form method="post" action="{{ route('admin.stripe.products') }}" style="margin-top:14px">@csrf<button class="btn btn-primary" @disabled(! $mode)>Create plans in Stripe</button></form>
  </div>

  <div class="card">
    <h2>3. Webhook</h2>
    <p>Stripe tells BookSuite when a subscription starts, renews or ends, and when a deposit is paid, by calling <code>{{ $webhookUrl }}</code>.</p>
    <p>Status: @if ($webhookSet)<span class="badge badge-seated">Set up</span>@else<span class="badge badge-cancelled">Not set up</span>@endif</p>
    <form method="post" action="{{ route('admin.stripe.webhook') }}">@csrf<button class="btn btn-primary" @disabled(! $mode)>{{ $webhookSet ? 'Recreate webhook' : 'Create webhook in Stripe' }}</button></form>
  </div>

  <div class="card">
    <h2>4. Deposits (Stripe Connect)</h2>
    <p>Restaurants take deposits into their own Stripe accounts through Stripe Connect. In Stripe, open <b>Connect</b> and click <b>Get started</b> once, choosing the “platform or marketplace” option. After that, each restaurant connects from <b>Settings → Deposits</b> in BookSuite.</p>
  </div>
</div>
@endsection
