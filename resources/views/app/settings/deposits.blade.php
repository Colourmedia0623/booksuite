@extends('layouts.app')
@section('title', 'Deposits')
@section('heading', 'Deposits')
@section('content')
@php $r = $restaurant; @endphp
<div class="settings">
  @include('app.settings.nav')
  <div>
    @if (! $enabled)
      <div class="card"><h2>Deposits</h2><p class="muted">Card deposits will be available soon.</p></div>
    @else
      <div class="card">
        <div class="card-head"><h2>Your Stripe account</h2>@if ($r->connect_ready)<span class="badge badge-confirmed">Connected</span>@endif</div>
        @if ($r->connect_ready)
          <p>Deposits go straight to your own Stripe account and are paid out to your bank.</p>
          <form method="post" action="{{ route('app.settings.stripe', $r) }}">@csrf<button class="btn btn-ghost">Open your Stripe dashboard</button></form>
        @else
          <p>Connect Stripe to take card deposits. It takes a few minutes: Stripe asks for your business and bank details, then deposits are paid to you directly.</p>
          <form method="post" action="{{ route('app.settings.connect', $r) }}">@csrf<button class="btn btn-grad">{{ $r->connect_id ? 'Finish connecting Stripe' : 'Connect Stripe' }}</button></form>
        @endif
      </div>
      <form class="card" method="post" action="{{ route('app.settings.rules', $r) }}">@csrf
        @foreach ($restaurant->durationBands() as $i => $b)<input type="hidden" name="bands[{{ $i }}][upto]" value="{{ $b['upto'] }}"><input type="hidden" name="bands[{{ $i }}][minutes]" value="{{ $b['minutes'] }}">@endforeach
        @foreach (['interval', 'max_party', 'lead', 'days_ahead', 'pacing', 'reminder_hours', 'notify_email', 'policy'] as $k)<input type="hidden" name="{{ $k }}" value="{{ $s[$k] }}">@endforeach
        @foreach (['auto_confirm', 'email_reminders', 'sms_reminders', 'ask_marketing'] as $k)@if ($s[$k])<input type="hidden" name="{{ $k }}" value="1">@endif @endforeach
        <h2>Deposit rules</h2>
        <label class="switch" style="margin-bottom:14px"><input type="checkbox" name="deposit_on" value="1" @checked($s['deposit_on'])> Ask for a deposit</label>
        <div class="grid-3">
          <label class="field"><span>Per person (@cur)</span><input type="number" name="deposit_pp" min="1" max="200" step="0.5" value="{{ $s['deposit_pp'] / 100 }}"></label>
          <label class="field"><span>For groups of at least</span><input type="number" name="deposit_from" min="1" max="50" value="{{ $s['deposit_from'] }}"></label>
          <label class="field"><span>Refund if cancelled</span><input type="number" name="refund_hours" min="0" max="336" value="{{ $s['refund_hours'] }}"><small class="hint">hours or more before</small></label>
        </div>
        <p class="muted" style="font-size:13px">Refunds are automatic when the guest cancels in time or you cancel. You keep the deposit for late cancellations and no-shows. Until Stripe is connected, bookings go through without a deposit.</p>
        <button class="btn btn-primary">Save deposit rules</button>
      </form>
    @endif
  </div>
</div>
@endsection
