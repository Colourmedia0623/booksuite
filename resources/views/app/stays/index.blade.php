@extends('layouts.app')
@section('title', __('Rooms & stays'))
@section('heading', __('Rooms & stays'))
@php $r = $restaurant; $m = fn ($p) => \App\Models\Booking::money((int) $p); $to = $from->addDays($days); @endphp
@section('actions')<a class="btn btn-primary" href="{{ route('app.stays.new', $r) }}">@include('partials.icon', ['name' => 'plus']) {{ __('New stay') }}</a><script>
(function () {
  var tape = document.querySelector('[data-tape]'); if (!tape) { return; }
  var drag = null;
  tape.addEventListener('dragstart', function (e) {
    var b = e.target.closest('[data-stay]'); if (!b) { return; }
    drag = b; b.classList.add('dragging'); e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', b.dataset.stay);
  });
  tape.addEventListener('dragend', function () { if (drag) { drag.classList.remove('dragging'); } drag = null; tape.querySelectorAll('.tcell.over').forEach(function (c) { c.classList.remove('over'); }); });
  tape.addEventListener('dragover', function (e) {
    var c = e.target.closest('.tcell'); if (!drag || !c) { return; }
    e.preventDefault(); tape.querySelectorAll('.tcell.over').forEach(function (x) { if (x !== c) { x.classList.remove('over'); } }); c.classList.add('over');
  });
  tape.addEventListener('drop', function (e) {
    var c = e.target.closest('.tcell'); if (!drag || !c) { return; }
    e.preventDefault();
    var unit = c.closest('[data-unit]').dataset.unit, date = drag.dataset.in === '1' ? drag.dataset.arrival : c.dataset.date;
    var body = new FormData(); body.append('stay', drag.dataset.stay); body.append('unit', unit); body.append('arrival', date);
    body.append('_token', document.querySelector('meta[name="csrf-token"]').content);
    fetch(tape.dataset.move, { method: 'POST', body: body, headers: { Accept: 'application/json' } }).then(function (r) { return r.json().then(function (j) { return [r.ok, j]; }); }).then(function (x) {
      if (!x[0]) { alert(x[1].message || 'That move isn’t possible.'); return; }
      location.reload();
    });
  });
})();
</script>
@endsection
@section('content')
@include('app.stays.nav')
@if ($types->isEmpty())
  <div class="card"><h2>{{ __('Set up your rooms first') }}</h2><p class="muted">{{ __('Add what guests can book (rooms, cottages, pods, pitches), how many of each, and the prices.') }}</p><a class="btn btn-primary" href="{{ route('app.stays.setup', $r) }}">{{ __('Set up rooms') }}</a></div>
@else
<div class="stats" style="margin-bottom:16px">
  <div class="stat stat-1"><b>{{ $day['arrivals']->count() }}</b><span>{{ __('Arriving today') }}</span></div>
  <div class="stat stat-2"><b>{{ $day['departures']->count() }}</b><span>{{ __('Leaving today') }}</span></div>
  <div class="stat stat-3"><b>{{ $day['inhouse']->count() }}</b><span>{{ __('Staying tonight') }}</span></div>
  <div class="stat stat-4"><b>{{ $types->flatMap->units->count() - $day['inhouse']->count() }}</b><span>{{ __('Free tonight') }}</span></div>
</div>

@if ($day['arrivals']->count() || $day['departures']->count())
<div class="grid-2" style="gap:16px;margin-bottom:16px">
  <div class="card"><h2>{{ __('Arriving today') }}</h2>
    @forelse ($day['arrivals'] as $s)<a class="row stayrow" href="{{ route('app.stays.show', [$r, $s]) }}"><span><b>{{ $s->name }}</b> · {{ $s->unit?->name ?? $s->type->name }}<br><small class="muted">{{ $s->guests() }} {{ $s->guests() === 1 ? 'guest' : 'guests' }} · {{ $s->nightCount() }} {{ $s->nightCount() === 1 ? 'night' : 'nights' }}{{ $s->eta ? ' · arriving ' . $s->eta : '' }}</small>@include('app.stays.tags', ['s' => $s])</span><span class="badge {{ $s->status === 'checked_in' ? 'badge-seated' : '' }}">{{ $s->status === 'checked_in' ? __('In') : ($s->balance() > 0 ? $m($s->balance()) . ' to pay' : __('Paid')) }}</span></a>@empty<p class="muted">{{ __('Nobody.') }}</p>@endforelse
  </div>
  <div class="card"><h2>{{ __('Leaving today') }}</h2>
    @forelse ($day['departures'] as $s)<a class="row stayrow" href="{{ route('app.stays.show', [$r, $s]) }}"><span><b>{{ $s->name }}</b> · {{ $s->unit?->name ?? $s->type->name }}</span><span class="badge {{ $s->status === 'checked_out' ? 'badge-seated' : '' }}">{{ $s->status === 'checked_out' ? __('Out') : ($s->balance() > 0 ? $m($s->balance()) . ' to pay' : __('Due out')) }}</span></a>@empty<p class="muted">{{ __('Nobody.') }}</p>@endforelse
  </div>
