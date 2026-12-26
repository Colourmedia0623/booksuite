@extends('layouts.bare')
@section('title', 'Analytics')
@section('content')
@php $site = config('booksuite.site_url'); @endphp
<div style="max-width:760px;margin:30px auto;padding:0 20px">
  <div class="row" style="justify-content:space-between;margin-bottom:18px;flex-wrap:wrap;gap:10px"><a class="brand" href="{{ route('admin.dashboard') }}">@include('partials.logo') Analytics</a>
    <a class="btn btn-ghost" href="{{ route('admin.dashboard') }}">Dashboard</a></div>
  @include('partials.flash')
  @if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
  <div class="card">
    <h2 style="margin-top:0">Google Analytics on booksuite.co.uk</h2>
    <p>Paste the <b>Measurement ID</b> from your Google Analytics property (Admin, then Data streams, then your web stream). It starts with <b>G-</b>.</p>
    <form method="post" action="{{ route('admin.analytics.save') }}" class="row" style="gap:10px;flex-wrap:wrap">@csrf
      <input class="input" name="ga4_id" value="{{ old('ga4_id', $id) }}" placeholder="G-XXXXXXXXXX" maxlength="20" style="max-width:240px" aria-label="Measurement ID" autocomplete="off" spellcheck="false">
      <button class="btn btn-primary">Save</button>
    </form>
    <p class="muted" style="margin-top:12px">Visitors see a short question first and Analytics only runs if they say yes. A “Cookie settings” link in the footer lets them change their mind. Leave the box empty to turn it off.</p>
    <p class="muted">Each business can add its own Measurement ID for its booking, ordering and shop pages under <b>Settings, Google</b>.</p>
  </div>
</div>
@endsection
