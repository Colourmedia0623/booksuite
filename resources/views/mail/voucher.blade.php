@extends('mail.layout', ['heading' => $r->name, 'brand' => $r->brand_colour, 'brandInk' => $r->brandInk(), 'sender' => $r->name])
@section('body')
@php $btn = $r->emailButton(); @endphp
@if ($kind === 'venue')
  <p style="font-size:18px;font-weight:700">A gift voucher has been sold online.</p>
  <p>{{ $v->label() }} · {{ $v->value() }}<br>Code: <b>{{ $v->code }}</b><br>Bought by {{ $v->buyer_name }}@if ($v->recipient_name) for {{ $v->recipient_name }}@endif<br>Valid until {{ $v->expires_on->format(\App\Support\Region::fmt('j F Y')) }}</p>
  <p>The money goes to your Stripe account. When the guest uses it, find the code under Vouchers in BookSuite.</p>
@else
  @if ($kind === 'gift')
    <p>Hi {{ $v->recipient_name ?: 'there' }},</p>
    @php $w ??= \App\Support\Wording::email($r, 'voucher_gift', ['name' => $v->recipient_name ?: 'there', 'from' => $v->buyer_name ?: 'Someone', 'restaurant' => $r->name, 'value' => $v->value()]); @endphp
    <p style="font-size:18px;font-weight:700">{{ $w['heading'] }}</p>@if ($w['text'])<p>{{ $w['text'] }}</p>@endif
    @if ($v->message)<p style="background:rgba(127,127,127,.12);border-radius:12px;padding:14px 16px;font-style:italic">“{{ $v->message }}”</p>@endif
  @elseif ($kind === 'receipt_own')
    @php $w ??= \App\Support\Wording::email($r, 'voucher_own', ['name' => $v->buyer_name, 'restaurant' => $r->name, 'value' => $v->value()]); @endphp
    <p>Hi {{ $v->buyer_name }},</p><p style="font-size:18px;font-weight:700">{{ $w['heading'] }}</p>@if ($w['text'])<p>{{ $w['text'] }}</p>@endif
  @elseif ($kind === 'receipt_later')
    <p>Hi {{ $v->buyer_name }},</p><p style="font-size:18px;font-weight:700">Thank you. We’ll email the voucher to {{ $v->recipient_name ?: $v->recipient_email }} on {{ $v->send_on->format(\App\Support\Region::fmt('l j F')) }}.</p>
  @else
    <p>Hi {{ $v->buyer_name }},</p><p style="font-size:18px;font-weight:700">Thank you. We’ve emailed the voucher to {{ $v->recipient_name ?: $v->recipient_email }}.</p>
  @endif
  <table width="100%" cellpadding="0" cellspacing="0" style="border:2px dashed {{ $r->emailAccent() }};border-radius:16px;margin:16px 0"><tr><td style="padding:20px;text-align:center">
    @php $vTitle = collect(\App\Support\DesignKit::resolve($r, 'voucher')['blocks'])->firstWhere('type', 'title')['text'] ?? 'Gift voucher'; @endphp
    <div style="font-size:13px;color:{{ $r->emailAccent() }};text-transform:uppercase;letter-spacing:.08em;font-weight:700">{{ $vTitle ?: 'Gift voucher' }}</div>
    <div style="font-size:26px;font-weight:800;margin:6px 0">{{ $v->label() }}</div>
    @if ($v->title)<div style="opacity:.75">Worth {{ $v->value() }}</div>@endif
    <div style="font-size:22px;font-weight:800;letter-spacing:.12em;margin-top:10px">{{ $v->code }}</div>
    <div style="font-size:13px;opacity:.75;margin-top:6px">Valid until {{ $v->expires_on->format(\App\Support\Region::fmt('j F Y')) }}</div>
  </td></tr></table>
  <p>To use it, book a table and show this code when you pay. It can be used over more than one visit until the value runs out.</p>
  <p><a href="{{ $v->url() }}" style="{{ $btn }}">View or print the voucher</a> &nbsp; <a href="{{ $r->publicUrl() }}" style="display:inline-block;opacity:.75;font-weight:700;padding:12px 4px">Book a table</a></p>
@endif
@endsection
