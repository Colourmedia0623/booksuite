@extends('layouts.bare')
@section('title', $t->name . ' · ' . $r->name)
@push('head')<style>:root { {!! $r->widgetVars() !!} }</style><meta name="robots" content="noindex">@endpush
@section('content')
@php $m = fn ($p) => \App\Models\Booking::money((int) $p); $nights = $quote['count']; $guests = $adults + $children; @endphp
<div class="bookpage">
  <div class="bookcard stays-card">
    <div class="bookcard-head"><h1>{{ $r->name }}</h1><p>{{ $t->name }}</p></div>
    <div class="bookcard-body">
      <p><a href="{{ route('public.stay.search', [$r, 'arrival' => $arrival->format('Y-m-d'), 'nights' => $nights, 'adults' => $adults, 'children' => $children] + ($embed ? ['embed' => 1] : [])) }}">← Other options</a></p>
      @if ($errors->any())<p class="err">{{ $errors->first() }}</p>@endif
      @if ($t->photos)<div class="stayphotos">@foreach ($t->photos as $ph)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($ph) }}" alt="{{ $t->name }}" loading="lazy">@endforeach</div>@endif
      @if ($t->description)<p>{!! nl2br(e($t->description)) !!}</p>@endif
      <p class="muted">{{ $arrival->format(\App\Support\Region::fmt('D j M')) }} to {{ $departure->format(\App\Support\Region::fmt('D j M Y')) }} · {{ $nights }} night{{ $nights === 1 ? '' : 's' }} · {{ $adults }} adult{{ $adults === 1 ? '' : 's' }}{{ $children ? ', ' . $children . ' child' . ($children === 1 ? '' : 'ren') : '' }}</p>

      @if ($packages->count())
        <div class="pkgpick">
          <a class="pkgopt {{ ! $package ? 'on' : '' }}" href="{{ route('public.stay.show', [$r, $t] + array_filter(['arrival' => $arrival->format('Y-m-d'), 'nights' => $nights, 'adults' => $adults, 'children' => $children, 'code' => $code, 'embed' => $embed ? 1 : null])) }}"><b>Room only</b><span>{{ $m($quote['room']) }}+</span></a>
          @foreach ($packages as $pk)<a class="pkgopt {{ $package?->id === $pk['package']->id ? 'on' : '' }}" href="{{ route('public.stay.show', [$r, $t] + array_filter(['arrival' => $arrival->format('Y-m-d'), 'nights' => $nights, 'adults' => $adults, 'children' => $children, 'code' => $code, 'embed' => $embed ? 1 : null]) + ['package' => $pk['package']->id]) }}"><b>{{ $pk['package']->name }}</b><span>{{ $m($pk['quote']['total']) }}</span></a>@endforeach
        </div>
        @if ($package && $package->description)<p class="muted">{{ $package->description }}</p>@endif
      @endif
      @if ($quote['offer']['error'])<p class="err">{{ $quote['offer']['error'] }}</p>@endif
      @if ($quote['offer']['label'])<p class="offerbar">{{ $quote['offer']['label'] }}, taken off below.</p>@endif
      <form method="get" class="row promoform" style="gap:6px;margin:0 0 10px">@foreach (array_filter(['arrival' => $arrival->format('Y-m-d'), 'nights' => $nights, 'adults' => $adults, 'children' => $children, 'package' => $package?->id, 'embed' => $embed ? 1 : null]) as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
        <input name="code" maxlength="30" value="{{ $code }}" placeholder="Promo code" style="text-transform:uppercase;max-width:180px" aria-label="Promo code"><button class="btn btn-ghost btn-sm">Apply</button></form>
      @if ($quote['problem'] || ! $free)
        <p style="font-size:16px">{{ $quote['problem'] ?: 'Sorry, this has just been booked for those dates.' }}</p>
      @else
        <form method="post" action="{{ route('public.stay.book', [$r, $t]) }}" @if ($embed) target="_top" @endif data-stayform data-room="{{ $quote['total'] }}" data-nights="{{ $nights }}" data-guests="{{ $guests }}" data-extraguests="0">@csrf
          <input type="hidden" name="arrival" value="{{ $arrival->format('Y-m-d') }}"><input type="hidden" name="code" value="{{ $code }}"><input type="hidden" name="package" value="{{ $package?->id }}"><input type="hidden" name="nights" value="{{ $nights }}"><input type="hidden" name="adults" value="{{ $adults }}"><input type="hidden" name="children" value="{{ $children }}">
          <table class="staysum">
            <tr><td>{{ $nights }} night{{ $nights === 1 ? '' : 's' }}</td><td>{{ $m($quote['room']) }}</td></tr>
            @foreach ($quote['extras'] as $x)<tr class="{{ $x['pence'] < 0 ? 'saving' : '' }}"><td>{{ $x['name'] }}</td><td>{{ $m($x['pence']) }}</td></tr>@endforeach
          </table>
          @if ($t->breakfast === 'extra' && $t->breakfast_pence)
            <label class="switch stayx"><input type="checkbox" name="breakfast" value="1" data-x="{{ $t->breakfast_pence * $guests * $nights }}"> Breakfast: {{ $m($t->breakfast_pence) }} a person a morning <b>{{ $m($t->breakfast_pence * $guests * $nights) }}</b></label>
          @endif
          @if ($extras->count())
            <h3 style="margin-top:18px">Make it special</h3>
            <div class="xgrid">
            @foreach ($extras as $x)
              @php $multi = in_array($x->per, ['stay', 'night'], true); @endphp
              <div class="xtile{{ $x->sold_out ? ' soldout' : '' }}" data-xtile>
                @if ($x->photo)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($x->photo) }}" alt="{{ $x->name }}" loading="lazy">@endif
                <div class="xtile-in">
                  <b>{{ $x->name }}</b>
                  @if ($x->description)<small class="muted">{{ $x->description }}</small>@endif
                  <span class="xprice">{{ $x->price_pence ? $m($x->price_pence) . ' ' . (\App\Models\StayExtra::PER[$x->per] ?? '') : 'Free' }}</span>
                  @if ($x->sold_out)<span class="muted" style="font-size:13px">Sold out for now</span>@else
                  @php $perNight = in_array($x->per, ['night', 'guest_night'], true) && $nights > 1; $max = $multi ? 5 : 1; @endphp
                  <div class="xstep" data-max="{{ $max }}" data-each="{{ $x->priceFor($nights, $guests) }}" data-unit="{{ $perNight ? $x->priceFor(1, $guests) : 0 }}">
                    <button type="button" class="xbtn" data-dec aria-label="One fewer {{ $x->name }}">−</button>
                    <input type="number" name="extras[{{ $x->id }}][qty]" value="{{ (int) old('extras.' . $x->id . '.qty', 0) }}" min="0" max="{{ $max }}" readonly aria-label="How many {{ $x->name }}">
                    <button type="button" class="xbtn add" data-inc aria-label="Add {{ $x->name }}">{{ $max === 1 ? 'Add' : '+' }}</button>
                  </div>
                  @if ($perNight)<div class="xdays" hidden>@foreach ($quote['nights'] as $nt)@php $dt = \Carbon\CarbonImmutable::parse($nt['date']); @endphp<label><input type="checkbox" name="extras[{{ $x->id }}][days][]" value="{{ $nt['date'] }}" checked><span title="{{ $dt->format(\App\Support\Region::fmt('D j M')) }}">{{ mb_substr($dt->format('D'), 0, 2) }}<small>{{ $dt->format('j') }}</small></span></label>@endforeach</div>@endif
                  @endif
                  @if ($x->ask && ! $x->sold_out)<label class="xask" hidden><span>{{ $x->ask }}</span><input name="extra_notes[{{ $x->id }}]" maxlength="300" value="{{ old('extra_notes.' . $x->id) }}"></label>@endif
                </div>
              </div>
            @endforeach
            </div>
          @endif
          @if ($rooms->count())
            <h3 style="margin-top:18px">Choose your {{ mb_strtolower($t->noun()) }}</h3>
            <div class="roompick">@foreach ($rooms as $i => $u)<label class="roomopt"><input type="radio" name="unit" value="{{ $u->id }}" @checked((int) old('unit', $rooms->first()->id) === $u->id) style="position:absolute;opacity:0;pointer-events:none">@include('public.stay.room-card', ['u' => $u])</label>@endforeach</div>
          @endif
          @include('app.stays.more-fields', ['t' => $t, 'petFee' => $petFee, 'opts' => $opts, 'old' => null])
          @if ($cotOk)<label class="switch" style="margin:4px 0 12px"><input type="checkbox" name="cot" value="1" @checked(old('cot'))> We need a cot</label>@endif
          <p class="staytotal">Total <b data-total>{{ $m($quote['total']) }}</b></p>

          @if ($dining)
            <div class="staydine">
              <label class="switch"><input type="checkbox" name="dine" value="1" data-dine @checked(old('dine'))> <span><b>Book a table in our restaurant too</b><br><small class="muted">Dinner on your first night, or any day of your stay.</small></span></label>
              <div class="dinegrid" data-dinebox @if (! old('dine')) hidden @endif data-slots="{{ route('public.slots', $r) }}">
                <label class="field"><span>Day</span><select name="dine_date" data-dinedate>@foreach ($days as $dv => $dl)<option value="{{ $dv }}" @selected(old('dine_date') === $dv)>{{ $dl }}</option>@endforeach</select></label>
                <label class="field"><span>People</span><select name="dine_party" data-dineparty>@for ($n = 1; $n <= max(2, min(12, $guests + 4)); $n++)<option value="{{ $n }}" @selected((int) old('dine_party', $guests) === $n)>{{ $n }}</option>@endfor</select></label>
                <label class="field"><span>Time</span><select name="dine_time" data-dinetime><option value="">Choose…</option></select></label>
              </div>
              <p class="muted" data-dinemsg style="font-size:13px;margin:4px 0 0"></p>
            </div>
          @endif

          <h3>Your details</h3>
          <label class="field"><span>Name</span><input name="name" required maxlength="120" autocomplete="name" value="{{ old('name') }}"></label>
          <div class="grid-2">
            <label class="field"><span>Email</span><input name="email" type="email" required maxlength="190" autocomplete="email" value="{{ old('email') }}"></label>
            <label class="field"><span>Phone</span><input name="phone" type="tel" required maxlength="40" autocomplete="tel" value="{{ old('phone') }}"></label>
          </div>
          <label class="field"><span>Arriving around <small>(check-in from {{ $r->setting('stays_checkin') }})</small></span><input name="eta" maxlength="20" placeholder="e.g. 4pm" value="{{ old('eta') }}"></label>
          <label class="field"><span>Anything else we should know? <small>(optional)</small></span><textarea name="requests" rows="3" maxlength="1000">{{ old('requests') }}</textarea></label>

          <div class="staypolicy">
            @if ($payMode === 'deposit')<p><b>Pay a deposit of {{ $m($deposit) }} now</b>{{ $r->setting('stays_deposit') === 'percent' ? '' : ' (the first night)' }}, the rest before you arrive or on arrival.</p>
            @elseif ($payMode === 'full')<p><b>Pay {{ $m($quote['total']) }} now</b> to confirm.</p>
            @elseif ($payMode === 'guarantee')<p><b>Nothing to pay now.</b> We’ll ask for a card to guarantee your stay; it’s only charged if you don’t arrive or cancel late. You pay when you stay.</p>
            @else<p><b>Nothing to pay now.</b> You pay when you stay.</p>@endif
            @if ((int) $r->setting('stays_cancel_days') >= 0)<p>Free cancellation until {{ $arrival->subDays((int) $r->setting('stays_cancel_days'))->format(\App\Support\Region::fmt('D j M Y')) }}.</p>@endif
            @if ($r->setting('stays_policy'))<p class="muted">{{ $r->setting('stays_policy') }}</p>@endif
            <label class="switch"><input type="checkbox" name="terms" value="1" required> I agree to the booking terms above and the <a href="{{ route('public.legal', [$r, 'privacy']) }}" target="_blank" rel="noopener">privacy notice</a>.</label>
          </div>
          <button class="btn btn-primary btn-lg btn-block">{{ $payMode === 'deposit' ? 'Book and pay deposit' : ($payMode === 'full' ? 'Book and pay' : ($payMode === 'guarantee' ? 'Book and add card' : 'Book')) }}</button>
        </form>
      @endif
    </div>
  </div>
  @include('public.partials.legal-links')
  <p class="powered">Bookings by <a href="{{ config('booksuite.site_url') }}">BookSuite</a></p>
