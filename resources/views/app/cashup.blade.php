@extends('layouts.app')
@section('title', 'Cash up ' . $till->name)
@section('heading', 'Cash up: ' . $till->name)
@php use App\Models\Booking; $r = $restaurant; $m = fn ($p) => Booking::money((int) $p); @endphp
@section('actions')<a class="btn btn-ghost" href="{{ route('app.tills', $r) }}">All tills</a> <button type="button" class="btn btn-ghost" onclick="window.print()">Print X report</button>@endsection
@section('content')
@if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
<p class="muted" style="margin-top:-6px">X report: the figures since {{ \Carbon\Carbon::parse($f['from'])->timezone($r->timezone)->format('D j M, H:i') }}, so far. Cashing up saves them as a Z report and starts the next one from now.</p>
@if ($f['open'])<div class="notice notice-warn">{{ $f['open'] }} bill{{ $f['open'] === 1 ? ' is' : 's are' }} still open on this till. You can cash up anyway; {{ $f['open'] === 1 ? 'it' : 'they' }}’ll count in the next report when paid.</div>@endif

<form class="card zcount" method="post" action="{{ route('app.tills.close', [$r, $till]) }}" data-cashform data-expected="{{ $f['expected_cash'] }}">@csrf
  <h2>Count the cash drawer</h2>
  <div class="zcash">
    <div><span>Float</span><b>{{ $m($f['float']) }}</b></div>
    <div><span>+ Cash taken</span><b>{{ $m($f['methods']['cash']['amount']) }}</b></div>
    <div><span>+ Cash tips</span><b>{{ $m($f['methods']['cash']['tips']) }}</b></div>
    <div class="exp"><span>= Should be in the drawer</span><b>{{ $m($f['expected_cash']) }}</b></div>
  </div>
  <details class="coins"><summary>Count by notes and coins</summary>
    <div class="coingrid">
      @foreach ([5000 => '£50', 2000 => '£20', 1000 => '£10', 500 => '£5', 200 => '£2', 100 => '£1', 50 => '50p', 20 => '20p', 10 => '10p', 5 => '5p', 2 => '2p', 1 => '1p'] as $v => $l)
        <label><span>{{ $l }} ×</span><input type="number" min="0" max="9999" inputmode="numeric" data-coin="{{ $v }}"></label>
      @endforeach
    </div>
  </details>
  <div class="grid-2">
    <label class="field"><span>Cash counted (£)</span><input name="counted" type="number" step="0.01" min="0" max="100000" required data-counted></label>
    <label class="field"><span>Note <small>(optional)</small></span><input name="note" maxlength="255" placeholder="e.g. £20 paid out for milk"></label>
  </div>
  <p class="zdiff" data-diff hidden></p>
  <p class="muted" style="font-size:13px">Card machine: check its end-of-day total matches {{ $m($f['methods']['card']['amount'] + $f['methods']['card']['tips']) }} (payments plus tips).</p>
  <button class="btn btn-primary" onclick="return confirm('Cash up {{ addslashes($till->name) }} now? The next report starts from now.')">Cash up and save Z report</button>
</form>

<div class="card" style="margin-top:18px">
  <h2>X report · {{ $till->name }}</h2>
  @include('app.partials.cashup-figures')
</div>
@endsection
@push('scripts')
<script>
(function () {
  var f = document.querySelector('[data-cashform]'); if (!f) { return; }
  var exp = +f.getAttribute('data-expected'), c = f.querySelector('[data-counted]'), out = f.querySelector('[data-diff]');
  function money(p) { return '£' + (Math.abs(p) / 100).toFixed(2); }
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
