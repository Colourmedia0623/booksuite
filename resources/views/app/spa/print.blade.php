@extends('layouts.bare')
@section('title', 'Spa ' . $day->format(\App\Support\Region::fmt('j M')))
@push('head')@include('partials.print-style')@endpush
@php $r = $restaurant; $mo = fn ($p) => \App\Models\Booking::money((int) $p, $r); $fmtDay = $day->format(\App\Support\Region::fmt('l j F Y')); @endphp
@section('content')
<div class="sheet">
  <div class="noprint">
    <button class="btn btn-primary" onclick="window.print()">{{ __('Print') }}</button>
    <a class="btn btn-ghost" href="{{ route('app.spa.print', [$r, 'day' => $day->format('Y-m-d'), 'area' => $A['key']]) }}">{{ __('Whole day') }}</a>
    <a class="btn btn-ghost" href="{{ route('app.spa.print', [$r, 'day' => $day->format('Y-m-d'), 'by' => 'staff', 'area' => $A['key']]) }}">{{ __('A page per :v1', ['v1' => ($A['staff1'])]) }}</a>
    <a class="btn btn-ghost" href="{{ route('app.spa', [$r, 'day' => $day->format('Y-m-d'), 'area' => $A['key']]) }}">{{ __('Back to the calendar') }}</a>
  </div>
  @foreach ($pages as $title => $list)
    <div class="page">
      <h1>{{ $r->name }} {{ strtolower($A['name']) }}: {{ $title ? $title . ', ' : '' }}{{ $fmtDay }}</h1>
      <p class="meta">{{ __(':v1 :v2 · :v3 people · printed :v4', ['v1' => ($list->count()), 'v2' => ($list->count() === 1 ? $A['one'] : $A['many']), 'v3' => ($list->sum('people')), 'v4' => ($r->wallNow()->format(\App\Support\Region::fmt('j M, H:i')))]) }}</p>
      @if ($list->isEmpty())<p>{{ __('Nothing booked.') }}</p>@else
      <table>
        <thead><tr><th>{{ __('Time') }}</th><th>{{ __('Guest') }}</th><th>{{ $A['One'] }}</th>@unless ($title)<th>{{ ucfirst($A['staff1']) }}</th>@endunless<th>{{ __('Where') }}</th><th>{{ __('Health and notes') }}</th><th>{{ __('Bill') }}</th><th>{{ __('Here') }}</th></tr></thead>
        @foreach ($list as $a)
          <tr>
            <td class="time">{{ $a->starts_at->format('H:i') }}<br><small style="font-weight:400">{{ $a->ends_at->format('H:i') }}</small></td>
            <td><b>{{ $a->name }}</b>{{ $a->people > 1 ? ' · ' . $a->people . ' people' : '' }}@if ($a->stay)<br><small>{{ __('Staying · :v1', ['v1' => ($a->stay->unit?->name ?? 'room to be given')]) }}</small>@endif @if ($a->phone)<br><small>{{ $a->phone }}</small>@endif</td>
            <td>{{ $a->service->name }}<br><small>{{ $a->service->length() }}</small></td>
            @unless ($title)<td>{{ $a->staff?->name ?? '–' }}</td>@endunless
            <td>{{ $a->room ? ($a->room->site ? $a->room->site . ': ' : '') . $a->room->name : '–' }}</td>
            <td>@if ($a->medical)<div class="health">! {{ $a->medical }}</div>@endif {{ $a->notes }}</td>
            <td class="num">{{ $mo($a->price_pence) }}<br><small>{{ $a->paid ? __('Paid') : ($a->to_room ? __('To room') : __('To pay')) }}</small></td>
            <td><div class="tick"></div></td>
          </tr>
        @endforeach
      </table>
      @endif
    </div>
  @endforeach
</div>
@endsection
