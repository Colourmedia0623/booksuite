@extends('layouts.app')
@section('title', 'All orders')
@section('heading', 'All orders')
@php $r = $restaurant; @endphp
@section('actions')<a class="btn btn-ghost" href="{{ route('app.orders', $r) }}">← Live orders</a>@endsection
@section('content')
<div class="card" style="padding:8px">
  @if ($list->isEmpty())<p class="muted" style="padding:14px;margin:0">No orders yet.</p>@else
  <table class="dtable">
    <thead><tr><th>When</th><th>Order</th><th>Name</th><th>Total</th><th>Status</th></tr></thead>
    @foreach ($list as $o)
      <tr><td>{{ $o->placed_at?->format(\App\Support\Region::fmt('D j M, H:i')) }}</td><td>{{ $o->label() }}</td><td>{{ $o->name }}</td><td>{{ $o->total() }}{{ $o->paid === 'paid' ? '' : ' (unpaid)' }}</td><td>{{ $o->statusLabel() }}</td></tr>
    @endforeach
  </table>
  <div class="pager">{{ $list->links('partials.pager') }}</div>@endif
</div>
@endsection
