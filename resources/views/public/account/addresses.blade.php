@extends('public.account.layout', ['title' => 'Addresses'])
@section('acc')
@php $f = $edit; @endphp
<div class="acc-two">
<div class="acc-card">
  <h1>{{ __('Addresses') }}</h1>
  <p class="acc-muted" style="margin-top:0">{{ __('Where you send your orders and gifts. Pick one at checkout instead of typing it in again.') }}</p>
  @forelse ($list as $a)
    <div class="acc-row" style="align-items:flex-start">
      <div style="flex:1;min-width:200px">
        <b>{{ $a->label ?: $a->name }}</b>@if ($a->is_default) <span class="acc-pill">{{ __('Usual address') }}</span>@endif
        <div class="acc-muted" style="font-size:14px">@if ($a->label){{ $a->name }}<br>@endif{{ $a->address }}<br>{{ $a->town }}@if ($a->county), {{ $a->county }}@endif, {{ $a->postcode }}@if ($a->phone)<br>{{ $a->phone }}@endif</div>
      </div>
      <div style="display:flex;gap:8px;align-items:center">
        <a class="acc-btn acc-btn-ghost" href="{{ route('public.account.addresses', [$r, 'edit' => $a->id]) }}">{{ __('Edit') }}</a>
        <form method="post" action="{{ route('public.account.addresses.delete', [$r, $a->id]) }}">@csrf<button class="acc-btn acc-btn-ghost" aria-label="Remove {{ $a->label ?: $a->name }}">{{ __('Remove') }}</button></form>
      </div>
    </div>
  @empty
    <p>{{ __('No addresses yet. Add one here, or they’re saved for you when you send an order.') }}</p>
  @endforelse
</div>
<form class="acc-card" method="post" action="{{ $f ? route('public.account.addresses.update', [$r, $f->id]) : route('public.account.addresses.save', $r) }}">@csrf
  <h2>{{ $f ? __('Edit address') : __('Add an address') }}</h2>
  <label class="acc-f"><span>{{ __('Name for it') }} <small>{{ __('(optional, e.g. Home, Mum, Office)') }}</small></span><input name="label" maxlength="40" value="{{ old('label', $f?->label) }}"></label>
  @php $pp = $f ? $f->forCheckout() : null; @endphp
  <div class="acc-grid"><label class="acc-f"><span>{{ __('First name') }}</span><input name="first_name" maxlength="60" required autocomplete="off" value="{{ old('first_name', $pp['first'] ?? (! $list->count() ? \Illuminate\Support\Str::before((string) $g->name, ' ') : '')) }}"></label>
    <label class="acc-f"><span>{{ __('Surname') }}</span><input name="last_name" maxlength="60" required autocomplete="off" value="{{ old('last_name', $pp['last'] ?? (! $list->count() && str_contains((string) $g->name, ' ') ? \Illuminate\Support\Str::after((string) $g->name, ' ') : '')) }}"></label></div>
  <label class="acc-f"><span>{{ __('House number or name') }}</span><input name="line1" maxlength="100" required value="{{ old('line1', $pp['line1'] ?? '') }}" placeholder="{{ __('e.g. 22 or Rose Cottage') }}"></label>
  <label class="acc-f"><span>{{ __('Street') }}</span><input name="line2" maxlength="100" required value="{{ old('line2', $pp['line2'] ?? '') }}" placeholder="{{ __('e.g. Mill Lane') }}"></label>
  <div class="acc-grid"><label class="acc-f"><span>{{ __('Town or city') }}</span><input name="town" maxlength="80" required value="{{ old('town', $f?->town) }}"></label><label class="acc-f"><span>{{ __('County') }} <small>{{ __('(optional)') }}</small></span><input name="county" maxlength="60" value="{{ old('county', $f?->county) }}"></label></div>
  <label class="acc-f"><span>{{ __('Postcode') }}</span><input name="postcode" maxlength="12" required style="text-transform:uppercase;max-width:200px" value="{{ old('postcode', $f?->postcode) }}"></label>
  <label class="acc-f"><span>{{ __('Phone for the courier') }} <small>{{ __('(optional)') }}</small></span><input type="tel" name="phone" maxlength="40" value="{{ old('phone', $f?->phone) }}"></label>
  <label class="acc-check"><input type="checkbox" name="is_default" value="1" @checked(old('is_default', $f?->is_default))> {{ __('My usual address') }}</label>
  <div style="display:flex;gap:8px;align-items:center"><button class="acc-btn">{{ $f ? __('Save changes') : __('Add address') }}</button>@if ($f)<a class="acc-btn acc-btn-ghost" href="{{ route('public.account.addresses', $r) }}">{{ __('Cancel') }}</a>@endif</div>
</form>
</div>
@endsection
