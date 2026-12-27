@extends('layouts.app')
@section('title', __('Till log'))
@section('heading', __('Till log'))
@php $r = $restaurant; $labels = ['split' => __('Split a bill'), 'no_sale' => __('No sale (drawer opened)'), 'drawer' => __('Drawer opened'), 'unlock' => __('Unlocked'), 'open' => __('Opened a bill'), 'send' => __('Sent to kitchen'), 'void' => __('Voided an item'), 'void_check' => __('Cancelled a bill'), 'discount' => __('Discount'), 'service' => __('Service charge'), 'move' => __('Moved a bill'), 'custom_item' => __('Other item')]; @endphp
@section('actions')<a class="btn btn-ghost" href="{{ route('app.till.staff', $r) }}">{{ __('← Till staff') }}</a>@endsection
@section('content')
<div class="menu-tabs">
  <a href="{{ route('app.till.audit', $r) }}" class="{{ request('action') ? '' : 'on' }}">{{ __('Everything') }}</a>
  @foreach (['void' => 'Voids', 'void_check' => 'Cancelled bills', 'discount' => 'Discounts', 'custom_item' => 'Other items', 'no_sale' => 'No sales'] as $k => $v)<a href="{{ route('app.till.audit', [$r, 'action' => $k]) }}" class="{{ request('action') === $k ? 'on' : '' }}">{{ $v }}</a>@endforeach
</div>
<div class="card" style="padding:8px">
  @if ($list->isEmpty())<p class="muted" style="padding:14px;margin:0">{{ __('Nothing yet.') }}</p>@else
  <table class="dtable">
    <thead><tr><th>{{ __('When') }}</th><th>{{ __('Who') }}</th><th>{{ __('What') }}</th><th>{{ __('Details') }}</th></tr></thead>
    @foreach ($list as $a)
      <tr>
        <td>{{ $a->created_at->format(\App\Support\Region::fmt('D j M, H:i')) }}</td>
        <td>{{ $a->staff?->name ?? '—' }}@if ($a->approver && $a->approver->id !== $a->staff_id)<br><small class="muted">{{ __('approved by :v1', ['v1' => ($a->approver->name)]) }}</small>@endif</td>
        <td>{{ $labels[$a->action] ?? $a->action }}</td>
        <td><small>@foreach ($a->details ?? [] as $k => $v)@continue($v === null || $v === ''){{ $k === 'pence' ? \App\Models\Booking::money((int) $v) : ($k . ': ' . (is_array($v) ? json_encode($v) : $v)) }}@if (! $loop->last) · @endif @endforeach</small></td>
      </tr>
    @endforeach
  </table>
  <div class="pager">{{ $list->links('partials.pager') }}</div>@endif
</div>
@endsection
