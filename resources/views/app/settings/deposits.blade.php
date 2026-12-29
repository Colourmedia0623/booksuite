@extends('layouts.app')
@section('title', __('Deposits'))
@section('heading', __('Deposits'))
@section('content')
@php $r = $restaurant; @endphp
<div class="settings">
  @include('app.settings.nav')
  <div>
    @if (! $enabled)
      <div class="card"><h2>{{ __('Deposits') }}</h2><p class="muted">{{ __('Card deposits will be available soon.') }}</p></div>
    @else
      <div class="card">
        <div class="card-head"><h2>{{ __('Your Stripe account') }}</h2>@if ($r->connect_ready)<span class="badge badge-confirmed">{{ __('Connected') }}</span>@elseif ($r->connect_id)<span class="badge badge-pending">{{ __('Not finished') }}</span>@endif</div>
        @if ($test)<div class="notice notice-info" style="margin-bottom:12px"><b>{{ __('Demo business: test mode.') }}</b> {{ __('Payments here use Stripe’s test cards, so no real money moves. Pay with') }} <code>4242 4242 4242 4242</code>{{ __(', any future date and any 3 digits.') }}</div>@endif
        @if ($r->connect_ready)
          <p>{{ $direct ? __('Payments go straight into your own Stripe account: the money, Stripe’s fees, refunds and disputes are all yours, and Stripe pays out to your bank.') : __('Payments go to your Stripe account and are paid out to your bank.') }}</p>
          <div class="row" style="gap:8px;flex-wrap:wrap">
            <form method="post" action="{{ route('app.settings.stripe', $r) }}">@csrf<button class="btn btn-ghost">{{ __('Open your Stripe dashboard') }}</button></form>
            <form method="post" action="{{ route('app.settings.disconnect', $r) }}" data-confirm="Disconnect Stripe? Guests won’t be able to pay by card online until you connect again. Your Stripe account itself isn’t changed.">@csrf<button class="btn btn-ghost">{{ __('Disconnect') }}</button></form>
          </div>
          @unless ($direct)<p class="muted" style="font-size:13px;margin:12px 0 0">{{ __('Prefer to use a Stripe account you already have? Disconnect, then choose “I already have a Stripe account”.') }}</p>@endunless
        @else
          <p>{{ __('Take card payments into your own Stripe account: deposits, orders, your shop, gift vouchers and invoices. The money goes straight to you, and Stripe pays it out to your bank.') }}</p>
          <div class="grid-2" style="gap:14px">
            <div class="card" style="box-shadow:none;background:#faf8f4;margin:0">
              <h3 style="margin-top:0">{{ __('I already have a Stripe account') }}</h3>
              <p class="muted" style="font-size:13.5px">{{ __('Sign in to Stripe and approve BookSuite. Your account, payouts and history stay as they are.') }}</p>
              <form method="post" action="{{ route('app.settings.connect.existing', $r) }}">@csrf<button class="btn btn-primary" @disabled(! $canOauth)>{{ __('Connect my Stripe account') }}</button></form>
              @unless ($canOauth)<p class="muted" style="font-size:12.5px;margin:8px 0 0">{{ __('Coming soon. Make a new account for now, or ask us.') }}</p>@endunless
            </div>
            <div class="card" style="box-shadow:none;background:#faf8f4;margin:0">
              <h3 style="margin-top:0">{{ __('I need a Stripe account') }}</h3>
              <p class="muted" style="font-size:13.5px">{{ __('Stripe asks for your business and bank details. It takes a few minutes, and the account is yours.') }}</p>
              <form method="post" action="{{ route('app.settings.connect', $r) }}">@csrf<button class="btn btn-ghost">{{ $r->connect_id ? __('Finish setting up Stripe') : __('Make a Stripe account') }}</button></form>
            </div>
          </div>
        @endif
      </div>
      <div class="card">
        <div class="card-head"><h2>{{ __('Your PayPal account') }}</h2>@if (\App\Services\PayPal::ready($r))<span class="badge badge-confirmed">{{ $r->setting('paypal_live') ? __('Connected') : __('Connected (sandbox)') }}</span>@endif</div>
        @if (\App\Services\PayPal::ready($r))
          <p>{{ __('Guests can pay with PayPal at checkout on your website. Payments go straight into your own PayPal account.') }}</p>
          <form method="post" action="{{ route('app.settings.paypal.remove', $r) }}" data-confirm="Disconnect PayPal? Guests won’t see the PayPal option until you connect again.">@csrf<button class="btn btn-ghost">{{ __('Disconnect PayPal') }}</button></form>
        @else
          <p>{{ __('Let guests pay with PayPal on your website, straight into your own PayPal Business account. In PayPal’s developer dashboard (developer.paypal.com), make a REST app under Apps & Credentials, then paste its Client ID and Secret here. The Secret is stored encrypted.') }}</p>
          <form method="post" action="{{ route('app.settings.paypal', $r) }}" class="grid-2" style="gap:12px;align-items:end">@csrf
            <label class="field"><span>{{ __('Client ID') }}</span><input name="client_id" required maxlength="200" autocomplete="off"></label>
            <label class="field"><span>{{ __('Secret') }}</span><input name="secret" type="password" required maxlength="200" autocomplete="off"></label>
            <label class="check"><input type="checkbox" name="live" value="1" checked> <span>{{ __('Live payments (untick for PayPal sandbox test details)') }}</span></label>
            <div><button class="btn btn-primary">{{ __('Connect PayPal') }}</button></div>
          </form>
        @endif
      </div>
      <form class="card" method="post" action="{{ route('app.settings.rules', $r) }}">@csrf
        @foreach ($restaurant->durationBands() as $i => $b)<input type="hidden" name="bands[{{ $i }}][upto]" value="{{ $b['upto'] }}"><input type="hidden" name="bands[{{ $i }}][minutes]" value="{{ $b['minutes'] }}">@endforeach
        @foreach (['interval', 'max_party', 'lead', 'days_ahead', 'pacing', 'reminder_hours', 'notify_email', 'policy'] as $k)<input type="hidden" name="{{ $k }}" value="{{ $s[$k] }}">@endforeach
        @foreach (['auto_confirm', 'email_reminders', 'sms_reminders', 'ask_marketing'] as $k)@if ($s[$k])<input type="hidden" name="{{ $k }}" value="1">@endif @endforeach
        <h2>{{ __('Deposit rules') }}</h2>
        <label class="switch" style="margin-bottom:14px"><input type="checkbox" name="deposit_on" value="1" @checked($s['deposit_on'])> {{ __('Ask for a deposit') }}</label>
        <div class="grid-3">
          <label class="field"><span>{{ __('Per person (') }}@cur)</span><input type="number" name="deposit_pp" min="1" max="200" step="0.5" value="{{ $s['deposit_pp'] / 100 }}"></label>
          <label class="field"><span>{{ __('For groups of at least') }}</span><input type="number" name="deposit_from" min="1" max="50" value="{{ $s['deposit_from'] }}"></label>
          <label class="field"><span>{{ __('Refund if cancelled') }}</span><input type="number" name="refund_hours" min="0" max="336" value="{{ $s['refund_hours'] }}"><small class="hint">{{ __('hours or more before') }}</small></label>
        </div>
        <p class="muted" style="font-size:13px">{{ __('Refunds are automatic when the guest cancels in time or you cancel. You keep the deposit for late cancellations and no-shows. Until Stripe is connected, bookings go through without a deposit.') }}</p>
        <button class="btn btn-primary">{{ __('Save deposit rules') }}</button>
      </form>
    @endif
  </div>
</div>
@endsection
