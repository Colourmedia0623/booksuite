@extends('layouts.bare')
@section('title', 'Your stay · ' . $r->name)
@push('head')<style>:root { {!! $r->widgetVars() !!} }</style><meta name="robots" content="noindex">@endpush
@section('content')
@php $m = fn ($p) => \App\Models\Booking::money((int) $p); $st = $s->status; @endphp
<div class="bookpage">
  <div class="bookcard stays-card">
    <div class="bookcard-head"><h1>{{ $r->name }}</h1><p>{{ __('Your stay · :v1', ['v1' => ($s->ref)]) }}</p></div>
    <div class="bookcard-body">
      @include('partials.flash')
      @if (session('table_problem'))<p class="notice notice-warn">{{ session('table_problem') }}</p>@endif
      @if ($errors->any())<p class="err">{{ $errors->first() }}</p>@endif
      @if (request('paid') && $st === 'awaiting_payment')<p class="notice notice-info">{{ __('Thank you. We’re just confirming your payment: this page will update in a moment.') }}</p><script>setTimeout(function () { location.replace(location.pathname); }, 4000);</script>@endif
      <p class="staystatus st-{{ $st }}">{{ ['awaiting_payment' => 'Waiting for payment', 'confirmed' => 'Booked', 'checked_in' => 'Checked in', 'checked_out' => 'Thank you for staying', 'cancelled' => 'Cancelled', 'no_show' => 'Cancelled', 'expired' => 'Not completed'][$st] ?? $st }}</p>
      <h2 style="margin:6px 0">{{ $s->type->name }}</h2>
      @if ($s->unit && ($s->unit->description || $s->unit->photos || $s->unit->features))
        <div class="yourroom">@include('public.stay.room-card', ['u' => $s->unit])</div>
      @endif
      <p>{{ $s->dates() }}<br>{{ $s->adults }} {{ $s->adults === 1 ? 'adult' : 'adults' }}{{ $s->children ? ', ' . $s->children . ' child' . ($s->children === 1 ? '' : 'ren') : '' }} · {{ $s->name }}</p>
      @if ($s->siblings->count())
        <p class="notice notice-info" style="font-size:14px">{{ __('Booked together with:') }} @foreach ($s->siblings as $o)<a href="{{ $o->manageUrl() }}">{{ __(':v1:v2, ref :v3', ['v1' => ($o->type->name), 'v2' => ($o->unit ? ' (' . $o->unit->name . ')' : ''), 'v3' => ($o->ref)]) }}</a>{{ $loop->last ? '' : ' · ' }}@endforeach{{ __('. Each room has its own page to change or cancel it.') }}</p>
      @endif
      <p class="muted">{{ __('Check-in from :v1 · check-out by :v2', ['v1' => ($r->setting('stays_checkin')), 'v2' => ($r->setting('stays_checkout'))]) }}</p>
      <table class="staysum">
        <tr><td>{{ $s->nightCount() }} {{ $s->nightCount() === 1 ? 'night' : 'nights' }}</td><td>{{ $m($s->room_pence) }}</td></tr>
        @foreach ((array) $s->extras as $x)<tr><td>{{ $x['name'] }}{{ ($x['qty'] ?? 1) > 1 ? ' × ' . $x['qty'] : '' }}@if (! empty($x['note']))<br><small class="muted">“{{ $x['note'] }}”</small>@endif</td><td>{{ $m($x['pence']) }}</td></tr>@endforeach
        @foreach ($s->charges->where('kind', 'charge') as $c)<tr><td>{{ $c->description }}</td><td>{{ $m($c->amount_pence) }}</td></tr>@endforeach
        <tr class="tot"><td>{{ __('Total') }}</td><td>{{ $m($s->totalDue()) }}</td></tr>
        @foreach ($s->charges->whereIn('kind', ['payment', 'refund']) as $c)<tr><td>{{ $c->description }}</td><td>{{ $c->kind === 'refund' ? '' : '−' }}{{ $m($c->amount_pence) }}</td></tr>@endforeach
        <tr class="tot"><td>{{ __('To pay') }}</td><td>{{ $m(max(0, $s->balance())) }}</td></tr>
      </table>
      @php $dmg = $s->damage_status === 'due' && $s->damage_pence > 0 && $s->holds() ? (int) $s->damage_pence : 0; $bal = max(0, $s->balance()); @endphp
      @if ($s->balance_due_on && $bal > 0)<p class="{{ $s->payState($r->wallNow()->startOfDay()->toImmutable()) === 'overdue' ? 'notice notice-warn' : 'muted' }}" style="font-size:14px">{{ __('The balance of :v1 is due by :v2.', ['v1' => ($m($bal)), 'v2' => ($s->balance_due_on->format(\App\Support\Region::fmt('l j F Y')))]) }}</p>@endif
      @if ($s->damage_pence > 0)<p class="muted" style="font-size:14px">{{ __('Refundable damage deposit: :v1 · :v2:v3', ['v1' => ($m($s->damage_pence)), 'v2' => (\App\Models\Stay::DAMAGE[$s->damage_status] ?? ''), 'v3' => ($s->damage_status === 'held' ? ' (we return it after your stay)' : '')]) }}</p>@endif
      @if ($st === 'awaiting_payment' || $st === 'expired')
        <form method="post">@csrf<input type="hidden" name="do" value="complete"><button class="btn btn-primary btn-lg btn-block">{{ $s->pay_mode === 'guarantee' ? __('Add your card to confirm') : __('Pay to confirm') }}</button></form>
        <p class="muted" style="font-size:13px">{{ $st === 'expired' ? __('Your booking wasn’t completed in time. You can try again if the dates are still free.') : __('We hold the dates for 30 minutes while you pay.') }}</p>
      @else
        @if ($canPay && ($bal > 0 || $dmg))
          <form method="post">@csrf<input type="hidden" name="do" value="pay"><button class="btn btn-primary btn-block">{{ __('Pay :v1 now:v2', ['v1' => ($m($bal + $dmg)), 'v2' => ($dmg && $bal ? ' (balance and damage deposit)' : ($dmg ? ' (damage deposit)' : ''))]) }}</button></form>
        @endif
      @endif
      @if ($s->pay_mode === 'guarantee' && $s->stripe_pm && $st === 'confirmed')<p class="muted" style="font-size:13px">{{ __('Your card is saved to guarantee this stay.') }}</p>@endif
      @if ($s->requests)<p class="muted">{{ __('Your note: “:v1”', ['v1' => ($s->requests)]) }}</p>@endif
      @if ($s->pets || $s->special || $s->dietary)<p class="muted">{{ collect([$s->pets ? ($s->pets === 1 ? __('Bringing a dog') : 'Bringing ' . $s->pets . ' dogs') : null, $s->special ? implode(', ', (array) $s->special) : null, $s->dietary ? 'Dietary needs: ' . $s->dietary : null])->filter()->implode(' · ') }}</p>@endif
      @if (in_array($st, ['confirmed', 'awaiting_payment']) && $s->arrival->gte($r->wallNow()->startOfDay()))
        <form method="post" onsubmit="return confirm('{{ $s->canCancelFree() ? 'Cancel this stay? Anything you’ve paid online will be refunded.' : 'Cancel this stay? It’s after the free cancellation date, so payments already made aren’t refunded.' }}')" style="margin-top:16px">@csrf<input type="hidden" name="do" value="cancel">
          <button class="btn btn-ghost">{{ __('Cancel stay') }}</button>
          <small class="muted">{{ $s->canCancelFree() ? 'Free cancellation until ' . $s->freeCancelUntil()->format(\App\Support\Region::fmt('D j M Y')) . '.' : __('The free cancellation date has passed.') }}</small>
        </form>
      @endif
      <p class="muted" style="margin-top:16px">{{ collect([$r->address, $r->town, $r->postcode])->filter()->implode(', ') }}@if ($r->phone)<br>{{ $r->phone }}@endif</p>
      @if ($roomService)
        <div class="staydine"><b>{{ __('Room service') }}</b><p class="muted" style="margin:4px 0 10px;font-size:14px">{{ __('Order food and drinks to :v1. It goes on your room bill.:v2', ['v1' => ($s->unit?->name ?? 'your room'), 'v2' => ($r->setting('stays_room_service_note') ? ' ' . $r->setting('stays_room_service_note') : '')]) }}</p>
          <a class="btn btn-primary" href="{{ route('public.stay.roomservice', $s->token) }}">{{ __('Order to your room') }}</a></div>
      @endif
      @if ($s->tableBookings->whereNotIn('status', ['cancelled', 'no_show'])->count())
        <h3 style="margin-top:18px">{{ __('Your :v1 in the restaurant', ['v1' => ($s->tableBookings->whereNotIn('status', ['cancelled', 'no_show'])->count() > 1 ? 'tables' : 'table')]) }}</h3>
        @foreach ($s->tableBookings->whereNotIn('status', ['cancelled', 'no_show']) as $b)<p style="margin:4px 0">{{ __(':v1 at', ['v1' => ($b->starts_at->format(\App\Support\Region::fmt('l j F')))]) }} <b>{{ $b->starts_at->format('H:i') }}</b> {{ __('for :v1 ·', ['v1' => ($b->party)]) }} <a href="{{ route('public.manage', $b->token) }}">{{ __('Change') }}</a></p>@endforeach
      @endif
      @if ($dining && $days)
        <details class="staydine" @if ($errors->has('dine_time')) open @endif><summary style="cursor:pointer"><b>{{ __('Book a table in our restaurant') }}</b></summary>
          <form method="post" data-dineform data-slots="{{ route('public.slots', $r) }}" style="margin-top:8px">@csrf<input type="hidden" name="do" value="table">
            <div class="dinegrid">
              <label class="field"><span>{{ __('Day') }}</span><select name="dine_date" data-dinedate>@foreach ($days as $dv => $dl)<option value="{{ $dv }}" @selected(old('dine_date') === $dv)>{{ $dl }}</option>@endforeach</select></label>
              <label class="field"><span>{{ __('People') }}</span><select name="dine_party" data-dineparty>@for ($n = 1; $n <= 12; $n++)<option value="{{ $n }}" @selected((int) old('dine_party', $s->guests()) === $n)>{{ $n }}</option>@endfor</select></label>
              <label class="field"><span>{{ __('Time') }}</span><select name="dine_time" data-dinetime required><option value="">{{ __('Choose…') }}</option></select></label>
            </div>
            <p class="muted" data-dinemsg style="font-size:13px;margin:0 0 8px"></p>
            <button class="btn btn-primary">{{ __('Book the table') }}</button>
          </form>
        </details>
        <script>
        (function () {
          var f = document.querySelector('[data-dineform]'), dd = f.querySelector('[data-dinedate]'), dp = f.querySelector('[data-dineparty]'), dt = f.querySelector('[data-dinetime]'), msg = f.querySelector('[data-dinemsg]');
          var load = function () {
            dt.innerHTML = '<option value="">Loading…</option>'; msg.textContent = '';
            fetch(f.getAttribute('data-slots') + '?date=' + dd.value + '&party=' + dp.value, { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (j) {
              var ok = (j.slots || []).filter(function (x) { return x.ok; });
              dt.innerHTML = '<option value="">' + (ok.length ? 'Choose…' : 'Nothing free') + '</option>' + ok.map(function (x) { return '<option>' + x.time + '</option>'; }).join('');
              msg.textContent = ok.length ? '' : (j.message || 'No tables free that day. Try another day.');
            });
          };
          dd.addEventListener('change', load); dp.addEventListener('change', load); load();
        })();
        </script>
      @endif
    </div>
  </div>
  @include('public.partials.legal-links')
</div>
@endsection
