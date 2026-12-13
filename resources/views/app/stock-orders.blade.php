@extends('layouts.app')
@section('title', 'Ordering')
@section('heading', 'Ordering')
@php $r = $restaurant; @endphp
@section('content')
@include('app.stock.tabs')
<div class="card">
  <h2>Running low</h2>
  @if ($suggest->isEmpty())
    <p class="muted" style="margin:0">Nothing is below its alert level. Set “Warn me below” on stock items to get suggestions here.</p>
  @else
    @foreach ($suggest as $supplierId => $rows)
      <div class="kv" style="align-items:flex-start">
        <div><b>{{ $supplierId ? $suppliers[$supplierId]->name ?? 'Supplier' : 'No supplier set' }}</b><br><small class="muted">{{ collect($rows)->map(fn ($x) => $x[0]->name . ' × ' . $x[1])->implode(', ') }}</small></div>
        <form method="post" action="{{ route('app.stock.orders.new', $r) }}">@csrf<input type="hidden" name="supplier_id" value="{{ $supplierId ?: '' }}"><input type="hidden" name="suggested" value="1"><button class="btn btn-primary btn-sm">Make an order</button></form>
      </div>
    @endforeach
  @endif
  <form method="post" action="{{ route('app.stock.orders.new', $r) }}" class="row" style="gap:8px;margin-top:14px;align-items:end">@csrf
    <label class="field" style="margin:0"><span>Or start a blank order for</span><select name="supplier_id"><option value="">No supplier</option>@foreach ($suppliers as $sp)<option value="{{ $sp->id }}">{{ $sp->name }}</option>@endforeach</select></label>
    <button class="btn btn-ghost">New order</button>
  </form>
</div>
<div class="card" style="padding:8px">
  @if ($orders->isEmpty())<p class="muted" style="padding:14px;margin:0">No orders yet.</p>@else
  <table class="dtable">
    <thead><tr><th>Order</th><th>Supplier</th><th>Items</th><th>Total</th><th>Status</th></tr></thead>
    @foreach ($orders as $po)
      <tr><td><a href="{{ route('app.stock.order', [$r, $po]) }}"><b>#{{ $po->number }}</b></a><br><small class="muted">{{ $po->created_at->format(\App\Support\Region::fmt('j M')) }}</small></td><td>{{ $po->supplier?->name ?? '—' }}</td><td>{{ $po->lines->count() }}</td><td>{{ \App\Models\Booking::money($po->total()) }}</td>
        <td><span class="badge badge-{{ ['draft' => 'pending', 'sent' => 'arrived', 'received' => 'confirmed', 'cancelled' => 'cancelled'][$po->status] }}">{{ ['draft' => 'Draft', 'sent' => 'Sent', 'received' => 'Received', 'cancelled' => 'Cancelled'][$po->status] }}</span></td></tr>
    @endforeach
  </table>@endif
</div>
@endsection
