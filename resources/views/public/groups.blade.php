@extends('layouts.bare')
@section('title', 'Groups and private dining · ' . $r->name)
@php $wdPage = ($kind ?? '') === 'wedding' && $r->allows('weddings'); @endphp
@push('head')<style>:root { {!! $wdPage ? $r->weddingVars() : $r->widgetVars() !!} }</style>@endpush
@section('bodyclass', $wdPage ? 'wd-page' : '')
@section('content')
@php
  $photo = \App\Support\DesignKit::photoUrl($r) ?: $r->diningPhotoUrl();
  // A photo for each kind of event, when the venue has one: the picture changes with "What are you planning?".
  $kindPics = ['dining' => $photo];
  foreach ((array) ($r->setting('groups_photos') ?: []) as $k => $p) { if ($p) $kindPics[$k] = \Illuminate\Support\Facades\Storage::disk('public')->url($p); }
  $kindVids = [];
  foreach ((array) ($r->setting('groups_videos') ?: []) as $k => $p) { if ($p) $kindVids[$k] = \Illuminate\Support\Facades\Storage::disk('public')->url($p); }
  $startKind = old('kind', $kind ?? 'dining');
  $today = $r->wallNow()->format('Y-m-d');
  $last = $r->wallNow()->addYears(2)->subDay()->format('Y-m-d');
  $startParty = max(2, min(500, (int) old('party', $party ?: 10)));
  $occasions = [__('Birthday'), __('Anniversary'), __('Work do'), __('Christmas party'), __('Wedding party'), __('Christening'), __('Wake'), __('Reunion')];
  $times = ['12:00' => __('Lunch'), '15:00' => __('Afternoon'), '18:00' => __('Early evening'), '19:30' => __('Evening')];
