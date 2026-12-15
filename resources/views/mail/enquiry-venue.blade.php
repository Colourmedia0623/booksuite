@extends('mail.layout', ['heading' => $r->name, 'brand' => $r->brand_colour, 'brandInk' => $r->brandInk(), 'sender' => $r->name])
@section('body')
@php $btn = $r->emailButton(); @endphp
  <p style="font-size:18px;font-weight:700">New {{ ['conference' => 'conference', 'wedding' => 'wedding'][$e->kind ?? ''] ?? 'group' }} enquiry</p>
  <p><b>{{ $e->party }} people</b>, {{ $e->date->format(\App\Support\Region::fmt('l j F Y')) }}@if ($e->time) around {{ $e->time }}@endif<br>
  {{ $e->name }} · {{ $e->email }}@if ($e->phone) · {{ $e->phone }}@endif<br>
  @if ($e->occasion)Occasion: {{ $e->occasion }}<br>@endif @if ($e->budget)Budget: {{ $e->budget }}<br>@endif @if ($e->wants)Asked for: {{ implode(', ', (array) $e->wants) }}@endif</p>
  @if ($e->message)<p style="background:rgba(127,127,127,.12);border-radius:12px;padding:12px 14px;white-space:pre-line">{{ $e->message }}</p>@endif
  <p><a href="{{ $e->kind && $e->kind !== 'dining' && $r->allows('occasions') ? route('app.functions', $r) : route('app.groups.show', [$r, $e]) }}" style="{{ $btn }}">{{ $e->kind && $e->kind !== 'dining' && $r->allows('occasions') ? 'Make a proposal in BookSuite' : 'Reply in BookSuite' }}</a></p>
@endsection
