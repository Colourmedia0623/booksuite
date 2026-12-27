@extends('layouts.app')
@section('title', $o->name . ' · Owners')
@section('heading', $o->name)
@php $r = $restaurant; $m = fn ($p) => \App\Support\Region::money((int) $p, $r); $prev = $from->subMonth()->format('Y-m'); $next = $from->addMonth()->format('Y-m'); @endphp
@section('content')
@include('app.lets.nav')
@if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
<p><a href="{{ route('app.lets.owners', $r) }}">{{ __('‹ All owners') }}</a></p>
<div class="grid-2" style="align-items:start">
  <div>
    <div class="card">
      <div class="row" style="justify-content:space-between;flex-wrap:wrap;gap:8px"><h2 style="margin:0">{{ __('Statement · :v1', ['v1' => ($from->format('F Y'))]) }}</h2>
        <div class="row" style="gap:6px"><a class="btn btn-ghost btn-sm" href="{{ route('app.lets.owner', [$r, $o, 'month' => $prev]) }}">‹</a><a class="btn btn-ghost btn-sm" href="{{ route('app.lets.owner', [$r, $o, 'month' => $next]) }}">›</a>
          <a class="btn btn-ghost btn-sm" href="{{ route('app.lets.owner.csv', [$r, $o, 'month' => $from->format('Y-m')]) }}">{{ __('CSV') }}</a></div></div>
      <p class="muted" style="font-size:13px">{{ __('Stays that ended in :v1. Commission is on the accommodation price.', ['v1' => ($from->format('F'))]) }}</p>
      @if ($s['rows']->isEmpty())<p class="muted">{{ __('No stays ended this month.') }}</p>@else
      <table class="table ow-table"><thead><tr><th>{{ __('Stay') }}</th><th>{{ __('Property') }}</th><th>{{ __('Dates') }}</th><th class="num">{{ __('Accommodation') }}</th><th class="num">{{ __('Commission') }}</th><th class="num">{{ __('Owner') }}</th></tr></thead><tbody>
        @foreach ($s['rows'] as $x)<tr><td><a href="{{ route('app.stays.show', [$r, $x['stay']]) }}">{{ $x['stay']->ref }}</a> <small class="muted">{{ $x['stay']->name }}</small></td><td>{{ $x['property'] }}</td><td>{{ $x['stay']->arrival->format('j M') }}–{{ $x['stay']->departure->format('j M') }} <small class="muted">{{ $x['nights'] }}n</small></td><td class="num">{{ $m($x['room']) }}</td><td class="num">{{ $m($x['commission']) }}</td><td class="num"><b>{{ $m($x['owner']) }}</b></td></tr>@endforeach
      </tbody><tfoot><tr><th colspan="3">{{ __('Total') }}</th><th class="num">{{ $m($s['room']) }}</th><th class="num">{{ $m($s['commission']) }}</th><th class="num">{{ $m($s['owner']) }}</th></tr></tfoot></table>
      @endif
      <p style="margin:12px 0 0">{{ __('Paid to :v1 for this period:', ['v1' => ($o->name)]) }} <b>{{ $m($s['paid']) }}</b> {{ __('· Still to pay:') }} <b>{{ $m(max(0, $s['owner'] - $s['paid'])) }}</b></p>
      @foreach ($s['payouts'] as $p)
        <div class="row" style="justify-content:space-between;font-size:13.5px;border-top:1px solid var(--line);padding:6px 0;margin-top:6px"><span>{{ $m($p->amount_pence) }} · {{ $p->period_from->format('j M') }}–{{ $p->period_to->format('j M Y') }} · {{ $p->paid_on ? 'paid ' . $p->paid_on->format('j M Y') : __('not paid yet') }}{{ $p->note ? ' · ' . $p->note : '' }}</span>
          <form method="post" action="{{ route('app.lets.payout.delete', [$r, $p]) }}">@csrf<button class="linkish">{{ __('Remove') }}</button></form></div>
      @endforeach
      <details style="margin-top:10px"><summary class="muted" style="cursor:pointer">{{ __('Record a payout') }}</summary>
        <form method="post" action="{{ route('app.lets.owner.payout', [$r, $o]) }}" style="margin-top:8px">@csrf
          <div class="grid-2">
            <label class="field"><span>{{ __('For stays from') }}</span><input type="date" name="period_from" value="{{ $from->format('Y-m-d') }}" required></label>
            <label class="field"><span>{{ __('To') }}</span><input type="date" name="period_to" value="{{ $to->format('Y-m-d') }}" required></label>
            <label class="field"><span>{{ __('Amount (') }}@cur)</span><input type="number" step="0.01" name="amount" value="{{ number_format(max(0, $s['owner'] - $s['paid']) / 100, 2, '.', '') }}" required></label>
            <label class="field"><span>{{ __('Paid on') }}</span><input type="date" name="paid_on" value="{{ $r->wallNow()->format('Y-m-d') }}"></label>
          </div>
          <label class="field"><span>{{ __('Note') }}</span><input name="note" maxlength="200" placeholder="{{ __('e.g. Bank transfer') }}"></label>
          <button class="btn btn-ghost btn-sm">{{ __('Save payout') }}</button>
        </form>
      </details>
    </div>
    <div class="card">
      <h2>{{ __('Their properties') }}</h2>
      @forelse ($types as $t)
        <div class="row" style="justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--line)"><span><b>{{ $t->name }}</b> <small class="muted">{{ rtrim(rtrim(number_format($t->commission(), 2), '0'), '.') }}%</small></span>
          <span class="row" style="gap:6px"><a class="btn btn-ghost btn-sm" href="{{ route('app.stays.type.edit', [$r, $t]) }}">{{ __('Settings') }}</a><a class="btn btn-ghost btn-sm" href="{{ route('app.lets.ratecal', [$r, $t]) }}">{{ __('Rates calendar') }}</a></span></div>
      @empty<p class="muted">{{ __('None yet.') }}</p>@endforelse
      @if ($free->count())
        <form method="post" action="{{ route('app.lets.owner.attach', [$r, $o]) }}" class="row" style="gap:8px;margin-top:10px">@csrf<select name="type">@foreach ($free as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select><button class="btn btn-ghost btn-sm">{{ __('Add to :v1', ['v1' => ($o->name)]) }}</button></form>
      @endif
    </div>
  </div>
  <div>
    <div class="card">
      <h2>{{ __('Their link') }}</h2>
      <p class="muted" style="font-size:13px;margin-top:0">{{ __(':v1 can see their bookings and statements:v2 at this private link. Anyone with it can see the same, so send it only to them.', ['v1' => ($o->name), 'v2' => ($o->can_block ? ', and block their own dates,' : '')]) }}</p>
      <div class="copyline"><input readonly value="{{ $o->portalUrl() }}" onclick="this.select()" aria-label="{{ __('Owner link') }}"><button type="button" class="btn btn-ghost btn-sm" onclick="var i=this.previousElementSibling;i.select();navigator.clipboard&&navigator.clipboard.writeText(i.value);this.textContent='Copied'">{{ __('Copy') }}</button></div>
      <form method="post" action="{{ route('app.lets.owner.link', [$r, $o]) }}" style="margin-top:8px">@csrf<button class="linkish" onclick="return confirm('Make a new link? The old one will stop working.')">{{ __('Make a new link') }}</button></form>
      @if ($o->last_seen_at)<p class="muted" style="font-size:12.5px;margin:8px 0 0">{{ __('Last looked :v1.', ['v1' => ($o->last_seen_at->diffForHumans())]) }}</p>@endif
    </div>
    <form method="post" action="{{ route('app.lets.owner.save', [$r, $o]) }}" class="card">@csrf
      <h2>{{ __('Details') }}</h2>
      <div class="grid-2">
        <label class="field"><span>{{ __('Name') }}</span><input name="name" required maxlength="120" value="{{ $o->name }}"></label>
        <label class="field"><span>{{ __('Email') }}</span><input type="email" name="email" maxlength="190" value="{{ $o->email }}"></label>
        <label class="field"><span>{{ __('Phone') }}</span><input name="phone" maxlength="40" value="{{ $o->phone }}"></label>
        <label class="field"><span>{{ __('Commission %') }} <small class="muted">{{ __('(blank: standard)') }}</small></span><input type="number" step="0.01" min="0" max="100" name="commission_pct" value="{{ $o->commission_pct }}"></label>
      </div>
      <label class="field"><span>{{ __('Address') }}</span><input name="address" maxlength="255" value="{{ $o->address }}"></label>
      <label class="field"><span>{{ __('How they’re paid') }} <small class="muted">{{ __('(shown on the payouts list)') }}</small></span><input name="pay_details" maxlength="255" value="{{ $o->pay_details }}" placeholder="{{ __('e.g. Bank transfer, Helen Ashworth, account ending 1234') }}"></label>
      <label class="field"><span>{{ __('Notes') }} <small class="muted">{{ __('(only you see these)') }}</small></span><textarea name="notes" rows="3" maxlength="3000">{{ $o->notes }}</textarea></label>
      <label class="switch" style="margin-bottom:10px"><input type="checkbox" name="can_block" value="1" @checked($o->can_block)> {{ __('They can block their own dates') }}</label><br>
      <div class="row" style="gap:8px"><button class="btn btn-primary">{{ __('Save') }}</button><button class="btn btn-ghost" formaction="{{ route('app.lets.owner.delete', [$r, $o]) }}" onclick="return confirm('Remove {{ addslashes($o->name) }}? Their properties stay, without an owner.')">{{ __('Remove owner') }}</button></div>
    </form>
  </div>
</div>
@endsection
