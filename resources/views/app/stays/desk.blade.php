@extends('layouts.app')
@section('title', 'Front desk')
@section('heading', 'Front desk')
@section('actions')<a class="btn btn-ghost" href="{{ route('app.stays.print', [$restaurant, 'day' => $day->format('Y-m-d'), 'list' => 'arrivals']) }}" target="_blank">Print lists</a>@endsection
@php
  $r = $restaurant; $m = fn ($p) => \App\Models\Booking::money((int) $p);
  $isToday = $day->format('Y-m-d') === $today->format('Y-m-d');
  $q = fn ($x = []) => route('app.stays.desk', array_merge([$r, 'day' => $day->format('Y-m-d'), 'tab' => $tab, 'span' => $span], $x));
  // Donut: booked, blocked, available.
  $C = 2 * M_PI * 52; $tot = max(1, $occ['total']);
  $seg = [['booked', $occ['booked'], '#3f6b52'], ['blocked', $occ['blocked'], '#c0822f'], ['available', $occ['available'], '#dfe7df']];
  $pct = $occ['total'] ? round($occ['booked'] / $occ['total'] * 100) : 0;
@endphp
@section('content')
@include('app.stays.nav')
<div class="row" style="justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:14px">
  <div class="row" style="gap:6px;align-items:center">
    <a class="btn btn-ghost btn-sm" href="{{ $q(['day' => $day->subDay()->format('Y-m-d')]) }}" aria-label="Day before">‹</a>
    <b style="font-size:20px">{{ $isToday ? 'Today, ' : '' }}{{ $day->format(\App\Support\Region::fmt('l j F Y')) }}</b>
    <a class="btn btn-ghost btn-sm" href="{{ $q(['day' => $day->addDay()->format('Y-m-d')]) }}" aria-label="Day after">›</a>
    @unless ($isToday)<a class="btn btn-ghost btn-sm" href="{{ route('app.stays.desk', [$r, 'tab' => $tab]) }}">Today</a>@endunless
  </div>
  <form method="get" class="row" style="gap:6px"><input type="hidden" name="tab" value="{{ $tab }}"><input type="date" name="day" value="{{ $day->format('Y-m-d') }}" onchange="this.form.submit()"></form>
</div>

<div class="desk-top">
  <div class="card desk-occ">
    <h2 style="margin-bottom:6px">Rooms tonight</h2>
    <div class="row" style="gap:18px;align-items:center;flex-wrap:wrap">
      <svg viewBox="0 0 130 130" width="150" height="150" role="img" aria-label="{{ $occ['booked'] }} booked, {{ $occ['blocked'] }} blocked, {{ $occ['available'] }} available">
        @php $off = 0; @endphp
        @foreach ($seg as [$k, $n, $col])
          @if ($n > 0)<circle cx="65" cy="65" r="52" fill="none" stroke="{{ $col }}" stroke-width="18" stroke-dasharray="{{ round($n / $tot * $C, 2) }} {{ round($C, 2) }}" stroke-dashoffset="{{ round(-$off, 2) }}" transform="rotate(-90 65 65)"/>@php $off += $n / $tot * $C; @endphp @endif
        @endforeach
        @if (! $occ['total'])<circle cx="65" cy="65" r="52" fill="none" stroke="#dfe7df" stroke-width="18"/>@endif
        <text x="65" y="63" text-anchor="middle" font-size="24" font-weight="700" fill="#1f2a22">{{ $pct }}%</text>
        <text x="65" y="82" text-anchor="middle" font-size="11" fill="#5b665d">occupied</text>
      </svg>
      <ul class="desk-key">
        <li><i style="background:#3f6b52"></i><b>{{ $occ['booked'] }}</b> booked</li>
        <li><i style="background:#c0822f"></i><b>{{ $occ['blocked'] }}</b> blocked or out of order</li>
        <li><i style="background:#dfe7df"></i><b>{{ $occ['available'] }}</b> available</li>
        <li class="muted">{{ $occ['total'] }} rooms in all</li>
      </ul>
    </div>
  </div>
  <div class="desk-nums">
    <a class="desk-num" href="{{ $q(['tab' => 'arrivals']) }}"><b>{{ $counts['arrivals'] }}</b><span>Arriving</span></a>
    <a class="desk-num" href="{{ $q(['tab' => 'departures']) }}"><b>{{ $counts['departures'] }}</b><span>Leaving</span></a>
    <a class="desk-num" href="{{ $q(['tab' => 'inhouse']) }}"><b>{{ $counts['inhouse'] }}</b><span>In house</span></a>
    <a class="desk-num{{ $counts['overbookings'] ? ' warn' : '' }}" href="{{ $q(['tab' => 'overbookings']) }}"><b>{{ $counts['overbookings'] }}</b><span>To sort</span></a>
  </div>
