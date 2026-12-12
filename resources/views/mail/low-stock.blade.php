@extends('mail.layout', ['heading' => $r->name, 'sender' => 'BookSuite'])
@section('body')
<p style="font-size:18px;font-weight:700">Running low today</p>
<table width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid #eee">
  @foreach ($low as $s)<tr><td style="padding:6px 0;border-bottom:1px solid #eee">{{ $s->name }}</td><td style="padding:6px 0;border-bottom:1px solid #eee;text-align:right"><b>{{ $s->show($s->on_hand) }}</b> left</td></tr>@endforeach
</table>
<p><a href="{{ route('app.stock.orders', $r) }}" style="display:inline-block;background:#5f6d52;color:#fff;text-decoration:none;font-weight:700;padding:12px 22px;border-radius:12px">Make an order</a></p>
@endsection
