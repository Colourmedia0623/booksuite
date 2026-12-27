@extends('layouts.app')
@section('title', __('Owner payouts'))
@section('heading', __('Holiday lets'))
@php $r = $restaurant; $m = fn ($p) => \App\Support\Region::money((int) $p, $r); $due = $rows->sum('due'); @endphp
@section('content')
@include('app.lets.nav')
@if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
<div class="row" style="justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:10px">
  <h2 style="margin:0">{{ __('Owner payouts · :v1', ['v1' => ($from->format('F Y'))]) }}</h2>
  <div class="row" style="gap:6px">
    <a class="btn btn-ghost btn-sm" href="{{ route('app.lets.payouts', [$r, 'month' => $from->subMonth()->format('Y-m')]) }}">‹ {{ $from->subMonth()->format('M') }}</a>
    <a class="btn btn-ghost btn-sm" href="{{ route('app.lets.payouts', [$r, 'month' => $from->addMonth()->format('Y-m')]) }}">{{ $from->addMonth()->format('M') }} ›</a>
    <a class="btn btn-ghost btn-sm" href="{{ route('app.lets.payouts', [$r, 'month' => $from->format('Y-m'), 'csv' => 1]) }}">{{ __('Download for your bank (CSV)') }}</a>
  </div>
</div>
<p class="muted" style="margin-top:0">{{ __('What each owner earned from stays that ended in :v1, less commission, and what’s still to pay them.', ['v1' => ($from->format('F'))]) }}</p>
<form method="post" action="{{ route('app.lets.payouts.pay', $r) }}" class="card" style="padding:0;overflow:auto">@csrf
  <input type="hidden" name="from" value="{{ $from->format('Y-m-d') }}"><input type="hidden" name="to" value="{{ $to->format('Y-m-d') }}">
  <table class="table pm-table">
    <thead><tr><th><input type="checkbox" aria-label="{{ __('All') }}" onclick="this.closest('table').querySelectorAll('input[name=&quot;owners[]&quot;]:not(:disabled)').forEach(c=>c.checked=this.checked)"></th><th>{{ __('Owner') }}</th><th>{{ __('Pay to') }}</th><th class="num">{{ __('Stays') }}</th><th class="num">{{ __('Accommodation') }}</th><th class="num">{{ __('Commission') }}</th><th class="num">{{ __('Owner share') }}</th><th class="num">{{ __('Paid') }}</th><th class="num">{{ __('To pay') }}</th><th></th></tr></thead>
    <tbody>
      @forelse ($rows as $x)
        <tr><td><input type="checkbox" name="owners[]" value="{{ $x['o']->id }}" @disabled(! $x['due']) @checked($x['due'] > 0)></td>
          <td><a href="{{ route('app.lets.owner', [$r, $x['o'], 'month' => $from->format('Y-m')]) }}">{{ $x['o']->name }}</a></td><td class="muted">{{ $x['o']->pay_details ?: '–' }}</td>
          <td class="num">{{ $x['stays'] }}</td><td class="num">{{ $m($x['room']) }}</td><td class="num">{{ $m($x['commission']) }}</td><td class="num">{{ $m($x['owner']) }}</td><td class="num">{{ $m($x['paid']) }}</td>
          <td class="num"><b>{{ $x['due'] ? $m($x['due']) : '–' }}</b></td><td>@if (! $x['due'] && $x['owner'])<span class="pm-tag ok">{{ __('Paid') }}</span>@endif</td></tr>
      @empty
        <tr><td colspan="10" class="muted" style="padding:18px">{{ __('No owners yet. Add them under') }} <a href="{{ route('app.lets.owners', $r) }}">{{ __('Owners') }}</a>.</td></tr>
      @endforelse
    </tbody>
    <tfoot><tr><th colspan="4">{{ __('Total') }}</th><th class="num">{{ $m($rows->sum('room')) }}</th><th class="num">{{ $m($rows->sum('commission')) }}</th><th class="num">{{ $m($rows->sum('owner')) }}</th><th class="num">{{ $m($rows->sum('paid')) }}</th><th class="num">{{ $m($due) }}</th><th></th></tr></tfoot>
  </table>
  @if ($due > 0)
    <div class="row" style="gap:10px;align-items:end;flex-wrap:wrap;padding:14px 16px;border-top:1px solid var(--line)">
      <label class="field" style="margin:0"><span>{{ __('Paid on') }}</span><input type="date" name="paid_on" value="{{ $r->wallNow()->format('Y-m-d') }}" required></label>
      <label class="field" style="margin:0"><span>{{ __('Reference') }}</span><input name="reference" maxlength="60" value="Lettings {{ $from->format('M Y') }}"></label>
      <button class="btn btn-primary" onclick="return confirm('Record these payments as paid?')">{{ __('Record payments to the owners ticked') }}</button>
    </div>
    <p class="muted" style="font-size:12.5px;padding:0 16px 14px;margin:0">{{ __('This records what you’ve paid; it doesn’t send money. Pay them from your bank, using the CSV if it helps.') }}</p>
  @endif
</form>
@endsection
