@extends('layouts.bare')
@section('title', __('Function calendar'))
@push('head')@include('partials.print-style')@endpush
@php $r = $restaurant; $fd = fn ($d, $x) => $d?->format(\App\Support\Region::fmt($x)); $byDay = $list->groupBy(fn ($f) => $f->date->format('Y-m-d')); @endphp
@section('content')
<div class="sheet">
  <div class="noprint">
    <button class="btn btn-primary" onclick="window.print()">{{ __('Print') }}</button>
    <a class="btn btn-ghost" href="{{ route('app.functions.diary', [$r, 'from' => $from->subDays($days)->format('Y-m-d'), 'days' => $days]) }}">{{ __('← Earlier') }}</a>
    <a class="btn btn-ghost" href="{{ route('app.functions.diary', [$r, 'from' => $from->addDays($days)->format('Y-m-d'), 'days' => $days]) }}">{{ __('Later →') }}</a>
    <a class="btn btn-ghost" href="{{ route('app.functions', $r) }}">{{ __('Back to functions') }}</a>
  </div>
  <h1>{{ __(':v1: functions, :v2 – :v3', ['v1' => ($r->name), 'v2' => ($fd($from, 'j M')), 'v3' => ($fd($from->addDays($days - 1), 'j M Y'))]) }}</h1>
  <p class="meta">{{ __(':v1 :v2 · :v3 guests in all', ['v1' => ($list->count()), 'v2' => ($list->count() === 1 ? 'function' : 'functions'), 'v3' => ($list->sum('guests'))]) }}</p>
  @forelse ($byDay as $day => $fs)
    <h2>{{ $fd(\Carbon\CarbonImmutable::parse($day), 'l j F') }}</h2>
    <table><thead><tr><th style="width:90px">{{ __('Times') }}</th><th>{{ __('Function') }}</th><th>{{ __('Room') }}</th><th class="num">{{ __('Guests') }}</th><th>{{ __('Food and drink') }}</th><th>{{ __('Status') }}</th></tr></thead>
      @foreach ($fs as $f)
        <tr><td class="time">{{ $f->starts }}{{ $f->ends ? '–' . $f->ends : '' }}</td>
          <td><b>{{ $f->title }}</b><br><span style="color:#555">{{ $f->typeLabel() }} · {{ $f->client_name }}</span>@if ($f->client_notes)<br><span class="health">{{ \Illuminate\Support\Str::limit($f->client_notes, 120) }}</span>@endif</td>
          <td>{{ $f->space?->name ?? '–' }}{{ $f->layout ? ', ' . strtolower(\App\Models\FunctionSpace::LAYOUTS[$f->layout] ?? '') : '' }}</td>
          <td class="num">{{ $f->guests }}</td>
          <td>{{ $f->items->whereIn('kind', ['package', 'meal', 'refreshment', 'drink'])->sortBy('time')->map(fn ($i) => trim(($i->time ? $i->time . ' ' : '') . $i->name))->implode(', ') ?: '–' }}</td>
          <td>{{ $f->statusLabel() }}</td></tr>
      @endforeach
    </table>
  @empty
    <p class="meta">{{ __('No functions in these days.') }}</p>
  @endforelse
</div>
@endsection
