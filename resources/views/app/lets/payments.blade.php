@extends('layouts.app')
@section('title', 'Guest payments')
@section('heading', 'Holiday lets')
@php
  $r = $restaurant;
  $m = fn ($p) => \App\Support\Region::money((int) $p, $r);
  $tab = fn ($k, $l) => '<a class="' . ($show === $k ? 'on' : '') . '" href="' . route('app.lets.payments', [$r, 'show' => $k]) . '">' . e($l) . '</a>';
@endphp
@section('content')
@include('app.lets.nav')
@if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
<div class="lt-stats">
  <div class="card"><span>Balances due</span><b>{{ $m($totals['due']) }}</b></div>
  <div class="card"><span>Overdue{{ $totals['counts']['overdue'] ? ' (' . $totals['counts']['overdue'] . ')' : '' }}</span><b style="{{ $totals['overdue'] ? 'color:#b4553f' : '' }}">{{ $m($totals['overdue']) }}</b></div>
  <div class="card"><span>Damage deposits held{{ $totals['counts']['held'] ? ' (' . $totals['counts']['held'] . ')' : '' }}</span><b>{{ $m($totals['held']) }}</b></div>
</div>
<nav class="pills" style="margin:16px 0 10px">{!! $tab('due', 'To pay') !!}{!! $tab('overdue', 'Overdue') !!}{!! $tab('held', 'Deposits held') !!}{!! $tab('paid', 'Paid in full') !!}{!! $tab('all', 'All') !!}</nav>
<div class="card" style="padding:0;overflow:auto">
  <table class="table pm-table">
    <thead><tr><th>Booking</th><th>Property</th><th>Stay</th><th class="num">Total</th><th class="num">Paid</th><th class="num">To pay</th><th>Due</th><th>Damage deposit</th><th></th></tr></thead>
    <tbody>
    @forelse ($list as $s)
      @php $state = $s->payState($today); $bal = max(0, $s->balance()); @endphp
      <tr>
        <td><a href="{{ route('app.stays.show', [$r, $s]) }}">{{ $s->ref }}</a><br><small>{{ $s->name }}</small></td>
        <td>{{ $s->type?->name }}</td>
        <td>{{ $s->arrival->format('D j M') }}–{{ $s->departure->format('j M y') }}</td>
        <td class="num">{{ $m($s->totalDue()) }}</td>
        <td class="num">{{ $m($s->paid()) }}</td>
        <td class="num"><b>{{ $bal ? $m($bal) : '–' }}</b></td>
        <td>@if ($state === 'paid')<span class="pm-tag ok">Paid</span>@elseif ($state === 'overdue')<span class="pm-tag bad">Overdue {{ $s->balance_due_on->format('j M') }}</span>@elseif ($state === 'due')<span class="pm-tag">{{ $s->balance_due_on->format('j M') }}</span>@else<span class="pm-tag">On arrival</span>@endif
          @if ($s->balance_reminded_at && $bal)<br><small class="muted">Reminded {{ $s->balance_reminded_at->format('j M') }}</small>@endif</td>
        <td>@if ($s->damage_pence){{ $m($s->damage_pence) }} · {{ \App\Models\Stay::DAMAGE[$s->damage_status] ?? '' }}@if ($s->damage_kept_pence)<br><small class="muted">Kept {{ $m($s->damage_kept_pence) }}</small>@endif @else<span class="muted">–</span>@endif</td>
        <td class="pm-acts">
          <details><summary class="btn btn-ghost btn-sm">Actions</summary>
            <div class="pm-pop">
              @if ($bal)
                <form method="post" action="{{ route('app.lets.payment', [$r, $s]) }}">@csrf<input type="hidden" name="do" value="pay">
                  <p class="pm-lab">Record a payment</p>
                  <div class="row" style="gap:6px"><input type="number" step="0.01" min="0.01" name="amount" value="{{ number_format($bal / 100, 2, '.', '') }}" aria-label="Amount" style="width:110px">
                    <select name="method" aria-label="How"><option value="bank">Bank transfer</option><option value="card">Card</option><option value="cash">Cash</option><option value="cheque">Cheque</option></select></div>
                  <input name="note" maxlength="120" placeholder="Note (optional)" style="margin-top:6px;width:100%"><button class="btn btn-primary btn-sm" style="margin-top:6px">Save</button>
                </form>
                @if ($s->email)<form method="post" action="{{ route('app.lets.payment', [$r, $s]) }}" style="margin-top:10px">@csrf<input type="hidden" name="do" value="remind"><button class="btn btn-ghost btn-sm" onclick="return confirm('Email {{ addslashes($s->name) }} a reminder with the link to pay?')">Send a reminder</button></form>@endif
              @endif
              @if ($s->damage_status === 'due')
                <form method="post" action="{{ route('app.lets.payment', [$r, $s]) }}" style="margin-top:10px">@csrf<input type="hidden" name="do" value="deposit_paid"><input type="hidden" name="method" value="bank"><button class="btn btn-ghost btn-sm">Damage deposit received</button></form>
              @endif
              @if ($s->damage_status === 'held')
                <form method="post" action="{{ route('app.lets.payment', [$r, $s]) }}" style="margin-top:10px">@csrf<input type="hidden" name="do" value="return">
                  <p class="pm-lab">Return the damage deposit</p>
                  <label class="field" style="margin:0"><span>Keep (@cur) <small class="muted">blank: return it all</small></span><input type="number" step="0.01" min="0" max="{{ $s->damage_held_pence / 100 }}" name="keep"></label>
                  <input name="note" maxlength="255" placeholder="Why, if any is kept" style="margin-top:6px;width:100%">
                  <label style="display:block;margin-top:6px;font-size:13px"><input type="checkbox" name="tell" value="1" checked> Email the guest</label>
                  <button class="btn btn-primary btn-sm" style="margin-top:6px" onclick="return confirm('Return the deposit now?{{ $s->damage_pi ? ' It goes back to their card.' : '' }}')">Return</button>
                </form>
              @endif
              @if (! $bal && ! in_array($s->damage_status, ['due', 'held'], true))<p class="muted" style="margin:0;font-size:13px">Nothing to do.</p>@endif
            </div>
          </details>
        </td>
      </tr>
    @empty
      <tr><td colspan="9" class="muted" style="padding:18px">Nothing here.</td></tr>
    @endforelse
    </tbody>
  </table>
</div>
<p class="muted" style="font-size:13px">Balances fall due {{ (int) $r->setting('lets_balance_days') ?: '–' }} days before arrival; guests are reminded {{ (int) ($r->setting('lets_reminder_days') ?? 7) }} days before and can pay online. Change this in <a href="{{ route('app.lets.settings', $r) }}">Settings</a>.</p>
@endsection
