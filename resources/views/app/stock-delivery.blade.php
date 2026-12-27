@extends('layouts.app')
@section('title', __('Book in a delivery'))
@section('heading', __('Book in a delivery'))
@php $r = $restaurant; @endphp
@section('content')
@include('app.stock.tabs')
<form class="card" method="post" action="{{ route('app.stock.delivery.save', $r) }}">@csrf
  @if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
  <p class="muted" style="margin-top:0">{{ __('Got an order you placed here? Open it under Ordering and press “Received” instead; it fills this in for you.') }}</p>
  <label class="field" style="max-width:320px"><span>{{ __('Delivery note or invoice number') }}</span><input name="ref" maxlength="40"></label>
  <table class="dtable" data-lines>
    <thead><tr><th>{{ __('Item') }}</th><th>{{ __('How many came') }}</th><th>{{ __('Price each (') }}@cur{{ __(', ex VAT)') }}</th></tr></thead>
    @for ($i = 0; $i < 12; $i++)
      <tr><td><select name="lines[{{ $i }}][item]" class="input" data-item><option value="">—</option>@foreach ($items as $it)<option value="{{ $it->id }}" data-cost="{{ number_format($it->pack_cost_pence / 100, 2, '.', '') }}" data-pack="{{ $it->pack_name }}" @selected($supplierId && $it->supplier_id === $supplierId && false)>{{ $it->name }} ({{ $it->pack_name }})</option>@endforeach</select></td>
        <td><input type="number" step="0.01" min="0" name="lines[{{ $i }}][packs]" class="input" style="max-width:120px"></td>
        <td><input type="number" step="0.01" min="0" name="lines[{{ $i }}][cost]" class="input" style="max-width:120px" data-cost></td></tr>
    @endfor
  </table>
  <button class="btn btn-primary" style="margin-top:12px">{{ __('Book into stock') }}</button>
</form>
<script>
document.querySelectorAll('[data-item]').forEach(function (s) { s.addEventListener('change', function () {
  var o = s.selectedOptions[0], c = s.closest('tr').querySelector('[data-cost]'); if (o && o.getAttribute('data-cost') && !c.value) { c.value = o.getAttribute('data-cost'); }
}); });
</script>
@endsection
