{{--
  Table booking drawn in the website template itself (no frame): guests, the month, then the free times.
  Picking a time opens the site's own next page (same template) for the guest's details, then BookSuite makes the booking.
--}}
@php
  $now = $r->wallNow();
  $nbMin = $now->addMinutes((int) $r->setting('lead'))->format('Y-m-d');
  $nbMax = $now->addDays((int) $r->setting('days_ahead'))->format('Y-m-d');
  $nbMaxParty = max(1, (int) $r->setting('max_party') ?: 12);
@endphp
<div class="nbook" data-nbook data-slots="{{ $bsUrl(route('public.slots', $r)) }}" data-go="{{ $bookingUrl('book') ?? $bsUrl(route('public.book', $r)) }}" data-min="{{ $nbMin }}" data-max="{{ $nbMax }}" data-maxparty="{{ $nbMaxParty }}" @if ($preview) data-preview @endif>
  <div class="nb-col">
    <span class="nb-lbl">{{ __('Guests') }}</span>
    <div class="nb-party"><button type="button" data-p="-1" aria-label="{{ __('Fewer guests') }}">−</button><b data-pn aria-live="polite">2</b><button type="button" data-p="1" aria-label="{{ __('More guests') }}">+</button></div>
    @if ($r->allows('occasions') || $r->allows('functions') || $r->takesTables())<a class="nb-more" href="{{ $bookingUrl('groups') ?? $bsUrl(route('public.groups', $r)) }}">{{ __('More than :v1, or planning a party? Send a group enquiry', ['v1' => $nbMaxParty]) }}</a>@endif
  </div>
  <div class="nb-col nb-calcol"><div class="nb-cal" data-cal></div></div>
  <div class="nb-col">
    <span class="nb-lbl">{{ __('Time') }}</span>
    <div class="nb-msg" data-msg></div>
    <div class="nb-times" data-times></div>
  </div>