</div>
<script>
(function () {
  var f = document.querySelector('[data-stayform]'); if (!f) { return; }
  var base = +f.getAttribute('data-room') + +f.getAttribute('data-extraguests'), out = f.querySelector('[data-total]');
  function sum() {
    var t = base;
    f.querySelectorAll('[data-x]').forEach(function (x) { var each = +x.getAttribute('data-x'); if (x.type === 'checkbox') { if (x.checked) { t += each; } } else { t += each * (+x.value || 0); } });
    f.querySelectorAll('.xstep').forEach(function (st) {
      var q = +st.querySelector('input').value || 0; if (!q) { return; }
      var tile = st.closest('[data-xtile]'), days = tile.querySelectorAll('.xdays input'), unit = +st.dataset.unit;
      if (days.length && unit) { var n = 0; days.forEach(function (d) { if (d.checked) { n++; } }); t += unit * n * q; } else { t += +st.dataset.each * q; }
    });
    out.textContent = window.bsMoney(t, true);
  }
  f.querySelectorAll('.xstep').forEach(function (st) {
    var inp = st.querySelector('input'), max = +st.dataset.max, tile = st.closest('[data-xtile]'), days = tile.querySelector('.xdays'), inc = st.querySelector('[data-inc]');
    function set(v) { v = Math.max(0, Math.min(max, v)); inp.value = v; tile.classList.toggle('on', v > 0); var ask = tile.querySelector('.xask'); if (ask) { ask.hidden = v === 0; } if (days) { days.hidden = v === 0; } if (max === 1) { inc.textContent = v ? 'Added ✓' : 'Add'; } sum(); }
    st.querySelector('[data-dec]').addEventListener('click', function () { set(+inp.value - 1); });
    inc.addEventListener('click', function () { set(max === 1 && +inp.value ? 0 : +inp.value + 1); });
    if (days) { days.addEventListener('change', sum); }
    set(+inp.value || 0);
  });
  f.addEventListener('change', sum);
  // Extras that ask something (a message for the card) show the box once chosen.
  f.querySelectorAll('[data-xtile]').forEach(function (t) {
    var sel = t.querySelector('select'), ask = t.querySelector('.xask'); if (!sel) { return; }
    var upd = function () { var on = +sel.value > 0; t.classList.toggle('on', on); if (ask) { ask.hidden = !on; } };
    sel.addEventListener('change', upd); upd();
  });
  // A table in the restaurant: times come from the restaurant's own availability.
  var dine = f.querySelector('[data-dine]');
  if (dine) {
    var box = f.querySelector('[data-dinebox]'), dd = f.querySelector('[data-dinedate]'), dp = f.querySelector('[data-dineparty]'), dt = f.querySelector('[data-dinetime]'), msg = f.querySelector('[data-dinemsg]');
    var want = {{ json_encode(old('dine_time')) }};
    var load = function () {
      dt.innerHTML = '<option value="">Loading…</option>'; msg.textContent = '';
      fetch(box.getAttribute('data-slots') + '?date=' + dd.value + '&party=' + dp.value, { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (j) {
        var ok = (j.slots || []).filter(function (x) { return x.ok; });
        dt.innerHTML = '<option value="">' + (ok.length ? 'Choose…' : 'Nothing free') + '</option>' + ok.map(function (x) { return '<option' + (x.time === want ? ' selected' : '') + '>' + x.time + '</option>'; }).join('');
        msg.textContent = ok.length ? '' : (j.message || 'No tables free that day. Try another day.');
      }).catch(function () { dt.innerHTML = '<option value="">Couldn’t load times</option>'; });
    };
    var toggle = function () { box.hidden = !dine.checked; dt.required = dine.checked; if (dine.checked) { load(); } };
    dine.addEventListener('change', toggle); dd.addEventListener('change', load); dp.addEventListener('change', load);
    if (dine.checked) { toggle(); }
  }
})();
</script>
@if ($embed ?? false)
<style>body { background: transparent !important; } .bookpage { padding-top: 0; }</style>
<script>(function () { function h() { if (window.parent !== window) { window.parent.postMessage({ booksuite: 'height', h: document.documentElement.scrollHeight }, '*'); } } window.addEventListener('load', h); new ResizeObserver(h).observe(document.body); })();</script>
@endif
@endsection
