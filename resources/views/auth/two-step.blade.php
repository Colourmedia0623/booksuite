@extends('layouts.bare')
@section('title', __('Two-step sign-in'))
@section('content')
<div style="max-width:520px;margin:50px auto;padding:0 16px">
  <a class="brand" href="{{ route('admin.dashboard') }}">@include('partials.logo') {{ __('BookSuite admin') }}</a>
  <div class="card" style="margin-top:14px">
    @if ($errors->any())<p class="notice notice-warn">{{ $errors->first() }}</p>@endif
    @if ($mode === 'setup')
      <h1 style="margin-top:0">{{ __('Set up two-step sign-in') }}</h1>
      <p>{{ __('Your admin pages can see every business on BookSuite, so we’ll ask for a code from your phone as well as your password.') }}</p>
      <ol style="line-height:1.6;padding-left:20px">
        <li>{{ __('Open an authenticator app on your phone, such as Google Authenticator or Microsoft Authenticator.') }}</li>
        <li>{{ __('Add an account and scan this code. Or type in the key below it.') }}</li>
        <li>{{ __('Enter the 6-digit code the app shows.') }}</li>
      </ol>
      <div data-qr="{{ $uri }}" style="display:grid;place-items:center;margin:14px 0"></div>
      <p style="text-align:center;font-family:monospace;font-size:15px;letter-spacing:.12em;word-break:break-all;background:#f6f3ec;border-radius:8px;padding:8px">{{ trim(chunk_split($secret, 4, ' ')) }}</p>
      <form method="post" action="{{ route('two-step.confirm') }}">@csrf
        <label class="field"><span>{{ __('Code from your app') }}</span><input name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required autofocus style="font-size:22px;letter-spacing:.2em;text-align:center"></label>
        <button class="btn btn-primary btn-block">{{ __('Turn on two-step sign-in') }}</button>
      </form>
      <p class="muted" style="font-size:13px;margin-bottom:0">{{ __('Until you do this, your admin pages only need your password.') }}</p>
      <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcode-generator/1.4.4/qrcode.min.js" integrity="sha384-mZT2gIty7ZDdOGkxfP6joZcYdMW1Jvj9dRlfpTmaJAKKXTqzygtB22k7FLe+KZC1" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
      <script>document.querySelectorAll('[data-qr]').forEach(function (b) { if (!window.qrcode) return; var q = qrcode(0, 'M'); q.addData(b.getAttribute('data-qr')); q.make(); b.innerHTML = q.createSvgTag({ cellSize: 5, margin: 2 }); });</script>
    @elseif ($mode === 'codes')
      <h1 style="margin-top:0">{{ __('Two-step sign-in is on') }}</h1>
      <p><b>{{ __('Save these backup codes somewhere safe') }}</b>{{ __(', such as your password manager. Each one works once, if you ever don’t have your phone. They won’t be shown again.') }}</p>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;font-family:monospace;font-size:16px;background:#f6f3ec;border-radius:10px;padding:14px;margin:12px 0">@foreach ($codes as $c)<span>{{ $c }}</span>@endforeach</div>
      <a class="btn btn-primary btn-block" href="{{ route('admin.dashboard') }}">{{ __('I’ve saved them') }}</a>
    @elseif ($mode === 'challenge')
      <h1 style="margin-top:0">{{ __('Enter your code') }}</h1>
      <p>{{ __('Open your authenticator app and enter the 6-digit code for BookSuite admin.') }}</p>
      <form method="post" action="{{ route('two-step.verify') }}">@csrf
        <label class="field"><span>{{ __('Code') }}</span><input name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="20" required autofocus style="font-size:22px;letter-spacing:.2em;text-align:center"></label>
        <button class="btn btn-primary btn-block">{{ __('Continue') }}</button>
      </form>
      <p class="muted" style="font-size:13px;margin-bottom:0">{{ __('No phone? Enter one of your backup codes instead.') }}</p>
    @else
      <h1 style="margin-top:0">{{ __('Two-step sign-in is on') }}</h1>
      <p>{{ __('Your admin pages ask for a code from your app at each new sign-in.') }}</p>
      <details><summary class="muted" style="cursor:pointer">{{ __('Turn it off') }}</summary>
        <form method="post" action="{{ route('two-step.disable') }}" style="margin-top:10px">@csrf
          <label class="field"><span>{{ __('A current code from your app') }}</span><input name="code" inputmode="numeric" maxlength="7" required></label>
          <button class="btn btn-ghost danger">{{ __('Turn off two-step sign-in') }}</button>
        </form>
      </details>
    @endif
  </div>
</div>
@endsection