</div>

<div class="card desk-msgs" style="margin-top:16px" data-deskmsgs>
  <div class="row" style="justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap">
    <h2 style="margin:0">Messages @if ($waiting)<span class="tabcount warn" title="Need a reply">{{ $waiting }}</span>@endif</h2>
    <a class="btn btn-ghost btn-sm" href="{{ route('app.inbox', $r) }}">Open the inbox</a>
  </div>
  @forelse ($messages as $c)
    @php $lm = $c->messages->first(); @endphp
    <a class="desk-msg{{ $c->needs_staff ? ' needs' : '' }}" href="{{ route('app.inbox', [$r, 'c' => $c->id]) }}">
      <span class="desk-msg-who"><b>{{ $c->label() }}</b><small class="muted">{{ \App\Models\Conversation::CHANNELS[$c->channel] ?? $c->channel }}{{ $c->guest ? ' · guest profile' : '' }}</small></span>
      <span class="desk-msg-text">{{ $lm ? ($lm->from === 'guest' ? '' : ($lm->from === 'ai' ? 'Assistant: ' : 'You: ')) . \Illuminate\Support\Str::limit($lm->body, 110) : '' }}</span>
      <span class="desk-msg-when">@if ($c->needs_staff)<span class="pill pill-warn">Needs a reply</span>@endif<small class="muted">{{ $c->last_at?->timezone($r->timezone)->diffForHumans(short: true) }}</small></span>
    </a>
  @empty
    <p class="muted" style="margin:10px 0 0">No messages waiting. Website chats, texts and emails from guests show here as they come in.</p>
  @endforelse
</div>

