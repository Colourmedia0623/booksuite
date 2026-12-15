@extends('layouts.bare')
@section('title', 'Event order: ' . $f->title)
@push('head')@include('partials.print-style')
<style>
  .fs-top { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin: 12px 0 6px; }
  .fs-top div { border: 1px solid #ccc; border-radius: 6px; padding: 8px 10px; }
  .fs-top small { display: block; font-size: 10.5px; text-transform: uppercase; letter-spacing: .05em; color: #666; }
  .fs-top b { font-size: 15px; }
  .fs-box { border: 2px solid #b3141f; border-radius: 6px; padding: 8px 12px; margin: 10px 0; }
  .fs-box > b { color: #b3141f; }
  .fs-note { background: #f3f3f3; border-left: 4px solid #333; padding: 8px 12px; margin: 8px 0; white-space: pre-line; }
  .fs-cols { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
  .fs-team { border-top: 3px solid #222; margin-top: 18px; padding-top: 4px; }
  .fs-team h2 { margin-top: 6px; }
  .fs-int { display: block; color: #8a1c1c; font-size: 12.5px; }
  .fs-chips { display: flex; flex-wrap: wrap; gap: 6px; } .fs-chips span { border: 1px solid #bbb; border-radius: 999px; padding: 2px 10px; font-size: 13px; }
  .fs-seat { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; } .fs-seat div { border: 1px solid #ccc; border-radius: 6px; padding: 6px 10px; font-size: 12.5px; } .fs-seat b { display: block; font-size: 13.5px; }
  .fs-teams { display: flex; flex-wrap: wrap; gap: 6px; margin: 8px 0; } .fs-teams a { border: 1px solid #ccc; border-radius: 999px; padding: 4px 12px; text-decoration: none; color: #222; font-size: 13px; } .fs-teams a.on { background: #222; color: #fff; }
  .fp-still { width: 100%; max-height: 420px; } .fp-room { fill: #fff; stroke: #222; stroke-width: 6; } .fp-top { fill: #f2f2f2; stroke: #333; stroke-width: 3; } .fp-name { font: 600 24px system-ui, sans-serif; text-anchor: middle; fill: #111; }
  @media print { .fs-cols { gap: 12px; } .fs-team { break-inside: avoid-page; } }
</style>
@endpush
@php
  $mo = fn ($p) => \App\Models\Booking::money((int) $p, $r); $fd = fn ($d, $x) => $d?->format(\App\Support\Region::fmt($x));
  $q = fn ($i) => rtrim(rtrim(number_format($i->qty, 2, '.', ''), '0'), '.');
  $show = fn ($k) => ! $team || $team === $k;
  $timed = collect((array) $f->timeline)->map(fn ($t) => ['time' => $t['time'] ?? '', 'text' => $t['text'] ?? '', 'staff' => ! empty($t['staff'])])
    ->merge($f->items->whereNotNull('time')->filter(fn ($i) => in_array($i->kind, ['meal', 'refreshment', 'drink', 'package'], true))->map(fn ($i) => ['time' => $i->time, 'text' => $i->name . ' for ' . $q($i), 'staff' => false]))
    ->sortBy('time')->values();
  $c = \App\Support\GuestList::counts($f);
  $tables = collect($f->tables());
  $seated = $f->guestList->where('rsvp', 'yes')->whereNotNull('table_key')->groupBy('table_key');
  $line = function ($i) use ($q) { return '<b>' . e($i->name) . '</b>' . ($i->notes ? '<br><span style="color:#555">' . e($i->notes) . '</span>' : '') . ($i->internal_notes ? '<span class="fs-int">Team: ' . e($i->internal_notes) . '</span>' : ''); };
  $teamNote = fn ($k) => ! empty($f->beo[$k]) ? '<div class="fs-note"><b>Notes:</b> ' . e($f->beo[$k]) . '</div>' : '';
@endphp
@section('content')
<div class="sheet">
  <div class="noprint">
    <button class="btn btn-primary" onclick="window.print()">Print</button><a class="btn btn-ghost" href="{{ route('app.functions.show', [$r, $f]) }}">Back</a>
    <div class="fs-teams"><a class="{{ ! $team ? 'on' : '' }}" href="{{ route('app.functions.sheet', [$r, $f]) }}">Every team</a>@foreach (\App\Models\FunctionBooking::TEAMS as $k => $l)<a class="{{ $team === $k ? 'on' : '' }}" href="{{ route('app.functions.sheet', [$r, $f, 'team' => $k]) }}">{{ $l }}</a>@endforeach
      @if (auth()->user()->can_($r, 'manager'))<a href="{{ route('app.functions.sheet', [$r, $f] + ($team ? ['team' => $team] : []) + ($prices ? [] : ['prices' => 1])) }}">{{ $prices ? 'Hide prices' : 'Show prices' }}</a>@endif</div>
  </div>
  <h1>Event order: {{ $f->title }}{{ $team ? ' · ' . \App\Models\FunctionBooking::TEAMS[$team] : '' }}</h1>
  <p class="meta">{{ $r->name }} · {{ $f->typeLabel() }} · Ref {{ $f->ref }} · {{ \App\Models\FunctionBooking::STATUSES[$f->status] }} · last changed {{ $f->updated_at?->timezone($r->timezone ?? config('app.timezone'))->format(\App\Support\Region::fmt('j M, H:i')) }} · printed {{ $r->wallNow()->format(\App\Support\Region::fmt('j M, H:i')) }}</p>
  <div class="fs-top">
    <div><small>Date</small><b>{{ $fd($f->date, 'D j M Y') }}</b></div>
    <div><small>Times</small><b>{{ $f->starts ? $f->starts . ($f->ends ? '–' . $f->ends : '') : 'To confirm' }}</b></div>
    <div><small>Numbers</small><b>{{ $c['coming'] ?: $f->guests }} {{ $f->type === 'conference' ? 'delegates' : 'guests' }}</b>@if ($c['coming'])<small>{{ $c['day'] }} all day · {{ $c['evening'] }} evening{{ $c['children'] ? ' · ' . $c['children'] . ' children' : '' }}</small>@endif</div>
    <div><small>Room and layout</small><b>{{ $f->space?->name ?? 'To confirm' }}{{ $f->layout ? ', ' . strtolower(\App\Models\FunctionSpace::LAYOUTS[$f->layout] ?? '') : '' }}</b>@if ($tables->count())<small>{{ $tables->count() }} tables, {{ $tables->sum('seats') }} seats</small>@endif</div>
  </div>
  <p class="meta" style="margin:6px 0">Organiser: <b>{{ $f->client_name }}</b>{{ $f->company ? ', ' . $f->company : '' }} · {{ $f->phone ?: $f->email }}</p>

  @if ($f->client_notes || $c['dietary']->count())
  <div class="fs-box"><b>Dietary needs and allergies</b>
    @if ($f->client_notes)<p style="margin:4px 0">{{ $f->client_notes }}</p>@endif
    @if ($c['dietary']->count())<table style="margin-top:6px"><thead><tr><th>Guest</th><th>Needs</th><th>Table</th><th>Menu</th></tr></thead>
      @foreach ($c['dietary'] as $g)<tr><td>{{ $g->name }}{{ $g->child ? ' (child)' : '' }}</td><td><b>{{ $g->dietary }}</b></td><td>{{ $tables->firstWhere('k', $g->table_key)['name'] ?? '–' }}</td><td>{{ $g->choices ? implode(' / ', array_values($g->choices)) : $g->meal }}</td></tr>@endforeach
    </table>@endif
  </div>
  @endif

  <h2>Run of the day</h2>
  @if ($timed->count())
    <table><thead><tr><th style="width:70px">Time</th><th>What happens</th><th style="width:40px">Done</th></tr></thead>
      @foreach ($timed as $t)<tr><td class="time">{{ $t['time'] ?: '–' }}</td><td>{{ $t['text'] }}@if ($t['staff']) <small style="color:#666">(team only)</small>@endif</td><td><div class="tick"></div></td></tr>@endforeach
    </table>
  @else<p class="meta">Nothing timed yet.</p>@endif

  @if ($show('kitchen'))
  <section class="fs-team"><h2>Kitchen</h2>
    @php $food = $f->items->whereIn('kind', ['package', 'meal', 'refreshment']); @endphp
    @if ($food->count())<table><thead><tr><th style="width:60px">Time</th><th>Item</th><th class="num">Number</th></tr></thead>
      @foreach ($food->sortBy('time') as $i)<tr><td class="time">{{ $i->time ?: '' }}</td><td>{!! $line($i) !!}</td><td class="num">{{ $q($i) }}</td></tr>@endforeach
    </table>@else<p class="meta">No food items.</p>@endif
    @php $courses = \App\Support\WeddingPlan::courses($f); @endphp
    @if ($courses && $c['courses'])
      <h3>Menu choices</h3>
      @foreach ($courses as $co)
        <p style="margin:4px 0"><b>{{ $co['name'] }}:</b> @foreach ($c['courses'][$co['name']] ?? [] as $m => $n){{ $m }} <b>{{ $n }}</b>{{ ! $loop->last ? ' · ' : '' }}@endforeach</p>
      @endforeach
      @if ($c['children'])<p style="margin:4px 0">Children: <b>{{ $c['children'] }}</b></p>@endif
      @if ($c['unchosen'])<p style="margin:4px 0;color:#b3141f"><b>{{ $c['unchosen'] }}</b> all-day guests haven’t chosen every course yet.</p>@endif
      @if ($tables->count())
        <h3>By table</h3>
        <table><thead><tr><th>Table</th>@foreach ($courses as $co)<th>{{ $co['name'] }}</th>@endforeach</tr></thead>
          @foreach ($tables as $t)
            @php $at = $seated[$t['k']] ?? collect(); @endphp
            <tr><td><b>{{ $t['name'] }}</b></td>@foreach ($courses as $co)<td>{{ $at->map(fn ($g) => $g->choice($co['key']))->filter()->countBy()->map(fn ($n, $m) => $n . ' ' . $m)->implode(', ') ?: '–' }}</td>@endforeach</tr>
          @endforeach
        </table>
      @endif
    @elseif ($c['meals'])<h3>Menu choices</h3><div class="fs-chips">@foreach ($c['meals'] as $m => $n)<span>{{ $m }}: <b>{{ $n }}</b></span>@endforeach @if ($c['children'])<span>Children: <b>{{ $c['children'] }}</b></span>@endif</div>
      @if ($tables->count())<h3>By table</h3><table><thead><tr><th>Table</th>@foreach (array_keys($c['meals']) as $m)<th class="num">{{ $m }}</th>@endforeach</tr></thead>
        @foreach ($tables as $t)@php $at = ($seated[$t['k']] ?? collect())->countBy('meal'); @endphp<tr><td>{{ $t['name'] }}</td>@foreach (array_keys($c['meals']) as $m)<td class="num">{{ $at[$m] ?? '' }}</td>@endforeach</tr>@endforeach
      </table>@endif
    @endif
    {!! $teamNote('kitchen') !!}
  </section>
  @endif

  @if ($show('bar'))
  <section class="fs-team"><h2>Bar</h2>
    @php $drink = $f->items->where('kind', 'drink'); @endphp
    @if ($drink->count())<table><thead><tr><th style="width:60px">Time</th><th>Item</th><th class="num">Number</th></tr></thead>
      @foreach ($drink->sortBy('time') as $i)<tr><td class="time">{{ $i->time ?: '' }}</td><td>{!! $line($i) !!}</td><td class="num">{{ $q($i) }}</td></tr>@endforeach
    </table>@else<p class="meta">No drinks packages.</p>@endif
    {!! $teamNote('bar') !!}
  </section>
  @endif

  @if ($show('setup'))
  <section class="fs-team"><h2>Set-up and housekeeping</h2>
    @include('partials.event-floor-svg')
    @if ($tables->count())<p class="meta">@foreach ($tables as $t){{ $t['name'] }} ({{ $t['seats'] }}){{ ! $loop->last ? ' · ' : '' }}@endforeach</p>@endif
    @php $kit = $f->items->whereIn('kind', ['room', 'service']); @endphp
    @if ($kit->count())<table><thead><tr><th>Item</th><th class="num">Number</th><th style="width:40px">Ready</th></tr></thead>
      @foreach ($kit as $i)<tr><td>{!! $line($i) !!}</td><td class="num">{{ $q($i) }}</td><td><div class="tick"></div></td></tr>@endforeach
    </table>@endif
    {!! $teamNote('setup') !!}
  </section>
  @endif

  @if ($show('av'))
  <section class="fs-team"><h2>AV and equipment</h2>
    @php $av = $f->items->where('kind', 'equipment'); @endphp
    @if ($av->count())<table><thead><tr><th>Item</th><th class="num">Number</th><th style="width:40px">Ready</th></tr></thead>
      @foreach ($av as $i)<tr><td>{!! $line($i) !!}</td><td class="num">{{ $q($i) }}</td><td><div class="tick"></div></td></tr>@endforeach
    </table>@else<p class="meta">No equipment.</p>@endif
    {!! $teamNote('av') !!}
  </section>
  @endif

  @if ($show('foh'))
  <section class="fs-team"><h2>Front of house</h2>
    @if ($f->notes)<div class="fs-note"><b>About this booking:</b> {{ $f->notes }}</div>@endif
    {!! $teamNote('foh') !!}
    @if ($tables->count() && $seated->count())<h3>Seating plan</h3><div class="fs-seat">
      @foreach ($tables as $t)<div><b>{{ $t['name'] }}</b>{{ ($seated[$t['k']] ?? collect())->pluck('name')->implode(', ') ?: '–' }}</div>@endforeach
    </div>@endif
  </section>
  @endif

  @if ($prices)
  <section class="fs-team"><h2>Account</h2>
    <p class="meta" style="margin:0">Total {{ $mo($f->total()) }} · paid {{ $mo($f->paid()) }} · {{ $f->due() ? $mo($f->due()) . ' still to pay' : 'paid in full' }}{{ $f->shortfall() ? ' · includes a minimum spend top-up of ' . $mo($f->shortfall()) : '' }}</p>
  </section>
  @endif
</div>
@endsection
