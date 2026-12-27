@extends('layouts.app')
@section('title', __('Ordering'))
@section('heading', __('Ordering'))
@php $r = $restaurant; @endphp
@section('content')
@include('app.stock.tabs')
<div class="card">
  <h2>{{ __('Running low') }}</h2>
  @if ($suggest->isEmpty())
    <p class="muted" style="margin:0">{{ __('Nothing is below its alert level. Set “Warn me below” on stock items to get suggestions here.') }}</p>
  @else
    @foreach ($suggest as $supplierId => $rows)
      <div class="kv" style="align-items:flex-start">
        <div><b>{{ $supplierId ? $suppliers[$supplierId]->name ?? __('Supplier') : __('No supplier set') }}</b><br><small class="muted">{{ collect($rows)->map(fn ($x) => $x[0]->name . ' × ' . $x[1])->implode(', ') }}</small></div>
        <form method="post" action="{{ route('app.stock.orders.new', $r) }}">@csrf<input type="hidden" name="supplier_id" value="{{ $supplierId ?: '' }}"><input type="hidden" name="suggested" value="1"><button class="btn btn-primary btn-sm">{{ __('Make an order') }}</button></form>
      </div>
    @endforeach
  @endif
  <form method="post" action="{{ route('app.stock.orders.new', $r) }}" class="row" style="gap:8px;margin-top:14px;align-items:end">@csrf
    <label class="field" style="margin:0"><span>{{ __('Or start a blank order for') }}</span><select name="supplier_id"><option value="">{{ __('No supplier') }}</option>@foreach ($suppliers as $sp)<option value="{{ $sp->id }}">{{ $sp->name }}</option>@endforeach</select></label>
    <button class="btn btn-ghost">{{ __('New order') }}</button>
  </form>
</div>
<div class="card" style="padding:8px">
  @if ($orders->isEmpty())<p class="muted" style="padding:14px;margin:0">{{ __('No orders yet.') }}</p>@else
  <table class="dtable">
    <thead><tr><th>{{ __('Order') }}</th><th>{{ __('Supplier') }}</th><th>{{ __('Items') }}</th><th>{{ __('Total') }}</th><th>{{ __('Status') }}</th></tr></thead>
    @foreach ($orders as $po)
      <tr><td><a href="{{ route('app.stock.order', [$r, $po]) }}"><b>#{{ $po->number }}</b></a><br><small class="muted">{{ $po->created_at->format(\App\Support\Region::fmt('j M')) }}</small></td><td>{{ $po->supplier?->name ?? '—' }}</td><td>{{ $po->lines->count() }}</td><td>{{ \App\Models\Booking::money($po->total()) }}</td>
        <td><span class="badge badge-{{ ['draft' => 'pending', 'sent' => 'arrived', 'received' => 'confirmed', 'cancelled' => 'cancelled'][$po->status] }}">{{ ['draft' => 'Draft', 'sent' => 'Sent', 'received' => 'Received', 'cancelled' => 'Cancelled'][$po->status] }}</span></td></tr>
    @endforeach
  </table>@endif
</div>
@endsection
