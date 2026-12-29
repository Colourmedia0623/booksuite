@extends('layouts.bare')
@section('title', 'Admin')
@section('content')
<div style="max-width:1200px;margin:30px auto;padding:0 20px">
  <div class="row" style="justify-content:space-between;margin-bottom:18px"><a class="brand" href="{{ route('app') }}">@include('partials.logo') BookSuite admin</a><span class="row"><a class="btn btn-ghost" href="{{ route('admin.dashboard') }}">Business dashboard</a><a class="btn btn-ghost" href="{{ route('admin.stripe') }}">Stripe set-up</a><a class="btn btn-ghost" href="{{ route('app') }}">Back to app</a></span></div>
  @include('partials.flash')
  <div class="stats">
    <div class="stat stat-1"><b>{{ $stats['restaurants'] }}</b><span>Businesses</span></div>
    <div class="stat stat-3"><b>{{ $stats['live'] }}</b><span>Taking bookings online</span></div>
    <div class="stat stat-2"><b>{{ $stats['bookings30'] }}</b><span>Bookings, last 30 days</span></div>
    <div class="stat stat-4"><b>{{ $stats['covers30'] }}</b><span>Covers, last 30 days</span></div>
  </div>
  <div class="row" style="margin:16px 0;justify-content:space-between;flex-wrap:wrap;gap:10px"><form method="get" class="row"><input class="input" name="q" value="{{ $q }}" placeholder="Search businesses" style="max-width:320px"><button class="btn btn-primary">Search</button></form><a class="btn btn-primary" href="{{ route('admin.business.new') }}">@include('partials.icon', ['name' => 'plus']) Add a business</a></div>
  <div class="card" style="padding:8px">
    <table class="dtable">
      <thead><tr><th>Business</th><th>Demo / test</th><th>Joined</th><th>Plan</th><th>Bookings</th><th>Free access</th><th>Modules</th></tr></thead>
      @foreach ($restaurants as $r)
        <tr>
          <td><b><a href="{{ route('app.diary', $r) }}">{{ $r->name }}</a></b><div class="muted" style="font-size:13px">{{ $r->town }} · <a href="{{ $r->publicUrl() }}" target="_blank">booking page</a></div>
            <form method="post" action="{{ route('admin.welcome', $r) }}" style="margin-top:6px" onsubmit="return confirm('Email the owner of {{ addslashes($r->name) }} a link to choose a password and log in?')">@csrf<button class="btn btn-ghost btn-sm">Email login link</button></form>
            @unless (\App\Http\Controllers\Admin\AdminController::cantRemove($r))
            <form method="post" action="{{ route('admin.destroy', $r) }}" style="margin-top:6px" onsubmit="var n = prompt('This removes {{ addslashes($r->name) }} and everything in it: bookings, guests, menus, settings and website. It can’t be undone.\n\nType the business name to confirm:'); if (n === null) return false; this.confirm_name.value = n; return true;">@csrf @method('DELETE')<input type="hidden" name="confirm_name"><button class="btn btn-ghost btn-sm" style="color:#9b3d45">Remove</button></form>
            @endunless</td>
          <td>
            @if (\App\Support\DemoReset::has($r))<span class="badge badge-confirmed">Demo</span>@endif
            @if ($r->setting('stripe_test'))<span class="badge badge-pending">Test payments</span>@endif
            <div><a href="{{ route('admin.features', $r) }}" style="font-size:12.5px">{{ \App\Support\DemoReset::has($r) || $r->setting('stripe_test') ? 'Change' : 'Mark as demo or test' }}</a></div>
          </td>
          <td>{{ $r->created_at->format('j M Y') }}</td>
          <td>{{ $r->subscribed('default') ? 'Paying' : ($r->trial_ends_at?->isFuture() ? 'Trial to ' . $r->trial_ends_at->format('j M') : 'Lapsed') }}</td>
          <td>{{ $r->bookings_count }}</td>
          <td><form method="post" action="{{ route('admin.comp', $r) }}" class="row">@csrf
            <select class="input" name="source" style="width:auto;height:34px"><option value="">—</option><option value="gdg" @selected($r->source === 'gdg')>Green Dining Guide</option></select>
            <label class="switch"><input type="hidden" name="comped" value="0"><input type="checkbox" name="comped" value="1" @checked($r->comped) onchange="this.form.submit()"></label></form></td>
          <td>
            @php
              $fo = $r->features ?? []; $nOn = count($fo['on'] ?? []); $nOff = count($fo['off'] ?? []);
              $mods = collect(\App\Support\Modules::LIST)->keys()->reject(fn ($k) => $k === 'catering')->filter(fn ($k) => \App\Support\Modules::on($r, $k))->map(fn ($k) => \App\Support\Modules::name($k));
            @endphp
            <a class="btn btn-ghost btn-sm" href="{{ route('admin.features', $r) }}">Modules</a>
            @if ($mods->count())
              <div class="muted" style="font-size:12px;margin-top:4px">{{ $mods->implode(', ') }}</div>
            @endif
            @if ($nOn || $nOff || ! empty($fo['limits']))
              <div class="muted" style="font-size:12px;margin-top:4px">{{ $nOn ? $nOn . ' on' : '' }}{{ $nOn && $nOff ? ' · ' : '' }}{{ $nOff ? $nOff . ' off' : '' }}{{ ! empty($fo['limits']) ? ($nOn || $nOff ? ' · ' : '') . 'custom limits' : '' }}</div>
            @endif
          </td>
        </tr>
      @endforeach
    </table>
  </div>
  <div class="pager">{{ $restaurants->links('partials.pager') }}</div>
</div>
@endsection
