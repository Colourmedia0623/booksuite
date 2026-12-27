@extends('layouts.app')
@section('title', __('Members'))
@section('heading', __('Members'))
@php $r = $restaurant; $mo = fn ($p) => \App\Models\Booking::money((int) $p, $r); $f = fn ($d, $x) => $d?->format(\App\Support\Region::fmt($x)); @endphp
@section('actions')<a class="btn btn-ghost" href="{{ route('public.account.login', $r) }}" target="_blank">{{ __('Members’ sign-in page') }}</a> @if (auth()->user()->can_($r, 'manager'))<a class="btn btn-ghost" href="{{ route('app.members.plans', $r) }}">{{ __('Plans') }}</a>@endif <button type="button" class="btn btn-primary" onclick="document.getElementById('add-member').showModal()">@include('partials.icon', ['name' => 'plus']) {{ __('Add a member') }}</button>@endsection
@section('content')
@if ($errors->any())<p class="notice notice-err">{{ $errors->first() }}</p>@endif
<div class="stats">
  <div class="stat stat-1"><b>{{ $stats['members'] }}</b><span>{{ __('Members') }}</span></div>
  <div class="stat stat-2"><b>{{ $mo($stats['monthly']) }}</b><span>{{ __('A month in membership fees') }}</span></div>
  <div class="stat stat-3"><b>{{ $stats['joined'] }}</b><span>{{ __('Joined in the last 30 days') }}</span></div>
  <div class="stat stat-4"><b>{{ $counts['overdue'] }}</b><span>{{ __('Payments overdue') }}</span></div>
</div>
<nav class="tabs desk-tabs" style="margin:14px 0">@foreach (\App\Http\Controllers\App\MembersController::TABS as $k => $l)<a class="{{ $tab === $k ? 'on' : '' }}" href="{{ route('app.members', [$r, 'tab' => $k]) }}">{{ $l }} <span class="tabcount{{ $k === 'overdue' && $counts[$k] ? ' warn' : '' }}">{{ $counts[$k] }}</span></a>@endforeach</nav>
<form class="row" style="gap:8px;margin-bottom:12px" method="get"><input type="hidden" name="tab" value="{{ $tab }}">
  <input name="q" value="{{ request('q') }}" placeholder="{{ __('Search name, email, phone or number') }}" style="flex:1;max-width:360px">
  <select name="plan" onchange="this.form.submit()"><option value="">{{ __('All plans') }}</option>@foreach ($plans as $p)<option value="{{ $p->id }}" @selected($plan === $p->id)>{{ $p->name }}</option>@endforeach</select>
  <button class="btn btn-ghost">{{ __('Search') }}</button>
</form>
<div class="card" style="padding:8px">
  <table class="dtable">
    <thead><tr><th>{{ __('Member') }}</th><th>{{ __('Plan') }}</th><th>{{ __('Status') }}</th><th>{{ __('Renews') }}</th><th>{{ __('Pays') }}</th><th>{{ __('Account') }}</th></tr></thead>
    @forelse ($list as $m)
      <tr>
        <td><a href="{{ route('app.members.show', [$r, $m]) }}"><b>{{ $m->guest->name }}</b></a><div class="muted" style="font-size:12.5px">{{ $m->number }} · {{ $m->guest->email }}</div></td>
        <td>{{ $m->plan->name }}<div class="muted" style="font-size:12.5px">{{ $mo($m->price_pence) }} {{ $m->plan->period === 'year' ? __('a year') : __('a month') }}</div></td>
        <td><span class="mem-st st-{{ $m->status }}">{{ \App\Models\Membership::STATUSES[$m->status] }}</span>@if (! $m->auto_renew && $m->status === 'active')<div class="muted" style="font-size:12px">{{ __('Won’t renew') }}</div>@endif</td>
        <td>{{ $f($m->renews_on, 'j M Y') ?? '–' }}@if ($m->renews_on && $m->current())<div class="muted" style="font-size:12px">{{ $m->daysLeft() >= 0 ? 'in ' . $m->daysLeft() . ' days' : abs($m->daysLeft()) . ' days ago' }}</div>@endif</td>
        <td style="font-size:13px">{{ ['card' => 'Card (auto)', 'link' => 'By link', 'staff' => 'At reception'][$m->pay_method] }}</td>
        <td style="font-size:13px">{{ $m->guest->hasAccount() ? __('Yes') : __('Not yet') }}</td>
      </tr>
    @empty
      <tr><td colspan="6" class="muted">{{ __('No one here.') }}</td></tr>
    @endforelse
  </table>
  {{ $list->links() }}
</div>

<dialog class="spa-dlg" id="add-member">
  <form method="post" action="{{ route('app.members.store', $r) }}">@csrf
    <div class="row" style="justify-content:space-between"><h2 style="margin:0">{{ __('Add a member') }}</h2><button type="button" class="btn btn-ghost btn-sm" onclick="this.closest('dialog').close()" aria-label="{{ __('Close') }}">×</button></div>
    @if ($plans->where('active', true)->isEmpty())<p>{{ __('Set up a plan first, in') }} <a href="{{ route('app.members.plans', $r) }}">{{ __('Plans') }}</a>.</p>@else
    <div class="grid-2"><label class="field"><span>{{ __('Name') }}</span><input name="name" required maxlength="120"></label><label class="field"><span>{{ __('Email') }}</span><input type="email" name="email" required maxlength="190"></label></div>
    <div class="grid-2"><label class="field"><span>{{ __('Mobile') }}</span><input name="phone" maxlength="40"></label>
      <label class="field"><span>{{ __('Plan') }}</span><select name="plan_id" required>@foreach ($plans->where('active', true) as $p)<option value="{{ $p->id }}">{{ $p->name }} · {{ $p->priceText() }}{{ $p->joining_pence ? ' + ' . $mo($p->joining_pence) . ' to join' : '' }}</option>@endforeach</select></label></div>
    <label class="field"><span>{{ __('How they’ll pay') }}</span><select name="pay">@foreach (\App\Models\Membership::PAY as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></label>
    <label class="switch" style="margin-bottom:8px"><input type="checkbox" name="paid_now" value="1" data-paidnow> {{ __('They’re paying now, here') }}</label>
    <div class="grid-2" data-paidbox hidden><label class="field"><span>{{ __('Amount') }} <small>{{ __('(leave for the plan price and joining fee)') }}</small></span><input name="amount" inputmode="decimal"></label>
      <label class="field"><span>{{ __('Paid by') }}</span><select name="method"><option value="card">{{ __('Card') }}</option><option value="cash">{{ __('Cash') }}</option><option value="bank">{{ __('Bank transfer') }}</option><option value="other">{{ __('Other') }}</option></select></label></div>
    <label class="switch" style="margin-bottom:12px" data-linkbox><input type="checkbox" name="send_link" value="1" checked> {{ __('Email them a link to pay online') }}</label>
    <button class="btn btn-primary">{{ __('Add member') }}</button>
    @endif
  </form>
</dialog>
<script>(function () { var c = document.querySelector('[data-paidnow]'); if (!c) { return; } c.addEventListener('change', function () { document.querySelector('[data-paidbox]').hidden = !c.checked; document.querySelector('[data-linkbox]').hidden = c.checked; }); })();</script>
@endsection
