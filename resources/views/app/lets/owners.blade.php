@extends('layouts.app')
@section('title', __('Owners'))
@section('heading', __('Owners'))
@php $r = $restaurant; @endphp
@section('content')
@include('app.lets.nav')
@if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
<div class="grid-2" style="align-items:start">
  <div class="card">
    <h2>{{ __('Property owners') }}</h2>
    <p class="muted" style="margin-top:0">{{ __('For an agency letting holiday properties for their owners. Each owner gets a private link to see their bookings and statements:v1.', ['v1' => ($r->setting('owners_commission') !== null ? '' : '')]) }}</p>
    @forelse ($owners as $o)
      <a class="ow-row" href="{{ route('app.lets.owner', [$r, $o]) }}"><b>{{ $o->name }}</b><span class="muted">{{ __(':v1 propert:v2 · :v3% commission', ['v1' => ($o->types_count), 'v2' => ($o->types_count === 1 ? 'y' : 'ies'), 'v3' => (rtrim(rtrim(number_format($o->commission(), 2), '0'), '.'))]) }}</span></a>
    @empty
      <p class="muted">{{ __('No owners yet.') }}</p>
    @endforelse
    @if ($unowned)<p class="muted" style="font-size:13px;margin:10px 0 0">{{ __(':v1 propert:v2 no owner: they’re yours.', ['v1' => ($unowned), 'v2' => ($unowned === 1 ? 'y has' : 'ies have')]) }}</p>@endif
  </div>
  <div>
    <form method="post" action="{{ route('app.lets.owner.store', $r) }}" class="card">@csrf
      <h2>{{ __('Add an owner') }}</h2>
      <div class="grid-2">
        <label class="field"><span>{{ __('Name') }}</span><input name="name" required maxlength="120"></label>
        <label class="field"><span>{{ __('Email') }}</span><input type="email" name="email" maxlength="190"></label>
        <label class="field"><span>{{ __('Phone') }}</span><input name="phone" maxlength="40"></label>
        <label class="field"><span>{{ __('Commission %') }} <small class="muted">{{ __('(blank: standard)') }}</small></span><input type="number" step="0.01" min="0" max="100" name="commission_pct"></label>
      </div>
      <label class="field"><span>{{ __('Address') }}</span><input name="address" maxlength="255"></label>
      <label class="switch" style="margin-bottom:10px"><input type="checkbox" name="can_block" value="1" checked> {{ __('They can block their own dates') }}</label><br>
      <button class="btn btn-primary">{{ __('Add owner') }}</button>
    </form>
    <p class="muted" style="font-size:13px">{{ __('Standard commission:') }} <b>{{ rtrim(rtrim(number_format((float) ($r->setting('owners_commission') ?? 20), 2), '0'), '.') }}%</b> {{ __('of the accommodation price. Change it in') }} <a href="{{ route('app.lets.settings', $r) }}">{{ __('Settings') }}</a>.</p>
  </div>
</div>
@endsection
