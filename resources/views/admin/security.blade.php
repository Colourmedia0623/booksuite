@extends('layouts.bare')
@section('title', 'Security')
@section('content')
<div style="max-width:820px;margin:30px auto;padding:0 20px">
  <div class="row" style="justify-content:space-between;margin-bottom:18px;flex-wrap:wrap;gap:10px"><a class="brand" href="{{ route('admin.dashboard') }}">@include('partials.logo') Security</a>
    <a class="btn btn-ghost" href="{{ route('admin.dashboard') }}">Dashboard</a></div>
  @include('partials.flash')
  @if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif

  <div class="card">
    <h2 style="margin-top:0">CAPTCHA on public forms</h2>
    <p>Every public form (bookings, orders, the shop, vouchers, enquiries, reviews, accounts, sign-up, login and contact) has BookSuite’s built-in check: nothing for guests to click. Staff who are signed in aren’t checked.</p>
    <p><b>Built-in check:</b> on.<br><b>Cloudflare Turnstile:</b> {{ $site !== '' && $hasSecret ? 'on, for ' . str_replace(',', ', ', $hosts) : 'off' }}.</p>
  </div>

  <div class="card" style="margin-top:18px">
    <h2 style="margin-top:0">Cloudflare Turnstile</h2>
    <p class="muted">Paste the two keys from your Turnstile widget in Cloudflare. The secret key is checked with Cloudflare, stored encrypted and never shown again. Turnstile only runs on the domains listed on the widget; venues’ own domains keep the built-in check.</p>
    <form method="post" action="{{ route('admin.security.save') }}" style="display:grid;gap:12px">@csrf
      <label class="field"><span>Site key</span><input class="input" name="turnstile_site" value="{{ $site }}" autocomplete="off" spellcheck="false" placeholder="0x4AAAA…"></label>
      <label class="field"><span>Secret key @if ($hasSecret)<small class="muted">(saved; paste a new one to replace it)</small>@endif</span><input class="input" type="password" name="turnstile_secret" autocomplete="new-password" spellcheck="false" placeholder="{{ $hasSecret ? '••••••••' : '0x4AAAA…' }}"></label>
      <label class="field"><span>Domains on the widget</span><input class="input" name="turnstile_hosts" value="{{ $hosts }}" spellcheck="false"><small class="muted">Separate with commas. Subdomains are included (booksuite.net covers every venue’s yourname.booksuite.net).</small></label>
      <div class="row" style="gap:10px"><button class="btn">Save</button></div>
    </form>
    <p style="margin-top:14px"><a href="{{ route('admin.security.preview') }}">See what guests see when Cloudflare isn’t sure →</a></p>
    @if ($site !== '' || $hasSecret)
      <form method="post" action="{{ route('admin.security.save') }}" style="margin-top:12px">@csrf<input type="hidden" name="off" value="1"><button class="btn btn-ghost btn-sm">Switch Turnstile off</button></form>
    @endif
  </div>
</div>
@endsection