<div class="card" style="margin-top:16px">
  <nav class="tabs desk-tabs">@foreach (\App\Http\Controllers\App\FrontDeskController::TABS as $k => $l)<a class="{{ $tab === $k ? 'on' : '' }}" href="{{ $q(['tab' => $k]) }}">{{ $l }} <span class="tabcount{{ $k === 'overbookings' && $counts[$k] ? ' warn' : '' }}">{{ $counts[$k] }}</span></a>@endforeach</nav>
  @if ($list->isEmpty())
    <p class="muted" style="padding:14px 4px">{{ ['arrivals' => 'Nobody arriving.', 'departures' => 'Nobody leaving.', 'inhouse' => 'Nobody checked in.', 'stayovers' => 'No one staying on through.', 'bookings' => 'No stays booked on this day.', 'cancellations' => 'No cancellations.', 'overbookings' => 'Every stay has a room it can use. Nothing to sort.'][$tab] }}</p>
  @else
  <div style="overflow-x:auto">
  <table class="dtable desk-table">
    <tr><th style="text-align:left">Guest</th><th style="text-align:left">Room</th><th style="text-align:left">Dates</th><th style="text-align:right">Guests</th><th style="text-align:right">To pay</th><th style="text-align:left">{{ $tab === 'overbookings' ? 'Problem' : 'Status' }}</th><th></th></tr>
    @foreach ($list as $s)
      <tr>
        <td><a href="{{ route('app.stays.show', [$r, $s]) }}"><b>{{ $s->name }}</b></a>@if ($s->eta && $tab === 'arrivals')<br><small class="muted">Arriving about {{ $s->eta }}</small>@endif @if ($s->special || $s->requests)<br><small class="muted">{{ \Illuminate\Support\Str::limit(implode(' · ', array_filter(array_merge((array) $s->special, [$s->requests]))), 70) }}</small>@endif</td>
        <td>{{ $s->unit?->name ?? '—' }}<br><small class="muted">{{ $s->type?->name }}</small></td>
        <td>{{ $s->arrival->format(\App\Support\Region::fmt('j M')) }} – {{ $s->departure->format(\App\Support\Region::fmt('j M')) }}<br><small class="muted">{{ $s->nightCount() }} night{{ $s->nightCount() === 1 ? '' : 's' }}</small></td>
        <td align="right">{{ $s->guests() }}{{ $s->pets ? ' + ' . $s->pets . ' dog' . ($s->pets > 1 ? 's' : '') : '' }}</td>
        <td align="right">{{ $s->balance() > 0 ? $m($s->balance()) : 'Paid' }}</td>
        <td>@if ($tab === 'overbookings')<span class="pill pill-warn">{{ $s->problem }}</span>@else<span class="pill">{{ \App\Models\Stay::STATUSES[$s->status] ?? $s->status }}</span>@endif</td>
        <td align="right" class="desk-act">
          @if (in_array($tab, ['arrivals', 'overbookings'], true) && (! $s->stay_unit_id || $tab === 'overbookings'))
            @php $opts = $free[$s->id] ?? collect(); @endphp
            @if ($opts->isNotEmpty())
              <form method="post" action="{{ route('app.stays.assign', [$r, $s]) }}" class="row" style="gap:6px;justify-content:flex-end">@csrf
                <select name="unit" aria-label="Room for {{ $s->name }}">@foreach ($opts as $u)<option value="{{ $u->id }}">{{ $u->name }}{{ $u->stay_type_id !== $s->stay_type_id ? ' (' . $u->type->name . ')' : '' }}</option>@endforeach</select>
                <button class="btn btn-primary btn-sm">Assign</button>
              </form>
            @else<small class="muted">No room free for those nights</small>@endif
          @elseif ($tab === 'arrivals' && $s->status === 'confirmed' && $s->arrival->format('Y-m-d') <= $today->format('Y-m-d'))
            <form method="post" action="{{ route('app.stays.status', [$r, $s]) }}">@csrf<input type="hidden" name="do" value="check_in"><button class="btn btn-primary btn-sm">Check in</button></form>
          @elseif (in_array($tab, ['departures', 'inhouse'], true) && $s->status === 'checked_in')
            @if ($s->balance() > 0)<a class="btn btn-ghost btn-sm" href="{{ route('app.stays.show', [$r, $s]) }}#bill">Settle bill</a>
            @else<form method="post" action="{{ route('app.stays.status', [$r, $s]) }}">@csrf<input type="hidden" name="do" value="check_out"><button class="btn btn-primary btn-sm">Check out</button></form>@endif
          @else
            <a class="btn btn-ghost btn-sm" href="{{ route('app.stays.show', [$r, $s]) }}">Open</a>
          @endif
        </td>
      </tr>
    @endforeach
  </table>
  </div>
  @endif
</div>

