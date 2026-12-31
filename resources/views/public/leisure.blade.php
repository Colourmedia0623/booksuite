@extends('layouts.bare')
@section('title', 'Book ' . strtolower($A['name']) . ' · ' . $r->name)
@push('head')<style>:root { {!! $r->widgetVars() !!} }</style>@endpush
@section('content')
@php
  $m = fn ($p) => \App\Models\Booking::money((int) $p, $r);
  $an = in_array($A['one'][0], ['a', 'e', 'i', 'o', 'u'], true) ? 'an' : 'a';
  $isSpa = $A['key'] === 'spa';
@endphp
@unless ($embed ?? false)@include('public.partials.venue-head')@endunless
<div class="bm bm-full {{ $embed ? 'embed' : '' }}">
  @if ($r->setting('stays_notice'))<div class="rp-notice">{{ $r->setting('stays_notice') }}</div>@endif
  <div class="bm-wrap" data-lz data-slots="{{ route('public.leisure.slots', $r) }}" data-post="{{ route('public.leisure.book', $r) }}" data-min="{{ $min }}" data-max="{{ $max }}" data-weekstart="{{ \App\Support\Region::weekStart($r) }}">
    <div class="bm-split">
      <div class="sh-hero bm-hero">@if ($photo)<img src="{{ $photo }}" alt="{{ $r->name }}">@else<span class="shc-noimg"></span>@endif</div>
      <div class="bm-side" data-step="pick" @if ($paid && $paid->paid) hidden @endif>
        <div class="bm-progress" aria-hidden="true"><i class="on"></i><i></i></div>
        <h1 class="bm-big">{{ __('Book :v1 :v2.', ['v1' => ($an), 'v2' => ($A['one'])]) }} <span>{{ __('Choose what, when and who’s coming.') }}</span></h1>
        @if (count($areas) > 1)
          <nav class="lz-areas">@foreach ($areas as $k)<a class="{{ $k === $A['key'] ? 'on' : '' }}" href="{{ route('public.leisure', [$r, $k] + ($embed ? ['embed' => 1] : [])) }}">{{ \App\Support\Leisure::AREAS[$k][0] }}</a>@endforeach</nav>
        @endif

        @if ($services->isEmpty())
          <p class="bm-card">{{ __('Nothing can be booked online here just now.') }} @if ($r->phone){{ __('Please call us on :v1.', ['v1' => ($r->phone)]) }}@endif</p>
        @else
        <section class="bm-card">
          <p class="bm-q"><b>{{ $isSpa ? __('Treatment.') : __('What.') }}</b> <span>{{ __('What would you like?') }}</span></p>
          @foreach ($services->groupBy(fn ($s) => $s->category ?: $A['Many']) as $cat => $list)
            @if ($services->pluck('category')->filter()->unique()->count() > 1)<p class="lz-cat">{{ $cat }}</p>@endif
            @foreach ($list as $s)
              <button type="button" class="dine-pick lz-svc{{ $start && $start->id === $s->id ? ' on' : '' }}" data-svc="{{ $s->id }}" data-max="{{ max(1, $s->max_people) }}" data-name="{{ $s->name }}" data-members="{{ $s->members_only ? 1 : 0 }}">
                <span><b>{{ $s->name }}</b><small>{{ $s->length() }}{{ $s->description ? ' · ' . \Illuminate\Support\Str::limit($s->description, 90) : '' }}</small></span>
                <span class="lz-price">@if ($s->members_only)<em>{{ __('Members') }}</em>@endif{{ $s->price_pence ? $m($s->price_pence) . ($s->per_person ? ' each' : '') : __('Free') }}</span>
              </button>
            @endforeach
          @endforeach
          @if ($members)<p class="muted bm-note">{{ __('Members:') }} <a href="{{ route('public.account.book', $r) }}">{{ __('sign in to book') }}</a> {{ __('with your member prices.') }}</p>@endif
        </section>

        <section class="bm-card">
          <p class="bm-q"><b>{{ __('Reservation.') }}</b> <span>{{ __('Pick a time:v1.', ['v1' => ($services->max('max_people') > 1 ? ' and how many' : '')]) }}</span></p>
          <div class="bm-row" data-peoplerow><span>{{ __('People') }}</span>
            <span class="bm-step"><button type="button" data-pp="-1" aria-label="{{ __('One fewer') }}">−</button><b data-people>1</b><button type="button" data-pp="1" aria-label="{{ __('One more') }}">+</button></span>
          </div>
          <div class="bm-when">
            <div class="bm-weekhead"><b data-weektitle></b><span><button type="button" class="bm-icon" data-wk="-1" aria-label="{{ __('Earlier week') }}">‹</button><button type="button" class="bm-icon" data-wk="1" aria-label="{{ __('Later week') }}">›</button></span></div>
            <div class="bm-week" data-week></div>
          </div>
          <div class="bm-timebox">
            <p class="bm-label">{{ __('Time') }}</p>
            <p class="muted" data-msg aria-live="polite"></p>
            <div class="slots bm-slots" data-times></div>
            <label class="lz-with" data-withbox hidden><span>{{ __('With') }}</span><select data-with></select></label>
            <p class="bm-returnby" data-ends hidden>@include('partials.icon', ['name' => 'clock']) {{ __('Finishes at') }} <b></b></p>
          </div>
        </section>

        <section class="bm-card bm-notescard">
          @if ($isSpa)<label class="bm-q" for="lz-medical"><b>{{ __('Health notes') }}</b> <span>{{ __('Pregnancy, allergies, injuries: anything your therapist should know.') }}</span></label>
          <textarea id="lz-medical" rows="2" maxlength="500" data-medical></textarea>@endif
          <label class="bm-q" for="lz-notes" @if ($isSpa) style="margin-top:18px" @endif><b>{{ __('Add any notes') }}</b> <span>{{ __('Anything you’d like us to know?') }}</span></label>
          <textarea id="lz-notes" rows="3" maxlength="1000" data-notes></textarea>
        </section>
        @endif
        <div class="bm-bar" data-reservebar hidden><span data-barlabel>{{ $r->name }}</span><button type="button" class="rp-reserve" data-reserve>{{ __('Reserve') }}</button></div>
      </div>

      {{-- Checkout, on the same page as the picture: details, then (when it costs) the card form from Stripe, right here. --}}
      @php $online = \App\Support\Leisure::paysOnline($r, $A['key']); @endphp
      <form class="bm-side lz-check" data-step="details" data-online="{{ $online ? 1 : 0 }}" hidden>
        <div class="bm-progress" aria-hidden="true"><i class="on"></i><i class="on"></i></div>
        <div class="rp-checkhead"><button type="button" class="rp-backbtn" data-back aria-label="{{ __('Back') }}">‹</button><h1 class="bm-big">{{ __('Checkout.') }} <span>{{ __('Confirm your booking.') }}</span></h1></div>
        <div class="lz-sum">@if ($photo)<img src="{{ $photo }}" alt="">@endif<div><b>{{ $r->name }}</b><small data-chosen></small></div><strong data-sumprice></strong></div>
        <h2 class="rp-num"><i>1.</i> {{ __('Your details') }}</h2>
        <label class="field"><span>{{ __('Email') }}</span><input name="email" type="email" required autocomplete="email" maxlength="190"></label>
        <label class="switch rp-news"><input type="checkbox" name="marketing" value="1"> <span>{{ __('Send me news and offers from :v1 by email. I can unsubscribe at any time.', ['v1' => ($r->name)]) }}</span></label>
        <div class="grid-2">
          <label class="field"><span>{{ __('Name') }}</span><input name="name" required autocomplete="name" maxlength="120"></label>
          <label class="field"><span>{{ __('Mobile') }}</span><input name="phone" type="tel" required autocomplete="tel" maxlength="40"></label>
        </div>
        @if ($online)@include('site.partials.naddress', ['baStyle' => 'public'])@endif
        <div class="hp"><label>{{ __('Leave empty') }} <input name="website" tabindex="-1" autocomplete="off"></label></div>
        <section data-paysec hidden>
          <h2 class="rp-num"><i>2.</i> {{ __('Payment') }}</h2>
          <div id="lz-pay" class="pay-element"><p class="muted" data-pay-loading>{{ __('Loading the secure payment form…') }}</p></div>
        </section>
        <p class="notice notice-err" data-err hidden></p>
        <button class="rp-reserve" data-submit>{{ __('Confirm booking') }}</button>
        <p class="rp-agree" data-agree><span>{{ $online ? __('If there’s a charge, you pay it here, securely by Stripe.') : __('Pay when you arrive.') }} </span>{{ __('Your details go to :v1 to manage your booking.', ['v1' => ($r->name)]) }}@if ($r->privacyUrl()) <a href="{{ $r->privacyUrl() }}" target="_blank" rel="noopener">{{ __('Privacy notice') }}</a>@endif</p>
      </form>

      <div class="bm-side" data-step="done" @unless ($paid && $paid->paid) hidden @endunless>
        <div class="done-big bm-done">
          <div class="tick">@include('partials.icon', ['name' => 'check', 'class' => 'big'])</div>
          @php $fmt = \App\Support\Region::fmt('l j F'); @endphp
          @php $doneMsg = ($paid && $paid->paid) ? $paid->service->name . ($paid->people > 1 ? __(' for ') . $paid->people : '') . ' on ' . $paid->starts_at->format($fmt) . ' at ' . $paid->starts_at->format('H:i') . ($paid->staff ? __(' with ') . $paid->staff->name : '') . '. Paid ' . $m($paid->price_pence) . ', thank you. We’ve emailed you the details.' : ''; @endphp
          <h2 data-done-title>{{ ($paid && $paid->paid) ? __('You’re booked in') : '' }}</h2>
          <p data-done-msg>{{ $doneMsg }}</p>
          @if ($members)<a class="btn btn-ghost" href="{{ route('public.account.login', $r) }}">{{ __('See it in your account') }}</a>@endif
        </div>
      </div>
      @if ($paid && ! $paid->paid)
        <div class="bm-side" data-step="unpaid"><p class="notice notice-err">{{ __('Your payment didn’t go through, so the booking isn’t confirmed. Please choose your time again.') }}</p></div>
      @endif
    </div>
  </div>
  @include('public.partials.legal-links')
  <p class="powered">{{ __('Bookings by') }} <a href="{{ config('booksuite.site_url') }}" target="_blank" rel="noopener">{{ __('BookSuite') }}</a></p>
