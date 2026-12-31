{{-- The Modern table booking page: big photo, then who's coming, when, and a checkout. Uses the same booking script (book.js) as the other layouts. --}}
@php
  $hero = $D['photo'] ?: ($r->setting('stays_dining_photo') ? \Illuminate\Support\Facades\Storage::disk('public')->url($r->setting('stays_dining_photo')) : null);
  $ws = \App\Support\Region::weekStart($r);
  // Guests add allergies and needs in the notes box here, so the "Allergies and access" block isn't shown.
  $bodyBefore = collect($bodyBefore)->reject(fn ($b) => ($b['type'] ?? '') === 'info')->all();
  $after = collect($after ?? [])->reject(fn ($b) => ($b['type'] ?? '') === 'info')->all();
@endphp
@php $inline = $inline ?? false; @endphp
@if ($inline)
<style>
/* Across a section of a website: no header, photo or footer; guests, date and times side by side. */
html, body { background: transparent !important; }
.bm.bm-inline { background: transparent; min-height: 0; padding: 4px 2px; }
.bm-inline .bm-split { display: block; max-width: none; }
.bm-inline .bm-side { max-width: none; padding: 0; }
.bm-inline #bm-who { display: grid; grid-template-columns: minmax(160px, .55fr) minmax(340px, 1.45fr) minmax(0, 1.5fr); grid-template-rows: auto 1fr; gap: 0 44px; background: transparent; border: 0; border-radius: 0; padding: 0; margin: 0; align-items: start; }
.bm-inline #bm-who > .bm-q { display: none; }
.bm-inline #bm-who > .bm-row { grid-column: 1; grid-row: 1; border: 0; padding: 0; flex-direction: column; align-items: flex-start; gap: 12px; }
.bm-inline #bm-who > .bm-note { grid-column: 1; grid-row: 2; }
.bm-inline #bm-who > .bm-when { grid-column: 2; grid-row: 1 / span 2; border: 0; padding: 0; }
.bm-inline #bm-who > .bm-timebox { grid-column: 3; grid-row: 1 / span 2; }
.bm-inline .bm-label, .bm-inline .bm-row > span:first-child { text-transform: uppercase; letter-spacing: .1em; font-size: 12px; font-weight: 600; color: var(--ink-3); margin-top: 0; }
.bm-inline .bm-slots .slot { padding: 9px 14px; font-size: 14px; }
.bm-inline .bm-bar { margin-top: 18px; }
.bm-inline .bm-week, .bm-inline .bm-weekhead { display: none; }
.bm-inline .bm-monthpop { position: static; display: block; box-shadow: none; border: 0; padding: 0; margin: 0; width: auto; background: transparent; }
.bm-inline .bm-monthpop[hidden] { display: block; }
.bm-inline .bm-cal { padding: 0; box-shadow: none; border: 0; background: transparent; max-width: 380px; }
body:has(.bm-inline) .lang-pick, body:has(.bm-inline) .lp, body:has(.bm-inline) [data-lang-pick] { display: none !important; }
@media (max-width: 860px) { .bm-inline #bm-who { grid-template-columns: 1fr; gap: 20px; } .bm-inline #bm-who > * { grid-column: 1 !important; grid-row: auto !important; } }
</style>
@endif
<div class="bm bm-full {{ $embed ? 'embed' : '' }} {{ $inline ? 'bm-inline' : '' }}" style="{{ $vars }}">
  @if (trim((string) $r->setting('booking_notice')))<div class="rp-notice">{{ $r->setting('booking_notice') }}</div>@endif
  @unless ($inline)<header class="sh-top">@if ($D['logo'])<img src="{{ $D['logo'] }}" alt="{{ $r->name }}" class="bm-logo">@else<span class="sh-name">{{ $r->name }}</span>@endif</header>@endunless
  <div class="bm-wrap" data-party-start="{{ $startParty }}" data-time-start="{{ preg_match('/^\d{2}:\d{2}$/', (string) request('time')) ? request('time') : '' }}" data-book data-slots="{{ route('public.slots', $r) }}" data-post="{{ route('public.create', $r) }}" data-src="{{ $embed ? ($src ?? 'widget') : (request('src') === 'google' ? 'google' : 'online') }}" data-min="{{ $minDate }}" data-max="{{ $maxDate }}" data-weekstart="{{ $ws }}">
    @unless ($live)
      <p class="sh-msg" style="text-align:center;font-size:17px">{{ __('Online booking isn’t available right now.') }}@if ($r->phone) {{ __('Please call us on') }} <a href="tel:{{ preg_replace('/[^\d+]/', '', $r->phone) }}">{{ $r->phone }}</a>.@endif</p>
    @else
    <div class="bm-split" data-step="pick">
      @unless ($inline)<div class="sh-hero bm-hero">@include('public.partials.hero-media', ['fallback' => $hero])</div>@endunless
      <div class="bm-side">
        @unless ($inline)<div class="bm-progress" aria-hidden="true"><i class="on"></i><i></i></div>@endunless
        <h1 class="bm-big" @if ($inline) hidden @endif>{{ __('Reserve a table.') }} <span>{{ __('Pick a time, we’ll save you a seat.') }}</span></h1>

        <section class="bm-card" id="bm-who">
          <p class="bm-q"><b>{{ __('Reservation.') }}</b> <span>{{ __('Pick a time and party size.') }}</span></p>
          <div class="bm-row"><span>{{ __('Guests') }}</span>
            <span class="bm-step" data-party>
              <button type="button" data-n="{{ max(1, $startParty - 1) }}" aria-label="{{ __('One fewer') }}">−</button>
              <b data-partyshow>{{ $startParty }}</b>
              <button type="button" data-n="{{ min($maxParty, $startParty + 1) }}" aria-label="{{ __('One more') }}">+</button>
            </span>
          </div>
          <p class="muted bm-note">{{ __('More than :maxparty, or planning a party?', ['maxparty' => $maxParty]) }} <a href="{{ route('public.groups', $r) }}" @if ($embed) target="_blank" rel="noopener" @endif>{{ __('Send a group enquiry') }}</a></p>

          <div class="bm-when" id="bm-when">
            <input type="hidden" data-date value="{{ $startDate }}">
            <div class="bm-weekhead"><b data-weektitle></b><span><button type="button" class="bm-icon" data-wk="-1" aria-label="{{ __('Earlier week') }}">‹</button><button type="button" class="bm-icon" data-wk="1" aria-label="{{ __('Later week') }}">›</button><button type="button" class="bm-icon" data-monthbtn aria-label="{{ __('Show the whole month') }}" aria-expanded="false">@include('partials.icon', ['name' => 'calendar'])</button></span></div>
            <div class="bm-week" data-week></div>
            <div class="bm-monthpop" data-monthpop hidden><div class="bm-cal"><div class="scal-head"><button type="button" class="scal-nav" data-cm="-1" aria-label="{{ __('Earlier month') }}">‹</button><p class="scal-title" data-cmtitle></p><button type="button" class="scal-nav" data-cm="1" aria-label="{{ __('Later month') }}">›</button></div><div class="scal-grid" data-cmgrid></div></div></div>
          </div>

          <div class="bm-timebox" id="bm-time">
            <p class="bm-label">{{ __('Time') }}</p>
            <p class="muted" data-msg aria-live="polite"></p>
            <div class="slots bm-slots" data-times></div>
            @if ($r->setting('show_return_time') ?? true)<p class="bm-returnby" data-returnby hidden>@include('partials.icon', ['name' => 'clock']) {{ __('Your table needs to be returned by') }} <b></b></p>@endif
          </div>
        </section>

        <section class="bm-card bm-notescard" @if ($inline) hidden @endif>
          <label class="bm-q" for="bm-notes-early"><b>{{ __('Add any notes') }}</b> <span>{{ __('Allergies, dietary needs, an occasion, a high chair…') }}</span></label>
          <textarea id="bm-notes-early" rows="3" maxlength="1000" data-earlynotes></textarea>
        </section>
        <div class="bm-bar" data-reservebar hidden><span>{{ $r->name }}</span><button type="button" class="rp-reserve" data-reserve>{{ __('Reserve') }}</button></div>
        @unless ($inline)@foreach ($bodyBefore as $b)@include('public.partials.book-block', ['b' => $b, 'where' => 'body'])@endforeach @endunless
      </div>
    </div>

    <form data-step="details" hidden class="rp-wide">
      <div class="rp-checkhead"><button type="button" class="rp-backbtn" data-back aria-label="{{ __('Back') }}">‹</button><h1 class="rp-big">{{ __('Checkout.') }} <span>{{ __('Confirm your table') }}</span></h1></div>
      <div class="rp-check">
        <div class="rp-checkform">
          <h2 class="rp-num"><i>1.</i> {{ __('Your details') }}</h2>
          <label class="field"><span>{{ __('Email') }}</span><input name="email" type="email" required autocomplete="email" maxlength="190"></label>
          @if ($r->setting('ask_marketing'))<label class="switch rp-news"><input type="checkbox" name="marketing" value="1"> <span>{{ $r->marketingWording() }}</span></label>@endif
          <div class="grid-2">
            <label class="field"><span>{{ __('Name') }}</span><input name="name" required autocomplete="name" maxlength="120"></label>
            <label class="field"><span>{{ __('Mobile') }}</span><input name="phone" type="tel" required autocomplete="tel" maxlength="40"></label>
          </div>
          <h2 class="rp-num"><i>2.</i> {{ __('Your table') }}</h2>
          <details class="rp-notes"><summary>{{ __('Add notes') }} <small class="muted">{{ __('(allergies, dietary needs, occasion, high chair)') }}</small></summary><textarea name="notes" rows="3" maxlength="1000" aria-label="{{ __('Notes') }}"></textarea></details>
          <div class="hp"><label>{{ __('Leave empty') }} <input name="website" tabindex="-1" autocomplete="off"></label></div>
          @if ($r->takesOrderPayments())<div data-addr hidden>@include('site.partials.naddress', ['baStyle' => 'public', 'baReq' => false])</div>@endif
          <div class="notice notice-warn" data-deposit hidden></div>
          @if ($r->setting('policy'))<p class="muted" style="font-size:13.5px">{{ $r->setting('policy') }}@if ($r->termsUrl()) <a href="{{ $r->termsUrl() }}" target="_blank" rel="noopener">{{ __('Full booking terms') }}</a>@endif</p>@endif
          @if (trim((string) $r->setting('policy')) && $r->setting('policy_agree') !== 'never')
            <label class="check" data-agree data-agree-mode="{{ $r->setting('policy_agree') }}" @if ($r->setting('policy_agree') === 'deposit') hidden @endif><input type="checkbox" name="agree" value="1"> <span>{{ __('I agree to the booking policy above') }}</span></label>
          @endif
          <p class="notice notice-err" data-err hidden></p>
          <button class="rp-reserve" data-submit>{{ __('Confirm booking') }}</button>
          <p class="rp-agree">{{ __('Your details go to :name to manage your booking.', ['name' => $r->name]) }}@if ($r->privacyUrl()) <a href="{{ $r->privacyUrl() }}" target="_blank" rel="noopener">{{ __('Privacy notice') }}</a>@endif · <a href="{{ route('privacy') }}" target="_blank" rel="noopener">{{ __('BookSuite privacy') }}</a></p>
        </div>
        <aside class="rp-sum">
          <div class="rp-sumitem bm-sumitem">@if ($hero)<img src="{{ $hero }}" alt="">@endif<div><b>{{ $r->name }}</b><small data-chosen></small>@if ($r->address)<small>{{ collect([$r->address, $r->town])->filter()->implode(', ') }}</small>@endif</div></div>
        </aside>
      </div>
    </form>

    <div data-step="done" hidden class="done-big bm-done">
      <div class="tick">@include('partials.icon', ['name' => 'check', 'class' => 'big'])</div>
      <h2 data-done-title></h2>
      <p data-done-msg></p>
      <a class="btn btn-ghost" data-done-link href="#">{{ __('View or cancel your booking') }}</a>
    </div>
    @endunless
    @if ($after && ! $inline)<div class="bp-after bm-after">@foreach ($after as $b)@include('public.partials.book-block', ['b' => $b, 'where' => 'body'])@endforeach</div>@endif
  </div>
  @unless ($inline)@include('public.partials.legal-links')@endunless
  @unless ($inline)<p class="powered">{{ __('Bookings by') }} <a href="{{ config('booksuite.site_url') }}" target="_blank" rel="noopener">{{ __('BookSuite') }}</a></p>@endunless
</div>
@push('scripts')
<script>
/* Modern layout: the guests stepper, a month calendar for the date, and the pill bar. book.js does the booking itself. */
(function () {
  var root = document.querySelector('.bm [data-book]'); if (!root) { return; }
  var date = root.querySelector('[data-date]'), grid = root.querySelector('[data-cmgrid]'), title = root.querySelector('[data-cmtitle]');
  var min = root.dataset.min, max = root.dataset.max, ws = +root.dataset.weekstart || 0, maxParty = {{ $maxParty }};
  // Month and day names in the page's language.
  var LANG = document.documentElement.lang || 'en-GB', MONTHS = [], DAYS = [];
  for (var mi = 0; mi < 12; mi++) { MONTHS.push(new Date(Date.UTC(2021, mi, 1)).toLocaleDateString(LANG, { month: 'long', timeZone: 'UTC' })); }
  for (var di = 0; di < 7; di++) { DAYS.push(new Date(Date.UTC(2021, 0, 3 + di)).toLocaleDateString(LANG, { weekday: 'short', timeZone: 'UTC' }).replace('.', '').slice(0, 2)); }
  var pad = function (n) { return (n < 10 ? '0' : '') + n; };
  var shown = date.value.slice(0, 7);
  function label() {}
  function draw() {
    var y = +shown.slice(0, 4), m = +shown.slice(5, 7) - 1, first = new Date(Date.UTC(y, m, 1)), html = '';
    title.textContent = MONTHS[m] + ' ' + y;
    for (var w = 0; w < 7; w++) { html += '<span class="scal-wd">' + DAYS[(ws + w) % 7] + '</span>'; }
    for (var b = 0; b < (first.getUTCDay() - ws + 7) % 7; b++) { html += '<span></span>'; }
    var dim = new Date(Date.UTC(y, m + 1, 0)).getUTCDate();
    for (var d = 1; d <= dim; d++) {
      var s = y + '-' + pad(m + 1) + '-' + pad(d), off = s < min || s > max;
      html += '<button type="button" class="scal-d' + (off ? ' past' : '') + (s === date.value ? ' start' : '') + '" data-d="' + s + '"' + (off ? ' disabled' : '') + '><b>' + d + '</b></button>';
    }
    grid.innerHTML = html;
    root.querySelector('[data-cm="-1"]').disabled = shown <= min.slice(0, 7);
    root.querySelector('[data-cm="1"]').disabled = shown >= max.slice(0, 7);
  }
  // A week at a time, like a hotel's own booking page; the calendar button opens the whole month.
  var week = root.querySelector('[data-week]'), wtitle = root.querySelector('[data-weektitle]'), pop = root.querySelector('[data-monthpop]'), mbtn = root.querySelector('[data-monthbtn]');
  var DLONG = DAYS.map(function (x) { return x.toUpperCase(); });
  var iso = function (d) { return d.getUTCFullYear() + '-' + pad(d.getUTCMonth() + 1) + '-' + pad(d.getUTCDate()); };
  function startOf(s) { var d = new Date(s + 'T00:00:00Z'); d.setUTCDate(d.getUTCDate() - (d.getUTCDay() - ws + 7) % 7); return d; }
  var wk = startOf(date.value);
  function drawWeek() {
    var html = '', mid = new Date(wk); mid.setUTCDate(mid.getUTCDate() + 3);
    wtitle.textContent = MONTHS[mid.getUTCMonth()] + ' ' + mid.getUTCFullYear();
    for (var i = 0; i < 7; i++) {
      var d = new Date(wk); d.setUTCDate(d.getUTCDate() + i); var s = iso(d), off = s < min || s > max;
      html += '<button type="button" class="bm-day' + (s === date.value ? ' on' : '') + '" data-d="' + s + '"' + (off ? ' disabled' : '') + '><small>' + DLONG[d.getUTCDay()] + '</small><b>' + d.getUTCDate() + '</b></button>';
    }
    week.innerHTML = html;
    var prev = new Date(wk); prev.setUTCDate(prev.getUTCDate() - 1); var next = new Date(wk); next.setUTCDate(next.getUTCDate() + 7);
    root.querySelector('[data-wk="-1"]').disabled = iso(prev) < min;
    root.querySelector('[data-wk="1"]').disabled = iso(next) > max;
  }
  function pick(s) {
    date.value = s; wk = startOf(s); drawWeek(); draw(); label();
    date.dispatchEvent(new Event('change'));
  }
  window.bmPick = pick;
  week.addEventListener('click', function (e) { var b = e.target.closest('.bm-day'); if (b && !b.disabled) { window.bmPicked = true; pick(b.dataset.d); } });
  root.querySelectorAll('[data-wk]').forEach(function (b) { b.addEventListener('click', function () { wk.setUTCDate(wk.getUTCDate() + 7 * +b.dataset.wk); drawWeek(); }); });
  // Across a website section: the whole month always shows, in place of the week.
  var monthAlways = !!root.closest('.bm-inline');
  if (monthAlways) { pop.hidden = false; shown = date.value.slice(0, 7); draw(); }
  mbtn.addEventListener('click', function () { pop.hidden = !pop.hidden; mbtn.setAttribute('aria-expanded', String(!pop.hidden)); if (!pop.hidden) { shown = date.value.slice(0, 7); draw(); } });
  grid.addEventListener('click', function (e) {
    var b = e.target.closest('.scal-d'); if (!b || b.disabled) { return; }
    if (!monthAlways) { pop.hidden = true; mbtn.setAttribute('aria-expanded', 'false'); }
    window.bmPicked = true; pick(b.dataset.d);
  });
  // Notes typed on the first step go with the booking.
  var early = root.querySelector('[data-earlynotes]'), late = root.querySelector('textarea[name="notes"]');
  if (early && late) { early.addEventListener('input', function () { late.value = early.value; var dt = late.closest('details'); if (dt && early.value) { dt.open = true; } }); }
  root.querySelectorAll('[data-cm]').forEach(function (b) {
    b.addEventListener('click', function () { var y = +shown.slice(0, 4), m = +shown.slice(5, 7) - 1 + +b.dataset.cm; var d = new Date(Date.UTC(y, m, 1)); shown = d.getUTCFullYear() + '-' + pad(d.getUTCMonth() + 1); draw(); });
  });
  // Guests: book.js reads each button's data-n when clicked, so keep them one either side of the count.
  var step = root.querySelector('[data-party]'), btns = step.querySelectorAll('button'), show = step.querySelector('[data-partyshow]');
  btns.forEach(function (b) {
    b.addEventListener('click', function () {
      var n = +b.getAttribute('data-n');
      show.textContent = n;
      // After book.js has read data-n for this click.
      setTimeout(function () {
      btns[0].setAttribute('data-n', Math.max(1, n - 1)); btns[1].setAttribute('data-n', Math.min(maxParty, n + 1));
      btns[0].disabled = n <= 1; btns[1].disabled = n >= maxParty;
      }, 0);
    });
  });
  btns[0].disabled = +show.textContent <= 1; btns[1].disabled = +show.textContent >= maxParty;
  drawWeek(); draw(); label();
})();
</script>
@endpush
