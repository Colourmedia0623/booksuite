@extends('public.account.layout', ['title' => 'My orders'])
@section('acc')
@php $money = fn ($p) => \App\Models\Booking::money((int) $p); @endphp
<h1 class="acc-h">My orders</h1>
@forelse ($orders as $o)
  <div class="acc-card" style="margin-bottom:12px">
    <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap">
      <div><b>Order #{{ $o->number }}</b> · {{ $o->shop?->name ?? 'Takeaway' }}<br><small class="muted">{{ ($o->placed_at ?? $o->created_at)->format('j M Y') }} · {{ $o->type === 'post' ? ($o->dispatched_at ? 'Sent' . ($o->tracking ? ', tracking ' . $o->tracking : '') : 'To be posted') : $o->statusLabel() }}</small></div>
      <b>{{ $money($o->total_pence) }}</b>
    </div>
    <p style="margin:8px 0;font-size:14px">{{ $o->items->map(fn ($i) => $i->qty . ' × ' . $i->name)->implode(', ') }}</p>
    @php $to = $o->items->filter(fn ($i) => $i->shipLine())->groupBy(fn ($i) => $i->shipLine()); @endphp
    @if ($to->count())
      @foreach ($to as $where => $its)<p class="acc-muted" style="margin:2px 0;font-size:13.5px">Sent to {{ $where }}: {{ $its->map(fn ($i) => $i->qty . ' × ' . $i->name)->implode(', ') }}</p>@endforeach
    @elseif ($o->type === 'post' || $o->type === 'delivery')
      <p class="acc-muted" style="margin:2px 0;font-size:13.5px">{{ $o->type === 'post' ? 'Sent to' : 'Delivered to' }} {{ implode(', ', array_filter([$o->address, $o->town, $o->postcode])) }}</p>
    @endif
    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <a class="btn btn-ghost btn-sm" href="{{ $o->url() }}">See the order</a>
      @if ($o->status !== 'cancelled')<a class="btn btn-primary btn-sm" href="{{ route('public.account.again', [$r, $o->id]) }}">Order again</a>@endif
    </div>
  </div>
@empty
  <p class="muted">No orders yet. Anything you order online with {{ $g->email }} shows here.</p>
@endforelse
@endsection
