@extends('layouts.bare')
@section('title', 'Welcome to BookSuite')
@section('content')
<div style="max-width:480px;margin:60px auto;padding:0 16px">
  <a class="brand" href="/">@include('partials.logo') BookSuite</a>
  <form class="card" method="post">@csrf
    <h1 style="margin-top:0">Welcome, {{ \Illuminate\Support\Str::before($u->name, ' ') }}</h1>
    <p>Your BookSuite account for <b>{{ $r->name }}</b> is ready. Choose a password to log in. Next time, log in at {{ parse_url(route('login'), PHP_URL_HOST) }} with <b>{{ $u->email }}</b>.</p>
    @if ($errors->any())<p class="notice notice-warn">{{ $errors->first() }}</p>@endif
    <label class="field"><span>Choose a password</span><input type="password" name="password" required minlength="8" autocomplete="new-password" autofocus></label>
    <label class="field"><span>Type it again</span><input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"></label>
    <button class="btn btn-grad btn-block btn-lg">Save and log in</button>
  </form>
</div>
@endsection
