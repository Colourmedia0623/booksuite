@extends('layouts.bare')
@section('title', 'Day sheet ' . $day->format(\App\Support\Region::fmt('j M')))
@push('head')
<style>
  body { background: #fff; }
  .sheet { max-width: 1000px; margin: 20px auto; padding: 0 20px; color: #111; }
  .sheet h1 { font-size: 22px; margin: 0; }
  .sheet .meta { color: #555; margin: 4px 0 16px; }
  .sheet table { width: 100%; border-collapse: collapse; font-size: 13px; }
  .sheet th, .sheet td { border-bottom: 1px solid #ccc; padding: 7px 6px; text-align: left; vertical-align: top; }
  .sheet th { font-size: 11px; text-transform: uppercase; letter-spacing: .04em; color: #555; }
  .sheet .time { font-weight: 800; white-space: nowrap; }
  .sheet .note { font-weight: 700; }
  .sheet .tick { width: 22px; height: 22px; border: 1.5px solid #888; border-radius: 4px; }
  .noprint { margin-bottom: 14px; display: flex; gap: 8px; }
  @media print { .noprint { display: none; } .sheet { margin: 0; max-width: none; } tr { break-inside: avoid; } }
</style>
@endpush
@section('content')
<div class="sheet">
  <div class="noprint">
    <button class="btn btn-primary" onclick="window.print()">{{ __('Print') }}</button>
    <a class="btn btn-ghost" href="{{ route('app.diary', [$r, 'day' => $day->format('Y-m-d')]) }}">{{ __('Back to calendar') }}</a>
  </div>
  <h1>{{ $r->name }}: {{ $day->format(\App\Support\Region::fmt('l j F Y')) }}</h1>
  <p class="meta">{{ __(':v1 bookings · :v2 covers · printed :v3', ['v1' => ($bookings->count()), 'v2' => ($bookings->sum('party')), 'v3' => ($r->wallNow()->format(\App\Support\Region::fmt('j M, H:i')))]) }}</p>
  @if ($bookings->isEmpty())
    <p>{{ __('No bookings.') }}</p>
  @else
  <table>
    <thead><tr><th>{{ __('Time') }}</th><th>{{ __('People') }}</th><th>{{ __('Table') }}</th><th>{{ __('Name') }}</th><th>{{ __('Phone') }}</th><th>{{ __('Notes and allergies') }}</th><th>{{ __('Here') }}</th></tr></thead>
    @foreach ($bookings as $b)
      <tr>
        <td class="time">{{ $b->starts_at->format('H:i') }}</td>
        <td>{{ $b->party }}</td>
        <td>{{ $b->seatName($tables) }}</td>
        <td>{{ $b->name }}@if ($b->guest && $b->guest->tags)<br><small>{{ implode(', ', $b->guest->tags) }}</small>@endif @if ($b->guest && $b->guest->visits > 1)<br><small>{{ __(':v1 visits', ['v1' => ($b->guest->visits)]) }}</small>@endif</td>
        <td>{{ $b->phone }}</td>
        <td>@if ($b->guest?->allergies)<b style="color:#9e3f43">{{ __('⚠ ALLERGIES: :v1', ['v1' => ($b->guest->allergies)]) }}</b><br>@endif @if ($b->visitLabel())<small>{{ $b->visitLabel() }}</small><br>@endif<span class="note">{{ $b->notes }}</span>@php $poLine = $b->menu_id && $b->menu ? collect($b->preorderCounts())->map(fn ($dishes, $sec) => $sec . ': ' . collect($dishes)->map(fn ($n, $dish) => $n . '× ' . $dish)->implode(', '))->implode(' · ') : null; @endphp
          @if ($poLine !== null)<br><small><b>{{ $b->menu->name }}</b> ({{ $b->preorders->count() }}/{{ $b->party }}): {{ $poLine }}</small>@endif @if ($b->staff_notes)<br><small>{{ __('Staff: :v1', ['v1' => ($b->staff_notes)]) }}</small>@endif @if ($b->guest && $b->guest->notes)<br><small>{{ __('Guest: :v1', ['v1' => ($b->guest->notes)]) }}</small>@endif</td>
        <td><div class="tick"></div></td>
      </tr>
    @endforeach
  </table>
  @endif
</div>
@endsection
