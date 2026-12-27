@extends('layouts.app')
@section('title', $A['name'] . ' dashboard')
@section('heading', $A['name'] . ' dashboard')
@php
  $r = $restaurant; $m = fn ($p) => \App\Models\Booking::money((int) $p);
  $names = ['next' => __('Coming up'), 'now' => __('On now'), 'arrived' => __('Arrived'), 'close' => __('To close off'), 'done' => __('Completed'), 'noshow' => __('No-shows'), 'cancelled' => __('Cancelled')];
  $donut = function ($pct, $col) { $C = 2 * M_PI * 40; $p = max(0, min(100, $pct)); return '<svg viewBox="0 0 100 100" width="104" height="104" aria-hidden="true"><circle cx="50" cy="50" r="40" fill="none" stroke="#e6ece6" stroke-width="12"/>' . ($p ? '<circle cx="50" cy="50" r="40" fill="none" stroke="' . $col . '" stroke-width="12" stroke-dasharray="' . round($p / 100 * $C, 2) . ' ' . round($C, 2) . '" transform="rotate(-90 50 50)" stroke-linecap="round"/>' : '') . '<text x="50" y="56" text-anchor="middle" font-size="20" font-weight="700" fill="#1f2a22">' . $p . '%</text></svg>'; };
@endphp
@section('actions')
  <a class="btn btn-ghost" href="{{ route('app.spa.print', [$r, 'area' => $A['key']]) }}" target="_blank">{{ __('Print today') }}</a>
  <a class="btn btn-ghost" href="{{ route('app.spa', [$r, 'area' => $A['key']]) }}">{{ __('Open the calendar') }}</a>
  <a class="btn btn-primary" href="{{ route('app.hub', [$r, 'tab' => 'spa']) }}">@include('partials.icon', ['name' => 'plus']) {{ __('Book :v1 :v2', ['v1' => (in_array($A['one'][0], ['a','e','i','o','u'], true) ? 'an' : 'a'), 'v2' => ($A['one'])]) }}</a>
@endsection
@section('content')
@include('partials.leisure-tabs', ['route' => 'app.spa.dashboard'])
<h2 class="spa-day">{{ $now->format(\App\Support\Region::fmt('l j F Y')) }} <small class="muted">{{ __('Spa open :v1–:v2 · it’s :v3', ['v1' => ($open), 'v2' => ($close), 'v3' => ($now->format('H:i'))]) }}</small></h2>

<div class="sd-top">
  <div class="card sd-util">
    <h2>{{ __('How busy today') }}</h2>
    <div class="sd-donuts">
      <div>{!! $donut($stats['staffUtil'], '#5c7b7a') !!}<b>{{ $A['staff'] }}</b><small class="muted">{{ __(':v1 working', ['v1' => ($staff->count())]) }}</small></div>
      <div>{!! $donut($stats['roomUtil'], '#c0822f') !!}<b>{{ $rooms->count() ? $A['rooms'] : $A['facilities'] }}</b><small class="muted">{{ __(':v1 in use', ['v1' => ($rooms->count() ?: $facilities->count())]) }}</small></div>
    </div>
  </div>
  <div class="sd-nums">
    <a class="desk-num" href="{{ route('app.spa', $r) }}"><b>{{ $stats['treatments'] }}</b><span>{{ __('Treatments today') }}</span></a>
    <div class="desk-num"><b>{{ $m($stats['revenue']) }}</b><span>{{ __('Booked revenue · :v1 paid', ['v1' => ($m($stats['paid']))]) }}</span></div>
    <a class="desk-num{{ $tabs['now']->count() ? ' on' : '' }}" href="{{ route('app.spa.dashboard', [$r, 'tab' => 'now']) }}"><b>{{ $tabs['now']->count() }}</b><span>{{ __('In treatment now') }}</span></a>
    @if ($tabs['close']->count())<a class="desk-num warn" href="{{ route('app.spa.dashboard', [$r, 'tab' => 'close']) }}"><b>{{ $tabs['close']->count() }}</b><span>{{ __('To close off') }}</span></a>
    @else<a class="desk-num{{ $late->count() ? ' warn' : '' }}" href="{{ route('app.spa.dashboard', [$r, 'tab' => 'next']) }}"><b>{{ $late->count() }}</b><span>{{ __('Running late (not arrived)') }}</span></a>@endif
    <div class="desk-num"><b>{{ $stats['inHouse'] }}</b><span>{{ __('Hotel guests') }}</span></div>
    <div class="desk-num{{ $stats['medical'] ? ' warn' : '' }}"><b>{{ $stats['medical'] }}</b><span>{{ __('With health notes') }}</span></div>
  </div>
</div>

