@extends('layouts.app')
@section('title', __('Card machines'))
@section('heading', __('Card machines'))
@php $r = $restaurant; @endphp
@section('actions')<a class="btn btn-ghost" href="{{ route('app.tills', $r) }}">{{ __('Tills & cash-up') }}</a>@endsection
@section('content')
@if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
<p class="muted" style="margin-top:-6px;max-width:780px">{{ __('With a card machine linked, the till sends the amount to it, the guest taps or inserts their card, and the payment is added to the bill by itself: no typing amounts, no mistakes. Without one, staff can still type what went through on any card machine.') }}</p>

<div class="grid-2" style="gap:18px;align-items:start">
  <form class="card" method="post" action="{{ route('app.cards.save', $r) }}" autocomplete="off">@csrf
    <h2>{{ __('Your card machine provider') }}</h2>
    <div class="cardprov">
      <label><input type="radio" name="card_provider" value="" @checked(! $provider)> <b>{{ __('None') }}</b><small>{{ __('Type amounts in by hand') }}</small></label>
      @foreach ($providers as $k => $label)<label><input type="radio" name="card_provider" value="{{ $k }}" @checked($provider === $k)> <b>{{ $label }}</b><small>{{ ['stripe' => 'Pays into the Stripe account you use for deposits', 'sumup' => 'Uses your own SumUp account', 'dojo' => 'Uses your own Dojo account'][$k] }}</small></label>@endforeach
    </div>

    <div data-prov="stripe" class="provbox">
      <p class="muted" style="font-size:13.5px">{{ __('Uses the Stripe account connected in Settings → Deposits, so card readers pay into the same place as deposits and online orders. Readers: Stripe Reader S700 or BBPOS WisePOS E, from your Stripe dashboard.') }}</p>
      @if ($stripeTest)<div class="notice notice-info" style="font-size:13px">{{ __('BookSuite is using Stripe test keys: link a simulated reader with the code') }} <b>simulated-wpe</b> {{ __('to try it.') }}</div>@endif
    </div>
    <div data-prov="sumup" class="provbox">
      <p class="muted" style="font-size:13.5px">{{ __('From your SumUp dashboard: Developers → API keys. Paste the key here; it’s stored encrypted and never shown again.') }}</p>
      <label class="field"><span>{{ __('SumUp API key') }} {!! $has('card_sumup_key') ? '<small>(saved; leave blank to keep it)</small>' : '' !!}</span><input name="card_sumup_key" type="password" maxlength="300" autocomplete="new-password"></label>
      <label class="field"><span>{{ __('Merchant code') }} <small>{{ __('(e.g. MK10CL2A, in your SumUp profile)') }}</small></span><input name="card_sumup_merchant" maxlength="40" value="{{ $r->setting('card_sumup_merchant') }}"></label>
      <details><summary class="muted" style="cursor:pointer;font-size:13px">{{ __('Affiliate key (if SumUp gave you one)') }}</summary>
        <label class="field" style="margin-top:8px"><span>{{ __('App ID') }}</span><input name="card_sumup_app_id" maxlength="120" value="{{ $r->setting('card_sumup_app_id') }}"></label>
        <label class="field"><span>{{ __('Affiliate key') }} {!! $has('card_sumup_affiliate') ? '<small>(saved)</small>' : '' !!}</span><input name="card_sumup_affiliate" type="password" maxlength="300" autocomplete="new-password"></label>
      </details>
      @if ($has('card_sumup_key'))<label class="switch"><input type="checkbox" name="forget_card_sumup_key" value="1"> {{ __('Remove the saved SumUp key') }}</label>@endif
    </div>
    <div data-prov="dojo" class="provbox">
      <p class="muted" style="font-size:13.5px">{{ __('From the Dojo Developer Portal: API keys. Paste the secret key here; it’s stored encrypted and never shown again.') }}</p>
      <label class="field"><span>{{ __('Dojo API key') }} {!! $has('card_dojo_key') ? '<small>(saved; leave blank to keep it)</small>' : '' !!}</span><input name="card_dojo_key" type="password" maxlength="300" autocomplete="new-password"></label>
      <details><summary class="muted" style="cursor:pointer;font-size:13px">{{ __('Partner IDs (from Dojo)') }}</summary>
        <p class="muted" style="font-size:12.5px">{{ __('Live Dojo payments need the software-house and reseller IDs Dojo issues to the till company. Sandbox keys work without them.') }}</p>
        <label class="field"><span>{{ __('Software house ID') }}</span><input name="card_dojo_software_house" maxlength="120" value="{{ $r->setting('card_dojo_software_house') }}"></label>
        <label class="field"><span>{{ __('Reseller ID') }}</span><input name="card_dojo_reseller" maxlength="120" value="{{ $r->setting('card_dojo_reseller') }}"></label>
      </details>
      @if ($has('card_dojo_key'))<label class="switch"><input type="checkbox" name="forget_card_dojo_key" value="1"> {{ __('Remove the saved Dojo key') }}</label>@endif
    </div>
    <button class="btn btn-primary" style="margin-top:8px">{{ __('Save') }}</button>
  </form>

  <div>
    <div class="card">
      <h2>{{ __('Linked card machines') }}</h2>
      @forelse ($readers as $rd)
        <form method="post" action="{{ route('app.cards.update', [$r, $rd]) }}" class="readerrow">@csrf
          <div><b>{{ $rd->name }}</b> <small class="muted">{{ $providers[$rd->provider] ?? $rd->provider }}</small></div>
          <div class="row" style="gap:8px;flex-wrap:wrap">
            <input name="name" value="{{ $rd->name }}" maxlength="60" style="max-width:160px">
            <select name="till_id"><option value="">{{ __('Any till') }}</option>@foreach ($tills as $t)<option value="{{ $t->id }}" @selected($rd->till_id === $t->id)>{{ $t->name }}</option>@endforeach</select>
            <button class="btn btn-ghost btn-sm">{{ __('Save') }}</button>
            <button class="btn btn-ghost btn-sm" formaction="{{ route('app.cards.remove', [$r, $rd]) }}" onclick="return confirm('Unlink {{ addslashes($rd->name) }}?')">{{ __('Unlink') }}</button>
          </div>
        </form>
      @empty
        <p class="muted">{{ __('None linked yet.') }}</p>
      @endforelse
    </div>

    @if ($provider)
      <form class="card" method="post" action="{{ route('app.cards.pair', $r) }}" style="margin-top:18px">@csrf
        <h2>{{ __('Link a card machine') }}</h2>
        @if (! $ready)
          <div class="notice notice-warn" style="font-size:13.5px">{{ $provider === 'stripe' ? __('Connect Stripe first, in Settings → Deposits.') : 'Save your ' . ($provider === 'sumup' ? __('SumUp key and merchant code') : __('Dojo key')) . ' first.' }}</div>
        @endif
        @if ($provider === 'stripe')
          <p class="muted" style="font-size:13.5px">{{ __('On the reader, swipe from the left, go to Settings, and choose') }} <b>{{ __('Generate pairing code') }}</b>{{ __('. Type the three words here.') }}</p>
          <label class="field"><span>{{ __('Registration code') }}</span><input name="code" maxlength="100" required placeholder="{{ __('e.g. apple-grape-orange') }}" value="{{ old('code') }}"></label>
        @elseif ($provider === 'sumup')
          <p class="muted" style="font-size:13.5px">{{ __('On the Solo (logged out of SumUp), open the menu, then') }} <b>{{ __('Connections → API → Connect') }}</b>{{ __('. It shows a code for five minutes.') }}</p>
          <label class="field"><span>{{ __('Pairing code') }}</span><input name="code" maxlength="20" required placeholder="{{ __('e.g. 4WLFDSBF') }}" style="text-transform:uppercase" value="{{ old('code') }}"></label>
        @else
          @if ($dojoError)<div class="notice notice-warn" style="font-size:13.5px">{{ $dojoError }}</div>@endif
          <label class="field"><span>{{ __('Card machine') }}</span><select name="code" required>@forelse ($dojoTerminals as $id => $label)<option value="{{ $id }}">{{ $label }}</option>@empty<option value="">{{ __('None available: check they’re switched on') }}</option>@endforelse</select></label>
        @endif
        <div class="grid-2">
          <label class="field"><span>{{ __('Name') }}</span><input name="name" maxlength="60" required placeholder="{{ __('e.g. Bar card machine') }}" value="{{ old('name') }}"></label>
          <label class="field"><span>{{ __('Use on') }}</span><select name="till_id"><option value="">{{ __('Any till') }}</option>@foreach ($tills as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select></label>
        </div>
        <button class="btn btn-primary" @disabled(! $ready)>{{ __('Link') }}</button>
      </form>
    @endif
    <p class="muted" style="font-size:12.5px;margin-top:14px">{{ __('Teya card machines can be added once BookSuite is registered as a Teya ePOS partner. Until then, type Teya payments in on the till as usual.') }}</p>
  </div>
</div>
@endsection
@push('scripts')
<script>
(function () {
  function sync() {
    var v = (document.querySelector('input[name=card_provider]:checked') || {}).value || '';
    document.querySelectorAll('[data-prov]').forEach(function (b) { b.hidden = b.getAttribute('data-prov') !== v; });
  }
  document.querySelectorAll('input[name=card_provider]').forEach(function (i) { i.addEventListener('change', sync); });
  sync();
})();
</script>
@endpush
