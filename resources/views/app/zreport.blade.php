@extends('layouts.app')
@section('title', 'Z report ' . $z->number)
@section('heading', 'Z report ' . $z->number . ' · ' . ($z->till?->name ?? $f['till'] ?? 'Till'))
@php use App\Models\Booking; $r = $restaurant; $m = fn ($p) => Booking::money((int) $p); $tz = $r->timezone; $os = (int) ($f['over_short'] ?? 0); @endphp
@section('actions')<a class="btn btn-ghost" href="{{ route('app.tills', $r) }}">All tills</a> <button type="button" class="btn btn-primary" onclick="window.print()">Print</button>@endsection
@section('content')
<div class="card zreport">
  <div class="zhead">
    <div><b>{{ $r->name }}</b><br>{{ $z->till?->name ?? $f['till'] }} · Z{{ $z->number }}</div>
    <div class="muted">{{ $z->from_at?->timezone($tz)->format(\App\Support\Region::fmt('D j M Y, H:i')) }} to {{ $z->to_at->timezone($tz)->format(\App\Support\Region::fmt('D j M Y, H:i')) }}<br>Cashed up by {{ $f['by'] ?? '—' }}</div>
  </div>
  <div class="zcash">
    <div><span>Float</span><b>{{ $m($f['float']) }}</b></div>
    <div><span>Should be in drawer</span><b>{{ $m($f['expected_cash']) }}</b></div>
    <div><span>Counted</span><b>{{ $m($f['counted'] ?? 0) }}</b></div>
    <div class="exp {{ $os < 0 ? 'neg' : ($os > 0 ? 'pos' : 'ok') }}"><span>{{ $os === 0 ? 'Spot on' : ($os < 0 ? 'Short' : 'Over') }}</span><b>{{ $m(abs($os)) }}</b></div>
  </div>
  @if ($z->note)<p><b>Note:</b> {{ $z->note }}</p>@endif
  @include('app.partials.cashup-figures')
</div>
@endsection
