@extends('layouts.app')
@section('title', 'Card ' . $card->shownCode())
@section('heading', 'Card ' . $card->shownCode())
@php $r = $restaurant; $mgr = auth()->user()->can_($r, 'manager'); $money = fn ($p) => \App\Models\Booking::money((int) $p, $r); $g = $card->guest; @endphp
@section('actions')
  <a class="btn btn-ghost" href="{{ route('app.loyalty', $r) }}">@include('partials.icon', ['name' => 'left']) {{ __('Loyalty') }}</a>
  @if ($mgr)<a class="btn btn-ghost" href="{{ route('app.loyalty.print', [$r, 'card' => $card->id]) }}" target="_blank">@include('partials.icon', ['name' => 'print']) {{ __('Print this card') }}</a>@endif
@endsection
@section('content')
@if (session('ok'))<div class="notice notice-ok">{{ session('ok') }}</div>@endif
@if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
@if ($card->status === 'blocked')<div class="notice notice-warn">{{ __('This card is stopped. It can’t be used at the till.') }}</div>@endif
<div class="stats">
  @if ($x['stamps'])<div class="stat stat-1"><b>{{ $card->stamps }} / {{ $x['stamps_needed'] }}</b><span>{{ __('Stamps') }}</span></div>@endif
  @if ($x['points'])<div class="stat stat-2"><b>{{ number_format($card->points) }}</b><span>{{ __('Points') }}</span></div>@endif
  <div class="stat stat-3"><b>{{ $card->rewards }}</b><span>{{ __('Rewards used') }}</span></div>
  <div class="stat stat-4"><b>{{ $card->last_used_at ? $card->last_used_at->format('j M') : '—' }}</b><span>{{ __('Last used') }}</span></div>
</div>
<div class="grid-2" style="gap:18px;align-items:start;margin-top:18px">
  <div class="card" style="padding:8px">
    <h2 style="padding:8px 8px 0">{{ __('History') }}</h2>
    @if ($moves->isEmpty())
      <p class="muted" style="padding:8px;margin:0">{{ __('Nothing yet.') }}</p>
    @else
      <table class="dtable">
        <thead><tr><th>{{ __('When') }}</th><th>{{ __('What') }}</th>@if ($x['stamps'])<th>{{ __('Stamps') }}</th>@endif @if ($x['points'])<th>{{ __('Points') }}</th>@endif</tr></thead>
        @foreach ($moves as $m)
          @php $sign = fn ($n) => $n > 0 ? '+' . $n : (string) $n; @endphp
          <tr>
            <td class="muted" style="white-space:nowrap">{{ $m->created_at->format('j M Y, H:i') }}</td>
            <td>{{ \App\Models\LoyaltyMove::KINDS[$m->kind] ?? $m->kind }}@if ($m->source && $m->kind === 'earn') · {{ \App\Models\LoyaltyMove::SOURCES[$m->source] ?? $m->source }}@endif
              @if ($m->pence) <span class="muted">· {{ $money($m->pence) }}</span>@endif
              @if ($m->note)<div class="muted" style="font-size:12.5px">{{ $m->note }}</div>@endif
              @if ($m->staff || $m->user)<div class="muted" style="font-size:12.5px">{{ __('By :v1', ['v1' => ($m->staff?->name ?? $m->user?->name)]) }}</div>@endif</td>
            @if ($x['stamps'])<td>{{ $m->stamps ? $sign($m->stamps) : '' }}</td>@endif
            @if ($x['points'])<td>{{ $m->points ? $sign($m->points) : '' }}</td>@endif
          </tr>
        @endforeach
      </table>
      <div class="pager">{{ $moves->links('partials.pager') }}</div>
    @endif
  </div>
  <div>
    <div class="card">
      <h2>{{ __('Guest') }}</h2>
      @if ($g)
        <p style="margin:0 0 4px"><b>{{ $g->name }}</b></p>
        <p class="muted" style="margin:0 0 12px">{{ collect([$g->email, $g->phone])->filter()->join(' · ') }}</p>
        <p class="muted" style="font-size:13px">{{ $card->kind === 'account' ? __('Made in their online account.') : __('Printed card, linked to this guest. It shows in their online account too.') }}</p>
        @if ($mgr)<form method="post" action="{{ route('app.loyalty.update', [$r, $card]) }}">@csrf<input type="hidden" name="do" value="unlink"><button class="btn btn-ghost">{{ __('Unlink') }}</button></form>@endif
      @else
        <p class="muted" style="margin-top:0">{{ __('Not linked to anyone. It still collects at the till. Link it so the guest sees it in their online account and online orders count too.') }}</p>
        <form method="post" action="{{ route('app.loyalty.update', [$r, $card]) }}">@csrf<input type="hidden" name="do" value="link">
          <label class="field"><span>{{ __('Name') }}</span><input name="name" required maxlength="120" value="{{ old('name') }}"></label>
          <div class="grid-2">
            <label class="field"><span>{{ __('Email') }}</span><input type="email" name="email" maxlength="190" value="{{ old('email') }}"></label>
            <label class="field"><span>{{ __('Phone') }}</span><input name="phone" maxlength="40" value="{{ old('phone') }}"></label>
          </div>
          <button class="btn">{{ __('Link to this guest') }}</button>
        </form>
      @endif
    </div>
    @if ($mgr)
      <form class="card" method="post" action="{{ route('app.loyalty.update', [$r, $card]) }}">@csrf<input type="hidden" name="do" value="adjust">
        <h2>{{ __('Correct the balance') }}</h2>
        <p class="muted" style="margin-top:0">{{ __('Add, or take off with a minus, e.g. −2. Shown in the history with your name.') }}</p>
        <div class="grid-2">
          @if ($x['stamps'])<label class="field"><span>{{ __('Stamps') }}</span><input type="number" name="stamps" min="-1000" max="1000" value="{{ old('stamps') }}"></label>@endif
          @if ($x['points'])<label class="field"><span>{{ __('Points') }}</span><input type="number" name="points" min="-100000" max="100000" value="{{ old('points') }}"></label>@endif
        </div>
        <label class="field"><span>{{ __('Why') }}</span><input name="note" required maxlength="160" value="{{ old('note') }}" placeholder="{{ __('e.g. Stamped by hand before the card was scanned') }}"></label>
        <button class="btn">{{ __('Save') }}</button>
      </form>
      <form class="card" method="post" action="{{ route('app.loyalty.update', [$r, $card]) }}">@csrf
        <input type="hidden" name="do" value="{{ $card->status === 'blocked' ? 'unblock' : 'block' }}">
        <h2>{{ $card->status === 'blocked' ? __('Card stopped') : __('Lost or misused?') }}</h2>
        <p class="muted" style="margin-top:0">{{ $card->status === 'blocked' ? __('Start it again so it works at the till.') : __('Stop the card so it can’t be used at the till. You can start it again.') }}</p>
        <button class="btn {{ $card->status === 'blocked' ? '' : 'btn-danger' }}">{{ $card->status === 'blocked' ? __('Start it again') : __('Stop this card') }}</button>
      </form>
    @endif
  </div>
</div>
@endsection