</div>
@endif

<form class="row daybar" method="get" style="gap:8px;align-items:center;flex-wrap:wrap;margin-bottom:10px">
  <a class="btn btn-ghost btn-sm" href="{{ route('app.stays', [$r, 'from' => $from->subDays($days)->format('Y-m-d'), 'days' => $days]) }}">‹</a>
  <a class="btn btn-ghost btn-sm" href="{{ route('app.stays', [$r, 'days' => $days]) }}">{{ __('Today') }}</a>
  <a class="btn btn-ghost btn-sm" href="{{ route('app.stays', [$r, 'from' => $from->addDays($days)->format('Y-m-d'), 'days' => $days]) }}">›</a>
  <input type="date" name="from" value="{{ $from->format('Y-m-d') }}" onchange="this.form.submit()">
  <select name="days" onchange="this.form.submit()">@foreach ([7, 14, 21, 30] as $n)<option value="{{ $n }}" @selected($days === $n)>{{ __(':v1 days', ['v1' => ($n)]) }}</option>@endforeach</select>
  <small class="muted" style="margin-left:auto">{{ __('Tap an empty night to book it, or a stay to open it.') }}</small>
</form>

@php
  // Half-day columns: each day is two columns, so a stay runs from the afternoon it arrives to the morning it leaves.
  $col = fn ($day) => 2 + 2 * $day;          // first (morning) column of a day
  $span = function ($start, $end) use ($from, $days, $col) {
      $a = (int) $from->diffInDays($start, false); $b = (int) $from->diffInDays($end, false);
      $s = $a < 0 ? 2 : $col($a) + 1;          // arrives in the afternoon (or before the range)
      $e = $b >= $days ? $col($days) : $col($b) + 1;   // leaves in the morning (or after the range)
      return [$s, $e, $a < 0, $b >= $days];
  };
