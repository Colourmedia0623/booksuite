@extends('public.account.layout', ['title' => 'Addresses'])
@section('acc')
@php $f = $edit; @endphp
<div class="acc-two">
<div class="acc-card">
  <h1>Addresses</h1>
  <p class="acc-muted" style="margin-top:0">Where you send your orders and gifts. Pick one at checkout instead of typing it in again.</p>
  @forelse ($list as $a)
    <div class="acc-row" style="align-items:flex-start">
      <div style="flex:1;min-width:200px">
        <b>{{ $a->label ?: $a->name }}</b>@if ($a->is_default) <span class="acc-pill">Usual address</span>@endif
        <div class="acc-muted" style="font-size:14px">@if ($a->label){{ $a->name }}<br>@endif{{ $a->address }}<br>{{ $a->town }}@if ($a->county), {{ $a->county }}@endif, {{ $a->postcode }}@if ($a->phone)<br>{{ $a->phone }}@endif</div>
      </div>
      <div style="display:flex;gap:8px;align-items:center">
        <a class="acc-btn acc-btn-ghost" href="{{ route('public.account.addresses', [$r, 'edit' => $a->id]) }}">Edit</a>
        <form method="post" action="{{ route('public.account.addresses.delete', [$r, $a->id]) }}">@csrf<button class="acc-btn acc-btn-ghost" aria-label="Remove {{ $a->label ?: $a->name }}">Remove</button></form>
      </div>
    </div>
  @empty
    <p>No addresses yet. Add one here, or they’re saved for you when you send an order.</p>
  @endforelse
</div>
<form class="acc-card" method="post" action="{{ $f ? route('public.account.addresses.update', [$r, $f->id]) : route('public.account.addresses.save', $r) }}">@csrf
  <h2>{{ $f ? 'Edit address' : 'Add an address' }}</h2>
  <label class="acc-f"><span>Name for it <small>(optional, e.g. Home, Mum, Office)</small></span><input name="label" maxlength="40" value="{{ old('label', $f?->label) }}"></label>
  @php $pp = $f ? $f->forCheckout() : null; @endphp
  <div class="acc-grid"><label class="acc-f"><span>First name</span><input name="first_name" maxlength="60" required autocomplete="off" value="{{ old('first_name', $pp['first'] ?? (! $list->count() ? \Illuminate\Support\Str::before((string) $g->name, ' ') : '')) }}"></label>
    <label class="acc-f"><span>Surname</span><input name="last_name" maxlength="60" required autocomplete="off" value="{{ old('last_name', $pp['last'] ?? (! $list->count() && str_contains((string) $g->name, ' ') ? \Illuminate\Support\Str::after((string) $g->name, ' ') : '')) }}"></label></div>
  <label class="acc-f"><span>House number or name</span><input name="line1" maxlength="100" required value="{{ old('line1', $pp['line1'] ?? '') }}" placeholder="e.g. 22 or Rose Cottage"></label>
  <label class="acc-f"><span>Street</span><input name="line2" maxlength="100" required value="{{ old('line2', $pp['line2'] ?? '') }}" placeholder="e.g. Mill Lane"></label>
  <div class="acc-grid"><label class="acc-f"><span>Town or city</span><input name="town" maxlength="80" required value="{{ old('town', $f?->town) }}"></label><label class="acc-f"><span>County <small>(optional)</small></span><input name="county" maxlength="60" value="{{ old('county', $f?->county) }}"></label></div>
  <label class="acc-f"><span>Postcode</span><input name="postcode" maxlength="12" required style="text-transform:uppercase;max-width:200px" value="{{ old('postcode', $f?->postcode) }}"></label>
  <label class="acc-f"><span>Phone for the courier <small>(optional)</small></span><input type="tel" name="phone" maxlength="40" value="{{ old('phone', $f?->phone) }}"></label>
  <label class="acc-check"><input type="checkbox" name="is_default" value="1" @checked(old('is_default', $f?->is_default))> My usual address</label>
  <div style="display:flex;gap:8px;align-items:center"><button class="acc-btn">{{ $f ? 'Save changes' : 'Add address' }}</button>@if ($f)<a class="acc-btn acc-btn-ghost" href="{{ route('public.account.addresses', $r) }}">Cancel</a>@endif</div>
</form>
</div>
@endsection
