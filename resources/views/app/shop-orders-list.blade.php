@extends('layouts.app')
@section('title', __('Shop orders'))
@section('heading', __('Shop orders'))
@php
  $r = $restaurant; $money = fn ($p) => \App\Models\Booking::money((int) $p);
  $chg = function ($a, $b, $lowerIsBetter = false) {
      if (! $b) { return $a ? ['new', 'up'] : ['', '']; }
      $p = round(($a - $b) / $b * 100);
      return [($p >= 0 ? '↗ ' : '↘ ') . abs($p) . '%', ($p >= 0) !== $lowerIsBetter ? 'up' : 'down'];
  };
  $line = function (array $vals) {
      if (count($vals) < 2) { return ''; }
      $max = max(max($vals), 1); $n = count($vals) - 1;
      $pts = collect($vals)->map(fn ($v, $i) => round($i * 76 / $n, 1) . ',' . round(22 - $v / $max * 20, 1))->implode(' ');
      return '<svg class="kpi-line" viewBox="0 0 76 24" aria-hidden="true"><polyline points="' . $pts . '"/></svg>';
  };
  $kpis = [
    ['Orders', $now['orders'], $before['orders'], 'orders', false, fn ($v) => number_format($v)],
    [__('Sales'), $now['sales'], $before['sales'], 'sales', false, $money],
    [__('Items ordered'), $now['items'], $before['items'], 'items', false, fn ($v) => number_format($v)],
    [__('Refunds'), $now['refunds'], $before['refunds'], 'refunds', true, fn ($v) => $v ? '−' . \App\Models\Booking::money($v) : '£0'],
    [__('Sent or collected'), $now['sent'], $before['sent'], 'sent', false, fn ($v) => number_format($v)],
    [__('Order to sent'), $now['hours'], $before['hours'], null, true, fn ($v) => $v === null ? '–' : ($v >= 48 ? round($v / 24, 1) . ' days' : $v . __(' hours'))],
  ];
  $statusOpts = ['all' => __('All'), 'pack' => __('To pack'), 'packed' => __('Packed'), 'ready' => __('Ready to collect'), 'sent' => __('Sent or collected'), 'unpaid' => __('Not paid'), 'cancelled' => __('Cancelled or refunded')];
  $tz = $tz ?? config('app.timezone');
  $dateLabel = function ($t) use ($tz) {
      $d = $t->copy()->timezone($tz); $today = now()->timezone($tz);
      return ($d->isSameDay($today) ? __('Today') : ($d->isSameDay($today->copy()->subDay()) ? __('Yesterday') : $d->format('j M'))) . __(' at ') . $d->format('H:i');
  };
@endphp
@section('actions')
  <a class="btn btn-ghost" href="{{ route('app.shop-orders.pick', $r) }}" target="_blank" rel="noopener">@include('partials.icon', ['name' => 'print']) {{ __('Picking list:v1', ['v1' => ($toPack ? ' (' . $toPack . ' to pack)' : '')]) }}</a>
@endsection
@section('content')
<div class="kpis">
  <form method="get" class="kpi-days"><select name="days" onchange="this.form.submit()" aria-label="{{ __('Period') }}">@foreach ([1 => 'Today', 7 => '7 days', 30 => '30 days', 90 => '90 days', 365 => '12 months'] as $v => $l)<option value="{{ $v }}" @selected($days === $v)>{{ $l }}</option>@endforeach</select></form>
  @foreach ($kpis as [$label, $v, $b, $sp, $lower, $fmt])
    @php [$txt, $dir] = $v === null ? ['', ''] : $chg((float) $v, (float) $b, $lower); @endphp
    <div class="kpi"><span>{{ $label }}</span><b>{{ $fmt($v) }} @if ($txt)<small class="kpi-{{ $dir }}">{{ $txt }}</small>@endif</b>@if ($sp){!! $line($spark[$sp] ?? []) !!}@endif</div>
  @endforeach
</div>

