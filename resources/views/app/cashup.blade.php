@extends('layouts.app')
@section('title', 'Cash up ' . $till->name)
@section('heading', 'Cash up: ' . $till->name)
@php use App\Models\Booking; $r = $restaurant; $m = fn ($p) => Booking::money((int) $p); @endphp
@section('actions')<a class="btn btn-ghost" href="{{ route('app.tills', $r) }}">{{ __('All tills') }}</a> <button type="button" class="btn btn-ghost" onclick="window.print()">{{ __('Print X report') }}</button>@endsection
@section('content')
@if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
<p class="muted" style="margin-top:-6px">{{ __('X report: the figures since :v1, so far. Cashing up saves them as a Z report and starts the next one from now.', ['v1' => (\Carbon\Carbon::parse($f['from'])->timezone($r->timezone)->format(\App\Support\Region::fmt('D j M, H:i')))]) }}</p>
@if ($f['open'])<div class="notice notice-warn">{{ __(':v1 bill:v2 still open on this till. You can cash up anyway; :v3’ll count in the next report when paid.', ['v1' => ($f['open']), 'v2' => ($f['open'] === 1 ? ' is' : 's are'), 'v3' => ($f['open'] === 1 ? 'it' : 'they')]) }}</div>@endif

<form class="card zcount" method="post" action="{{ route('app.tills.close', [$r, $till]) }}" data-cashform data-expected="{{ $f['expected_cash'] }}">@csrf
  <h2>{{ __('Count the cash drawer') }}</h2>
  <div class="zcash">
    <div><span>{{ __('Float') }}</span><b>{{ $m($f['float']) }}</b></div>
    <div><span>{{ __('+ Cash taken') }}</span><b>{{ $m($f['methods']['cash']['amount']) }}</b></div>
    <div><span>{{ __('+ Cash tips') }}</span><b>{{ $m($f['methods']['cash']['tips']) }}</b></div>
    <div class="exp"><span>{{ __('= Should be in the drawer') }}</span><b>{{ $m($f['expected_cash']) }}</b></div>
  </div>
  <details class="coins"><summary>{{ __('Count by notes and coins') }}</summary>
    <div class="coingrid">
      @foreach (\App\Support\Region::cash($restaurant ?? null) as $v => $l)
        <label><span>{{ $l }} ×</span><input type="number" min="0" max="9999" inputmode="numeric" data-coin="{{ $v }}"></label>
      @endforeach
    </div>
  </details>
  <div class="grid-2">
    <label class="field"><span>{{ __('Cash counted (') }}@cur)</span><input name="counted" type="number" step="0.01" min="0" max="100000" required data-counted></label>
    <label class="field"><span>{{ __('Note') }} <small>{{ __('(optional)') }}</small></span><input name="note" maxlength="255" placeholder="e.g. {{ \App\Support\Region::money(2000) }} paid out for milk"></label>
  </div>
  <p class="zdiff" data-diff hidden></p>
  <p class="muted" style="font-size:13px">{{ __('Card machine: check its end-of-day total matches :v1 (payments plus tips).', ['v1' => ($m($f['methods']['card']['amount'] + $f['methods']['card']['tips']))]) }}</p>
  <button class="btn btn-primary" onclick="return confirm('Cash up {{ addslashes($till->name) }} now? The next report starts from now.')">{{ __('Cash up and save Z report') }}</button>
</form>

<div class="card" style="margin-top:18px">
  <h2>{{ __('X report · :v1', ['v1' => ($till->name)]) }}</h2>
  @include('app.partials.cashup-figures')
</div>
@endsection
@push('scripts')
<script>
(function () {
  var f = document.querySelector('[data-cashform]'); if (!f) { return; }
  var exp = +f.getAttribute('data-expected'), c = f.querySelector('[data-counted]'), out = f.querySelector('[data-diff]');
  function money(p) { return window.bsMoney(Math.abs(p), true); }
  function diff() {
    if (c.value === '') { out.hidden = true; return; }
    var d = Math.round(+c.value * 100) - exp;
    out.hidden = false; out.className = 'zdiff ' + (d === 0 ? 'ok' : (d < 0 ? 'neg' : 'pos'));
    out.textContent = d === 0 ? 'Spot on.' : 'Cash is ' + (d < 0 ? 'short' : 'over') + ' by ' + money(d) + '.';
  }
  f.querySelectorAll('[data-coin]').forEach(function (i) {
    i.addEventListener('input', function () {
      var t = 0; f.querySelectorAll('[data-coin]').forEach(function (x) { t += (+x.value || 0) * +x.getAttribute('data-coin'); });
      c.value = (t / 100).toFixed(2); diff();
    });
  });
  c.addEventListener('input', diff);
})();
</script>
@endpush
