@extends('layouts.bare')
@section('title', $t->name . ' · ' . $r->name)
@push('head')<style>:root { {!! $r->widgetVars() !!} }</style><meta name="robots" content="noindex">@endpush
@section('content')
@php
  $m = fn ($p) => \App\Models\Booking::money((int) $p);
  $url = fn ($p) => \Illuminate\Support\Facades\Storage::disk('public')->url($p);
  $nights = $quote['count']; $guests = $adults + $children;
  $params = array_filter(['arrival' => $arrival->format('Y-m-d'), 'nights' => $nights, 'adults' => $adults, 'children' => $children, 'code' => $code, 'embed' => $embed ? 1 : null]);
  $searchUrl = route('public.stay.search', [$r] + $params);
  $rateUrl = fn ($pk = null) => route('public.stay.show', [$r, $t] + $params + ($pk ? ['package' => $pk] : []));
  $rateName = $package ? $package->name : __('Room only');
  $guestText = $adults . __(' adult') . ($adults === 1 ? '' : 's') . ($children ? ', ' . $children . __(' child') . ($children === 1 ? '' : 'ren') : '');
  $cancelDays = (int) $r->setting('stays_cancel_days');
  $freeUntil = $cancelDays >= 0 ? $arrival->subDays($cancelDays)->format(\App\Support\Region::fmt('D j M Y')) : null;
  $rates = collect([['id' => 0, 'pk' => null, 'name' => __('Room only'), 'total' => $plain['total'], 'desc' => $t->breakfast === 'included' ? __('Breakfast included.') : null]])
    ->concat($packages->map(fn ($x) => ['id' => $x['package']->id, 'pk' => $x['package'], 'name' => $x['package']->name, 'total' => $x['quote']['total'], 'desc' => $x['package']->description]));
  $amen = collect((array) $t->amenities)->map(fn ($a) => \App\Models\StayType::AMENITIES[$a] ?? $a);
  $hasStep2 = $extras->count() || ($t->breakfast === 'extra' && $t->breakfast_pence) || $dining;
  $ok = ! $quote['problem'] && $free;