<form method="get" class="olist-filters">
  <input type="hidden" name="days" value="{{ $days }}">
  <select name="status" class="input" onchange="this.form.submit()" aria-label="{{ __('Status') }}">@foreach ($statusOpts as $k => $l)<option value="{{ $k }}" @selected($status === $k)>{{ $l }}</option>@endforeach</select>
  <input type="search" name="q" class="input" value="{{ request('q') }}" placeholder="{{ __('Search order number, customer, email or postcode') }}" style="flex:1;min-width:220px">
  @if ($shops->count() > 1)<select name="shop" class="input" onchange="this.form.submit()" aria-label="{{ __('Shop') }}"><option value="">{{ __('Every shop') }}</option>@foreach ($shops as $s)<option value="{{ $s->id }}" @selected((int) request('shop') === $s->id)>{{ $s->name }}</option>@endforeach</select>@endif
  <select name="type" class="input" onchange="this.form.submit()" aria-label="{{ __('How it goes') }}"><option value="">{{ __('Any delivery') }}</option>@foreach (['post' => 'By post', 'delivery' => 'Local delivery', 'collection' => 'Collection'] as $k => $l)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $l }}</option>@endforeach</select>
  <label class="olist-dl">{{ __('Dispatch') }} <input type="date" name="dispatch" class="input" value="{{ request('dispatch') }}" aria-label="{{ __('Dispatch date') }}"></label>
  <input type="date" name="from" class="input" value="{{ request('from') }}" aria-label="{{ __('From') }}"><input type="date" name="to" class="input" value="{{ request('to') }}" aria-label="{{ __('To') }}">
  <button class="btn btn-ghost">{{ __('Filter') }}</button>
</form>

<form method="get" action="{{ route('app.shop-orders.pick', $r) }}" target="_blank" data-picked>
<div class="olist-wrap">
<table class="olist-table">
  <thead><tr>
    <th style="width:34px"><input type="checkbox" data-all aria-label="{{ __('Tick every order') }}"></th>
    <th>{{ __('Order') }}</th><th>{{ __('Date') }}</th><th>{{ __('Customer') }}</th><th>{{ __('Shop') }}</th><th style="text-align:right">{{ __('Total') }}</th><th>{{ __('Payment') }}</th><th>{{ __('Sending') }}</th><th>{{ __('Items') }}</th><th>{{ __('Dispatch') }}</th><th>{{ __('Delivery') }}</th>
  </tr></thead>
  <tbody>
  @forelse ($orders as $o)
    @php
      $sent = $o->parcels->whereNotNull('dispatched_at')->count();
      $state = $o->status === 'cancelled' ? [__('Cancelled'), 'badge-cancelled'] : ($o->dispatched_at || $o->status === 'done' ? [$o->type === 'post' ? __('Sent') : ($o->type === 'delivery' ? __('Delivered') : __('Collected')), 'badge-confirmed']
        : ($sent ? [__('Partly sent ') . $sent . '/' . $o->parcels->count(), 'badge-pending'] : ($o->status === 'ready' ? [__('Ready'), ''] : ($o->packed_at ? ['Packed', ''] : ['To pack', 'badge-pending']))));
      $pay = $o->paid === 'paid' ? ($o->refunded_pence ? [__('Part refunded'), 'badge-pending'] : [__('Paid'), 'badge-confirmed']) : ($o->paid === 'refunded' ? [__('Refunded'), 'badge-cancelled'] : [__('To pay'), 'badge-pending']);
      $ship = $o->type === 'post' ? (count((array) $o->shipping) > 1 ? count($o->shipping) . __(' addresses') : ($o->shipping[0]['name'] ?? __('By post'))) : ($o->type === 'delivery' ? __('Local delivery') . ($o->collect_at ? ', ' . $o->collect_at->format('D j M H:i') : '') : 'Collect' . ($o->collect_at ? ', ' . $o->collect_at->format('D j M H:i') : ''));
      $n = (int) $o->items_sum_qty;
    @endphp
    <tr data-href="{{ route('app.shop-orders.show', [$r, $o]) }}" class="{{ $o->parcels->count() ? 'olist-main' : '' }}">
      <td><input type="checkbox" name="o[]" value="{{ $o->id }}" aria-label="Tick order {{ $o->number }}"></td>
      <td><a href="{{ route('app.shop-orders.show', [$r, $o]) }}"><b>#{{ $o->number }}</b></a>@if ($o->parcels->count())<small class="muted"> {{ __('· order, :v1 parts', ['v1' => ($o->parcels->count())]) }}</small>@endif @if ($o->notes)<span title="{{ $o->notes }}" aria-label="{{ __('Has a note') }}">📝</span>@endif</td>
      <td>{{ $dateLabel($o->created_at) }}</td>
      <td>{{ $o->name }}</td>
      <td>{{ $o->shop?->name ?? '–' }}</td>
      <td style="text-align:right">{{ $money($o->total_pence) }}</td>
      <td><span class="badge {{ $pay[1] }}">{{ $pay[0] }}</span></td>
      <td><span class="badge {{ $state[1] }}">{{ $state[0] }}</span></td>
      <td>{{ $n }} {{ $n === 1 ? 'item' : 'items' }}</td>
      <td>{{ $o->type === 'post' ? ($o->parcels->count() && $o->parcels->pluck('dispatch_on')->filter()->unique()->count() > 1 ? $o->parcels->pluck('dispatch_on')->filter()->count() . ' dates' : ($o->dispatch_on ? $o->dispatch_on->format('D j M') : __('Soonest'))) : '' }}</td>
      <td class="olist-ship">{{ $o->parcels->count() ? $o->parcels->count() . ' parcels' . (count((array) $o->shipping) > 1 ? ' to ' . count($o->shipping) . ' addresses' : '') : $ship }}</td>
    </tr>
    {{-- An order split by address or gift message: each part on its own line, to tick and print like any order. --}}
    @foreach ($o->parcels as $p)
      @php
        $pItems = $p->items(); $pn = (int) $pItems->sum('qty');
        $ps = $o->status === 'cancelled' ? [__('Cancelled'), 'badge-cancelled'] : ($p->dispatched_at ? [__('Sent'), 'badge-confirmed'] : ($p->packed_at ? [__('Packed'), ''] : ['To pack', 'badge-pending']));
      @endphp
      <tr data-href="{{ route('app.shop-orders.show', [$r, $o, 'part' => $p->seq]) }}">
        <td><input type="checkbox" name="p[]" value="{{ $p->id }}" aria-label="Tick order {{ $p->number() }}"></td>
        <td><a href="{{ route('app.shop-orders.show', [$r, $o, 'part' => $p->seq]) }}"><b>#{{ $p->number() }}</b></a>@if ($p->message) <span title="{{ $p->message }}" aria-label="{{ __('Gift message') }}">🎁</span>@endif @if ($o->notes)<span title="{{ $o->notes }}" aria-label="{{ __('Has a note') }}">📝</span>@endif</td>
        <td>{{ $dateLabel($o->created_at) }}</td>
        <td>{{ $p->ship_to['name'] ?? $o->name }}@if (($p->ship_to['name'] ?? $o->name) !== $o->name)<small class="muted"> {{ __('· from :v1', ['v1' => ($o->name)]) }}</small>@endif</td>
        <td>{{ $o->shop?->name ?? '–' }}</td>
        <td style="text-align:right">{{ $money($pItems->sum(fn ($i) => $i->lineTotal())) }}</td>
        <td><span class="badge {{ $pay[1] }}">{{ $pay[0] }}</span></td>
        <td><span class="badge {{ $ps[1] }}">{{ $ps[0] }}</span></td>
        <td>{{ $pn }} {{ $pn === 1 ? 'item' : 'items' }}</td>
        <td>{{ $p->dispatch_on ? $p->dispatch_on->format('D j M') : __('Soonest') }}</td>
        <td class="olist-ship">{{ $p->service ?: __('By post') }}@if (! empty($p->ship_to['postcode'])) · {{ $p->ship_to['postcode'] }}@endif</td>
      </tr>
    @endforeach
  @empty
    <tr><td colspan="11" class="muted" style="text-align:center;padding:30px">{{ __('No orders match. New shop orders arrive here.') }}</td></tr>
  @endforelse
  </tbody>