<div class="card" style="margin-top:16px">
  <div class="row" style="justify-content:space-between;flex-wrap:wrap;gap:8px">
    <h2 style="margin:0">Forecast</h2>
    <nav class="tabs" style="margin:0">@foreach ([7 => '7 days', 14 => '14 days', 30 => '30 days'] as $k => $l)<a class="{{ $span === $k ? 'on' : '' }}" href="{{ $q(['span' => $k]) }}">{{ $l }}</a>@endforeach</nav>
  </div>
  <div class="stats" style="margin:14px 0">
    <div class="stat stat-1"><b>{{ $total['occupancy'] }}%</b><span>Occupancy · {{ $total['sold'] }} of {{ $total['available'] }} room nights</span></div>
    <div class="stat stat-2"><b>{{ $m($total['revenue']) }}</b><span>Room income on the books</span></div>
    <div class="stat stat-3"><b>{{ $m($total['adr']) }}</b><span>Average price a night (ADR)</span></div>
    <div class="stat stat-4"><b>{{ $m($total['revpar']) }}</b><span>Income per room per night (RevPAR)</span></div>
  </div>
  @php
    $W = 900; $H = 170; $pad = 42; $n = count($forecast); $bw = ($W - $pad) / max(1, $n);
    $maxRev = max(1, max(array_column($forecast, 'revenue')));
  @endphp
  <svg viewBox="0 0 {{ $W }} {{ $H + 34 }}" class="desk-chart" role="img" aria-label="Occupancy by night">
    @foreach ([0, 50, 100] as $g)
      <line x1="{{ $pad }}" x2="{{ $W }}" y1="{{ $H - $g / 100 * ($H - 10) }}" y2="{{ $H - $g / 100 * ($H - 10) }}" stroke="#e6e2da"/>
      <text x="{{ $pad - 6 }}" y="{{ $H - $g / 100 * ($H - 10) + 4 }}" text-anchor="end" font-size="10" fill="#6b746c">{{ $g }}%</text>
    @endforeach
    @foreach ($forecast as $i => $f)
      @php $h = $f['occupancy'] / 100 * ($H - 10); $x = $pad + $i * $bw; $wk = in_array($f['date']->dayOfWeekIso, [5, 6], true); @endphp
      <rect x="{{ round($x + $bw * 0.15, 1) }}" y="{{ round($H - $h, 1) }}" width="{{ round($bw * 0.7, 1) }}" height="{{ round(max($h, 0), 1) }}" fill="{{ $wk ? '#2c5440' : '#5b8a6d' }}" rx="2"><title>{{ $f['date']->format(\App\Support\Region::fmt('D j M')) }}: {{ $f['occupancy'] }}% · {{ $m($f['revenue']) }}</title></rect>
      @if ($n <= 14 || $i % 2 === 0)<text x="{{ round($x + $bw / 2, 1) }}" y="{{ $H + 14 }}" text-anchor="middle" font-size="10" fill="#4b544d">{{ $f['date']->format('D') }}</text><text x="{{ round($x + $bw / 2, 1) }}" y="{{ $H + 27 }}" text-anchor="middle" font-size="10" fill="#6b746c">{{ $f['date']->format('j') }}</text>@endif
    @endforeach
  </svg>
  <div style="overflow-x:auto;margin-top:10px">
  <table class="dtable desk-fc">
    <tr><th style="text-align:left">Night</th><th style="text-align:right">Occupancy</th><th style="text-align:right">Room nights</th><th style="text-align:right">ADR</th><th style="text-align:right">RevPAR</th><th style="text-align:right">Room income</th></tr>
    @foreach ($forecast as $f)
      <tr><td><a href="{{ route('app.stays.desk', [$r, 'day' => $f['date']->format('Y-m-d'), 'span' => $span]) }}">{{ $f['date']->format(\App\Support\Region::fmt('D j M')) }}</a></td><td align="right">{{ $f['occupancy'] }}%</td><td align="right">{{ $f['sold'] }} / {{ $f['available'] }}</td><td align="right">{{ $f['sold'] ? $m($f['adr']) : '—' }}</td><td align="right">{{ $m($f['revpar']) }}</td><td align="right">{{ $m($f['revenue']) }}</td></tr>
    @endforeach
  </table>
  </div>
  <p class="muted" style="font-size:12.5px;margin-bottom:0">Counts confirmed stays only. Nights from Airbnb, Booking.com or Vrbo show as booked on the calendar, but their prices stay with those sites.</p>
</div>
<script>
// New messages appear without reloading: the panel is fetched again every minute.
(function () {
  var box = document.querySelector('[data-deskmsgs]'); if (!box) { return; }
  setInterval(function () {
    if (document.hidden) { return; }
    fetch(location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }).then(function (r) { return r.text(); }).then(function (h) {
      var n = new DOMParser().parseFromString(h, 'text/html').querySelector('[data-deskmsgs]');
      if (n) { box.innerHTML = n.innerHTML; }
    }).catch(function () {});
  }, 60000);
})();
</script>
@endsection
