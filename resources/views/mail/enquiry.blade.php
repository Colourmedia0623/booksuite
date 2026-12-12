@extends('mail.layout', ['heading' => $r->name, 'brand' => $r->brand_colour, 'brandInk' => $r->brandInk(), 'sender' => $r->name])
@section('body')
@php $btn = 'display:inline-block;background:' . $r->brand_colour . ';color:' . $r->brandInk() . ';text-decoration:none;font-weight:700;padding:12px 22px;border-radius:12px'; @endphp
@if ($kind === 'venue')
  <p style="font-size:18px;font-weight:700">New group enquiry</p>
  <p><b>{{ $e->party }} people</b>, {{ $e->date->format('l j F Y') }}@if ($e->time) around {{ $e->time }}@endif<br>
  {{ $e->name }} · {{ $e->email }}@if ($e->phone) · {{ $e->phone }}@endif<br>
  @if ($e->occasion)Occasion: {{ $e->occasion }}<br>@endif @if ($e->budget)Budget: {{ $e->budget }}<br>@endif</p>
  @if ($e->message)<p style="background:#faf6f2;border-radius:12px;padding:12px 14px;white-space:pre-line">{{ $e->message }}</p>@endif
  <p><a href="{{ route('app.groups.show', [$r, $e]) }}" style="{{ $btn }}">Reply in BookSuite</a></p>
@elseif ($kind === 'ack')
  <p>Hi {{ $e->name }},</p>
  <p style="font-size:18px;font-weight:700">Thanks for your enquiry for {{ $e->party }} on {{ $e->date->format('l j F') }}.</p>
  <p>We’ll check what we can do and email you back soon. If anything changes, just reply to this email.</p>
@else
  <p>Hi {{ $e->name }},</p>
  <div style="white-space:pre-line">{{ $text }}</div>
  @if (! empty($menu))<p><a href="{{ $r->menuUrl() }}#menu-{{ $menu->id }}" style="{{ $btn }}">See the {{ $menu->name }}</a></p>@endif
  <p style="color:#575d50;font-size:13px;margin-top:18px">Your enquiry: {{ $e->party }} people, {{ $e->date->format('l j F Y') }}@if ($e->time), around {{ $e->time }}@endif. Reply to this email to answer us.</p>
@endif
@endsection