</table>
</div>
<div class="row" style="gap:8px;margin-top:10px;align-items:center" data-bulk hidden><button class="btn btn-ghost btn-sm">@include('partials.icon', ['name' => 'print']) {{ __('Print picking list and packing slips for ticked') }}</button><span class="muted" data-bulk-n style="font-size:13.5px"></span></div>
</form>
{{ $orders->links('partials.pager') }}
<p class="muted" style="font-size:13px;margin-top:14px"><a href="{{ route('app.shop-orders.board', $r) }}">{{ __('Packing board') }}</a>{{ __(': orders as cards by stage, to pack and send several in a row.') }}</p>
<script>
(function () {
  document.querySelectorAll('tr[data-href]').forEach(function (tr) {
    tr.addEventListener('click', function (e) { if (e.target.closest('a, input, button, label')) { return; } location.href = tr.getAttribute('data-href'); });
  });
  var f = document.querySelector('[data-picked]'), all = f.querySelector('[data-all]'), bulk = f.querySelector('[data-bulk]');
  function upd() { var n = f.querySelectorAll('input[name="o[]"]:checked, input[name="p[]"]:checked').length; bulk.hidden = !n; f.querySelector('[data-bulk-n]').textContent = n + (n === 1 ? ' order ticked' : ' orders ticked'); }
  all.addEventListener('change', function () { f.querySelectorAll('input[name="o[]"], input[name="p[]"]').forEach(function (c) { c.checked = all.checked; }); upd(); });
  f.addEventListener('change', upd);
})();
</script>
@endsection