@endphp
<div class="card tape" style="--days: {{ $days }}; --days2: {{ $days * 2 }}; padding:0; overflow-x:auto" data-tape data-move="{{ route('app.stays.move', $r) }}">
  <div class="tape-in">
    <div class="trow thead"><div class="tunit"></div>
      @for ($i = 0; $i < $days; $i++)@php $d = $from->addDays($i); @endphp<div class="tday{{ $d->equalTo($today) ? ' today' : '' }}{{ in_array($d->dayOfWeekIso, [6, 7]) ? ' wkend' : '' }}" style="grid-column: {{ $col($i) }} / span 2"><small>{{ $d->format('D') }}</small><b>{{ $d->format('j') }}</b>@if ($d->day === 1 || $i === 0)<small>{{ $d->format('M') }}</small>@endif</div>@endfor
    </div>
    @foreach ($types as $t)
      <div class="trow tgrouprow"><div class="tunit tgroup"><b>{{ $t->name }}</b></div>
        @for ($i = 0; $i < $days; $i++)@php $x = $summary[$t->id][$i] ?? null; @endphp<div class="tsum{{ $x && $x['free'] === 0 ? ' full' : '' }}" style="grid-column: {{ $col($i) }} / span 2" title="{{ $x ? $x['free'] . ' free' : '' }}"><b>{{ $x['free'] ?? '' }}</b><small>{{ $x && $x['price'] ? $m($x['price']) : '' }}</small></div>@endfor
      </div>
      @foreach ($t->units as $u)
        <div class="trow" data-unit="{{ $u->id }}">
          <div class="tunit"><b>{{ $u->name }}</b>@if ($u->housekeeping !== 'clean')<small class="hk hk-{{ $u->housekeeping }}">{{ \App\Models\StayUnit::HOUSEKEEPING[$u->housekeeping] }}</small>@endif</div>
          @for ($i = 0; $i < $days; $i++)@php $d = $from->addDays($i); @endphp<a class="tcell{{ $d->equalTo($today) ? ' today' : '' }}{{ in_array($d->dayOfWeekIso, [6, 7]) ? ' wkend' : '' }}" style="grid-column: {{ $col($i) }} / span 2" data-date="{{ $d->format('Y-m-d') }}" href="{{ route('app.stays.new', [$r, 'unit' => $u->id, 'date' => $d->format('Y-m-d')]) }}" aria-label="Book {{ $u->name }} on {{ $d->format(\App\Support\Region::fmt('j M')) }}"></a>@endfor
          @foreach ($stays->get($u->id, collect()) as $s)
            @php [$a, $b, $cutL, $cutR] = $span($s->arrival, $s->departure); $movable = in_array($s->status, ['confirmed', 'awaiting_payment', 'checked_in'], true); @endphp
            @if ($b > $a)<a class="tbar st-{{ $s->status }}{{ $cutL ? ' cutl' : '' }}{{ $cutR ? ' cutr' : '' }}" style="grid-column: {{ $a }} / {{ $b }}" href="{{ route('app.stays.show', [$r, $s]) }}" title="{{ $s->name }} · {{ $s->dates() }}{{ $movable ? ' · drag to move' : '' }}" @if ($movable) draggable="true" data-stay="{{ $s->id }}" data-nights="{{ $s->nightCount() }}" data-arrival="{{ $s->arrival->format('Y-m-d') }}" data-in="{{ $s->status === 'checked_in' ? 1 : 0 }}" @endif><b>{{ $s->name }}</b><small>{{ $s->guests() }}p{{ $s->pets ? __(' · dog') : '' }}{{ $s->balance() > 0 && $s->status !== 'checked_out' ? ' · ' . $m($s->balance()) : '' }}</small></a>@endif
          @endforeach
          @foreach ($blocks->get($u->id, collect()) as $bl)
            @php [$a, $b, $cutL, $cutR] = $span(\Carbon\CarbonImmutable::parse($bl->date_from), \Carbon\CarbonImmutable::parse($bl->date_to)); @endphp
            @if ($b > $a)<span class="tbar block {{ $bl->source === 'manual' ? 'manual' : 'ext' }}{{ $cutL ? ' cutl' : '' }}{{ $cutR ? ' cutr' : '' }}" style="grid-column: {{ $a }} / {{ $b }}" title="{{ $bl->label() }}"><b>{{ $bl->label() }}</b>@if ($bl->source === 'manual')<form method="post" action="{{ route('app.stays.unblock', [$r, $bl]) }}" onsubmit="return confirm('Reopen these dates?')">@csrf<button aria-label="{{ __('Reopen') }}">✕</button></form>@endif</span>@endif
          @endforeach
        </div>
      @endforeach
    @endforeach
  </div>
</div>
<p class="muted" style="font-size:12.5px;margin-bottom:0">{{ __('Drag a booking to another room or other dates to move it. Numbers under each room type: rooms free that night, and the price.') }}</p>
<p class="muted" style="font-size:12.5px"><span class="legend st-confirmed"></span> {{ __('Booked') }} <span class="legend st-checked_in"></span> {{ __('Checked in') }} <span class="legend st-checked_out"></span> {{ __('Checked out') }} <span class="legend st-awaiting_payment"></span> {{ __('Waiting for payment') }} <span class="legend ext"></span> {{ __('Booked elsewhere (calendar sync)') }} <span class="legend manual"></span> {{ __('Closed') }}</p>

<details class="card" style="margin-top:14px"><summary style="cursor:pointer;font-weight:700">{{ __('Close a room for some dates') }}</summary>
  <form method="post" action="{{ route('app.stays.block', $r) }}" class="row" style="gap:8px;flex-wrap:wrap;margin-top:10px;align-items:flex-end">@csrf
    <label class="field" style="margin:0"><span>{{ __('Room') }}</span><select name="unit">@foreach ($types as $t)@foreach ($t->units as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach @endforeach</select></label>
    <label class="field" style="margin:0"><span>{{ __('From') }}</span><input type="date" name="from" required value="{{ $today->format('Y-m-d') }}"></label>
    <label class="field" style="margin:0"><span>{{ __('Nights') }}</span><input type="number" name="nights" min="1" max="365" value="1" required style="width:80px"></label>
    <label class="field" style="margin:0"><span>{{ __('Why') }}</span><input name="note" maxlength="120" placeholder="{{ __('e.g. Decorating') }}"></label>
    <button class="btn btn-ghost">{{ __('Close dates') }}</button>
  </form>
</details>
@endif
@endsection
