@extends('layouts.app')
@section('title', 'Owners')
@section('heading', 'Owners')
@php $r = $restaurant; @endphp
@section('content')
@include('app.stays.nav')
@if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
<div class="grid-2" style="align-items:start">
  <div class="card">
    <h2>Property owners</h2>
    <p class="muted" style="margin-top:0">For an agency letting holiday properties for their owners. Each owner gets a private link to see their bookings and statements{{ $r->setting('owners_commission') !== null ? '' : '' }}.</p>
    @forelse ($owners as $o)
      <a class="ow-row" href="{{ route('app.stays.owner', [$r, $o]) }}"><b>{{ $o->name }}</b><span class="muted">{{ $o->types_count }} propert{{ $o->types_count === 1 ? 'y' : 'ies' }} · {{ rtrim(rtrim(number_format($o->commission(), 2), '0'), '.') }}% commission</span></a>
    @empty
      <p class="muted">No owners yet.</p>
    @endforelse
    @if ($unowned)<p class="muted" style="font-size:13px;margin:10px 0 0">{{ $unowned }} propert{{ $unowned === 1 ? 'y has' : 'ies have' }} no owner: they’re yours.</p>@endif
  </div>
  <div>
    <form method="post" action="{{ route('app.stays.owner.store', $r) }}" class="card">@csrf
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
    <form method="post" action="{{ route('app.stays.owners.settings', $r) }}" class="card">@csrf
      <h2>Standard commission</h2>
      <div class="row" style="gap:8px;align-items:end"><label class="field" style="margin:0"><span>% of the accommodation price</span><input type="number" step="0.01" min="0" max="100" name="owners_commission" value="{{ $r->setting('owners_commission') ?? 20 }}" required></label><button class="btn btn-ghost">Save</button></div>
      <p class="muted" style="font-size:12.5px;margin:8px 0 0">An owner or a property can have its own. Each booking keeps the commission it was made with.</p>
    </form>
  </div>
</div>
@endsection
