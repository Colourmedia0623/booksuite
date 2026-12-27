@extends('layouts.app')
@section('title', __('Stock history'))
@section('heading', __('Stock history'))
@php use App\Models\StockMove; $r = $restaurant; @endphp
@section('content')
@include('app.stock.tabs')
<div class="row" style="gap:6px;flex-wrap:wrap;margin-bottom:12px">
  <a class="btn btn-sm {{ $reason ? 'btn-ghost' : 'btn-primary' }}" href="{{ route('app.stock.moves', $r) }}">{{ __('Everything') }}</a>
  @foreach (StockMove::REASONS as $k => $l)<a class="btn btn-sm {{ $reason === $k ? 'btn-primary' : 'btn-ghost' }}" href="{{ route('app.stock.moves', [$r, 'reason' => $k]) }}">{{ $l }}</a>@endforeach
</div>
<div class="card" style="padding:8px">
  @if ($list->isEmpty())<p class="muted" style="padding:14px;margin:0">{{ __('Nothing yet.') }}</p>@else
  <table class="dtable">
    <thead><tr><th>{{ __('When') }}</th><th>{{ __('Item') }}</th><th>{{ __('What') }}</th><th>{{ __('Change') }}</th><th>{{ __('Value') }}</th><th>{{ __('By') }}</th></tr></thead>
    @foreach ($list as $m)
      <tr><td>{{ $m->created_at->format(\App\Support\Region::fmt('D j M, H:i')) }}</td><td>{{ $m->item?->name }}</td><td>{{ StockMove::REASONS[$m->reason] ?? $m->reason }}@if ($m->ref) · {{ $m->ref }}@endif @if ($m->note)<br><small class="muted">{{ $m->note }}</small>@endif</td>
        <td class="{{ $m->change < 0 ? 'neg' : 'pos' }}">{{ $m->change > 0 ? '+' : '' }}{{ $m->item ? $m->item->show($m->change) : $m->change }}</td><td>{{ \App\Models\Booking::money((int) $m->cost_pence) }}</td><td>{{ $m->by }}</td></tr>
    @endforeach
  </table>
  <div class="pager">{{ $list->links('partials.pager') }}</div>@endif
</div>
@endsection
