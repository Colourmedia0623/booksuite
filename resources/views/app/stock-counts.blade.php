@extends('layouts.app')
@section('title', __('Stock counts'))
@section('heading', __('Stock counts'))
@php use App\Models\StockItem; $r = $restaurant; @endphp
@section('content')
@include('app.stock.tabs')
<form class="card row" method="post" action="{{ route('app.stock.counts.start', $r) }}" style="gap:10px;align-items:end;flex-wrap:wrap">@csrf
  <label class="field" style="margin:0"><span>{{ __('Count') }}</span><select name="area"><option value="">{{ __('Everything') }}</option>@foreach (StockItem::CATEGORIES as $k => $l)<option value="{{ $k }}">{{ __(':v1 only', ['v1' => ($l)]) }}</option>@endforeach</select></label>
  <button class="btn btn-primary">{{ __('Start a count') }}</button>
  <p class="muted" style="margin:0;font-size:13px;flex-basis:100%">{{ __('Count what’s on the shelves (whole bottles plus what’s left in open ones). When you finish, stock is set to your figures and the difference is recorded, so you can see what went missing.') }}</p>
</form>
<div class="card" style="padding:8px">
  @if ($counts->isEmpty())<p class="muted" style="padding:14px;margin:0">{{ __('No counts yet.') }}</p>@else
  <table class="dtable">
    <thead><tr><th>{{ __('Started') }}</th><th>{{ __('What') }}</th><th>{{ __('By') }}</th><th>{{ __('Status') }}</th><th>{{ __('Difference') }}</th></tr></thead>
    @foreach ($counts as $c)
      @php $diff = collect($c->result ?? [])->sum('value'); @endphp
      <tr><td><a href="{{ route('app.stock.count', [$r, $c]) }}">{{ $c->created_at->format(\App\Support\Region::fmt('D j M, H:i')) }}</a></td><td>{{ $c->area ? StockItem::CATEGORIES[$c->area] : __('Everything') }}</td><td>{{ $c->by }}</td><td>{{ $c->status === 'done' ? __('Finished') : __('In progress') }}</td>
        <td class="{{ $diff < 0 ? 'neg' : 'pos' }}">{{ $c->status === 'done' ? ($diff < 0 ? '−' : '+') . \App\Models\Booking::money(abs($diff)) : '' }}</td></tr>
    @endforeach
  </table>@endif
</div>
@endsection
