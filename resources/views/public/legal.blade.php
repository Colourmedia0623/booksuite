@extends('layouts.bare')
@section('title', $title . ' · ' . $r->name)
@push('head')<style>:root { {!! $r->widgetVars() !!} }</style>@endpush
@section('content')
<div class="bookpage">
  <div class="bookcard">
    <div class="bookcard-head"><h1>{{ $r->name }}</h1><p>{{ $title }}</p></div>
    <div class="bookcard-body legal-text">
      @foreach (preg_split('/\R{2,}/', trim($text)) as $para)<p>{!! nl2br(e($para)) !!}</p>@endforeach
      <p class="muted" style="font-size:13px">{{ $r->legalLine() }}</p>
      <p><a href="{{ $r->publicUrl() }}">{{ __('Back to booking') }}</a></p>
    </div>
  </div>
</div>
@endsection
