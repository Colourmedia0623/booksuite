@extends('layouts.bare')
@section('title', 'Function sheet: ' . $f->title)
@push('head')@include('partials.print-style')
<style>
  .fs-top { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin: 12px 0 6px; }
  .fs-top div { border: 1px solid #ccc; border-radius: 6px; padding: 8px 10px; }
  .fs-top small { display: block; font-size: 10.5px; text-transform: uppercase; letter-spacing: .05em; color: #666; }
  .fs-top b { font-size: 15px; }
  .fs-box { border: 2px solid #b3141f; border-radius: 6px; padding: 8px 12px; margin: 10px 0; }
  .fs-box b { color: #b3141f; }
  .fs-cols { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
  @media print { .fs-cols { gap: 12px; } }
</style>
@endpush
@php $mo = fn ($p) => \App\Models\Booking::money((int) $p, $r); $fd = fn ($d, $x) => $d?->format(\App\Support\Region::fmt($x));
  $kinds = ['room' => 'Room', 'package' => 'Package'] + \App\Models\FunctionExtra::KINDS;
  $q = fn ($i) => rtrim(rtrim(number_format($i->qty, 2, '.', ''), '0'), '.');
  $timed = collect((array) $f->timeline)->map(fn ($t) => ['time' => $t['time'] ?? '', 'text' => $t['text'] ?? ''])
    ->merge($f->items->whereNotNull('time')->filter(fn ($i) => in_array($i->kind, ['meal', 'refreshment', 'drink'], true))->map(fn ($i) => ['time' => $i->time, 'text' => $i->name . ' for ' . $q($i) . ($i->notes ? '. ' . $i->notes : '')]))
    ->sortBy('time')->values();
@endphp
@section('content')
<div class="sheet">
  <div class="noprint"><button class="btn btn-primary" onclick="window.print()">Print</button><a class="btn btn-ghost" href="{{ route('app.functions.show', [$r, $f]) }}">Back to the function</a></div>
  <h1>Function sheet: {{ $f->title }}</h1>
  <p class="meta">{{ $r->name }} · {{ $f->typeLabel() }} · Ref {{ $f->ref }} · {{ \App\Models\FunctionBooking::STATUSES[$f->status] }} · printed {{ $r->wallNow()->format(\App\Support\Region::fmt('j M, H:i')) }}</p>
  <div class="fs-top">
    <div><small>Date</small><b>{{ $fd($f->date, 'D j M Y') }}</b></div>
    <div><small>Times</small><b>{{ $f->starts ? $f->starts . ($f->ends ? '–' . $f->ends : '') : 'To confirm' }}</b></div>
    <div><small>Numbers</small><b>{{ $f->guests }} {{ $f->type === 'conference' ? 'delegates' : 'guests' }}</b></div>
    <div><small>Room and layout</small><b>{{ $f->space?->name ?? 'To confirm' }}{{ $f->layout ? ', ' . strtolower(\App\Models\FunctionSpace::LAYOUTS[$f->layout] ?? '') : '' }}</b></div>
  </div>
  <p class="meta" style="margin:6px 0">Organiser: <b>{{ $f->client_name }}</b>{{ $f->company ? ', ' . $f->company : '' }} · {{ $f->phone ?: $f->email }}</p>
  @if ($f->client_notes)<div class="fs-box"><b>Dietary needs and requests:</b> {{ $f->client_notes }}</div>@endif

  <h2>Run of the day</h2>
  @if ($timed->count())
    <table><thead><tr><th style="width:70px">Time</th><th>What happens</th><th style="width:40px">Done</th></tr></thead>
      @foreach ($timed as $t)<tr><td class="time">{{ $t['time'] ?: '–' }}</td><td>{{ $t['text'] }}</td><td><div class="tick"></div></td></tr>@endforeach
    </table>
  @else<p class="meta">Nothing timed yet.</p>@endif

  <div class="fs-cols">
    <div>
      <h2>Food and drink</h2>
      @php $food = $f->items->whereIn('kind', ['package', 'meal', 'refreshment', 'drink']); @endphp
      @if ($food->count())<table><thead><tr><th>Time</th><th>Item</th><th class="num">Number</th></tr></thead>
        @foreach ($food->sortBy('time') as $i)<tr><td class="time">{{ $i->time ?: '' }}</td><td><b>{{ $i->name }}</b>@if ($i->notes)<br><span style="color:#555">{{ $i->notes }}</span>@endif</td><td class="num">{{ $q($i) }}</td></tr>@endforeach
      </table>@else<p class="meta">None.</p>@endif
    </div>
    <div>
      <h2>Equipment and set-up</h2>
      @php $kit = $f->items->whereIn('kind', ['room', 'equipment', 'service']); @endphp
      @if ($kit->count())<table><thead><tr><th>Item</th><th class="num">Number</th><th style="width:40px">Ready</th></tr></thead>
        @foreach ($kit as $i)<tr><td><b>{{ $i->name }}</b>@if ($i->notes)<br><span style="color:#555">{{ $i->notes }}</span>@endif</td><td class="num">{{ $q($i) }}</td><td><div class="tick"></div></td></tr>@endforeach
      </table>@else<p class="meta">None.</p>@endif
    </div>
  </div>

  @if ($f->notes)<h2>Notes for the team</h2><p>{{ $f->notes }}</p>@endif
  <h2>Account</h2>
  <p class="meta" style="margin:0">Total {{ $mo($f->total()) }} · paid {{ $mo($f->paid()) }} · {{ $f->due() ? $mo($f->due()) . ' still to pay' : 'paid in full' }}</p>
</div>
@endsection
