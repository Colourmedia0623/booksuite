@extends('layouts.bare')
@section('title', 'Thank you · ' . $r->name)
@push('head')<style>:root { {!! $r->widgetVars() !!} }</style>@endpush
@section('content')
<div class="bookpage">
  <div class="bookcard">
    <div class="bookcard-head"><h1>{{ $r->name }}</h1><p>{{ $tip->status === 'paid' ? 'Thank you' : 'Tip not sent' }}</p></div>
    <div class="bookcard-body" style="font-size:16px">
      @if ($tip->status === 'paid')
        <p style="font-size:22px;font-weight:800;margin:0 0 8px">Thank you for your {{ $tip->amount() }} tip.</p>
        <p>{{ $r->setting('tips_thanks') ?: 'It goes to ' . ($tip->staff_name ?: 'the team') . ', every penny.' }}</p>
      @elseif (request('cancelled'))
        <p>Your card wasn’t charged. <a href="{{ route('public.tip', $r) }}">Try again</a> if you’d like to.</p>
      @else
        <p>We’re checking your payment. Refresh this page in a moment.</p>
      @endif
      <p style="margin-top:16px"><a class="btn btn-ghost" href="{{ $r->publicUrl() }}">Book your next visit</a></p>
    </div>
  </div>
  <p class="powered">Tips by <a href="{{ config('booksuite.site_url') }}">BookSuite</a></p>
</div>
@endsection
