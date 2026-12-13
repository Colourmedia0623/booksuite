@extends('mail.layout', ['heading' => $r->name, 'brand' => $r->brand_colour, 'brandInk' => $r->brandInk(), 'sender' => $r->name])
@section('body')
@foreach (preg_split('/\R{2,}/', trim($m->body)) as $para)<p>{!! nl2br(e($para)) !!}</p>@endforeach
<p style="opacity:.75;font-size:13px">{{ $r->name }}@if ($r->phone) · {{ $r->phone }}@endif</p>
@endsection
