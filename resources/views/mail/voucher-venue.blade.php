@extends('mail.layout', ['heading' => $r->name, 'brand' => $r->brand_colour, 'brandInk' => $r->brandInk(), 'sender' => $r->name])
@section('body')
@php $btn = $r->emailButton(); @endphp
  <p style="font-size:18px;font-weight:700">A gift voucher has been sold online.</p>
  <p>{{ $v->label() }} · {{ $v->value() }}<br>Code: <b>{{ $v->code }}</b><br>Bought by {{ $v->buyer_name }}@if ($v->recipient_name) for {{ $v->recipient_name }}@endif<br>Valid until {{ $v->expires_on->format(\App\Support\Region::fmt('j F Y')) }}</p>
  <p>The money goes to your Stripe account. When the guest uses it, find the code under Vouchers in BookSuite.</p>
@endsection
