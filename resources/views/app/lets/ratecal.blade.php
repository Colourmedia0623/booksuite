@extends('layouts.app')
@section('title', 'Rates calendar · ' . $t->name)
@section('heading', __('Rates calendar'))
@php
  $r = $restaurant;
  $m = fn ($p) => preg_replace('/\.00$/', '', \App\Support\Region::money((int) $p, $r));
  $ws = \App\Support\Region::weekStart($r);
  $dn = ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'];
@endphp
@section('content')
@include($p === 'app.stays.' ? 'app.stays.nav' : 'app.lets.nav')
@if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
<div class="row" style="justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:12px">
  <form method="get" class="row" style="gap:8px">
    <select onchange="location.href=this.value" aria-label="{{ __('Property') }}">@foreach ($types as $o)<option value="{{ route($p . 'ratecal', [$r, $o, 'month' => $from->format('Y-m')]) }}" @selected($o->id === $t->id)>{{ $o->name }}</option>@endforeach</select>
  </form>
  <div class="row" style="gap:6px">
    <a class="btn btn-ghost btn-sm" href="{{ route($p . 'ratecal', [$r, $t, 'month' => $from->subMonths(3)->format('Y-m')]) }}">{{ __('‹ Earlier') }}</a>
    <a class="btn btn-ghost btn-sm" href="{{ route($p . 'ratecal', [$r, $t]) }}">{{ __('Today') }}</a>
    <a class="btn btn-ghost btn-sm" href="{{ route($p . 'ratecal', [$r, $t, 'month' => $from->addMonths(3)->format('Y-m')]) }}">{{ __('Later ›') }}</a>
    <a class="btn btn-ghost btn-sm" href="{{ route('app.stays.type.edit', [$r, $t]) }}">{{ __('Property settings') }}</a>
    <a class="btn btn-ghost btn-sm" href="{{ route($p . 'bulk', $r) }}">{{ __('Bulk rates') }}</a>
  </div>
</div>

@if ($t->sellsBb())
  <nav class="tabs" style="margin-bottom:12px">
    <a class="{{ $plan === 'room' ? 'on' : '' }}" href="{{ route($p . 'ratecal', [$r, $t, 'month' => $from->format('Y-m')]) }}">{{ __('Room only') }}</a>
    <a class="{{ $plan === 'bb' ? 'on' : '' }}" href="{{ route($p . 'ratecal', [$r, $t, 'month' => $from->format('Y-m'), 'plan' => 'bb']) }}">{{ __('Bed and breakfast (booking sites)') }}</a>
  </nav>
  @if ($plan === 'bb')<div class="notice" style="margin-bottom:12px">{{ __('The Bed and breakfast rate on Booking.com and the other booking sites. Each night follows the room-only price plus breakfast for :v1, and the same rules, unless you give it its own here.', ['v1' => (min($t->included, $t->sleeps))]) }}</div>@endif
