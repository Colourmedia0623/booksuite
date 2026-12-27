@extends('layouts.bare')
@section('title', 'Thank you · ' . $r->name)
@push('head')<style>:root { {!! $r->widgetVars() !!} }</style>@endpush
@section('content')
<div class="bookpage">
  <div class="bookcard">
    <div class="bookcard-head"><h1>{{ $r->name }}</h1><p>{{ $tip->status === 'paid' ? __('Thank you') : __('Tip not sent') }}</p></div>
    <div class="bookcard-body" style="font-size:16px">
      @if ($tip->status === 'paid')
        <p style="font-size:22px;font-weight:800;margin:0 0 8px">{{ __('Thank you for your :v1 tip.', ['v1' => ($tip->amount())]) }}</p>
        <p>{{ $r->setting('tips_thanks') ?: 'It goes to ' . ($tip->staff_name ?: __('the team')) . ', every penny.' }}</p>
      @elseif (request('cancelled'))
        <p>{{ __('Your card wasn’t charged.') }} <a href="{{ route('public.tip', $r) }}">{{ __('Try again') }}</a> {{ __('if you’d like to.') }}</p>
      @else
        <p>{{ __('We’re checking your payment. Refresh this page in a moment.') }}</p>
      @endif
      <p style="margin-top:16px"><a class="btn btn-ghost" href="{{ $r->publicUrl() }}">{{ __('Book your next visit') }}</a></p>
    </div>
  </div>
  <p class="powered">{{ __('Tips by') }} <a href="{{ config('booksuite.site_url') }}">{{ __('BookSuite') }}</a></p>
</div>
@endsection