@endphp
@unless ($embed ?? false)@include('public.partials.venue-head')@endunless
<div class="rp{{ $embed ? ' embed' : '' }}">
  @if ($r->setting('stays_notice'))<div class="rp-notice">{{ $r->setting('stays_notice') }}</div>@endif
  <form method="post" action="{{ route('public.stay.book', [$r, $t]) }}" @if ($embed) target="_top" @endif id="rpform" data-stayform data-room="{{ $quote['total'] }}" data-nights="{{ $nights }}" data-guests="{{ $guests }}" data-extraguests="0" data-start="{{ $errors->any() ? 3 : 1 }}" data-step2="{{ $hasStep2 ? 1 : 0 }}"
    data-pay data-spa="{{ app(\App\Http\Controllers\Public\LeisureController::class)->basketPayNow($r)[1] }}" data-paykind="{{ ($package?->nonrefundable && $payMode !== 'arrival') ? 'full' : ($payMode === 'deposit' ? ($r->setting('stays_deposit') === 'percent' ? 'percent' : 'night') : ($payMode === 'full' ? 'full' : 'none')) }}" data-pct="{{ (int) $r->setting('stays_deposit_percent') }}" data-firstnight="{{ (int) ($quote['nights'][0]['pence'] ?? 0) }}"
    data-items="{{ json_encode(collect($basketItems)->map(fn ($i) => ['total' => $i['quote']['total'], 'due' => $i['due']])->values()) }}"
    @if ($express) data-pk="{{ app(\App\Services\Payments::class)->publishable($r) }}" data-acct="{{ app(\App\Services\Payments::class)->direct($r) ? $r->connect_id : '' }}" data-currency="{{ strtolower(\App\Support\Region::stripeCurrency($r)) }}" @endif>@csrf
    <input type="hidden" name="arrival" value="{{ $arrival->format('Y-m-d') }}"><input type="hidden" name="code" value="{{ $code }}"><input type="hidden" name="package" value="{{ $package?->id }}"><input type="hidden" name="nights" value="{{ $nights }}"><input type="hidden" name="adults" value="{{ $adults }}"><input type="hidden" name="children" value="{{ $children }}">

    {{-- Step 1: the room and its rates --}}
    <section class="rp-step rp-split" data-step="1">
      <div class="rp-gal" data-gal>
        @forelse ($gallery as $i => $ph)<img src="{{ $url($ph) }}" alt="{{ $t->name }}" @if ($i) loading="lazy" hidden @endif>@empty<span class="shc-noimg"></span>@endforelse
        <a class="rp-back" href="{{ $searchUrl }}">{{ __('‹ View all') }}</a>
        @if (count($gallery) > 1)
          <span class="rp-arrows"><button type="button" data-g="-1" aria-label="{{ __('Previous photo') }}">‹</button><button type="button" data-g="1" aria-label="{{ __('Next photo') }}">›</button></span>
          <span class="rp-dots">@foreach ($gallery as $i => $ph)<i class="{{ $i ? '' : 'on' }}"></i>@endforeach</span>
        @endif
      </div>
      <div class="rp-side">
        <div class="sbar rp-pill"><a class="sbar-btn" href="{{ $searchUrl }}">{{ $arrival->format('j M') }} – {{ $departure->format('j M') }}</a><span class="sbar-dot"></span><a class="sbar-btn" href="{{ $searchUrl }}">{{ $guests }} {{ $guests === 1 ? 'guest' : 'guests' }}</a><span class="sbar-dot"></span><button type="button" class="sbar-btn" data-quick="rp-code">{{ $code ? 'Code: ' . $code : __('Rate code') }}</button></div>
        @if ($errors->any())<p class="err">{{ $errors->first() }}</p>@endif
        @if ($ok && $free <= 2)<p style="text-align:right;margin:0"><span class="rp-left">{{ __('Only :v1 left', ['v1' => ($free)]) }}</span></p>@endif
        <h1 class="rp-h">{{ $t->name }}</h1>
        <p class="muted rp-facts">{{ __('Sleeps :v1:v2:v3 · :v4 to :v5, :v6 :v7', ['v1' => ($t->sleeps), 'v2' => ($t->beds ? ' · ' . $t->beds : ''), 'v3' => ($t->dogsSomewhere() ? ' · Dogs welcome' : ''), 'v4' => ($arrival->format(\App\Support\Region::fmt('D j M'))), 'v5' => ($departure->format(\App\Support\Region::fmt('D j M'))), 'v6' => ($nights), 'v7' => ($nights === 1 ? 'night' : 'nights')]) }}
          @if ($amen->count() || $t->description) · <button type="button" class="linkbtn" data-quick="rp-amen">{{ __('About this room') }}</button>@endif</p>
        @if ($quote['offer']['error'])<p class="err">{{ $quote['offer']['error'] }}</p>@endif
        @if ($quote['offer']['label'])<p class="offerbar">{{ __(':v1, taken off the price.', ['v1' => ($quote['offer']['label'])]) }}</p>@endif
        @if (! $ok)
          <p style="font-size:16px">{{ $quote['problem'] ?: __('Sorry, this has just been booked for those dates.') }} <a href="{{ $searchUrl }}">{{ __('Choose other dates') }}</a></p>
        @else
          <div class="rp-rates">
            @foreach ($rates as $rt)
              @php $on = (int) ($package?->id ?? 0) === $rt['id']; @endphp
              <div class="rp-rate{{ $on ? ' on' : '' }}">
                <a class="rp-rate-main" href="{{ $rateUrl($rt['id'] ?: null) }}" @if ($on) aria-current="true" @endif><span>{{ $rt['name'] }}@if ($rt['pk']?->nonrefundable)<small class="rp-tag">{{ __('Non-refundable') }}</small>@endif</span>
                  <span class="rp-rate-price"><b>{{ $m($rt['total']) }}</b><small>{{ __(':v1 / night', ['v1' => ($m(intdiv($rt['total'], max(1, $nights))))]) }}</small></span></a>
                <button type="button" class="linkbtn" data-quick="rate-{{ $rt['id'] }}">{{ __('More details') }}</button>
              </div>
            @endforeach
          </div>
          @if ($rooms->count())
            <h3 style="margin:20px 0 8px">{{ __('Choose your :v1', ['v1' => (mb_strtolower($t->noun()))]) }}</h3>
            <div class="roompick">@foreach ($rooms as $i => $u)<label class="roomopt"><input type="radio" name="unit" value="{{ $u->id }}" @checked((int) old('unit', $rooms->first()->id) === $u->id) style="position:absolute;opacity:0;pointer-events:none">@include('public.stay.room-card', ['u' => $u])</label>@endforeach</div>
          @endif
          <button type="button" class="rp-reserve" data-go="next">{{ __('Reserve') }}</button>
        @endif
      </div>
    </section>

    @if ($ok)
    {{-- Step 2: extras --}}
    <section class="rp-step rp-wide" data-step="2">
      <button type="button" class="rp-backbtn" data-go="1" aria-label="{{ __('Back') }}">‹</button>
      <h1 class="rp-big">{{ __('Enhance your stay') }} <span>{{ __('Little add-ons make a big difference.') }}</span></h1>
      @if ($t->breakfast === 'extra' && $t->breakfast_pence)
        <label class="switch stayx rp-bfast"><input type="checkbox" name="breakfast" value="1" data-x="{{ $t->breakfast_pence * $guests * $nights }}" data-label="Breakfast" @checked(old('breakfast'))> {{ __('Breakfast: :v1 a person a morning', ['v1' => ($m($t->breakfast_pence))]) }} <b>{{ $m($t->breakfast_pence * $guests * $nights) }}</b></label>
      @endif
      @if ($extras->count())
        <div class="xgrid rp-xgrid">
        @foreach ($extras as $x)
          @php $multi = in_array($x->per, ['stay', 'night'], true); @endphp
          <div class="xtile{{ $x->sold_out ? ' soldout' : '' }}" data-xtile data-name="{{ $x->name }}">
            @if ($x->photo)<img src="{{ $url($x->photo) }}" alt="{{ $x->name }}" loading="lazy">@else<span class="rp-xnoimg"></span>@endif
            <div class="xtile-in">
              <div class="rp-xhead"><span><b>{{ $x->name }}</b><span class="xprice">{{ $x->price_pence ? 'From ' . $m($x->price_pence) . ' ' . (\App\Models\StayExtra::PER[$x->per] ?? '') : __('Free') }}</span></span>
              @if ($x->sold_out)<span class="muted" style="font-size:13px">{{ __('Sold out for now') }}</span>@else
              @php $perNight = in_array($x->per, ['night', 'guest_night'], true) && $nights > 1; $max = $multi ? 5 : 1; @endphp
              <div class="xstep" data-max="{{ $max }}" data-each="{{ $x->priceFor($nights, $guests) }}" data-unit="{{ $perNight ? $x->priceFor(1, $guests) : 0 }}">
                <button type="button" class="xbtn" data-dec aria-label="One fewer {{ $x->name }}">−</button>
                <input type="number" name="extras[{{ $x->id }}][qty]" value="{{ (int) old('extras.' . $x->id . '.qty', 0) }}" min="0" max="{{ $max }}" readonly aria-label="How many {{ $x->name }}">
                <button type="button" class="xbtn add" data-inc aria-label="Add {{ $x->name }}">{{ $max === 1 ? __('Add') : '+' }}</button>
              </div>
              @endif</div>
              @if ($x->description)<small class="muted">{{ $x->description }}</small>@endif
              @if (! $x->sold_out && $perNight)<div class="xdays" hidden>@foreach ($quote['nights'] as $nt)@php $dt = \Carbon\CarbonImmutable::parse($nt['date']); @endphp<label><input type="checkbox" name="extras[{{ $x->id }}][days][]" value="{{ $nt['date'] }}" checked><span title="{{ $dt->format(\App\Support\Region::fmt('D j M')) }}">{{ mb_substr($dt->format('D'), 0, 2) }}<small>{{ $dt->format('j') }}</small></span></label>@endforeach</div>@endif
              @if ($x->ask && ! $x->sold_out)<label class="xask" hidden><span>{{ $x->ask }}</span><input name="extra_notes[{{ $x->id }}]" maxlength="300" value="{{ old('extra_notes.' . $x->id) }}"></label>@endif
            </div>
          </div>
        @endforeach
        </div>
      @endif
      @if ($dining)
        <div class="staydine rp-dine">
          <label class="switch"><input type="checkbox" name="dine" value="1" data-dine @checked(old('dine'))> <span><b>{{ __('Book a table in our restaurant too') }}</b><br><small class="muted">{{ __('Dinner on your first night, or any day of your stay.') }}</small></span></label>
          <div class="dinegrid" data-dinebox @if (! old('dine')) hidden @endif data-slots="{{ route('public.slots', $r) }}">
            <label class="field"><span>{{ __('Day') }}</span><select name="dine_date" data-dinedate>@foreach ($days as $dv => $dl)<option value="{{ $dv }}" @selected(old('dine_date') === $dv)>{{ $dl }}</option>@endforeach</select></label>
            <label class="field"><span>{{ __('People') }}</span><select name="dine_party" data-dineparty>@for ($n = 1; $n <= max(2, min(12, $guests + 4)); $n++)<option value="{{ $n }}" @selected((int) old('dine_party', $guests) === $n)>{{ $n }}</option>@endfor</select></label>
            <label class="field"><span>{{ __('Time') }}</span><select name="dine_time" data-dinetime><option value="">{{ __('Choose…') }}</option></select></label>
          </div>
          <p class="muted" data-dinemsg style="font-size:13px;margin:4px 0 0"></p>
        </div>
      @endif
    </section>

    {{-- Step 3: checkout --}}
    <section class="rp-step rp-wide" data-step="3">
      <div class="rp-checkhead"><button type="button" class="rp-backbtn" data-go="back" aria-label="{{ __('Back') }}">‹</button><h1 class="rp-big">{{ __('Checkout.') }} <span>{{ __('Confirm & pay') }}</span></h1></div>
      @if ($errors->any())<p class="err">{{ $errors->first() }}</p>@endif
      <div class="rp-check">
        <div class="rp-checkform">
          @include('public.stay.pay-fields', ['nonref' => (bool) $package?->nonrefundable])

          <h2 class="rp-num"><i>2.</i> {{ __('Room details') }}</h2>
          <label class="switch"><input type="checkbox" name="someone_else" value="1" data-someone @checked(old('someone_else'))> {{ __('I’m booking :v1 for someone else', ['v1' => ($t->name)]) }}</label>
          <label class="field" data-someonebox @if (! old('someone_else')) hidden @endif style="margin-top:8px"><span>{{ __('Name of the guest staying') }}</span><input name="staying_name" maxlength="120" value="{{ old('staying_name') }}"></label>
          <label class="field" style="margin-top:10px"><span>{{ __('Arriving around') }} <small>{{ __('(check-in from :v1)', ['v1' => ($r->setting('stays_checkin'))]) }}</small></span><input name="eta" maxlength="20" placeholder="{{ __('e.g. 4pm') }}" value="{{ old('eta') }}"></label>
          @include('app.stays.more-fields', ['t' => $t, 'petFee' => $petFee, 'opts' => $opts, 'old' => null])
          @if ($cotOk)<label class="switch" style="margin:4px 0 12px"><input type="checkbox" name="cot" value="1" @checked(old('cot'))> {{ __('We need a cot') }}</label>@endif
          <details class="rp-notes" @if (old('requests')) open @endif><summary>{{ __('Add notes for :v1', ['v1' => ($t->name)]) }}</summary><textarea name="requests" rows="3" maxlength="1000" aria-label="{{ __('Notes') }}">{{ old('requests') }}</textarea></details>

          <button type="button" class="rp-addroom" formnovalidate data-addroom data-url="{{ route('public.stay.basket.add', [$r, $t]) }}">{{ __('+ Add another room to this booking') }}</button>
          <h2 class="rp-num"><i>3.</i> {{ __('Payment') }}</h2>
          @include('public.stay.pay-after', ['nonref' => (bool) $package?->nonrefundable || collect($basketItems)->contains(fn ($i) => $i['package']?->nonrefundable), 'terms' => $package?->terms])
        </div>
        <aside class="rp-sum">
          @foreach ($basketItems as $bi => $it)
            <div class="rp-sumitem rp-basketitem">
              @if ($it['type']->photos)<img src="{{ $url($it['type']->photos[0]) }}" alt="">@endif
              <div><b>{{ $it['type']->name }}</b><small>{{ $it['package']?->name ?? __('Room only') }}</small><small>{{ $it['arrival']->format(\App\Support\Region::fmt('D j M')) }} – {{ $it['departure']->format(\App\Support\Region::fmt('D j M')) }}</small><small>{{ $it['d']['adults'] }} {{ (int) $it['d']['adults'] === 1 ? 'adult' : 'adults' }}</small>
                @foreach ($it['quote']['extras'] as $x)<small>{{ $x['name'] }}</small>@endforeach</div>
              <span>{{ $m($it['quote']['total']) }}<button type="submit" class="rp-x" formaction="{{ route('public.stay.basket.remove', [$r, $bi]) }}" formnovalidate aria-label="Remove {{ $it['type']->name }}">×</button></span>
            </div>
          @endforeach
          <div class="rp-sumitem">
            @if ($gallery)<img src="{{ $url($gallery[0]) }}" alt="">@endif
            <div><b>{{ $t->name }}</b><small>{{ $rateName }}</small><small>{{ $arrival->format(\App\Support\Region::fmt('D j M')) }} – {{ $departure->format(\App\Support\Region::fmt('D j M')) }}</small><small>{{ $guestText }}</small></div>
            <span>{{ $m($quote['room']) }}</span>
          </div>
          <table class="rp-lines">
            @foreach ($quote['extras'] as $x)<tr class="{{ $x['pence'] < 0 ? 'saving' : '' }}"><td>{{ $x['name'] }}</td><td>{{ $m($x['pence']) }}</td></tr>@endforeach
          </table>
          <ul class="rp-chosen" data-chosen></ul>
          <button type="button" class="rp-codebtn" data-quick="rp-code">{{ $code ? 'Code ' . $code . ' applied · change' : __('Add a promotional code') }}</button>
          @include('public.stay.voucher-box')
          <p class="rp-vline" data-vline hidden>{{ __('Gift voucher') }} <span data-vamount></span></p>
          <p class="rp-total">{{ __('Total') }} <b data-grand>{{ $m($quote['total'] + collect($basketItems)->sum(fn ($i) => $i['quote']['total'])) }}</b></p>
          <p class="rp-due" data-dueline hidden>{{ __('Due now') }} <b data-due></b></p>
        </aside>
      </div>
    </section>
    @endif
  </form>

  @if ($ok)
  <div class="rp-bar" data-bar>
    <div><span>{{ $t->name }} · {{ $rateName }}</span><b>{{ __('Total') }} <span data-grand>{{ $m($quote['total'] + collect($basketItems)->sum(fn ($i) => $i['quote']['total'])) }}</span></b></div>
    <button type="button" class="rp-reserve" data-go="next">{{ __('Continue booking') }}</button>
  </div>
  @endif

  {{-- Pop-ups: rate details, the room, a promo code --}}
  @foreach ($rates as $rt)
    @php $on = (int) ($package?->id ?? 0) === $rt['id']; $pk = $rt['pk']; @endphp
    <dialog class="rp-modal" id="rate-{{ $rt['id'] }}">
      <button type="button" class="shq-x" aria-label="{{ __('Close') }}" onclick="this.closest('dialog').close()">×</button>
      <div class="rp-modal-in">
        <div class="rp-mrow"><span>{{ $rt['name'] }}</span><span class="rp-rate-price"><b>{{ $m($rt['total']) }}</b><small>{{ __(':v1 / night', ['v1' => ($m(intdiv($rt['total'], max(1, $nights))))]) }}</small></span></div>
        @if ($pk?->nonrefundable)<p><b>{{ __('Non-refundable.') }}</b> {{ __('Paid in full when you book.') }}</p>@elseif ($freeUntil)<p>{{ __('Free cancellation until :v1.', ['v1' => ($freeUntil)]) }}</p>@endif
        @if ($rt['desc'])<p>{{ $rt['desc'] }}</p>@endif
        @if ($pk && $pk->breakfast)<p>{{ __('Breakfast included.') }}</p>@endif
        <div class="rp-mrow rp-mtotal"><span>{{ __('Total due') }}</span><b>{{ $m($rt['total']) }}</b></div>
        <p class="rp-mterms"><b>{{ __('Terms & conditions') }}</b><br>{{ $pk?->terms ?: ($r->setting('stays_policy') ?: ($freeUntil ? 'Free cancellation until ' . $freeUntil . '.' : __('Please ask us about cancellation.'))) }}</p>
      </div>
      <div class="rp-modal-foot">@if ($on)<button type="button" class="rp-reserve" data-go="next" onclick="this.closest('dialog').close()">{{ __('Reserve') }}</button>@else<a class="rp-reserve" href="{{ $rateUrl($rt['id'] ?: null) }}#step2">{{ __('Reserve') }}</a>@endif</div>
    </dialog>
  @endforeach
  <dialog class="rp-modal" id="rp-amen">
    <button type="button" class="shq-x" aria-label="{{ __('Close') }}" onclick="this.closest('dialog').close()">×</button>
    <div class="rp-modal-in">
      <h2 style="font-weight:500;margin-top:0">{{ $t->name }}</h2>
      @if ($t->description)<p>{!! nl2br(e($t->description)) !!}</p>@endif
      @if ($amen->count())<h3 style="font-weight:500">{{ __('Amenities') }}</h3><ul class="rp-amen">@foreach ($amen as $a)<li>{{ $a }}</li>@endforeach</ul>@endif
    </div>
  </dialog>
  <dialog class="rp-modal" id="rp-code">
    <button type="button" class="shq-x" aria-label="{{ __('Close') }}" onclick="this.closest('dialog').close()">×</button>
    <form method="get" class="rp-modal-in">@foreach (array_filter(['arrival' => $arrival->format('Y-m-d'), 'nights' => $nights, 'adults' => $adults, 'children' => $children, 'package' => $package?->id, 'embed' => $embed ? 1 : null]) as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
      <h2 style="font-weight:500;margin-top:0">{{ __('Rate or promo code') }}</h2>
      <div class="row" style="gap:8px"><input name="code" maxlength="30" value="{{ $code }}" placeholder="{{ __('Promotional code') }}" style="text-transform:uppercase;flex:1" aria-label="{{ __('Promo code') }}"><button class="btn btn-ghost">{{ __('Apply') }}</button></div>
    </form>
  </dialog>
  @include('public.partials.legal-links')
  <p class="powered">{{ __('Bookings by') }} <a href="{{ config('booksuite.site_url') }}">{{ __('BookSuite') }}</a></p>
</div>
<script src="{{ asset('assets/staycal.js') }}?v={{ @filemtime(public_path('assets/staycal.js')) }}"></script>
@if ($express)<script src="https://js.stripe.com/v3/"></script>@endif
<script src="{{ asset('assets/staypay.js') }}?v={{ @filemtime(public_path('assets/staypay.js')) }}"></script>
<script>
(function () {
  var f = document.querySelector('[data-stayform]'); if (!f) { return; }
  var base = +f.getAttribute('data-room') + +f.getAttribute('data-extraguests'), outs = document.querySelectorAll('[data-total]'), chosen = document.querySelector('[data-chosen]'), setters = {};
  function sum() {
    var t = base, list = [];
    f.querySelectorAll('[data-x]').forEach(function (x) { var each = +x.getAttribute('data-x'); if (x.type === 'checkbox') { if (x.checked) { t += each; if (x.dataset.label) { list.push([x.dataset.label, each, function () { x.checked = false; sum(); }]); } } } else { t += each * (+x.value || 0); } });
    f.querySelectorAll('.xstep').forEach(function (st) {
      var q = +st.querySelector('input').value || 0; if (!q) { return; }
      var tile = st.closest('[data-xtile]'), days = tile.querySelectorAll('.xdays input'), unit = +st.dataset.unit, add;
      if (days.length && unit) { var n = 0; days.forEach(function (d) { if (d.checked) { n++; } }); add = unit * n * q; } else { add = +st.dataset.each * q; }
      t += add; list.push([(q > 1 ? q + ' × ' : '') + tile.dataset.name, add, function () { setters[st.querySelector('input').name](0); }]);
    });
    outs.forEach(function (o) { o.textContent = window.bsMoney(t, true); }); if (window.bsPay) { window.bsPay.current(t); }
    if (chosen) {
      chosen.innerHTML = '';
      list.forEach(function (it) { var li = document.createElement('li'); li.innerHTML = '<span></span><span></span><button type="button" aria-label="Remove">×</button>'; li.children[0].textContent = it[0]; li.children[1].textContent = window.bsMoney(it[1], true); li.children[2].addEventListener('click', it[2]); chosen.appendChild(li); });
    }
  }
  f.querySelectorAll('.xstep').forEach(function (st) {
    var inp = st.querySelector('input'), max = +st.dataset.max, tile = st.closest('[data-xtile]'), days = tile.querySelector('.xdays'), inc = st.querySelector('[data-inc]');
    function set(v) { v = Math.max(0, Math.min(max, v)); inp.value = v; tile.classList.toggle('on', v > 0); var ask = tile.querySelector('.xask'); if (ask) { ask.hidden = v === 0; } if (days) { days.hidden = v === 0; } if (max === 1) { inc.textContent = v ? 'Added ✓' : 'Add'; } else { inc.textContent = v ? '+' : 'Add'; } st.classList.toggle('has', v > 0); sum(); }
    setters[inp.name] = set;
    st.querySelector('[data-dec]').addEventListener('click', function () { set(+inp.value - 1); });
    inc.addEventListener('click', function () { set(max === 1 && +inp.value ? 0 : +inp.value + 1); });
    if (days) { days.addEventListener('change', sum); }
    set(+inp.value || 0);
  });
  f.addEventListener('change', sum); sum();
  // Someone else staying.
  var se = f.querySelector('[data-someone]'), sb = f.querySelector('[data-someonebox]');
  if (se) { se.addEventListener('change', function () { sb.hidden = !se.checked; sb.querySelector('input').required = se.checked; }); }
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
  // Steps: room and rate → extras → checkout. Without JavaScript all three show at once.
  var steps = [].slice.call(f.querySelectorAll('[data-step]')), bar = document.querySelector('[data-bar]'), cur = 1, has2 = f.dataset.step2 === '1';
  document.documentElement.classList.add('rp-js');
  function show(n) {
    if (n === 2 && !has2) { n = cur < 2 ? 3 : 1; }
    cur = n; steps.forEach(function (s) { s.hidden = +s.dataset.step !== n; });
    if (bar) { bar.hidden = n === 3; }
    if (n > 1) { window.scrollTo({ top: 0, behavior: 'smooth' }); }
  }
  document.addEventListener('click', function (e) {
    var g = e.target.closest('[data-go]'); if (!g) { return; }
    var v = g.dataset.go; show(v === 'next' ? cur + 1 : (v === 'back' ? (has2 ? 2 : 1) : +v));
  });
  show(+f.dataset.start > 1 ? 3 : (location.hash === '#step2' ? 2 : 1));
  // Photos.
  var gal = document.querySelector('[data-gal]');
  if (gal) {
    var imgs = gal.querySelectorAll('img'), dots = gal.querySelectorAll('.rp-dots i'), at = 0;
    gal.querySelectorAll('[data-g]').forEach(function (b) { b.addEventListener('click', function () { imgs[at].hidden = true; dots[at] && dots[at].classList.remove('on'); at = (at + +b.dataset.g + imgs.length) % imgs.length; imgs[at].hidden = false; dots[at] && dots[at].classList.add('on'); }); });
  }
})();
</script>
@if ($embed ?? false)
<style>body { background: transparent !important; }</style>
<script>(function () { function h() { if (window.parent !== window) { window.parent.postMessage({ booksuite: 'height', h: document.documentElement.scrollHeight }, '*'); } } window.addEventListener('load', h); new ResizeObserver(h).observe(document.body); })();</script>
@endif
@endsection