<div class="sd-grid">
  <div class="card" style="margin:0">
    <nav class="tabs desk-tabs">@foreach ($names as $k => $l)<a class="{{ $tab === $k ? 'on' : '' }}" href="{{ route('app.spa.dashboard', [$r, 'tab' => $k]) }}">{{ $l }} <span class="tabcount{{ $k === 'noshow' && $tabs[$k]->count() ? ' warn' : '' }}">{{ $tabs[$k]->count() }}</span></a>@endforeach</nav>
    @if ($tab === 'close' && $tabs['close']->count())<p class="muted" style="font-size:13px;margin:6px 4px 0">{{ __('These have finished but are still marked booked: mark each one done or a no-show so the reports and room bills are right.') }}</p>@endif
    @forelse ($tabs[$tab] as $a)
      <div class="sd-row{{ $late->contains('id', $a->id) ? ' late' : '' }}{{ $a->medical ? ' has-med' : '' }}">
        <span class="sd-time"><b>{{ $a->starts_at->format('H:i') }}</b><small>{{ $a->ends_at->format('H:i') }}</small></span>
        <span class="sd-dot" style="background: {{ $a->service->colourOrDefault() }}"></span>
        <span class="sd-who"><b>{{ $a->name }}</b><small class="muted">{{ $a->service->name }}{{ $a->staff ? ' · ' . $a->staff->name : '' }}{{ $a->room ? ' · ' . $a->room->name : '' }}</small>
          @if ($a->medical)<small class="spa-med">{{ __('! Health: :v1', ['v1' => (\Illuminate\Support\Str::limit($a->medical, 90))]) }}</small>@endif</span>
        <span class="sd-tags">@if ($a->stay)<em>{{ $a->stay->unit?->name ?? __('Staying') }}</em>@endif @if ($a->paid)<em>{{ __('Paid') }}</em>@endif @if ($late->contains('id', $a->id))<em class="warn">{{ __('Late') }}</em>@endif</span>
        <span class="sd-act">
          @if ($tab === 'close')<form method="post" action="{{ route('app.spa.update', [$r, $a]) }}" class="row" style="gap:4px">@csrf<button class="btn btn-primary btn-sm" name="do" value="completed">{{ __('Done') }}</button><button class="btn btn-ghost btn-sm" name="do" value="no_show">{{ __('No-show') }}</button></form>
          @elseif ($a->status === 'booked')<form method="post" action="{{ route('app.spa.update', [$r, $a]) }}">@csrf<input type="hidden" name="do" value="arrived"><button class="btn btn-primary btn-sm">{{ __('Arrived') }}</button></form>
          @elseif ($a->status === 'arrived')<form method="post" action="{{ route('app.spa.update', [$r, $a]) }}">@csrf<input type="hidden" name="do" value="completed"><button class="btn btn-primary btn-sm">{{ __('Done') }}</button></form>@endif
        </span>
      </div>
    @empty
      <p class="muted" style="padding:12px 4px">{{ ['next' => 'Nothing else booked today.', 'now' => 'Nothing on right now.', 'arrived' => 'No one waiting.', 'done' => 'None finished yet.', 'close' => 'Everything that’s finished is closed off.', 'noshow' => 'No no-shows today.', 'cancelled' => 'No cancellations today.'][$tab] }}</p>
    @endforelse
  </div>

  <div class="card" style="margin:0">
    <h2>{{ __(':v1 today', ['v1' => ($A['staff'])]) }}</h2>
    <div class="sd-scale"><span></span>@for ($t = $openMin; $t < $openMin + $dayMins; $t += 120)<i style="left: {{ ($t - $openMin) / $dayMins * 100 }}%">{{ sprintf('%02d', intdiv($t, 60)) }}</i>@endfor</div>
    @forelse ($staff as $st)
      @php $mine = $live->where('staff_id', $st->id); $busy = $mine->sum(fn ($a) => $a->starts_at->diffInMinutes($a->ends_at)); @endphp
      <div class="sd-staff">
        <span class="sd-name"><b>{{ $st->name }}</b><small class="muted">{{ $mine->count() }} · {{ (int) round($busy / $dayMins * 100) }}%</small></span>
        <span class="sd-bar">
          @foreach ($mine as $a)
            @php $s0 = ((int) $a->starts_at->format('H') * 60 + (int) $a->starts_at->format('i')) - $openMin; @endphp
            <i style="left: {{ max(0, $s0 / $dayMins * 100) }}%; width: {{ $a->starts_at->diffInMinutes($a->ends_at) / $dayMins * 100 }}%; background: {{ $a->service->colourOrDefault() }}" title="{{ $a->starts_at->format('H:i') }} {{ $a->name }} · {{ $a->service->name }}"></i>
          @endforeach
          @php $nowX = ((int) $now->format('H') * 60 + (int) $now->format('i') - $openMin) / $dayMins * 100; @endphp
          @if ($nowX > 0 && $nowX < 100)<b class="sd-now" style="left: {{ $nowX }}%"></b>@endif
        </span>
      </div>
    @empty
      <p class="muted">{{ __('No :v1 set up yet. Add them in Staff.', ['v1' => (strtolower($A['staff']))]) }}</p>
    @endforelse
    @if ($facilities->count())
      <h3 style="margin:18px 0 6px">{{ __('Facilities') }}</h3>
      @foreach ($facilities as $f)
        @php $in = $live->where('room_id', $f->id)->filter(fn ($a) => $a->starts_at->lte($now) && $a->ends_at->gt($now))->count(); $today = $live->where('room_id', $f->id)->count(); @endphp
        <p class="sd-fac"><b>{{ $f->name }}</b> <span class="muted">{{ __(':v1 of :v2 in now · :v3 booked today', ['v1' => ($in), 'v2' => ($f->capacity), 'v3' => ($today)]) }}</span></p>
      @endforeach
    @endif
  </div>