</div>
@once
<style>
.nbook { display: grid; grid-template-columns: minmax(150px, .7fr) minmax(260px, 1.3fr) minmax(260px, 1.5fr); gap: 44px; background: var(--bg); color: var(--ink); padding: clamp(20px, 3vw, 34px); border-radius: min(var(--r), 18px); text-align: left; }
.band .nbook { box-shadow: 0 20px 50px rgba(0, 0, 0, .18); }
.nb-lbl { display: block; font-size: 12.5px; text-transform: uppercase; letter-spacing: .1em; color: var(--muted); margin-bottom: 14px; }
.nb-party { display: inline-flex; align-items: center; gap: 22px; background: var(--surface); border-radius: 999px; padding: 10px 14px; }
.nb-party button { width: 36px; height: 36px; border: 0; background: transparent; font-size: 22px; color: var(--ink); cursor: pointer; border-radius: 50%; }
.nb-party button:hover { background: var(--bg); }
.nb-party b { min-width: 22px; text-align: center; font-size: 18px; font-weight: 500; }
.nb-more { display: block; margin-top: 16px; font-size: 14px; line-height: 1.5; color: var(--muted); }
.nb-cal header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px; }
.nb-cal header b { font-size: 17px; font-weight: 500; }
.nb-cal header button { border: 0; background: transparent; font-size: 20px; color: var(--ink); cursor: pointer; padding: 4px 10px; }
.nb-cal header button:disabled { opacity: .25; cursor: default; }
.nb-days { display: grid; grid-template-columns: repeat(7, 1fr); gap: 4px; text-align: center; }
.nb-days span { font-size: 11.5px; text-transform: uppercase; letter-spacing: .06em; color: var(--muted); padding: 4px 0 8px; }
.nb-days button { aspect-ratio: 1; border: 0; background: transparent; border-radius: 50%; font: inherit; font-size: 15px; color: var(--ink); cursor: pointer; }
.nb-days button:disabled { color: var(--muted); opacity: .45; cursor: default; }
.nb-days button.on { background: var(--accent); color: var(--on-accent); }
.nb-days button:not(:disabled):not(.on):hover { background: var(--surface); }
.nb-msg { font-size: 14px; color: var(--muted); margin-bottom: 10px; }
.nb-msg a, .nb-msg button { display: inline-block; margin-top: 4px; font: inherit; font-size: 13.5px; border: 1px solid var(--line); background: transparent; color: var(--ink); border-radius: 999px; padding: 7px 12px; text-decoration: none; cursor: pointer; }
.nb-times { display: grid; grid-template-columns: repeat(auto-fill, minmax(86px, 1fr)); gap: 10px; }
.nb-times a, .nb-times span { display: block; text-align: center; padding: 11px 6px; border: 1px solid var(--line); border-radius: min(var(--r), 8px); font-weight: 600; font-size: 14.5px; color: var(--ink); text-decoration: none; background: var(--bg); }
.nb-times a:hover { border-color: var(--accent); background: var(--accent); color: var(--on-accent); }
.nb-times span { opacity: .35; text-decoration: line-through; font-weight: 400; }
@media (max-width: 900px) { .nbook { grid-template-columns: 1fr; gap: 28px; } }
</style>
<script>
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('[data-nbook]').forEach(function (el) {
    var LANG = document.documentElement.lang || 'en-GB', min = el.dataset.min, max = el.dataset.max, maxP = +el.dataset.maxparty || 12;
    var party = 2, sel = min, seq = 0, jumped = false, view = new Date(min + 'T12:00:00'); view.setDate(1);
    var cal = el.querySelector('[data-cal]'), times = el.querySelector('[data-times]'), msg = el.querySelector('[data-msg]'), pn = el.querySelector('[data-pn]');
    function ymd(d) { return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); }
    function nice(hm) { var h = +hm.slice(0, 2), m = hm.slice(3, 5); if (LANG.slice(0, 2) !== 'en') { return hm.slice(0, 5); } return ((h % 12) || 12) + (m === '00' ? '' : ':' + m) + (h < 12 ? 'am' : 'pm'); }
    function drawCal() {
      var y = view.getFullYear(), mo = view.getMonth(), first = (new Date(y, mo, 1).getDay() + 6) % 7, days = new Date(y, mo + 1, 0).getDate();
      var h = '<header><button type="button" data-m="-1" aria-label="' + 'Previous month' + '"' + (ymd(new Date(y, mo, 0)) < min ? ' disabled' : '') + '>‹</button><b>' + view.toLocaleDateString(LANG, { month: 'long', year: 'numeric' }) + '</b><button type="button" data-m="1" aria-label="Next month"' + (ymd(new Date(y, mo + 1, 1)) > max ? ' disabled' : '') + '>›</button></header><div class="nb-days">';
      for (var w = 0; w < 7; w++) { h += '<span>' + new Date(2024, 0, 1 + w).toLocaleDateString(LANG, { weekday: 'short' }).slice(0, 2) + '</span>'; }
      for (var i = 0; i < first; i++) { h += '<i></i>'; }
      for (var d = 1; d <= days; d++) { var s = ymd(new Date(y, mo, d)); h += '<button type="button" data-d="' + s + '"' + (s < min || s > max ? ' disabled' : '') + (s === sel ? ' class="on"' : '') + '>' + d + '</button>'; }
      cal.innerHTML = h + '</div>';
    }
    function load() {
      var n = ++seq; times.innerHTML = ''; msg.textContent = 'Finding tables…';
      if (el.hasAttribute('data-preview')) { msg.textContent = 'Your free times show here.'; return; }
      fetch(el.dataset.slots + '?date=' + sel + '&party=' + party, { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
        if (n !== seq) { return; }
        var any = false;
        (d.slots || []).forEach(function (s) {
          var t = s.time.slice(0, 5), a;
          if (!s.ok) { return; } // Times that have gone aren't shown.
          any = true; a = document.createElement('a'); a.href = el.dataset.go + '?party=' + party + '&date=' + sel + '&time=' + t;
          a.textContent = nice(t); times.appendChild(a);
        });
        msg.textContent = d.message || (any ? '' : 'No times available.');
        if (!any && d.next) {
          if (!jumped) { jumped = true; pickDay(d.next); return; }
          var b = document.createElement('button'); b.type = 'button'; b.textContent = 'Next available: ' + new Date(d.next + 'T12:00:00').toLocaleDateString(LANG, { weekday: 'short', day: 'numeric', month: 'short' });
          b.onclick = function () { pickDay(d.next); }; msg.appendChild(document.createTextNode(' ')); msg.appendChild(b);
        }
        if (d.waitlist) { var wl = document.createElement('a'); wl.href = d.waitlist; wl.textContent = any ? 'Time you want is full? Join the waitlist' : 'Join the waitlist'; if (any) { msg.textContent = ''; } msg.appendChild(wl); }
      }).catch(function () { if (n === seq) { msg.textContent = 'Couldn’t load times. Please try again.'; } });
    }
    function pickDay(s) { sel = s; view = new Date(s + 'T12:00:00'); view.setDate(1); drawCal(); load(); }
    cal.addEventListener('click', function (e) {
      var m = e.target.closest('[data-m]'); if (m && !m.disabled) { view.setMonth(view.getMonth() + +m.dataset.m); drawCal(); return; }
      var d = e.target.closest('[data-d]'); if (d && !d.disabled) { jumped = true; pickDay(d.dataset.d); }
    });
    el.querySelectorAll('[data-p]').forEach(function (b) { b.addEventListener('click', function () { party = Math.max(1, Math.min(maxP, party + +b.dataset.p)); pn.textContent = party; load(); }); });
    drawCal(); load();
  });
});
</script>
@endonce
