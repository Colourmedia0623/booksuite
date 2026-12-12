@extends('mail.layout', ['heading' => $r->name, 'brand' => $r->brand_colour, 'brandInk' => $r->brandInk(), 'sender' => $r->name])
@section('body')
@php $btn = 'display:inline-block;background:' . $r->brand_colour . ';color:' . $r->brandInk() . ';text-decoration:none;font-weight:700;padding:12px 22px;border-radius:12px'; @endphp
@if ($kind === 'ready')
  <p style="font-size:20px;font-weight:800">Order #{{ $o->number }} is ready to collect.</p>
  <p>{{ collect([$r->address, $r->town])->filter()->implode(', ') }}</p>
@else
  <p style="font-size:20px;font-weight:800">Thanks{{ $o->name ? ', ' . $o->name : '' }}! Order #{{ $o->number }} is in.</p>
  <p>{{ $o->type === 'collection' ? 'Collect it at ' . ($o->collect_at?->format('g:ia') ?? 'the time you chose') . '.' : 'We’ll bring it to ' . ($o->table?->name ?? 'your table') . '.' }}</p>
  <table width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid #eee;margin:10px 0">
    @foreach ($o->items as $i)
      <tr><td style="padding:6px 0;border-bottom:1px solid #eee">{{ $i->qty }} × {{ $i->name }}@if ($i->options)<br><small style="color:#575d50">{{ implode(', ', $i->options) }}</small>@endif</td><td style="padding:6px 0;border-bottom:1px solid #eee;text-align:right">{{ \App\Models\Booking::money($i->lineTotal()) }}</td></tr>
    @endforeach
    <tr><td style="padding:8px 0;font-weight:800">Total{{ $o->paid === 'paid' ? ' (paid)' : ' (pay ' . ($o->type === 'collection' ? 'when you collect' : 'at the table') . ')' }}</td><td style="padding:8px 0;text-align:right;font-weight:800">{{ $o->total() }}</td></tr>
  </table>
  <p><a href="{{ $o->url() }}" style="{{ $btn }}">Track your order</a></p>
@endif
@endsection
