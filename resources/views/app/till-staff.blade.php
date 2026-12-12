@extends('layouts.app')
@section('title', 'Till staff')
@section('heading', 'Till: staff and settings')
@php $r = $restaurant; @endphp
@section('actions')<a class="btn btn-primary" href="{{ route('app.till', $r) }}">Open the till</a> <a class="btn btn-ghost" href="{{ route('app.till.audit', $r) }}">Till log</a>@endsection
@section('content')
<div class="grid-2" style="gap:18px;align-items:start">
  <div class="card">
    <h2>Staff PINs</h2>
    <p class="muted" style="font-size:14px">Everyone who uses the till gets their own 4 to 6 digit PIN, so every sale, void and discount is recorded against them. Managers can approve voids and discounts.</p>
    @if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
    @forelse ($staff as $st)
      <form method="post" action="{{ route('app.till.staff.update', [$r, $st]) }}" class="kv" style="gap:8px;flex-wrap:wrap">@csrf
        <input class="input" name="name" value="{{ $st->name }}" required maxlength="60" style="max-width:160px" aria-label="Name">
        <select name="role" class="input" style="max-width:130px" aria-label="Role"><option value="staff" @selected($st->role === 'staff')>Staff</option><option value="manager" @selected($st->role === 'manager')>Manager</option></select>
        <input class="input" name="pin" inputmode="numeric" pattern="\d{4,6}" placeholder="New PIN" style="max-width:110px" autocomplete="off" aria-label="New PIN">
        <label class="check" style="margin:0"><input type="checkbox" name="active" value="1" @checked($st->active)> Active</label>
        <button class="btn btn-ghost btn-sm">Save</button>
      </form>
    @empty<p class="muted">No staff yet.</p>@endforelse
    <form method="post" action="{{ route('app.till.staff.store', $r) }}" style="margin-top:16px">@csrf
      <h3 style="margin:0 0 8px">Add someone</h3>
      <div class="grid-3">
        <label class="field"><span>Name</span><input name="name" required maxlength="60" value="{{ old('name') }}"></label>
        <label class="field"><span>PIN (4 to 6 digits)</span><input name="pin" required inputmode="numeric" pattern="\d{4,6}" autocomplete="off"></label>
        <label class="field"><span>Role</span><select name="role"><option value="staff">Staff</option><option value="manager">Manager</option></select></label>
      </div>
      <button class="btn btn-primary">Add</button>
    </form>
  </div>
  <form class="card" method="post" action="{{ route('app.till.settings', $r) }}">@csrf
    <h2>Till settings</h2>
    <label class="field"><span>Lock the till after this many idle minutes <small>(0 = never)</small></span><input type="number" name="pos_lock_minutes" min="0" max="60" value="{{ $s['pos_lock_minutes'] }}"></label>
    <label class="field"><span>Service charge added to new bills (%)</span><input type="number" name="pos_service_percent" min="0" max="25" value="{{ $s['pos_service_percent'] }}"></label>
    <label class="switch" style="margin-bottom:12px"><input type="checkbox" name="pos_staff_discount" value="1" @checked($s['pos_staff_discount'])> Staff can give discounts without a manager</label>
    <p class="muted" style="font-size:13px">VAT: each dish is standard rated (20%) unless you change it on the dish in Menu. Prices include VAT.</p>
    <button class="btn btn-primary">Save</button>
  </form>
</div>
@endsection
