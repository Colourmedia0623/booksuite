@extends('mail.layout', ['heading' => $r->name, 'brand' => $r->brand_colour, 'brandInk' => $r->brandInk(), 'sender' => $r->name])
@section('body')
<p>Hi {{ $w->name }},</p>
@php $words ??= \App\Support\Wording::email($r, 'waitlist', ['name' => $w->name, 'restaurant' => $r->name, 'party' => $w->party, 'when' => $when]); @endphp
<p style="font-size:18px;font-weight:700">{{ $words['heading'] }}</p>
@if ($words['text'])<p>{{ $words['text'] }}</p>@endif
<p><a href="{{ $url }}" style="{{ $r->emailButton() }}">Book this table</a></p>
<p style="opacity:.75;font-size:13px">No longer need it? Just ignore this email.</p>
@endsection
