@extends('layouts.app')
@section('title', 'Rooms & stays')
@section('heading', 'Rooms & stays')
@php $r = $restaurant; $m = fn ($p) => \App\Models\Booking::money((int) $p); $to = $from->addDays($days); @endphp
@section('actions')<a class="btn btn-primary" href="{{ route('app.stays.new', $r) }}">@include('partials.icon', ['name' => 'plus']) New stay</a>@endsection
@section('content')
@include('app.stays.nav')
@if ($types->isEmpty())
  <div class="card"><h2>Set up your rooms first</h2><p class="muted">Add what guests can book (rooms, cottages, pods, pitches), how many of each, and the prices.</p><a class="btn btn-primary" href="{{ route('app.stays.setup', $r) }}">Set up rooms</a></div>
@else
<div class="stats" style="margin-bottom:16px">
  <div class="stat stat-1"><b>{{ $day['arrivals']->count() }}</b><span>Arriving today</span></div>
  <div class="stat stat-2"><b>{{ $day['departures']->count() }}</b><span>Leaving today</span></div>
  <div class="stat stat-3"><b>{{ $day['inhouse']->count() }}</b><span>Staying tonight</span></div>
  <div class="stat stat-4"><b>{{ $types->flatMap->units->count() - $day['inhouse']->count() }}</b><span>Free tonight</span></div>
</div>

@if ($day['arrivals']->count() || $day['departures']->count())
<div class="grid-2" style="gap:16px;margin-bottom:16px">
  <div class="card"><h2>Arriving today</h2>
    @forelse ($day['arrivals'] as $s)<a class="row stayrow" href="{{ route('app.stays.show', [$r, $s]) }}"><span><b>{{ $s->name }}</b> · {{ $s->unit?->name ?? $s->type->name }}<br><small class="muted">{{ $s->guests() }} guest{{ $s->guests() === 1 ? '' : 's' }} · {{ $s->nightCount() }} night{{ $s->nightCount() === 1 ? '' : 's' }}{{ $s->eta ? ' · arriving ' . $s->eta : '' }}</small>@include('app.stays.tags', ['s' => $s])</span><span class="badge {{ $s->status === 'checked_in' ? 'badge-seated' : '' }}">{{ $s->status === 'checked_in' ? 'In' : ($s->balance() > 0 ? $m($s->balance()) . ' to pay' : 'Paid') }}</span></a>@empty<p class="muted">Nobody.</p>@endforelse
  </div>
  <div class="card"><h2>Leaving today</h2>
    @forelse ($day['departures'] as $s)<a class="row stayrow" href="{{ route('app.stays.show', [$r, $s]) }}"><span><b>{{ $s->name }}</b> · {{ $s->unit?->name ?? $s->type->name }}</span><span class="badge {{ $s->status === 'checked_out' ? 'badge-seated' : '' }}">{{ $s->status === 'checked_out' ? 'Out' : ($s->balance() > 0 ? $m($s->balance()) . ' to pay' : 'Due out') }}</span></a>@empty<p class="muted">Nobody.</p>@endforelse
  </div>
</div>
@endif

<form class="row daybar" method="get" style="gap:8px;align-items:center;flex-wrap:wrap;margin-bottom:10px">
  <a class="btn btn-ghost btn-sm" href="{{ route('app.stays', [$r, 'from' => $from->subDays($days)->format('Y-m-d'), 'days' => $days]) }}">‹</a>
  <a class="btn btn-ghost btn-sm" href="{{ route('app.stays', [$r, 'days' => $days]) }}">Today</a>
  <a class="btn btn-ghost btn-sm" href="{{ route('app.stays', [$r, 'from' => $from->addDays($days)->format('Y-m-d'), 'days' => $days]) }}">›</a>
  <input type="date" name="from" value="{{ $from->format('Y-m-d') }}" onchange="this.form.submit()">
  <select name="days" onchange="this.form.submit()">@foreach ([7, 14, 21, 30] as $n)<option value="{{ $n }}" @selected($days === $n)>{{ $n }} days</option>@endforeach</select>
  <small class="muted" style="margin-left:auto">Tap an empty night to book it, or a stay to open it.</small>
</form>

