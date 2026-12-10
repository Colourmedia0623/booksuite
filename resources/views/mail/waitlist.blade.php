@extends('mail.layout', ['heading' => $r->name, 'brand' => $r->brand_colour, 'brandInk' => $r->brandInk(), 'sender' => $r->name])
@section('body')
<p>Hi {{ $w->name }},</p>
<p style="font-size:18px;font-weight:700">Good news: a table for {{ $w->party }} has come up on {{ $when }}.</p>
<p>You were on our waitlist. Tables go to whoever books first, so if you’d still like it, book now.</p>
<p><a href="{{ $url }}" style="display:inline-block;background:{{ $r->brand_colour }};color:{{ $r->brandInk() }};text-decoration:none;font-weight:700;padding:12px 22px;border-radius:12px">Book this table</a></p>
<p style="color:#575d50;font-size:13px">No longer need it? Just ignore this email.</p>
@endsection