@endphp
@unless ($embed ?? false)@include('public.partials.venue-head')@endunless
<div class="bm bm-full">
  @if ($r->setting('stays_notice'))<div class="rp-notice">{{ $r->setting('stays_notice') }}</div>@endif
  @if (session('sent'))
    <div class="bm-split">
      <div class="sh-hero bm-hero">@if ($photo)<img src="{{ $photo }}" alt="{{ $r->name }}">@else<span class="shc-noimg"></span>@endif</div>
      <div class="bm-side gq-done">
        <div class="tick">@include('partials.icon', ['name' => 'check', 'class' => 'big'])</div>
        <h1 class="bm-big">{{ __('Thank you.') }} <span>{{ __('We’ve got your enquiry and will email you back soon.') }}</span></h1>
        <p style="text-align:center"><a class="rp-reserve" style="display:inline-block;width:auto;padding:14px 30px;text-decoration:none" href="{{ $r->publicUrl() }}">{{ __('Back to booking') }}</a></p>
      </div>
    </div>
  @else
  <form method="post" action="{{ route('public.groups.send', $r) }}" class="bm-split" data-gq data-min="{{ $today }}" data-max="{{ $last }}" data-weekstart="{{ \App\Support\Region::weekStart($r) }}">@csrf
    <input type="text" name="website" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
    <div class="sh-hero bm-hero">@if ($photo || $kindVids)<img src="{{ $kindPics[$startKind] ?? $photo }}" alt="{{ $r->name }}" data-kindpic='@json($kindPics)' @if (isset($kindVids[$startKind])) hidden @endif><video class="hero-vid" data-kindvid='@json($kindVids)' @if (isset($kindVids[$startKind])) src="{{ $kindVids[$startKind] }}" autoplay @else hidden @endif muted loop playsinline aria-label="{{ $r->name }}"></video>@else<span class="shc-noimg"></span>@endif</div>
    <div class="bm-side">
      <div class="bm-progress" aria-hidden="true"><i class="on"></i><i></i></div>
      <h1 class="bm-big">{{ __('Plan a get-together.') }} <span>{{ __('Tell us what you have in mind.') }}</span></h1>
      @if ($errors->any())<p class="notice notice-warn">{{ $errors->first() }}</p>@endif

      @if ($functions)
      <section class="bm-card">
        <p class="bm-q"><b>{{ __('What are you planning?') }}</b></p>
        <div class="gq-kinds">@foreach ($kinds as $k => [$l, $sub])<label class="gq-kind"><input type="radio" name="kind" value="{{ $k }}" @checked(old('kind', $kind) === $k) data-kind><span><b>{{ $l }}</b><small>{{ $sub }}</small></span></label>@endforeach</div>
      </section>
      @endif
      <section class="bm-card">
        <p class="bm-q"><b>{{ __('Your party.') }}</b> <span>{{ __('Who, when and roughly what time.') }}</span></p>
        <div class="bm-row"><span data-guestword>{{ __('Guests') }}</span>
          <span class="bm-step"><button type="button" data-pp="-1" aria-label="{{ __('One fewer') }}">−</button><input class="gq-num" type="number" name="party" min="2" max="500" value="{{ $startParty }}" required aria-label="{{ __('Guests') }}" data-party><button type="button" data-pp="1" aria-label="{{ __('One more') }}">+</button></span>
        </div>
        <div class="bm-when">
          <input type="hidden" name="date" value="{{ old('date') }}" data-date required>
          <div class="bm-weekhead"><b data-weektitle></b><span><button type="button" class="bm-icon" data-wk="-1" aria-label="{{ __('Earlier week') }}">‹</button><button type="button" class="bm-icon" data-wk="1" aria-label="{{ __('Later week') }}">›</button><label class="bm-icon gq-cal" title="{{ __('Pick any date') }}">@include('partials.icon', ['name' => 'calendar'])<input type="date" min="{{ $today }}" max="{{ $last }}" data-anydate aria-label="{{ __('Pick any date') }}"></label></span></div>
          <div class="bm-week" data-week></div>
        </div>
        <div class="bm-timebox">
          <p class="bm-label">{{ __('Roughly what time?') }}</p>
          @if ($functions)<div class="gq-chips" data-only="conference" hidden>@foreach (['day' => 'Full day', 'half' => 'Half day', 'evening' => 'Evening'] as $k => $l)<label class="slot gq-tick"><input type="radio" name="length" value="{{ $k }}" @checked(old('length') === $k)>{{ $l }}</label>@endforeach</div>@endif
          <div class="gq-chips" data-chips="time">
            @foreach ($times as $t => $l)<button type="button" class="slot{{ old('time') === $t ? ' on' : '' }}" data-v="{{ $t }}">{{ $l }}</button>@endforeach
          </div>
          <label class="gq-exact">{{ __('or a time') }} <input type="time" step="900" name="time" value="{{ old('time') }}" data-time></label>
        </div>
      </section>

      @if ($functions)
        @foreach ($needs as $k => $list)
        <section class="bm-card" data-only="{{ $k }}" hidden>
          <p class="bm-q"><b>{{ __('What you’ll need.') }}</b> <span>{{ __('Tick anything you’d like us to include in your quote.') }}</span></p>
          <div class="gq-chips">@foreach ($list as $w)<label class="slot gq-tick"><input type="checkbox" name="wants[]" value="{{ $w }}" @checked(in_array($w, (array) old('wants', [])))>{{ $w }}</label>@endforeach</div>
          @if ($k === 'conference' && $spaces->count())
            <p class="bm-label" style="margin-top:16px">{{ __('Our meeting and event rooms') }}</p>
            @foreach ($spaces as $sp)<div class="dine-pick gq-room"><span><b>{{ $sp->name }}</b><small>{{ $sp->layoutsText() }}</small></span></div>@endforeach
          @endif
          <label class="field" style="margin-top:14px"><span>{{ __('Budget') }} <small>{{ __('(optional)') }}</small></span><input name="budget" value="{{ old('budget') }}" maxlength="80" placeholder="e.g. around {{ \App\Support\Region::money(5000) }} a head" data-budget disabled></label>
        </section>
        @endforeach
      @endif
      <section class="bm-card" data-only="dining">
        <p class="bm-q"><b>{{ __('The occasion.') }}</b> <span>{{ __('What are you celebrating?') }}</span></p>
        <div class="gq-chips" data-chips="occasion">@foreach ($occasions as $o)<button type="button" class="slot{{ old('occasion') === $o ? ' on' : '' }}" data-v="{{ $o }}">{{ $o }}</button>@endforeach</div>
        <div class="grid-2" style="margin-top:16px">
          <label class="field"><span>{{ __('Occasion') }}</span><input name="occasion" value="{{ old('occasion') }}" maxlength="80" placeholder="{{ __('Or tell us here') }}" data-occasion></label>
          <label class="field"><span>{{ __('Budget per person') }} <small>{{ __('(optional)') }}</small></span><input name="budget" data-budget value="{{ old('budget') }}" maxlength="80" placeholder="e.g. around {{ \App\Support\Region::money(3500) }}"></label>
        </div>
        @if ($setMenus->isNotEmpty())
          <p class="bm-label" style="margin-top:8px">{{ __('Our group menus') }}</p>
          @foreach ($setMenus as $m)<a class="dine-pick" href="{{ $r->menuUrl() }}#menu-{{ $m->id }}" target="_blank" rel="noopener"><span><b>{{ $m->label() }}</b><small>{{ __('See the menu') }}</small></span><span class="lz-price">↗</span></a>@endforeach
        @endif
      </section>

      <section class="bm-card bm-notescard">
        <label class="bm-q" for="gq-msg"><b>{{ __('Anything else?') }}</b> <span data-notehint>{{ __('Dietary needs, a private room, drinks, a cake, access…') }}</span></label>
        <textarea id="gq-msg" name="message" rows="4" maxlength="3000">{{ old('message') }}</textarea>
      </section>

      <section class="bm-card">
        <p class="bm-q"><b>{{ __('Your details.') }}</b> <span>{{ __('So we can come back to you.') }}</span></p>
        @if ($functions)<label class="field" data-only="conference" hidden><span>{{ __('Company') }} <small>{{ __('(optional)') }}</small></span><input name="company_name" value="{{ old('company_name') }}" maxlength="120" data-company></label>@endif
        <div class="grid-2">
          <label class="field"><span>{{ __('Your name') }}</span><input name="name" value="{{ old('name') }}" required maxlength="120" autocomplete="name"></label>
          <label class="field"><span>{{ __('Mobile') }} <small>{{ __('(optional)') }}</small></span><input type="tel" name="phone" value="{{ old('phone') }}" maxlength="40" autocomplete="tel"></label>
        </div>
        <label class="field"><span>{{ __('Email') }}</span><input type="email" name="email" value="{{ old('email') }}" required maxlength="190" autocomplete="email"></label>
        <p class="muted" style="font-size:13px;margin:4px 0 0">{{ __('We only use your details to reply about this enquiry.') }} <a href="{{ config('booksuite.site_url') }}/privacy">{{ __('Privacy') }}</a></p>
      </section>
      <div class="bm-bar"><span data-gqsum>{{ $r->name }}</span><button class="rp-reserve">{{ __('Send enquiry') }}</button></div>
    </div>
  </form>
  @endif
  @include('public.partials.legal-links')
  <p class="powered">{{ __('Bookings by') }} <a href="{{ config('booksuite.site_url') }}">{{ __('BookSuite') }}</a></p>