@endif
<div class="rc-wrap">
  <div class="rc-months" data-rc>
    @foreach (collect($days)->groupBy(fn ($v, $k) => substr($k, 0, 7), true) as $mk => $list)
      @php $first = \Carbon\CarbonImmutable::parse($mk . '-01'); @endphp
      <section class="card rc-month">
        <h2>{{ $first->format('F Y') }}</h2>
        <div class="rc-grid">
          @for ($w = 0; $w < 7; $w++)<span class="rc-wd">{{ $dn[($ws + $w) % 7] }}</span>@endfor
          @for ($b = 0; $b < ($first->dayOfWeek - $ws + 7) % 7; $b++)<span></span>@endfor
          @foreach ($list as $k => $x)
            @php $full = $units && $x['taken'] >= $units; @endphp
            <button type="button" class="rc-d{{ $k < $today ? ' past' : '' }}{{ $x['closed'] ? ' closed' : '' }}{{ $full ? ' full' : '' }}{{ $x['own_price'] ? ' own' : '' }}" data-d="{{ $k }}"
              title="{{ $x['season'] ? $x['season'] . ' · ' : '' }}{{ $x['taken'] }} of {{ $units }} taken">
              <b>{{ (int) substr($k, 8) }}</b>
              <span class="rc-p">{{ $x['closed'] ? __('Closed') : $m($x['price']) }}</span>
              <span class="rc-f">{{ $x['min'] > 1 ? $x['min'] . 'n' : '' }}{{ $x['max'] ? ' ≤' . $x['max'] . 'n' : '' }}@if (! $x['arrive'])<i title="{{ __('No arrivals') }}">↛</i>@endif @if ($x['no_departure'])<i title="{{ __('No departures') }}">⇥</i>@endif</span>
              @if ($units > 1 && $x['taken'])<span class="rc-t">{{ $x['taken'] }}/{{ $units }}</span>@elseif ($full)<span class="rc-t">{{ __('Booked') }}</span>@endif
            </button>
          @endforeach
        </div>
      </section>
    @endforeach
  </div>

  <form method="post" action="{{ route($p . 'ratecal.save', [$r, $t]) }}" class="card rc-form" data-rcform>@csrf
    <input type="hidden" name="plan" value="{{ $plan ?? 'room' }}">
    <h2>{{ __('Change nights:v1', ['v1' => (($plan ?? 'room') === 'bb' ? ': bed and breakfast' : '')]) }}</h2>
    <p class="muted" style="margin:0 0 10px;font-size:13.5px">{{ __('Click a night, then another to choose a range. Blank fields stay as they are.') }}</p>
    <div class="grid-2">
      <label class="field"><span>{{ __('From') }}</span><input type="date" name="from" required data-from></label>
      <label class="field"><span>{{ __('To') }}</span><input type="date" name="to" required data-to></label>
    </div>
    <p class="rc-lab">{{ __('On these days') }}</p>
    <div class="row" style="gap:10px;flex-wrap:wrap;margin-bottom:10px">@foreach (\App\Models\StayType::DAYS as $n => $d)<label><input type="checkbox" name="days[]" value="{{ $n }}" checked> {{ mb_substr($d, 0, 3) }}</label>@endforeach</div>
    <div class="grid-2">
      <label class="field"><span>{{ __('Price a night (') }}@cur)</span><input type="number" step="0.01" min="0" name="price"></label>
      <label class="field"><span>{{ __('Shortest stay starting then') }}</span><input type="number" min="1" max="60" name="min_nights"></label>
      <label class="field"><span>{{ __('Longest stay starting then') }}</span><input type="number" min="1" max="365" name="max_nights"></label>
      <label class="field"><span>{{ __('Arrivals') }}</span><select name="arrival"><option value="keep">{{ __('Leave as they are') }}</option><option value="yes">{{ __('Allowed') }}</option><option value="no">{{ __('No arrivals') }}</option></select></label>
      <label class="field"><span>{{ __('Departures') }}</span><select name="departure"><option value="keep">{{ __('Leave as they are') }}</option><option value="yes">{{ __('Allowed') }}</option><option value="no">{{ __('No departures') }}</option></select></label>
      <label class="field"><span>{{ __('Open or closed') }}</span><select name="open"><option value="keep">{{ __('Leave as it is') }}</option><option value="open">{{ __('Open') }}</option><option value="closed">{{ __('Closed (not bookable)') }}</option></select></label>
    </div>
    <div class="row" style="gap:8px;flex-wrap:wrap">
      <button class="btn btn-primary">{{ __('Save') }}</button>
      <button class="btn btn-ghost" name="clear" value="1" onclick="return confirm('{{ ($plan ?? 'room') === 'bb' ? 'Put these nights back to the room-only price plus breakfast?' : 'Put these nights back to the season prices and rules?' }}')">{{ ($plan ?? 'room') === 'bb' ? __('Back to room price plus breakfast') : __('Back to season prices') }}</button>
    </div>
    <div class="rc-key">
      <span><i class="k own"></i> {{ __('Its own price') }}</span><span><i class="k closed"></i> {{ __('Closed') }}</span><span><i class="k full"></i> {{ __('Fully booked') }}</span>
      <span>{{ __('3n Shortest stay') }}</span><span>{{ __('≤4n Longest stay') }}</span><span>{{ __('↛ No arrivals') }}</span><span>{{ __('⇥ No departures') }}</span>
    </div>
    <p class="muted" style="font-size:12.5px;margin:10px 0 0">{{ __('Prices are a night for :v1 :v2. Seasons and weekend prices are set under', ['v1' => ($t->included), 'v2' => ($t->included === 1 ? 'guest' : 'guests')]) }} <a href="{{ route('app.stays.setup', $r) }}">{{ __('Rooms & prices') }}</a>{{ __('; a night’s own price wins over them.') }}</p>
  </form>
</div>
@endsection
@push('scripts')
<script>
(function () {
  var grid = document.querySelector('[data-rc]'), f = document.querySelector('[data-rcform]'); if (!grid || !f) { return; }
  var from = f.querySelector('[data-from]'), to = f.querySelector('[data-to]'), a = null;
  function paint() {
    grid.querySelectorAll('.rc-d').forEach(function (b) { var d = b.dataset.d; b.classList.toggle('sel', !!from.value && !!to.value && d >= from.value && d <= to.value); });
  }
  grid.addEventListener('click', function (e) {
    var b = e.target.closest('.rc-d'); if (!b) { return; }
    var d = b.dataset.d;
    if (!a || d < a) { a = d; from.value = d; to.value = d; } else { from.value = a; to.value = d; a = null; }
    paint();
  });
  [from, to].forEach(function (i) { i.addEventListener('change', paint); });
})();
</script>
@endpush
