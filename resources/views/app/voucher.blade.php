@extends('layouts.app')
@section('title', 'Voucher ' . $v->code)
@section('heading', 'Voucher ' . $v->code)
@php $r = $restaurant; @endphp
@section('actions')<a class="btn btn-ghost" href="{{ route('app.vouchers', $r) }}">{{ __('← All vouchers') }}</a>@endsection
@section('content')
<div class="grid-2" style="gap:18px;align-items:start">
  <div>
    <div class="card voucher-card" style="text-align:center">
      <small>{{ $v->label() }}@if ($v->title) {{ __('· worth :v1', ['v1' => ($v->value())]) }}@endif</small>
      <div class="vc-balance">{{ $v->balance() }} <small>{{ __('left of :v1', ['v1' => ($v->value())]) }}</small></div>
      <span class="badge badge-{{ $v->usable() ? 'confirmed' : 'cancelled' }}">{{ $v->usable() ? __('Can be used') : $v->statusLabel() }}</span>
      <p class="muted" style="margin:10px 0 0">{{ __('Valid until :v1', ['v1' => ($v->expires_on->format(\App\Support\Region::fmt('j F Y')))]) }}</p>
    </div>
    @if ($v->usable())
      <form class="card" method="post" action="{{ route('app.vouchers.redeem', [$r, $v]) }}">@csrf
        <h2>{{ __('Take off the bill') }}</h2>
        @if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
        <div class="grid-2">
          <label class="field"><span>{{ __('Amount (') }}@cur)</span><input type="number" name="amount" min="0.01" max="{{ $v->balance_pence / 100 }}" step="0.01" value="{{ number_format($v->balance_pence / 100, 2, '.', '') }}" required></label>
          <label class="field"><span>{{ __('Note') }} <small>{{ __('(optional)') }}</small></span><input name="note" maxlength="200" placeholder="{{ __('e.g. Table 4, Friday dinner') }}"></label>
        </div>
        <button class="btn btn-primary">{{ __('Use :v1', ['v1' => ($v->title ? 'voucher' : 'amount')]) }}</button>
      </form>
    @endif
    <div class="card">
      <h2>{{ __('History') }}</h2>
      <div class="kv"><span>{{ __('Issued :v1', ['v1' => (($v->paid_at ?? $v->created_at)->format(\App\Support\Region::fmt('j M Y, H:i')))]) }}</span><span>{{ $v->value() }} · {{ ['online' => 'paid online', 'card' => 'paid by card', 'cash' => 'paid in cash', 'free' => 'given free'][$v->paid_by] ?? $v->paid_by }}</span></div>
      @foreach ($v->redemptions as $rd)
        <div class="kv"><span>{{ __('Used :v1', ['v1' => ($rd->created_at->format(\App\Support\Region::fmt('j M Y, H:i')))]) }}@if ($rd->note) · {{ $rd->note }}@endif @if ($rd->user)<small class="muted"> {{ __('by :v1', ['v1' => ($rd->user->name)]) }}</small>@endif</span><b>−{{ \App\Models\Booking::money($rd->amount_pence) }}</b></div>
      @endforeach
    </div>
  </div>
  <div class="card">
    <h2>{{ __('Details') }}</h2>
    <div class="kv"><span>{{ __('Bought by') }}</span><span>{{ $v->buyer_name }}@if ($v->buyer_email)<br><small class="muted">{{ $v->buyer_email }}</small>@endif @if ($v->buyer_phone)<br><small class="muted">{{ $v->buyer_phone }}</small>@endif @if ($v->buyer_address)<br><small class="muted">{{ implode(', ', array_filter([$v->buyer_address, $v->buyer_town, $v->buyer_postcode])) }}</small>@endif</span></div>
    @if ($v->recipient_name || $v->recipient_email)<div class="kv"><span>{{ __('For') }}</span><span>{{ $v->recipient_name }}@if ($v->recipient_email)<br><small class="muted">{{ $v->recipient_email }}</small>@endif</span></div>@endif
    @if ($v->message)<div class="kv"><span>{{ __('Message') }}</span><span>“{{ $v->message }}”</span></div>@endif
    @if ($v->send_on)<div class="kv"><span>{{ __('Send on') }}</span><span>{{ $v->send_on->format(\App\Support\Region::fmt('j M Y')) }}{{ $v->sent_at ? ' (sent)' : ' (waiting)' }}</span></div>@endif
    <div class="row" style="gap:8px;flex-wrap:wrap;margin-top:14px">
      <a class="btn btn-ghost btn-sm" href="{{ $v->url() }}" target="_blank" rel="noopener">{{ __('Open printable voucher') }}</a>
      @if ($v->status === 'active' && ($v->recipient_email || $v->buyer_email))<form method="post" action="{{ route('app.vouchers.resend', [$r, $v]) }}">@csrf<button class="btn btn-ghost btn-sm">{{ __('Email it again') }}</button></form>@endif
      @if (in_array($v->status, ['active']) && auth()->user()->can_($r, 'manager'))<form method="post" action="{{ route('app.vouchers.cancel', [$r, $v]) }}" data-confirm="Cancel voucher {{ $v->code }}? It won’t be usable any more.">@csrf<button class="btn btn-danger btn-sm">{{ __('Cancel voucher') }}</button></form>@endif
    </div>
  </div>
</div>
@endsection
