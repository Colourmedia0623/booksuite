@extends('layouts.bare')
@section('title', 'Picking list · ' . $restaurant->name)
@section('content')
@php $r = $restaurant; $money = fn ($p) => \App\Models\Booking::money((int) $p); @endphp
<style>
  body { background: #fff; }
  .pick { max-width: 820px; margin: 24px auto; padding: 0 20px; font-size: 14.5px; color: #222; }
  .pick h1 { font-size: 22px; margin: 0 0 4px; } .pick h2 { font-size: 17px; margin: 0 0 6px; }
  .pick table { width: 100%; border-collapse: collapse; margin: 8px 0 18px; } .pick td, .pick th { padding: 6px 8px; border-bottom: 1px solid #ddd; text-align: left; }
  .pick .tick { width: 22px; height: 22px; border: 1.5px solid #333; border-radius: 4px; display: inline-block; }
  .slip { border: 1.5px solid #333; border-radius: 8px; padding: 16px 18px; margin: 0 0 18px; break-inside: avoid; page-break-inside: avoid; }
  .slip .to { font-size: 15.5px; line-height: 1.45; }
  @media print { .noprint { display: none; } .slip { page-break-after: always; } .pick { margin: 0; } }
</style>
<div class="pick">
  <p class="noprint"><button class="btn btn-primary" onclick="window.print()">Print</button></p>
  <h1>Picking list · {{ $r->name }}</h1>
  <p style="color:#666;margin:0 0 10px">{{ $slips->count() }} {{ $slips->count() === 1 ? 'parcel' : 'parcels' }} from {{ $orders->count() }} {{ $orders->count() === 1 ? 'order' : 'orders' }} · {{ now()->timezone(config('app.timezone'))->format('D j M Y, H:i') }}</p>
  <table>
    <thead><tr><th style="width:40px"></th><th style="width:70px">Qty</th><th>Product</th><th style="width:90px">Parcels</th></tr></thead>
    @foreach ($lines as $l)<tr><td><span class="tick"></span></td><td><b>{{ $l['qty'] }}</b></td><td>{{ $l['name'] }}</td><td>{{ $l['orders'] }}</td></tr>@endforeach
  </table>
  <h2 style="margin-top:22px">Packing slips</h2>
  @foreach ($slips as $sl)
    @php $o = $sl['order']; @endphp
    <div class="slip">
      <div style="display:flex;justify-content:space-between;gap:12px">
        <div><b style="font-size:18px">Order #{{ $sl['number'] }}</b> · {{ $o->shop?->name }}<br><span style="color:#666">{{ ($o->placed_at ?? $o->created_at)->format('j M Y') }} · {{ ['post' => 'By post', 'collection' => 'To collect', 'delivery' => 'Local delivery'][$o->type] ?? ucfirst($o->type) }}@if ($sl['service']) · {{ $sl['service'] }}@endif</span></div>
        <div class="to">{!! implode('<br>', array_map('e', array_values($sl['to']))) !!}</div>
      </div>
      <table>
        @foreach ($sl['items'] as $i)<tr><td style="width:40px"><span class="tick"></span></td><td style="width:60px"><b>{{ $i->qty }} ×</b></td><td>{{ $i->name }}@if ($i->options)<br><small>{{ implode(', ', $i->options) }}</small>@endif</td></tr>@endforeach
      </table>
      @if ($sl['message'])<p style="margin:0 0 6px;font-size:16px"><b>Gift message for the card:</b> “{{ $sl['message'] }}”</p>@endif
      @if ($o->notes)<p style="margin:0"><b>Note:</b> {{ $o->notes }}</p>@endif
      <p style="margin:8px 0 0;color:#666">Thank you for your order. {{ $r->name }} · {{ $r->phone }}</p>
    </div>
  @endforeach
</div>
@endsection
