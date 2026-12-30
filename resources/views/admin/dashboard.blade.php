@extends('layouts.bare')
@section('title', 'Business dashboard')
@section('content')
<div style="max-width:1200px;margin:30px auto;padding:0 20px">
  <div class="row" style="justify-content:space-between;margin-bottom:18px;flex-wrap:wrap;gap:10px"><a class="brand" href="{{ route('app') }}">@include('partials.logo') BookSuite business</a>
    <span class="row"><a class="btn btn-ghost" href="{{ route('admin.index') }}">All businesses</a>@php $supOpen = \App\Models\SupportRequest::whereIn('status', ['open', 'waiting'])->count(); @endphp<a class="btn btn-ghost" href="{{ route('admin.support') }}">Support{{ $supOpen ? ' (' . $supOpen . ')' : '' }}</a><a class="btn btn-ghost" href="{{ route('admin.stripe') }}">Stripe set-up</a><a class="btn btn-ghost" href="{{ route('admin.languages') }}">Languages</a><a class="btn btn-ghost" href="{{ route('admin.site-images') }}">Website images</a><a class="btn btn-ghost" href="{{ route('admin.site-videos') }}">Website videos</a><a class="btn btn-ghost" href="{{ route('admin.analytics') }}">Analytics</a><a class="btn btn-ghost" href="{{ route('admin.channels') }}">Channels</a><a class="btn btn-ghost" href="{{ route('admin.security') }}">Security</a><a class="btn btn-ghost" href="{{ route('two-step') }}">Two-step sign-in</a><a class="btn btn-ghost" href="{{ route('app') }}">Back to app</a></span></div>
  @unless (auth()->user()->two_factor_confirmed_at)<p class="notice notice-warn" style="margin-top:12px"><b>Protect the admin pages:</b> they can see every business on BookSuite. <a href="{{ route('two-step') }}">Set up two-step sign-in</a> with an authenticator app on your phone. It takes a minute.</p>@endunless
  <div class="stats">
    <div class="stat stat-1"><b>£{{ number_format($mrr, 0) }}</b><span>Monthly revenue (MRR)</span></div>
    <div class="stat stat-3"><b>{{ $paying }}</b><span>Paying businesses</span></div>
    <div class="stat stat-2"><b>{{ $trials->count() }}</b><span>On a free trial</span></div>
    <div class="stat stat-4"><b>{{ $signups7 }} <small style="font-size:14px">/ {{ $signups30 }}</small></b><span>Sign-ups, 7 / 30 days</span></div>
  </div>
  <div class="grid-2" style="gap:18px;align-items:start;margin-top:18px">
    <div class="card">
      <h2>At risk <small class="muted">({{ $risk->count() }})</small></h2>
      @forelse ($risk as $x)
        <div class="kv"><a href="{{ route('app.diary', $x['r']) }}"><b>{{ $x['r']->name }}</b></a><span class="badge badge-cancelled">{{ $x['why'] }}</span></div>
      @empty<p class="muted" style="margin:0">Nobody at risk. Good.</p>@endforelse
    </div>
    <div class="card">
      <h2>Trials ending</h2>
      @forelse ($trials->take(12) as $r)
        @php $done = collect($r->setupSteps())->where('done', true)->count(); @endphp
        <div class="kv"><span><a href="{{ route('app.diary', $r) }}"><b>{{ $r->name }}</b></a><br><small class="muted">{{ $r->bookings_count }} bookings · set-up {{ $done }}/7 · {{ $r->online_enabled ? 'live' : 'not live' }}{{ $r->email ? ' · ' . $r->email : '' }}</small></span><span>{{ $r->trial_ends_at->format('j M') }}<br><small class="muted">{{ $r->trial_ends_at->diffForHumans() }}</small></span></div>
      @empty<p class="muted" style="margin:0">No trials running.</p>@endforelse
    </div>
  </div>
  <div class="grid-2" style="gap:18px;align-items:start;margin-top:18px">
    <div class="card">
      <h2>Sign-ups per week</h2>
      @php $max = max(1, $weeks->max('n')); @endphp
      <div class="wbars">@foreach ($weeks as $w)<div title="{{ $w['n'] }} in week of {{ $w['label'] }}"><b>{{ $w['n'] ?: '' }}</b><i style="height: {{ max(2, round($w['n'] / $max * 100)) }}%"></i><small>{{ $w['label'] }}</small></div>@endforeach</div>
    </div>
    <div class="card">
      <h2>Accounts</h2>
      @foreach ($plans as $key => $p)<div class="kv"><span>{{ $p['name'] }} (£{{ $p['month'] }}/month)</span><b>{{ $byPlan[$key] ?? 0 }} paying</b></div>@endforeach
      <div class="kv"><span>Free access (granted)</span><b>{{ $comped }}</b></div>
      <div class="kv"><span>From the Green Dining Guide</span><b>{{ $gdg }}</b></div>
      <div class="kv"><span>Trial ended, not paying</span><b>{{ $lapsed }}</b></div>
      <div class="kv"><span>Taking bookings online</span><b>{{ $live }} of {{ $total }}</b></div>
      <div class="kv"><span>Bookings made, last 30 days</span><b>{{ number_format($bookings30) }}</b></div>
    </div>
  </div>
  <div class="card" style="margin-top:18px">
    <h2>Newest sign-ups</h2>
    @foreach ($recent as $r)<div class="kv"><span><a href="{{ route('app.diary', $r) }}"><b>{{ $r->name }}</b></a> <small class="muted">{{ $r->town }}{{ $r->source === 'gdg' ? ' · via Green Dining Guide' : '' }}</small></span><span>{{ $r->created_at->format('j M') }} · {{ $r->bookings_count }} bookings</span></div>@endforeach
  </div>
</div>
@endsection