</div>

<div class="sd-grid" style="margin-top:16px">
  <div class="card" style="margin:0">
    <div class="row" style="justify-content:space-between;flex-wrap:wrap;gap:8px">
      <h2 style="margin:0">{{ __('The days ahead') }}</h2>
      <nav class="tabs" style="margin:0">@foreach ([7 => '7 days', 14 => '14 days', 30 => '30 days'] as $k => $l)<a class="{{ $span === $k ? 'on' : '' }}" href="{{ route('app.spa.dashboard', [$r, 'tab' => $tab, 'span' => $k]) }}">{{ $l }}</a>@endforeach</nav>
    </div>
    @php $W = 760; $H = 160; $pad = 36; $n = count($forecast); $bw = ($W - $pad) / max(1, $n); $maxC = max(1, max(array_column($forecast, 'count'))); @endphp
    <svg viewBox="0 0 {{ $W }} {{ $H + 34 }}" class="desk-chart" role="img" aria-label="Bookings by day">
      @foreach ([0, 0.5, 1] as $g)
        <line x1="{{ $pad }}" x2="{{ $W }}" y1="{{ $H - $g * ($H - 10) }}" y2="{{ $H - $g * ($H - 10) }}" stroke="#e6e2da"/>
        <text x="{{ $pad - 6 }}" y="{{ $H - $g * ($H - 10) + 4 }}" text-anchor="end" font-size="10" fill="#6b746c">{{ (int) round($g * $maxC) }}</text>
      @endforeach
      @foreach ($forecast as $i => $f)
        @php $h = $f['count'] / $maxC * ($H - 10); $x = $pad + $i * $bw; $wk = in_array($f['date']->dayOfWeekIso, [6, 7], true); @endphp
        <rect x="{{ round($x + $bw * 0.15, 1) }}" y="{{ round($H - $h, 1) }}" width="{{ round($bw * 0.7, 1) }}" height="{{ round($h, 1) }}" rx="2" fill="{{ $wk ? '#3e5b5a' : '#7d9b99' }}"><title>{{ $f['date']->format('D j M') }}: {{ $f['count'] }} treatments · {{ $m($f['revenue']) }} · therapists {{ $f['util'] }}% busy</title></rect>
        @if ($n <= 14 || $i % 2 === 0)<text x="{{ round($x + $bw / 2, 1) }}" y="{{ $H + 14 }}" text-anchor="middle" font-size="10" fill="#4b544d">{{ $f['date']->format('D') }}</text><text x="{{ round($x + $bw / 2, 1) }}" y="{{ $H + 27 }}" text-anchor="middle" font-size="10" fill="#6b746c">{{ $f['date']->format('j') }}</text>@endif
      @endforeach
    </svg>
    <div class="stats" style="margin-top:12px">
      <div class="stat stat-1"><b>{{ array_sum(array_column($forecast, 'count')) }}</b><span>{{ __(':v1 booked', ['v1' => ($A['Many'])]) }}</span></div>
      <div class="stat stat-2"><b>{{ $m(array_sum(array_column($forecast, 'revenue'))) }}</b><span>{{ __('Revenue on the books') }}</span></div>
      <div class="stat stat-3"><b>{{ $n ? (int) round(array_sum(array_column($forecast, 'util')) / $n) : 0 }}%</b><span>{{ __(':v1 busy (average)', ['v1' => ($A['staff'])]) }}</span></div>
    </div>
  </div>
  <div class="card" style="margin:0">
    <h2>{{ __('Most booked') }}</h2>
    <p class="muted" style="margin-top:-6px;font-size:13px">{{ __('The last 30 days and the next 30') }}</p>
    @php $topMax = max(1, (int) $top->max('n')); @endphp
    @forelse ($top as $t)
      <div class="sd-topt"><span><b>{{ $t->service?->name }}</b><small class="muted">{{ $t->n }} · {{ $m($t->revenue) }}</small></span><i style="width: {{ $t->n / $topMax * 100 }}%; background: {{ $t->service?->colourOrDefault() }}"></i></div>
    @empty
      <p class="muted">{{ __('Nothing booked yet.') }}</p>
    @endforelse
  </div>
</div>
@endsection
