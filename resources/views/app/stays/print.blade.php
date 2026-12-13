@extends('layouts.bare')
@section('title', \App\Http\Controllers\App\FrontDeskController::PRINTS[$list] . ' ' . $day->format(\App\Support\Region::fmt('j M')))
@push('head')@include('partials.print-style')@endpush
@php $r = $restaurant; $mo = fn ($p) => \App\Models\Booking::money((int) $p, $r); $d = $day->format('Y-m-d'); @endphp
@section('content')
<div class="sheet">
  <div class="noprint">
    <button class="btn btn-primary" onclick="window.print()">Print</button>
    @foreach (\App\Http\Controllers\App\FrontDeskController::PRINTS as $k => $l)<a class="btn {{ $k === $list ? 'btn-primary' : 'btn-ghost' }}" href="{{ route('app.stays.print', [$r, 'day' => $d, 'list' => $k]) }}">{{ $l }}</a>@endforeach
    <a class="btn btn-ghost" href="{{ route('app.stays.desk', [$r, 'day' => $d]) }}">Back to the front desk</a>
  </div>
  <h1>{{ $r->name }}: {{ \App\Http\Controllers\App\FrontDeskController::PRINTS[$list] }}, {{ $day->format(\App\Support\Region::fmt('l j F Y')) }}</h1>
  @if ($list === 'housekeeping')
    <p class="meta">{{ $rooms->count() }} rooms · {{ $rooms->filter(fn ($x) => str_starts_with($x['job'], 'Departure'))->count() }} departures · {{ $rooms->filter(fn ($x) => $x['job'] === 'Stayover service')->count() }} stayovers · printed {{ $r->wallNow()->format(\App\Support\Region::fmt('j M, H:i')) }}</p>
    <table>
      <thead><tr><th>Room</th><th>To do</th><th>Leaving</th><th>Arriving</th><th>Notes for the room</th><th>Done</th></tr></thead>
      @foreach ($rooms as $x)
        <tr>
          <td><b>{{ $x['unit']->name }}</b></td>
          <td><b>{{ $x['job'] }}</b></td>
          <td>{{ $x['out']?->name }}</td>
          <td>@if ($x['in']){{ $x['in']->name }} · {{ $x['in']->guests() }} guest{{ $x['in']->guests() === 1 ? '' : 's' }}{{ $x['in']->eta ? ' · ETA ' . $x['in']->eta : '' }}@endif</td>
          <td>@php $s = $x['in'] ?? $x['over']; @endphp @if ($s){{ $s->pets ? $s->pets . ' dog' . ($s->pets > 1 ? 's' : '') . '. ' : '' }}{{ $s->children ? $s->children . ' child' . ($s->children > 1 ? 'ren' : '') . '. ' : '' }}{{ implode(', ', (array) $s->special) }}@endif</td>
          <td><div class="tick"></div></td>
        </tr>
      @endforeach
    </table>
  @else
    <p class="meta">{{ $rows->count() }} booking{{ $rows->count() === 1 ? '' : 's' }} · {{ $rows->sum(fn ($s) => $s->guests()) }} guests · printed {{ $r->wallNow()->format(\App\Support\Region::fmt('j M, H:i')) }}</p>
    @if ($rows->isEmpty())<p>None.</p>@else
    <table>
      <thead><tr><th>Room</th><th>Guest</th><th>Stay</th><th>Guests</th>@if ($list === 'arrivals')<th>ETA</th>@endif<th>Requests and notes</th><th class="num">{{ $list === 'inhouse' ? 'Bill so far' : 'To pay' }}</th><th>{{ $list === 'departures' ? 'Paid' : 'Here' }}</th></tr></thead>
      @foreach ($rows as $s)
        <tr>
          <td><b>{{ $s->unit?->name ?? 'Not given yet' }}</b><br><small>{{ $s->type?->name }}</small></td>
          <td><b>{{ $s->name }}</b><br><small>{{ $s->ref }}{{ $s->phone ? ' · ' . $s->phone : '' }}</small></td>
          <td style="white-space:nowrap">{{ $s->arrival->format(\App\Support\Region::fmt('j M')) }} – {{ $s->departure->format(\App\Support\Region::fmt('j M')) }}<br><small>{{ $s->nightCount() }} night{{ $s->nightCount() === 1 ? '' : 's' }}</small></td>
          <td>{{ $s->adults }} adult{{ $s->adults === 1 ? '' : 's' }}{{ $s->children ? ', ' . $s->children . ' child' . ($s->children > 1 ? 'ren' : '') : '' }}{{ $s->pets ? ', ' . $s->pets . ' dog' . ($s->pets > 1 ? 's' : '') : '' }}</td>
          @if ($list === 'arrivals')<td>{{ $s->eta ?: '–' }}</td>@endif
          <td>@if ($s->dietary)<div class="health">! {{ $s->dietary }}</div>@endif {{ implode(', ', (array) $s->special) }}{{ $s->special && $s->requests ? '. ' : '' }}{{ $s->requests }}@if ($s->notes)<br><small><i>{{ $s->notes }}</i></small>@endif</td>
          <td class="num">{{ $list === 'inhouse' ? $mo($s->totalDue()) : $mo(max(0, $s->balance())) }}</td>
          <td><div class="tick"></div></td>
        </tr>
      @endforeach
    </table>
    @endif
  @endif
</div>
@endsection
