@extends('mail.layout', ['heading' => $r->name, 'brand' => $r->brand_colour, 'brandInk' => $r->brandInk(), 'sender' => 'BookSuite'])
@section('body')
@php $btn = $r->emailButton(); @endphp
<p style="font-size:18px;font-weight:700">A guest needs a reply</p>
<p><b>{{ $c->label() }}</b> · {{ \App\Models\Conversation::CHANNELS[$c->channel] ?? $c->channel }}</p>
@if ($last)<p style="background:#f5f2ec;border-radius:10px;padding:10px 12px">“{{ \Illuminate\Support\Str::limit($last, 400) }}”</p>@endif
<p><a href="{{ route('app.inbox', [$r, 'c' => $c->id]) }}" style="{{ $btn }}">Open the inbox</a></p>
@endsection