</div>
<script>
(function () {
  var f = document.querySelector('[data-gq]'); if (!f) { return; }
  var $ = function (s) { return f.querySelector(s); };
  var min = f.dataset.min, max = f.dataset.max, ws = +f.dataset.weekstart || 0, date = $('[data-date]'), party = $('[data-party]');
  var MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'], DL = ['SU', 'MO', 'TU', 'WE', 'TH', 'FR', 'SA'];
  var pad = function (n) { return (n < 10 ? '0' : '') + n; }, iso = function (d) { return d.getUTCFullYear() + '-' + pad(d.getUTCMonth() + 1) + '-' + pad(d.getUTCDate()); };
  function startOf(s) { var d = new Date(s + 'T00:00:00Z'); d.setUTCDate(d.getUTCDate() - (d.getUTCDay() - ws + 7) % 7); return d; }
  var wk = startOf(date.value || min);
  function draw() {
    var mid = new Date(wk); mid.setUTCDate(mid.getUTCDate() + 3); $('[data-weektitle]').textContent = MONTHS[mid.getUTCMonth()] + ' ' + mid.getUTCFullYear();
    var h = '';
    for (var i = 0; i < 7; i++) { var d = new Date(wk); d.setUTCDate(d.getUTCDate() + i); var s = iso(d);
      h += '<button type="button" class="bm-day' + (s === date.value ? ' on' : '') + '" data-d="' + s + '"' + (s < min || s > max ? ' disabled' : '') + '><small>' + DL[d.getUTCDay()] + '</small><b>' + d.getUTCDate() + '</b></button>'; }
    $('[data-week]').innerHTML = h;
    var prev = new Date(wk); prev.setUTCDate(prev.getUTCDate() - 1); $('[data-wk="-1"]').disabled = iso(prev) < min;
    sum();
  }
  function sum() {
    var t = party.value + ' guests';
    if (date.value) { t += ' · ' + new Date(date.value + 'T12:00:00').toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short' }); }
    var tm = $('[data-time]').value; if (tm) { t += ' · ' + tm; }
    $('[data-gqsum]').textContent = t;
  }
  function pick(s) { date.value = s; wk = startOf(s); draw(); }
  $('[data-week]').addEventListener('click', function (e) { var b = e.target.closest('.bm-day'); if (b && !b.disabled) { pick(b.dataset.d); } });
  f.querySelectorAll('[data-wk]').forEach(function (b) { b.addEventListener('click', function () { wk.setUTCDate(wk.getUTCDate() + 7 * +b.dataset.wk); draw(); }); });
  $('[data-anydate]').addEventListener('change', function (e) { if (e.target.value) { pick(e.target.value); } });
  f.querySelectorAll('[data-pp]').forEach(function (b) { b.addEventListener('click', function () { party.value = Math.max(2, Math.min(500, (+party.value || 2) + +b.dataset.pp)); sum(); }); });
  party.addEventListener('input', sum);
  // Tap buttons fill the time and occasion fields.
  f.querySelectorAll('[data-chips]').forEach(function (box) {
    var field = box.dataset.chips === 'time' ? $('[data-time]') : $('[data-occasion]');
    box.addEventListener('click', function (e) { var b = e.target.closest('.slot'); if (!b) { return; } box.querySelectorAll('.slot').forEach(function (x) { x.classList.toggle('on', x === b); }); field.value = b.dataset.v; sum(); });
    field.addEventListener('input', function () { box.querySelectorAll('.slot').forEach(function (x) { x.classList.toggle('on', x.dataset.v === field.value); }); sum(); });
  });
  // A conference or wedding asks what they'll need instead of the occasion.
  var kinds = f.querySelectorAll('[data-kind]');
  function kind() {
    var k = (f.querySelector('[data-kind]:checked') || { value: 'dining' }).value;
    f.querySelectorAll('[data-only]').forEach(function (x) { var on = x.dataset.only === k; x.hidden = !on; x.querySelectorAll('input,select,textarea').forEach(function (i) { if (i.hasAttribute('data-budget') || i.name === 'occasion') { i.disabled = !on; } }); });
    f.querySelector('[data-guestword]').textContent = k === 'conference' ? 'Delegates' : 'Guests';
    f.querySelector('[data-notehint]').textContent = k === 'conference' ? 'Dietary needs, room layout, agenda, timings, access…' : (k === 'wedding' ? 'Ceremony time, dietary needs, the look you’re after, access…' : 'Dietary needs, a private room, drinks, a cake, access…');
    f.querySelector('[data-chips="time"]').hidden = k === 'conference';
    var b = f.querySelector('.bm-bar .rp-reserve'); if (b) { b.textContent = k === 'dining' ? 'Send enquiry' : 'Ask for a quote'; }
    var pic = f.querySelector('[data-kindpic]'), vid = f.querySelector('[data-kindvid]'), vids = vid ? JSON.parse(vid.dataset.kindvid || '{}') : {};
    // A video for this kind plays in place of the photo; otherwise the photo shows.
    if (vid && vids[k]) { if (vid.getAttribute('src') !== vids[k]) { vid.src = vids[k]; } vid.hidden = false; if (pic) { pic.hidden = true; } var pr = vid.play(); if (pr && pr.catch) { pr.catch(function () {}); } }
    else if (vid) { vid.pause(); vid.hidden = true; if (pic) { pic.hidden = false; } }
    if (pic && !(vid && vids[k])) { var pics = JSON.parse(pic.dataset.kindpic || '{}'), src = pics[k] || pics.dining; if (src && pic.getAttribute('src') !== src) { pic.style.opacity = 0; pic.onload = function () { pic.style.opacity = 1; }; setTimeout(function () { pic.src = src; }, 180); } }
  }
  kinds.forEach(function (r) { r.addEventListener('change', kind); });
  if (kinds.length) { kind(); }
  f.addEventListener('submit', function (e) { if (!date.value) { e.preventDefault(); $('[data-week]').scrollIntoView({ behavior: 'smooth', block: 'center' }); $('[data-weektitle]').textContent = 'Choose a day'; } });
  draw();
})();
</script>
@endsection
