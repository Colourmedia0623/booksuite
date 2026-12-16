@extends('layouts.app')
@section('title', 'Loyalty')
@section('heading', 'Loyalty')
@php $r = $restaurant; $mgr = auth()->user()->can_($r, 'manager'); $money = fn ($p) => \App\Models\Booking::money((int) $p, $r); @endphp
@section('actions')
  @if ($mgr)<a class="btn btn-ghost" href="{{ route('app.loyalty.settings', $r) }}">@include('partials.icon', ['name' => 'settings']) Scheme settings</a>@endif
@endsection
@section('content')
@if (session('ok'))<div class="notice notice-ok">{{ session('ok') }}</div>@endif
@if (! $configured)
  <div class="notice notice-warn">Choose your scheme first: stamps, points or both, and what the reward is. @if ($mgr)<a href="{{ route('app.loyalty.settings', $r) }}">Set it up</a>@endif</div>
@else
  <div class="card ly-scheme"><span class="ly-badge">@include('partials.icon', ['name' => 'heart'])</span><div><b>{{ $scheme['name'] }}</b><span>{{ $summary }}</span></div></div>
@endif
<div class="stats" style="margin-top:16px">
  <div class="stat stat-1"><b>{{ $stats['cards'] }}</b><span>Cards</span></div>
  <div class="stat stat-2"><b>{{ $stats['active'] }}</b><span>Used in the last 90 days</span></div>
  <div class="stat stat-3"><b>{{ $stats['rewards'] }}</b><span>Rewards given</span></div>
  <div class="stat stat-4"><b>{{ $money($stats['value']) }}</b><span>Value of rewards</span></div>
</div>
<div class="grid-2" style="gap:18px;align-items:start;margin-top:18px">
  <div class="card" style="padding:8px">
    <form method="get" class="row" style="gap:8px;padding:8px 8px 4px">
      <input name="q" value="{{ $q }}" class="input" placeholder="Card number, name, email or phone" autocomplete="off" style="flex:1">
      <button class="btn">Find</button>
    </form>
    @if ($list->isEmpty())
      <p class="muted" style="padding:14px;margin:0">{{ $q ? 'No cards match “' . $q . '”.' : 'No cards yet. Print some, or guests get one in their online account.' }}</p>
    @else
      <table class="dtable">
        <thead><tr><th>Card</th><th>Guest</th>@if ($scheme['stamps'])<th>Stamps</th>@endif @if ($scheme['points'])<th>Points</th>@endif<th>Last used</th></tr></thead>
        @foreach ($list as $c)
          <tr>
            <td><a href="{{ route('app.loyalty.show', [$r, $c]) }}"><b style="letter-spacing:.05em">{{ $c->shownCode() }}</b></a><div class="muted" style="font-size:12.5px">{{ $c->kind === 'account' ? 'Online account' : 'Printed' }}@if ($c->status === 'blocked') · <span style="color:#b4532a">stopped</span>@endif</div></td>
            <td>{{ $c->guest?->name ?? '—' }}</td>
            @if ($scheme['stamps'])<td>{{ $c->stamps }} / {{ $scheme['stamps_needed'] }}</td>@endif
            @if ($scheme['points'])<td>{{ number_format($c->points) }}</td>@endif
            <td class="muted">{{ $c->last_used_at ? $c->last_used_at->diffForHumans() : 'Not yet' }}</td>
          </tr>
        @endforeach
      </table>
      <div class="pager">{{ $list->links('partials.pager') }}</div>
    @endif
  </div>
  <div>
    @if ($mgr)
      <form class="card" method="post" action="{{ route('app.loyalty.make', $r) }}" id="print" target="_blank">@csrf
        <h2>Print cards</h2>
        <p class="muted">Each card has its own number and QR code{{ $scheme['stamps'] ? ', and ' . $scheme['stamps_needed'] . ' boxes to stamp by hand' : '' }}. Hand one out, and it starts working the first time it’s scanned at the till. Prints ten to an A4 sheet, credit-card size.</p>
        <div class="row" style="gap:10px;align-items:end">
          <label class="field" style="margin:0"><span>How many</span><input type="number" name="count" value="20" min="1" max="500" required style="width:110px"></label>
          <button class="btn btn-primary" @disabled(! $configured)>@include('partials.icon', ['name' => 'print']) Make and print</button>
        </div>
        @if ($stats['unused'])<p class="muted" style="margin:10px 0 0;font-size:13px">{{ $stats['unused'] }} printed card{{ $stats['unused'] === 1 ? '' : 's' }} not handed out or used yet.</p>@endif
      </form>
    @endif
    <div class="card">
      <h2>How guests use it</h2>
      <ul class="ly-how">
        <li><b>At the till.</b> Open the bill, tap <b>Loyalty</b>, then scan the card or type its number, or find the guest by name, email or phone. When the bill is paid, their stamps or points go on.</li>
        <li><b>Rewards.</b> When a reward is ready, the till offers it. It comes off the card when the bill is paid.</li>
        <li><b>Their online account.</b> Guests who sign in see their card, QR code and balance.@if ($r->allows('members') || $r->allows('loyalty')) Account link: <a href="{{ route('public.account', $r) }}" target="_blank" rel="noopener">{{ preg_replace('#^https?://#', '', route('public.account', $r)) }}</a>@endif</li>
        @if ($scheme['earn_orders'])<li><b>Online orders</b> earn automatically when the email or phone on the order matches a guest with a card.</li>@endif
      </ul>
    </div>
  </div>
</div>
@endsection
