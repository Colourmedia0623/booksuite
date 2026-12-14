@extends('layouts.bare')
@section('title', 'Spa ' . $day->format(\App\Support\Region::fmt('j M')))
@push('head')@include('partials.print-style')@endpush
@php $r = $restaurant; $mo = fn ($p) => \App\Models\Booking::money((int) $p, $r); $fmtDay = $day->format(\App\Support\Region::fmt('l j F Y')); @endphp
@section('content')
<div class="sheet">
  <div class="noprint">
    <button class="btn btn-primary" onclick="window.print()">Print</button>
    <a class="btn btn-ghost" href="{{ route('app.spa.print', [$r, 'day' => $day->format('Y-m-d'), 'area' => $A['key']]) }}">Whole day</a>
    <a class="btn btn-ghost" href="{{ route('app.spa.print', [$r, 'day' => $day->format('Y-m-d'), 'by' => 'staff', 'area' => $A['key']]) }}">A page per {{ $A['staff1'] }}</a>
    <a class="btn btn-ghost" href="{{ route('app.spa', [$r, 'day' => $day->format('Y-m-d'), 'area' => $A['key']]) }}">Back to the calendar</a>
  </div>
  @foreach ($pages as $title => $list)
    <div class="page">
      <h1>{{ $r->name }} {{ strtolower($A['name']) }}: {{ $title ? $title . ', ' : '' }}{{ $fmtDay }}</h1>
      <p class="meta">{{ $list->count() }} {{ $list->count() === 1 ? $A['one'] : $A['many'] }} · {{ $list->sum('people') }} people · printed {{ $r->wallNow()->format(\App\Support\Region::fmt('j M, H:i')) }}</p>
      @if ($list->isEmpty())<p>Nothing booked.</p>@else
      <table>
        <thead><tr><th>Time</th><th>Guest</th><th>{{ $A['One'] }}</th>@unless ($title)<th>{{ ucfirst($A['staff1']) }}</th>@endunless<th>Where</th><th>Health and notes</th><th>Bill</th><th>Here</th></tr></thead>
        @foreach ($list as $a)
          <tr>
            <td class="time">{{ $a->starts_at->format('H:i') }}<br><small style="font-weight:400">{{ $a->ends_at->format('H:i') }}</small></td>
            <td><b>{{ $a->name }}</b>{{ $a->people > 1 ? ' · ' . $a->people . ' people' : '' }}@if ($a->stay)<br><small>Staying · {{ $a->stay->unit?->name ?? 'room to be given' }}</small>@endif @if ($a->phone)<br><small>{{ $a->phone }}</small>@endif</td>
            <td>{{ $a->service->name }}<br><small>{{ $a->service->length() }}</small></td>
            @unless ($title)<td>{{ $a->staff?->name ?? '–' }}</td>@endunless
            <td>{{ $a->room ? ($a->room->site ? $a->room->site . ': ' : '') . $a->room->name : '–' }}</td>
            <td>@if ($a->medical)<div class="health">! {{ $a->medical }}</div>@endif {{ $a->notes }}</td>
            <td class="num">{{ $mo($a->price_pence) }}<br><small>{{ $a->paid ? 'Paid' : ($a->to_room ? 'To room' : 'To pay') }}</small></td>
            <td><div class="tick"></div></td>
          </tr>
        @endforeach
      </table>
      @endif
    </div>
  @endforeach
</div>
@endsection
