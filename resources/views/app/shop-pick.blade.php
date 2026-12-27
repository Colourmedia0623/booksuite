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
  /* Packing slip: gift message at the top (to fold or tear off as the card), then the slip. */
  .ps { padding: 28px 30px; margin: 0 0 24px; border: 1px solid #ddd; border-radius: 6px; break-inside: avoid; page-break-inside: avoid; font-size: 14.5px; color: #222; }
  /* The gift message sits where the peel-off label is on the slip paper: top right, label-sized. */
  .ps-top { display: flex; justify-content: flex-end; margin: 0 0 18px; }
  .ps-gift { width: 99mm; height: 67mm; box-sizing: border-box; display: flex; align-items: center; justify-content: center; text-align: center; padding: 8mm; font-size: 14px; line-height: 1.4; flex-direction: column; gap: 4.5mm; overflow: hidden; outline: 1px dashed #ccc; outline-offset: -1px; }
  .ps-gift p { margin: 0; }
  .ps-gift.none { outline-color: transparent; }
  @page { size: A4; margin: 10mm 12mm; }
  .ps-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; margin: 0 0 20px; }
  .ps-logo img { max-height: 54px; max-width: 220px; } .ps-logo b { font-size: 22px; font-family: Georgia, serif; font-style: italic; font-weight: 400; }
  .ps-ref { text-align: right; line-height: 1.5; }
  .ps-cols { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin: 0 0 22px; line-height: 1.5; }
  .ps-cols h4 { margin: 0 0 6px; font-size: 13px; letter-spacing: .03em; text-transform: uppercase; }
  .ps-items { width: 100%; border-collapse: collapse; }
  .ps-items th { font-size: 11.5px; text-transform: uppercase; letter-spacing: .04em; text-align: left; padding: 6px 0; border-bottom: 1px solid #ccc; color: #555; }
  .ps-items td { padding: 10px 0; border-bottom: 1px solid #eee; vertical-align: middle; }
  .ps-items .th { width: 52px; } .ps-items .th img { width: 42px; height: 42px; object-fit: cover; border-radius: 4px; }
  .ps-items small { display: block; color: #777; font-size: 12px; }
  .ps-items .q { text-align: right; width: 60px; font-size: 15px; }
  .ps-note { margin: 14px 0 0; font-size: 13.5px; }
  @media print { .ps-gift { outline: 0; } .noprint { display: none; } .slip, .ps { page-break-after: always; border: 0; margin: 0; } .pick { margin: 0; max-width: none; } .pick-list { page-break-after: always; } }
</style>
<div class="pick">
  <p class="noprint"><button class="btn btn-primary" onclick="window.print()">{{ __('Print') }}</button></p>
  <div class="pick-list">
  <h1>{{ __('Picking list · :v1', ['v1' => ($r->name)]) }}</h1>
  <p style="color:#666;margin:0 0 10px">{{ __(':v1 :v2 from :v3 :v4 · :v5', ['v1' => ($slips->count()), 'v2' => ($slips->count() === 1 ? 'parcel' : 'parcels'), 'v3' => ($orders->count()), 'v4' => ($orders->count() === 1 ? 'order' : 'orders'), 'v5' => (now()->timezone(config('app.timezone'))->format('D j M Y, H:i'))]) }}</p>
  <table>
    <thead><tr><th style="width:40px"></th><th style="width:70px">{{ __('Qty') }}</th><th>{{ __('Product') }}</th><th style="width:90px">{{ __('Parcels') }}</th></tr></thead>
    @foreach ($lines as $l)<tr><td><span class="tick"></span></td><td><b>{{ $l['qty'] }}</b></td><td>{{ $l['name'] }}</td><td>{{ $l['orders'] }}</td></tr>@endforeach
  </table>
  </div>
  <h2 style="margin-top:22px" class="noprint">{{ __('Packing slips') }}</h2>
  @php
    $D = \App\Support\DesignKit::resolve($r, 'booking');
    $pics = \App\Models\MenuItem::whereIn('id', $slips->flatMap(fn ($x) => $x['items']->pluck('menu_item_id'))->filter()->unique())->get()->keyBy('id');
  @endphp
  @foreach ($slips as $sl)
    @php
      $o = $sl['order'];
      $ship = collect((array) $o->shipping)->firstWhere('name', $sl['service']) ?? ((array) $o->shipping)[0] ?? null;
    @endphp
    <div class="ps">
      <div class="ps-top">@php $gm = trim((string) ($sl['message'] ?: ($o->type === 'post' && count($slips) && $sl['items']->contains(fn ($i) => $i->notes) ? $sl['items']->pluck('notes')->filter()->first() : ''))); @endphp<div class="ps-gift {{ $gm === '' ? 'none' : '' }}">@foreach (preg_split('/\R+/', $gm, -1, PREG_SPLIT_NO_EMPTY) as $gl)<p>{{ $gl }}</p>@endforeach</div></div>
      <div class="ps-head">
        <div class="ps-logo">@if ($D['logo'])<img src="{{ $D['logo'] }}" alt="{{ $r->name }}">@else<b>{{ $r->name }}</b>@endif</div>
        <div class="ps-ref">{{ __('Order #:v1', ['v1' => ($sl['number'])]) }}<br>{{ ($o->placed_at ?? $o->created_at)->timezone($r->timezone ?: config('app.timezone'))->format('j M Y') }}</div>
      </div>
      <div class="ps-cols">
        <div><h4>{{ $o->type === 'post' || $o->type === 'delivery' ? __('Ship to') : __('For') }}</h4>{!! implode('<br>', array_map('e', array_values($sl['to']))) !!}@if ($o->type === 'post')<br>{{ __('United Kingdom') }} @endif</div>
        <div><h4>{{ $o->type === 'post' ? __('Dispatch date') : ($o->type === 'delivery' ? __('Delivery') : __('Collection')) }}</h4>
          @if ($o->type === 'post'){{ ($sl['on'] ?? null) ? $sl['on']->format('d/m/Y') : now()->timezone($r->timezone ?: config('app.timezone'))->format('d/m/Y') }}<br>{{ $sl['service'] ?: __('By post') }}@if ($ship) ({{ (int) $ship['price'] ? \App\Models\Booking::money($ship['price']) : __('Free') }})@endif
          @else{{ $o->collect_at?->format('D j M Y, g:ia') }}@endif</div>
      </div>
      <table class="ps-items">
        <thead><tr><th colspan="2">{{ __('Item') }}</th><th class="q">{{ __('Qty') }}</th></tr></thead>
        @foreach ($sl['items'] as $i)
          @php $mi = $pics[$i->menu_item_id] ?? null; @endphp
          <tr><td class="th">@if ($mi?->photoUrl())<img src="{{ $mi->photoUrl() }}" alt="">@endif</td>
            <td><b>{{ $i->name }}</b>@if ($mi?->sku)<small>{{ __('SKU :v1', ['v1' => ($mi->sku)]) }}</small>@endif @if ($i->options)<small>{{ implode(', ', $i->options) }}</small>@endif</td>
            <td class="q">{{ $i->qty }}</td></tr>
        @endforeach
      </table>
      @if ($o->notes)<p class="ps-note"><b>{{ __('Note:') }}</b> {{ $o->notes }}</p>@endif
    </div>
  @endforeach
</div>
@endsection
