@extends('mail.layout', ['heading' => $r->name, 'brand' => $r->brand_colour, 'brandInk' => $r->brandInk(), 'sender' => $r->name])
@section('body')
@php $btn = $r->emailButton(); @endphp
@foreach (preg_split('/\R{2,}/', trim($body)) as $para)<p>{!! nl2br(e($para)) !!}</p>@endforeach
@if ($c->button)<p style="margin:22px 0"><a href="{{ $buttonUrl }}" style="{{ $btn }}">{{ $c->button }}</a></p>@endif
<p style="opacity:.75;font-size:13px">{{ collect([$r->address, $r->town, $r->postcode])->filter()->implode(', ') }}@if ($r->phone)<br>{{ $r->phone }}@endif</p>
@if ($c->kind !== 'post_stay')<p style="opacity:.6;font-size:12px">You’re getting this because you said you’d like news from {{ $r->name }}. <a href="{{ $g->exists ? $g->unsubscribeUrl() : '#' }}" style="color:inherit">Unsubscribe</a></p>@endif
@if ($send)<img src="{{ route('public.campaign.open', $send->token) }}" width="1" height="1" alt="" style="display:block;border:0">@endif
@endsection
