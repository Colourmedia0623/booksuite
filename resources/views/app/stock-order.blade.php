@extends('layouts.app')
@section('title', 'Order #' . $po->number)
@section('heading', 'Order #' . $po->number)
@php $r = $restaurant; $draft = $po->status === 'draft'; @endphp
@section('content')
@include('app.stock.tabs')
<form class="card" method="post" action="{{ route('app.stock.order.save', [$r, $po]) }}">@csrf
  <div class="grid-3">
    <label class="field"><span>{{ __('Supplier') }}</span><select name="supplier_id" @disabled(! $draft)><option value="">—</option>@foreach ($suppliers as $sp)<option value="{{ $sp->id }}" @selected($po->supplier_id === $sp->id)>{{ $sp->name }}</option>@endforeach</select></label>
    <label class="field"><span>{{ __('Deliver on') }}</span><input type="date" name="deliver_on" value="{{ $po->deliver_on?->format('Y-m-d') }}" @disabled(! $draft)></label>
    <label class="field"><span>{{ __('Status') }}</span><input value="{{ ucfirst($po->status) }}{{ $po->sent_at ? ', sent ' . $po->sent_at->format(\App\Support\Region::fmt('j M H:i')) : '' }}" disabled></label>
  </div>
  <table class="dtable">
    <thead><tr><th>{{ __('Item') }}</th><th>{{ __('How many') }}</th><th>{{ __('Price each (') }}@cur)</th>@if ($po->status === 'sent')<th>{{ __('Received') }}</th>@endif<th>{{ __('Line') }}</th></tr></thead>
    @php $rows = $po->lines->values(); $n = $draft ? max(8, $rows->count() + 4) : $rows->count(); @endphp
    @for ($i = 0; $i < $n; $i++)
      @php $l = $rows[$i] ?? null; @endphp
      <tr>
        <td>@if ($draft)<select class="input" name="lines[{{ $i }}][item]"><option value="">—</option>@foreach ($items as $it)<option value="{{ $it->id }}" @selected($l && $l->stock_item_id === $it->id)>{{ $it->name }} ({{ $it->pack_name }})</option>@endforeach</select>@else{{ $l->item?->name }} ({{ $l->item?->pack_name }})@endif</td>
        <td>@if ($draft)<input class="input" type="number" step="0.01" min="0" name="lines[{{ $i }}][packs]" value="{{ $l?->packs }}" style="max-width:100px">@else{{ $l->packs + 0 }}@endif</td>
        <td>@if ($draft)<input class="input" type="number" step="0.01" min="0" name="lines[{{ $i }}][cost]" value="{{ $l ? number_format($l->pack_cost_pence / 100, 2, '.', '') : '' }}" style="max-width:100px">@else{{ \App\Models\Booking::money($l->pack_cost_pence) }}@endif</td>
        @if ($po->status === 'sent')<td><input class="input" type="number" step="0.01" min="0" name="received[{{ $l->id }}]" value="{{ $l->packs + 0 }}" style="max-width:100px"></td>@endif
        <td>{{ $l ? \App\Models\Booking::money((int) round($l->packs * $l->pack_cost_pence)) : '' }}</td>
      </tr>
    @endfor
    <tr><th colspan="{{ $po->status === 'sent' ? 4 : 3 }}">{{ __('Total (ex VAT)') }}</th><th>{{ \App\Models\Booking::money($po->total()) }}</th></tr>
  </table>
  <label class="field"><span>{{ __('Notes for the supplier') }}</span><input name="notes" value="{{ $po->notes }}" maxlength="500" @disabled(! $draft)></label>
  <div class="row" style="gap:8px;flex-wrap:wrap">
    @if ($draft)
      <button class="btn btn-ghost" name="do" value="save">{{ __('Save') }}</button>
      <button class="btn btn-primary" name="do" value="send">{{ __('Save and email to supplier') }}</button>
      <button class="btn btn-ghost" name="do" value="receive" onclick="return confirm('Book everything on this order into stock now?')">{{ __('Received (book in)') }}</button>
    @elseif ($po->status === 'sent')
      <button class="btn btn-primary" name="do" value="receive">{{ __('Received: book into stock') }}</button>
    @endif
    @if (in_array($po->status, ['draft', 'sent']))<button class="btn btn-danger" name="do" value="cancel" onclick="return confirm('Cancel this order?')">{{ __('Cancel order') }}</button>@endif
  </div>
</form>
@endsection
