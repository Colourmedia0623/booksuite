@extends('mail.layout', ['heading' => $r->name, 'brand' => $r->brand_colour, 'brandInk' => $r->brandInk(), 'sender' => $r->name])
@section('body')
@php $btn = $r->emailButton(); @endphp
@if ($kind === 'venue')
  <p style="font-size:18px;font-weight:700">New group enquiry</p>
  <p><b>{{ $e->party }} people</b>, {{ $e->date->format(\App\Support\Region::fmt('l j F Y')) }}@if ($e->time) around {{ $e->time }}@endif<br>
  {{ $e->name }} · {{ $e->email }}@if ($e->phone) · {{ $e->phone }}@endif<br>
  @if ($e->occasion)Occasion: {{ $e->occasion }}<br>@endif @if ($e->budget)Budget: {{ $e->budget }}<br>@endif</p>
  @if ($e->message)<p style="background:rgba(127,127,127,.12);border-radius:12px;padding:12px 14px;white-space:pre-line">{{ $e->message }}</p>@endif
  <p><a href="{{ route('app.groups.show', [$r, $e]) }}" style="{{ $btn }}">Reply in BookSuite</a></p>
@elseif ($kind === 'ack')
  <p>Hi {{ $e->name }},</p>
  @php $w ??= \App\Support\Wording::email($r, 'enquiry_ack', ['name' => $e->name, 'party' => $e->party, 'date' => $e->date->format(\App\Support\Region::fmt('l j F')), 'restaurant' => $r->name]); @endphp
  <p style="font-size:18px;font-weight:700">{{ $w['heading'] }}</p>@if ($w['text'])<p>{{ $w['text'] }}</p>@endif
@else
  <p>Hi {{ $e->name }},</p>
  <div style="white-space:pre-line">{{ $text }}</div>
  @if (! empty($menu))<p><a href="{{ $r->menuUrl() }}#menu-{{ $menu->id }}" style="{{ $btn }}">See the {{ $menu->name }}</a></p>@endif
  <p style="opacity:.75;font-size:13px;margin-top:18px">Your enquiry: {{ $e->party }} people, {{ $e->date->format(\App\Support\Region::fmt('l j F Y')) }}@if ($e->time), around {{ $e->time }}@endif. Reply to this email to answer us.</p>
@endif
@endsection
