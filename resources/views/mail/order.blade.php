@extends('mail.layout', ['heading' => $r->name, 'brand' => $r->brand_colour, 'brandInk' => $r->brandInk(), 'sender' => $r->name])
@section('body')
@php $btn = $r->emailButton(); @endphp
@if ($kind === 'ready')
  @php $w ??= \App\Support\Wording::email($r, 'order_ready', ['number' => $o->number, 'restaurant' => $r->name]); @endphp
  <p style="font-size:20px;font-weight:800">{{ $w['heading'] }}</p>@if ($w['text'])<p>{{ $w['text'] }}</p>@endif
  <p>{{ collect([$r->address, $r->town])->filter()->implode(', ') }}</p>
@else
  @php $w ??= \App\Support\Wording::email($r, 'order_placed', ['name' => $o->name, 'number' => $o->number, 'restaurant' => $r->name]); @endphp
  <p style="font-size:20px;font-weight:800">{{ $w['heading'] }}</p>@if ($w['text'])<p>{{ $w['text'] }}</p>@endif
  <p>{{ $o->type === 'kiosk' ? 'We’ll call number ' . $o->number . ' when it’s ready' . ($o->phone ? ', and send you a text.' : '.') : ($o->type === 'collection' ? 'Collect it at ' . ($o->collect_at?->format('g:ia') ?? 'the time you chose') . '.' : ($o->type === 'delivery' ? 'We’ll deliver it to ' . $o->address . ', ' . $o->postcode . ' at about ' . ($o->collect_at?->format('g:ia') ?? 'the time you chose') . '.' : 'We’ll bring it to ' . ($o->table?->name ?? 'your table') . '.')) }}</p>
  <table width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid #eee;margin:10px 0">
    @foreach ($o->items as $i)
      <tr><td style="padding:6px 0;border-bottom:1px solid #eee">{{ $i->qty }} × {{ $i->name }}@if ($i->options)<br><small style="opacity:.75">{{ implode(', ', $i->options) }}</small>@endif</td><td style="padding:6px 0;border-bottom:1px solid #eee;text-align:right">{{ \App\Models\Booking::money($i->lineTotal()) }}</td></tr>
    @endforeach
    @if ($o->delivery_fee_pence)<tr><td style="padding:6px 0">Delivery</td><td style="padding:6px 0;text-align:right">{{ \App\Models\Booking::money($o->delivery_fee_pence) }}</td></tr>@endif
    <tr><td style="padding:8px 0;font-weight:800">Total{{ $o->paid === 'paid' ? ' (paid)' : ' (pay ' . (['collection' => 'when you collect', 'kiosk' => 'at the counter', 'delivery' => 'on delivery'][$o->type] ?? 'at the table') . ')' }}</td><td style="padding:8px 0;text-align:right;font-weight:800">{{ $o->total() }}</td></tr>
  </table>
  <p><a href="{{ $o->url() }}" style="{{ $btn }}">Track your order</a></p>
@endif
@endsection
