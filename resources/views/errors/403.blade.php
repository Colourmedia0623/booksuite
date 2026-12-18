@extends('layouts.bare')
@section('title', 'Not for this login')
@section('content')
@php $u = auth()->user(); $here = '/' . ltrim(request()->path(), '/'); @endphp
<div style="max-width:520px;margin:12vh auto;padding:0 20px">
  <div class="card" style="text-align:center;padding:32px 28px">
    <div style="margin-bottom:10px">@include('partials.logo')</div>
    @if ($u)
      <h1 style="font-size:24px;margin:6px 0 8px">This page isn’t for this login</h1>
      <p class="muted" style="margin:0 0 20px">You’re signed in as <b>{{ $u->email }}</b>, which can’t open this page. Sign in with another account to carry on.</p>
      <form method="post" action="{{ route('switch-account') }}">@csrf<input type="hidden" name="next" value="{{ $here }}">
        <button class="btn btn-primary btn-lg" style="width:100%">Sign out and sign in as someone else</button>
      </form>
      <a class="btn btn-ghost" style="width:100%;margin-top:10px" href="{{ url('/app') }}">Stay signed in and go to my business</a>
    @else
      <h1 style="font-size:24px;margin:6px 0 8px">You can’t open this page</h1>
      <p class="muted" style="margin:0 0 20px">Sign in with an account that has access.</p>
      <a class="btn btn-primary btn-lg" style="width:100%" href="{{ route('login') }}">Sign in</a>
    @endif
  </div>
</div>
@endsection