</div>
<script>
/* Booking the spa, golf, courts…: choose what, how many, the day (a week at a time) and a time, then check out. */
(function () {
  var root = document.querySelector('[data-lz]'); if (!root) { return; }
  var $ = function (s) { return root.querySelector(s); }, $$ = function (s) { return Array.prototype.slice.call(root.querySelectorAll(s)); };
  var min = root.dataset.min, max = root.dataset.max, ws = +root.dataset.weekstart || 0;
  var MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'], DL = ['SU', 'MO', 'TU', 'WE', 'TH', 'FR', 'SA'];
  var pad = function (n) { return (n < 10 ? '0' : '') + n; }, iso = function (d) { return d.getUTCFullYear() + '-' + pad(d.getUTCMonth() + 1) + '-' + pad(d.getUTCDate()); };
  var svcBtn = $('.lz-svc.on') || $('.lz-svc'); if (!svcBtn) { return; }
  var svc = +svcBtn.dataset.svc, people = 1, date = min, time = null, staffList = [], seq = 0, picked = false, jumps = 0, minutes = 0, price = 0;
  function startOf(s) { var d = new Date(s + 'T00:00:00Z'); d.setUTCDate(d.getUTCDate() - (d.getUTCDay() - ws + 7) % 7); return d; }
  var wk = startOf(date);
  function drawWeek() {
    var mid = new Date(wk); mid.setUTCDate(mid.getUTCDate() + 3); $('[data-weektitle]').textContent = MONTHS[mid.getUTCMonth()] + ' ' + mid.getUTCFullYear();
    var html = '';
    for (var i = 0; i < 7; i++) { var d = new Date(wk); d.setUTCDate(d.getUTCDate() + i); var s = iso(d), off = s < min || s > max;
      html += '<button type="button" class="bm-day' + (s === date ? ' on' : '') + '" data-d="' + s + '"' + (off ? ' disabled' : '') + '><small>' + DL[d.getUTCDay()] + '</small><b>' + d.getUTCDate() + '</b></button>'; }
    $('[data-week]').innerHTML = html;
    var prev = new Date(wk); prev.setUTCDate(prev.getUTCDate() - 1); var next = new Date(wk); next.setUTCDate(next.getUTCDate() + 7);
    $('[data-wk="-1"]').disabled = iso(prev) < min; $('[data-wk="1"]').disabled = iso(next) > max;
  }
  function peopleRow() {
    var mx = +svcBtn.dataset.max; $('[data-peoplerow]').hidden = mx < 2; if (people > mx) { people = mx; }
    $('[data-people]').textContent = people;
    $('[data-pp="-1"]').disabled = people <= 1; $('[data-pp="1"]').disabled = people >= mx;
  }
  function hm(m) { return pad(Math.floor(m / 60) % 24) + ':' + pad(m % 60); }
  function load() {
    var n = ++seq; time = null; $('[data-reservebar]').hidden = true; $('[data-ends]').hidden = true; $('[data-withbox]').hidden = true;
    var box = $('[data-times]'), msg = $('[data-msg]'); box.innerHTML = ''; msg.textContent = 'Finding times…';
    fetch(root.dataset.slots + '?service=' + svc + '&date=' + date + '&people=' + people, { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
      if (n !== seq) { return; }
      minutes = d.minutes || 0; price = d.price || 0;
      if (!d.slots.length && d.next && !picked && jumps < 1) { jumps++; go(d.next); return; }
      msg.textContent = d.slots.length ? '' : (d.message || 'Nothing free that day.');
      if (!d.slots.length && d.next) {
        var nx = document.createElement('button'); nx.type = 'button'; nx.className = 'btn btn-ghost btn-sm';
        nx.textContent = 'Next available: ' + new Date(d.next + 'T12:00:00').toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short' });
        nx.addEventListener('click', function () { go(d.next); }); msg.appendChild(document.createTextNode(' ')); msg.appendChild(nx);
      }
      d.slots.forEach(function (s) {
        var b = document.createElement('button'); b.type = 'button'; b.className = 'slot'; b.textContent = s.time;
        b.addEventListener('click', function () { choose(s, b); }); box.appendChild(b);
      });
    }).catch(function () { if (n === seq) { msg.textContent = 'Couldn’t load times. Please try again.'; } });
  }
  function choose(s, b) {
    time = s.time; staffList = s.staff || [];
    $$('.slot').forEach(function (x) { x.classList.toggle('on', x === b); });
    var w = $('[data-with]'), wb = $('[data-withbox]');
    if (staffList.length > 1) { w.innerHTML = staffList.map(function (x) { return '<option value="' + x.id + '">' + x.name.replace(/</g, '&lt;') + '</option>'; }).join(''); wb.hidden = false; } else { wb.hidden = true; }
    if (minutes) { var p = s.time.split(':'); var e = $('[data-ends]'); e.hidden = false; e.querySelector('b').textContent = hm(+p[0] * 60 + +p[1] + minutes); }
    $('[data-barlabel]').textContent = svcBtn.dataset.name + ' · ' + new Date(date + 'T12:00:00').toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short' }) + ' at ' + s.time;
    $('[data-reservebar]').hidden = false;
  }
  function go(s) { date = s; wk = startOf(s); drawWeek(); load(); }
  $$('.lz-svc').forEach(function (b) { b.addEventListener('click', function () { $$('.lz-svc').forEach(function (x) { x.classList.remove('on'); }); b.classList.add('on'); svcBtn = b; svc = +b.dataset.svc; jumps = 0; picked = false; peopleRow(); load(); }); });
  $$('[data-pp]').forEach(function (b) { b.addEventListener('click', function () { people += +b.dataset.pp; peopleRow(); load(); }); });
  $('[data-week]').addEventListener('click', function (e) { var b = e.target.closest('.bm-day'); if (b && !b.disabled) { picked = true; go(b.dataset.d); } });
  $$('[data-wk]').forEach(function (b) { b.addEventListener('click', function () { wk.setUTCDate(wk.getUTCDate() + 7 * +b.dataset.wk); drawWeek(); }); });
  var pick = $('[data-step=pick]'), form = $('[data-step=details]'), done = $('[data-step=done]');
  var CUR = @json(\App\Support\Region::stripeCurrency($r));
  function money(p) { try { return new Intl.NumberFormat('en-GB', { style: 'currency', currency: CUR.toUpperCase(), minimumFractionDigits: p % 100 ? 2 : 0 }).format(p / 100); } catch (e) { return (p / 100).toFixed(2); } }
  var paying = null; // once the booking is held: Stripe's confirm action
  function loadStripe(cb) {
    if (window.Stripe) { cb(); return; }
    var sc = document.createElement('script'); sc.src = 'https://js.stripe.com/endive/stripe.js'; sc.onload = function () { cb(); }; sc.onerror = function () { cb(new Error('load')); }; document.head.appendChild(sc);
  }
  // The card form, in this page: Stripe Elements on a Checkout Session, in the venue's colours.
  function payHere(p, btn, err) {
    form.querySelectorAll('input').forEach(function (i) { i.readOnly = true; });
    $('[data-back]').hidden = true; $('[data-paysec]').hidden = false; btn.textContent = 'Pay ' + p.amount; btn.disabled = true;
    $('[data-agree]').firstChild.textContent = 'Your time is held for 30 minutes while you pay. Payments are handled securely by Stripe. ';
    loadStripe(function (bad) {
      function fail(m) { err.textContent = m; err.hidden = false; }
      if (bad || !window.Stripe) { fail('The payment form didn’t load. Please check your connection and try again.'); return; }
      var stripe = Stripe(p.pk, p.account ? { stripeAccount: p.account } : {});
      var cs = getComputedStyle(document.documentElement), accent = (cs.getPropertyValue('--brand') || '#2f5d50').trim();
      var co;
      try { co = stripe.initCheckoutElementsSdk({ clientSecret: p.secret, elementsOptions: { appearance: { theme: 'stripe', variables: { colorPrimary: accent, borderRadius: '12px', fontFamily: getComputedStyle(document.body).fontFamily }, rules: { '.Input': { boxShadow: 'none' } } } } }); }
      catch (e) { fail('The payment form didn’t load. Please refresh the page.'); return; }
      co.on('change', function (session) { btn.disabled = !session.canConfirm; });
      co.loadActions().then(function (res) {
        if (res.type !== 'success') { fail('The payment form didn’t load. Please refresh the page.'); return; }
        var l = $('[data-pay-loading]'); if (l) { l.remove(); }
        co.createPaymentElement({ layout: { type: 'accordion', defaultCollapsed: false } }).mount('#lz-pay');
        paying = function () {
          err.hidden = true; btn.disabled = true; var was = btn.textContent; btn.textContent = 'Paying…';
          res.actions.confirm().then(function (r) { if (r.type === 'error') { fail(r.error.message); btn.disabled = false; btn.textContent = was; } });
        };
      });
    });
  }
  $('[data-reserve]').addEventListener('click', function () {
    if (!time) { return; }
    var w = $('[data-with]'), who = staffList.length > 1 ? (w.options[w.selectedIndex] || {}).text : (staffList[0] || {}).name;
    $('[data-chosen]').textContent = svcBtn.dataset.name + (people > 1 ? ' · ' + people + ' people' : '') + ' · ' + new Date(date + 'T12:00:00').toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long' }) + ' at ' + time + (who ? ' with ' + who : '');
    var cost = price ? money(price) : '';
    $('[data-sumprice]').textContent = cost;
    var online = form.dataset.online === '1' && price > 0;
    $('[data-submit]').textContent = online ? 'Continue to payment' : 'Confirm booking';
    $('[data-agree]').firstChild.textContent = online ? 'You’ll pay ' + cost + ' on the next step, securely by Stripe. ' : (price ? 'Pay ' + cost + ' when you arrive. ' : '');
    pick.hidden = true; form.hidden = false; $('[data-reservebar]').hidden = true; window.scrollTo(0, 0); form.querySelector('[name=email]').focus();
  });
  $('[data-back]').addEventListener('click', function () { form.hidden = true; pick.hidden = false; if (time) { $('[data-reservebar]').hidden = false; } });
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var btn = $('[data-submit]'), err = $('[data-err]');
    if (paying) { paying(); return; }
    btn.disabled = true; err.hidden = true;
    var fd = new FormData(form), w = $('[data-with]');
    fd.append('service', svc); fd.append('people', people); fd.append('start', date + ' ' + time);
    if (staffList.length > 1 && w.value) { fd.append('staff_id', w.value); }
    var med = $('[data-medical]'); if (med) { fd.append('medical', med.value); }
    fd.append('notes', $('[data-notes]').value);
    fetch(root.dataset.post, { method: 'POST', body: fd, headers: { Accept: 'application/json' } })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { return { ok: r.ok, status: r.status, j: j }; }); })
      .then(function (x) {
        if (!x.ok) { var k = x.j.errors ? Object.keys(x.j.errors)[0] : null; err.textContent = x.status === 429 ? 'You’ve tried a few times in a row. Please wait a few minutes, then try again, or call us.' : (k ? x.j.errors[k][0] : (x.j.message || 'Something went wrong.')); err.hidden = false; btn.disabled = false; return; }
        if (x.j.pay) { payHere(x.j.pay, btn, err); return; }
        form.hidden = true; done.hidden = false; $('[data-done-title]').textContent = x.j.title; $('[data-done-msg]').textContent = x.j.text; window.scrollTo(0, 0);
      }).catch(function () { err.textContent = 'Couldn’t send that. Please try again.'; err.hidden = false; btn.disabled = false; });
  });
  peopleRow(); drawWeek(); load();
})();
</script>
@endsection