<div class="card tape" style="--days: {{ $days }}; padding:0; overflow-x:auto">
  <div class="tape-in">
    <div class="trow thead"><div class="tunit"></div>
      @for ($i = 0; $i < $days; $i++)@php $d = $from->addDays($i); @endphp<div class="tday{{ $d->equalTo($today) ? ' today' : '' }}{{ in_array($d->dayOfWeekIso, [6, 7]) ? ' wkend' : '' }}"><small>{{ $d->format('D') }}</small><b>{{ $d->format('j') }}</b>@if ($d->day === 1 || $i === 0)<small>{{ $d->format('M') }}</small>@endif</div>@endfor
    </div>
    @foreach ($types as $t)
      <div class="tgroup">{{ $t->name }}</div>
      @foreach ($t->units as $u)
        <div class="trow">
          <div class="tunit"><b>{{ $u->name }}</b>@if ($u->housekeeping !== 'clean')<small class="hk hk-{{ $u->housekeeping }}">{{ \App\Models\StayUnit::HOUSEKEEPING[$u->housekeeping] }}</small>@endif</div>
          @for ($i = 0; $i < $days; $i++)@php $d = $from->addDays($i); @endphp<a class="tcell{{ $d->equalTo($today) ? ' today' : '' }}{{ in_array($d->dayOfWeekIso, [6, 7]) ? ' wkend' : '' }}" style="grid-column: {{ $i + 2 }}" href="{{ route('app.stays.new', [$r, 'unit' => $u->id, 'date' => $d->format('Y-m-d')]) }}" aria-label="Book {{ $u->name }} on {{ $d->format(\App\Support\Region::fmt('j M')) }}"></a>@endfor
          @foreach ($stays->get($u->id, collect()) as $s)
            @php $a = max(0, (int) $from->diffInDays($s->arrival, false)); $b = min($days, (int) $from->diffInDays($s->departure, false)); @endphp
            @if ($b > $a)<a class="tbar st-{{ $s->status }}" style="grid-column: {{ $a + 2 }} / {{ $b + 2 }}" href="{{ route('app.stays.show', [$r, $s]) }}" title="{{ $s->name }} · {{ $s->dates() }}"><b>{{ $s->name }}</b><small>{{ $s->guests() }}p{{ $s->pets ? ' · dog' : '' }}{{ $s->balance() > 0 && $s->status !== 'checked_out' ? ' · ' . $m($s->balance()) : '' }}</small></a>@endif
          @endforeach
          @foreach ($blocks->get($u->id, collect()) as $bl)
            @php $a = max(0, (int) $from->diffInDays(\Carbon\CarbonImmutable::parse($bl->date_from), false)); $b = min($days, (int) $from->diffInDays(\Carbon\CarbonImmutable::parse($bl->date_to), false)); @endphp
            @if ($b > $a)<span class="tbar block {{ $bl->source === 'manual' ? 'manual' : 'ext' }}" style="grid-column: {{ $a + 2 }} / {{ $b + 2 }}" title="{{ $bl->label() }}"><b>{{ $bl->label() }}</b>@if ($bl->source === 'manual')<form method="post" action="{{ route('app.stays.unblock', [$r, $bl]) }}" onsubmit="return confirm('Reopen these dates?')">@csrf<button aria-label="Reopen">✕</button></form>@endif</span>@endif
          @endforeach
        </div>
      @endforeach
    @endforeach
  </div>
</div>
<p class="muted" style="font-size:12.5px"><span class="legend st-confirmed"></span> Booked <span class="legend st-checked_in"></span> Checked in <span class="legend st-checked_out"></span> Checked out <span class="legend st-awaiting_payment"></span> Waiting for payment <span class="legend ext"></span> Booked elsewhere (calendar sync) <span class="legend manual"></span> Closed</p>

<details class="card" style="margin-top:14px"><summary style="cursor:pointer;font-weight:700">Close a room for some dates</summary>
  <form method="post" action="{{ route('app.stays.block', $r) }}" class="row" style="gap:8px;flex-wrap:wrap;margin-top:10px;align-items:flex-end">@csrf
    <label class="field" style="margin:0"><span>Room</span><select name="unit">@foreach ($types as $t)@foreach ($t->units as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach @endforeach</select></label>
    <label class="field" style="margin:0"><span>From</span><input type="date" name="from" required value="{{ $today->format('Y-m-d') }}"></label>
    <label class="field" style="margin:0"><span>Nights</span><input type="number" name="nights" min="1" max="365" value="1" required style="width:80px"></label>
    <label class="field" style="margin:0"><span>Why</span><input name="note" maxlength="120" placeholder="e.g. Decorating"></label>
    <button class="btn btn-ghost">Close dates</button>
  </form>
</details>
@endif
@endsection
