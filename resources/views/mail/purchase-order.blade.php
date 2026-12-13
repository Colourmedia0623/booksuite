@extends('mail.layout', ['heading' => $r->name, 'brand' => $r->brand_colour, 'brandInk' => $r->brandInk(), 'sender' => $r->name])
@section('body')
<p>Hello{{ $po->supplier->contact ? ' ' . $po->supplier->contact : '' }},</p>
<p>Please could we order the following{{ $po->deliver_on ? ' for delivery on ' . $po->deliver_on->format(\App\Support\Region::fmt('l j F')) : '' }}.@if ($po->supplier->account_no) Our account number is {{ $po->supplier->account_no }}.@endif</p>
<table width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid #eee">
  @foreach ($po->lines as $l)
    <tr><td style="padding:6px 0;border-bottom:1px solid #eee">{{ $l->packs + 0 }} × {{ $l->item?->name }} ({{ $l->item?->pack_name }})@if ($l->item?->code)<br><small style="color:#575d50">Code {{ $l->item->code }}</small>@endif</td></tr>
  @endforeach
</table>
@if ($po->notes)<p>{{ $po->notes }}</p>@endif
<p>Order reference: {{ $r->name }} #{{ $po->number }}. Reply to this email if anything’s out of stock.</p>
<p>Thank you,<br>{{ $r->name }}@if ($r->address)<br>{{ collect([$r->address, $r->town, $r->postcode])->filter()->implode(', ') }}@endif @if ($r->phone)<br>{{ $r->phone }}@endif</p>
@endsection
