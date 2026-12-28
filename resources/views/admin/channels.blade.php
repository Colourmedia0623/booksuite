@extends('layouts.bare')
@section('title', 'Channels')
@section('content')
<div style="max-width:980px;margin:30px auto;padding:0 20px">
  <div class="row" style="justify-content:space-between;margin-bottom:18px;flex-wrap:wrap;gap:10px"><a class="brand" href="{{ route('admin.dashboard') }}">@include('partials.logo') Channels</a>
    <a class="btn btn-ghost" href="{{ route('admin.dashboard') }}">Dashboard</a></div>
  @include('partials.flash')
  @if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif

  <div class="card">
    <h2 style="margin-top:0">Channel manager (Channex)</h2>
    <p>Links hotels and holiday lets to Booking.com, Airbnb, Expedia and other booking sites: availability, prices and stay rules go out, and their bookings come straight into Stays. Every business is off until you switch it on below.</p>
    <form method="post" action="{{ route('admin.channels.key') }}" class="grid-2" style="gap:12px;align-items:end">@csrf
      <label class="field"><span>Channex API key @if ($ready)<small class="muted">(saved; paste a new one to replace it)</small>@endif</span><input class="input" type="password" name="channex_key" autocomplete="off" spellcheck="false" placeholder="{{ $ready ? '••••••••••••' : 'From your Channex profile page' }}"></label>
      <label class="field"><span>Server</span><select class="input" name="channex_env"><option value="staging" @selected($env === 'staging')>Test (staging.channex.io)</option><option value="production" @selected($env === 'production')>Live (app.channex.io)</option></select></label>
      <div><button class="btn btn-primary">Save and check</button></div>
    </form>
    <p class="muted" style="margin-top:10px">Create the key at staging.channex.io (test) or app.channex.io (live), on your profile page. It’s stored encrypted and never shown again.</p>
    @if ($ready)
      <div class="row" style="gap:12px;align-items:center;margin-top:14px;flex-wrap:wrap">
        <b>Bookings link:</b> @if ($hook)<span class="pill" style="background:#e8f2e9;color:#2e6b39">Set up</span>@else<span class="muted">Not set up yet</span>@endif
        <form method="post" action="{{ route('admin.channels.webhook') }}">@csrf<button class="btn btn-ghost btn-sm">{{ $hook ? 'Set it up again' : 'Set up' }}</button></form>
        <small class="muted">So bookings arrive within seconds. Without it they still arrive within a minute.</small>
      </div>
    @endif
  </div>

  <div class="card">
    <h2 style="margin-top:0">Businesses with rooms or holiday lets</h2>
    @if (! $ready)<p class="muted">Add the Channex key first.</p>@endif
    <table class="dtable" style="width:100%">
      <thead><tr><th>Business</th><th>Status</th><th>Last full update</th><th></th></tr></thead>
      <tbody>
      @forelse ($businesses as $b)
        @php $c = (array) $b->setting('channex'); $isOn = ! empty($c['on']); @endphp
        <tr>
          <td><b>{{ $b->name }}</b><br><small class="muted">{{ ($c['type'] ?? null) === 'apartment' ? 'Holiday lets' : (($c['type'] ?? null) === 'hotel' ? 'Hotel' : '') }}{{ ! empty($c['property_id']) ? ' · in Channex' : '' }}</small></td>
          <td>{!! $isOn ? '<span class="pill" style="background:#e8f2e9;color:#2e6b39">On</span>' : '<span class="muted">Off</span>' !!}</td>
          <td>{{ ! empty($c['synced_at']) ? \Carbon\Carbon::parse($c['synced_at'])->diffForHumans() : '–' }}</td>
          <td style="text-align:right;white-space:nowrap">
            @if ($ready)
              @if ($isOn)<form method="post" action="{{ route('admin.channels.sync', $b) }}" style="display:inline">@csrf<button class="btn btn-ghost btn-sm">Update now</button></form>@endif
              <form method="post" action="{{ route('admin.channels.toggle', $b) }}" style="display:inline" @if ($isOn) onsubmit="return confirm('Switch {{ e($b->name) }} off? Nothing more will be sent to the booking sites.')" @endif>@csrf<button class="btn {{ $isOn ? 'btn-ghost' : 'btn-primary' }} btn-sm">{{ $isOn ? 'Switch off' : 'Switch on' }}</button></form>
            @endif
          </td>
        </tr>
      @empty
        <tr><td colspan="4" class="muted">No business has rooms or holiday lets switched on.</td></tr>
      @endforelse
      </tbody>
    </table>
    <p class="muted">Switching on creates the business, its room types and rates in Channex and sends {{ \App\Services\ChannexSync::DAYS }} days of availability and prices. The business then connects each booking site under <b>Stays, Booking sites</b>.</p>
  </div>

  <div class="card">
    <h2 style="margin-top:0">Recent activity</h2>
    <div style="overflow-x:auto"><table class="dtable chan-log" style="width:100%;table-layout:fixed"><colgroup><col style="width:92px"><col style="width:150px"><col style="width:64px"><col></colgroup><tbody>
      @forelse ($log as $l)
        <tr><td style="white-space:nowrap" class="muted">{{ \Carbon\Carbon::parse($l->created_at)->format('j M H:i') }}</td><td>{{ $l->restaurant_id ? ($names[$l->restaurant_id] ?? '') : 'All' }}</td><td><span class="pill" @if ($l->kind === 'error') style="background:#fbe9e7;color:#b3412e" @endif>{{ $l->kind }}</span></td><td>{{ $l->message }}</td></tr>
      @empty
        <tr><td class="muted">Nothing yet.</td></tr>
      @endforelse
    </tbody></table></div>
  </div>
</div>
@push('head')<style>
  .chan-log td { vertical-align: top; overflow-wrap: anywhere; font-size: 14px; }
</style>@endpush
@endsection
