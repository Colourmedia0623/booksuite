@extends('layouts.bare')
@section('title', \App\Http\Controllers\App\FrontDeskController::PRINTS[$list] . ' ' . $day->format(\App\Support\Region::fmt('j M')))
@push('head')@include('partials.print-style')@endpush
@php $r = $restaurant; $mo = fn ($p) => \App\Models\Booking::money((int) $p, $r); $d = $day->format('Y-m-d'); @endphp
@section('content')
<div class="sheet">
  <div class="noprint">
    <button class="btn btn-primary" onclick="window.print()">{{ __('Print') }}</button>
    @foreach (\App\Http\Controllers\App\FrontDeskController::PRINTS as $k => $l)<a class="btn {{ $k === $list ? 'btn-primary' : 'btn-ghost' }}" href="{{ route('app.stays.print', [$r, 'day' => $d, 'list' => $k]) }}">{{ $l }}</a>@endforeach
    <a class="btn btn-ghost" href="{{ route('app.stays.desk', [$r, 'day' => $d]) }}">{{ __('Back to the front desk') }}</a>
  </div>
  <h1>{{ $r->name }}: {{ \App\Http\Controllers\App\FrontDeskController::PRINTS[$list] }}, {{ $day->format(\App\Support\Region::fmt('l j F Y')) }}</h1>
  @if ($list === 'housekeeping')
    <p class="meta">{{ __(':v1 rooms · :v2 departures · :v3 stayovers · printed :v4', ['v1' => ($rooms->count()), 'v2' => ($rooms->filter(fn ($x) => str_starts_with($x['job'], 'Departure'))->count()), 'v3' => ($rooms->filter(fn ($x) => $x['job'] === 'Stayover service')->count()), 'v4' => ($r->wallNow()->format(\App\Support\Region::fmt('j M, H:i')))]) }}</p>
    <table>
      <thead><tr><th>{{ __('Room') }}</th><th>{{ __('To do') }}</th><th>{{ __('Leaving') }}</th><th>{{ __('Arriving') }}</th><th>{{ __('Notes for the room') }}</th><th>{{ __('Done') }}</th></tr></thead>
      @foreach ($rooms as $x)
        <tr>
          <td><b>{{ $x['unit']->name }}</b></td>
          <td><b>{{ $x['job'] }}</b></td>
          <td>{{ $x['out']?->name }}</td>
          <td>@if ($x['in']){{ $x['in']->name }} · {{ $x['in']->guests() }} {{ $x['in']->guests() === 1 ? 'guest' : 'guests' }}{{ $x['in']->eta ? ' · ETA ' . $x['in']->eta : '' }}@endif</td>
          <td>@php $s = $x['in'] ?? $x['over']; @endphp @if ($s){{ $s->pets ? $s->pets . ' dog' . ($s->pets > 1 ? 's' : '') . '. ' : '' }}{{ $s->children ? $s->children . ' child' . ($s->children > 1 ? 'ren' : '') . '. ' : '' }}{{ implode(', ', (array) $s->special) }}@endif</td>
          <td><div class="tick"></div></td>
        </tr>
      @endforeach
    </table>
  @else
    <p class="meta">{{ __(':v1 :v2 · :v3 guests · printed :v4', ['v1' => ($rows->count()), 'v2' => ($rows->count() === 1 ? 'booking' : 'bookings'), 'v3' => ($rows->sum(fn ($s) => $s->guests())), 'v4' => ($r->wallNow()->format(\App\Support\Region::fmt('j M, H:i')))]) }}</p>
    @if ($rows->isEmpty())<p>{{ __('None.') }}</p>@else
    <table>
      <thead><tr><th>{{ __('Room') }}</th><th>{{ __('Guest') }}</th><th>{{ __('Stay') }}</th><th>{{ __('Guests') }}</th>@if ($list === 'arrivals')<th>{{ __('ETA') }}</th>@endif<th>{{ __('Requests and notes') }}</th><th class="num">{{ $list === 'inhouse' ? __('Bill so far') : __('To pay') }}</th><th>{{ $list === 'departures' ? __('Paid') : __('Here') }}</th></tr></thead>
      @foreach ($rows as $s)
        <tr>
          <td><b>{{ $s->unit?->name ?? __('Not given yet') }}</b><br><small>{{ $s->type?->name }}</small></td>
          <td><b>{{ $s->name }}</b><br><small>{{ $s->ref }}{{ $s->phone ? ' · ' . $s->phone : '' }}</small></td>
          <td style="white-space:nowrap">{{ $s->arrival->format(\App\Support\Region::fmt('j M')) }} – {{ $s->departure->format(\App\Support\Region::fmt('j M')) }}<br><small>{{ $s->nightCount() }} {{ $s->nightCount() === 1 ? 'night' : 'nights' }}</small></td>
          <td>{{ $s->adults }} {{ $s->adults === 1 ? 'adult' : 'adults' }}{{ $s->children ? ', ' . $s->children . ' child' . ($s->children > 1 ? 'ren' : '') : '' }}{{ $s->pets ? ', ' . $s->pets . ' dog' . ($s->pets > 1 ? 's' : '') : '' }}</td>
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
