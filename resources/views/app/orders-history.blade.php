@extends('layouts.app')
@section('title', __('All orders'))
@section('heading', __('All orders'))
@php $r = $restaurant; @endphp
@section('actions')<a class="btn btn-ghost" href="{{ route('app.orders', $r) }}">{{ __('← Live orders') }}</a>@endsection
@section('content')
<div class="card" style="padding:8px">
  @if ($list->isEmpty())<p class="muted" style="padding:14px;margin:0">{{ __('No orders yet.') }}</p>@else
  <table class="dtable">
    <thead><tr><th>{{ __('When') }}</th><th>{{ __('Order') }}</th><th>{{ __('Name') }}</th><th>{{ __('Total') }}</th><th>{{ __('Status') }}</th></tr></thead>
    @foreach ($list as $o)
      <tr><td>{{ $o->placed_at?->format(\App\Support\Region::fmt('D j M, H:i')) }}</td><td>{{ $o->label() }}</td><td>{{ $o->name }}</td><td>{{ $o->total() }}{{ $o->paid === 'paid' ? '' : ' (unpaid)' }}</td><td>{{ $o->statusLabel() }}</td></tr>
    @endforeach
  </table>
  <div class="pager">{{ $list->links('partials.pager') }}</div>@endif
</div>
@endsection
