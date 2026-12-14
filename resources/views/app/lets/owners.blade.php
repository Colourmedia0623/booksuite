@extends('layouts.app')
@section('title', 'Owners')
@section('heading', 'Owners')
@php $r = $restaurant; @endphp
@section('content')
@include('app.lets.nav')
@if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
<div class="grid-2" style="align-items:start">
  <div class="card">
    <h2>Property owners</h2>
    <p class="muted" style="margin-top:0">For an agency letting holiday properties for their owners. Each owner gets a private link to see their bookings and statements{{ $r->setting('owners_commission') !== null ? '' : '' }}.</p>
    @forelse ($owners as $o)
      <a class="ow-row" href="{{ route('app.lets.owner', [$r, $o]) }}"><b>{{ $o->name }}</b><span class="muted">{{ $o->types_count }} propert{{ $o->types_count === 1 ? 'y' : 'ies' }} · {{ rtrim(rtrim(number_format($o->commission(), 2), '0'), '.') }}% commission</span></a>
    @empty
      <p class="muted">No owners yet.</p>
    @endforelse
    @if ($unowned)<p class="muted" style="font-size:13px;margin:10px 0 0">{{ $unowned }} propert{{ $unowned === 1 ? 'y has' : 'ies have' }} no owner: they’re yours.</p>@endif
  </div>
  <div>
    <form method="post" action="{{ route('app.lets.owner.store', $r) }}" class="card">@csrf
      <h2>Add an owner</h2>
      <div class="grid-2">
        <label class="field"><span>Name</span><input name="name" required maxlength="120"></label>
        <label class="field"><span>Email</span><input type="email" name="email" maxlength="190"></label>
        <label class="field"><span>Phone</span><input name="phone" maxlength="40"></label>
        <label class="field"><span>Commission % <small class="muted">(blank: standard)</small></span><input type="number" step="0.01" min="0" max="100" name="commission_pct"></label>
      </div>
      <label class="field"><span>Address</span><input name="address" maxlength="255"></label>
      <label class="switch" style="margin-bottom:10px"><input type="checkbox" name="can_block" value="1" checked> They can block their own dates</label><br>
      <button class="btn btn-primary">Add owner</button>
    </form>
    <p class="muted" style="font-size:13px">Standard commission: <b>{{ rtrim(rtrim(number_format((float) ($r->setting('owners_commission') ?? 20), 2), '0'), '.') }}%</b> of the accommodation price. Change it in <a href="{{ route('app.lets.settings', $r) }}">Settings</a>.</p>
  </div>
</div>
@endsection
