{{--
  Spa and leisure on the website itself: each area (spa, salon, wellness, golf…) with its treatments or sessions,
  how long and how much. "Book" opens a side panel to choose a day, a time and who with, then "Add to booking";
  several can be added, then "Check out" books them all on the site's own next page.
--}}
@php
  $spOff = (array) ($r->setting('leisure_offline') ?: []);
  $spAreas = $r->allows('leisure') ? array_values(array_filter(\App\Support\Leisure::enabled($r), fn ($k) => ! in_array($k, $spOff, true))) : [];
  $spPage = $bookingUrl('spa') ?? '#';
  $spLimit = $limit ?? null;
  // One area only (a hair salon): its services as a list, not a single area card; the limit caps how many show.
  $spCap = $spLimit && count($spAreas) === 1 ? $spLimit : null;
  // The Wellness template is a beauty centre, so its salon area reads as beauty and spa rather than hair.
  $spLabel = fn ($A) => (($site['template'] ?? '') === 'wellness' && $A['key'] === 'salon') ? 'Beauty & spa' : $A['name'];
  if ($spCap) { $spLimit = null; }
  $spPhotos = (array) ($r->setting('leisure_photos') ?: []);
@endphp
@if ($spLimit)
  {{-- On the home page: one card per area. --}}
  <div class="sp-areas">
    @foreach (array_slice($spAreas, 0, $spLimit) as $ak)
      @php $A = \App\Support\Leisure::area($r, $ak); $ap = $spPhotos[$ak] ?? null; @endphp
      <a class="sp-area" href="{{ $spPage }}#area-{{ $ak }}">
        @if ($ap)<img src="{{ \App\Support\SiteBuilder::photoUrl($ap) }}" alt="" loading="lazy">@endif
        <b>{{ __($spLabel($A)) }}</b><span>{{ __($A['eg']) }}</span>
      </a>
    @endforeach
  </div>
@else
  @if (count($spAreas) > 1)<div class="fm-tabs sp-jump">@foreach ($spAreas as $ak)<a href="#area-{{ $ak }}" class="sp-tab">{{ __($spLabel(\App\Support\Leisure::area($r, $ak))) }}</a>@endforeach</div>@endif
  @php $spPkgIds = $spAreas ? \App\Support\SiteBuilder::spaPackages($r)->whereIn('area', $spAreas)->pluck('id')->all() : []; @endphp
  @if ($spPkgIds && ! $spCap)
    <div class="fm-sec sp-pkgs" id="packages"><h3>{{ __('Packages') }}</h3>@include('site.partials.nspapkg', ['limit' => null])</div>
  @endif
  @foreach ($spAreas as $ak)
    @php $A = \App\Support\Leisure::area($r, $ak); $svcs = $r->spaServices()->whereNotIn('id', $spPkgIds)->where('area', $ak)->where('active', true)->orderBy('sort')->orderBy('category')->orderBy('name')->get(); $spMore = $spCap && $svcs->count() > $spCap; if ($spCap) { $svcs = $svcs->take($spCap); } @endphp
    @continue($svcs->isEmpty())
    <div class="fm-sec" id="area-{{ $ak }}">
      @unless ($spCap)<h3>{{ __($spLabel($A)) }}</h3>@endunless
      <div class="fm-grid">
        @foreach ($svcs as $sv)
          <article class="fm-item{{ $sv->photo ? ' has-pic' : '' }}">
            @if ($sv->photo)<img class="fm-svpic" src="{{ \App\Support\SiteBuilder::photoUrl($sv->photo) }}" alt="" loading="lazy">@endif
            <div>
              <div class="fm-top"><b>{{ $sv->name }}</b><em>{{ $sv->price_pence ? \App\Models\Booking::money((int) $sv->price_pence) : __('Free') }}</em></div>
              <p class="nstep-small">{{ $sv->duration_min }} {{ __('minutes') }}@if ($sv->category) · {{ $sv->category }}@endif</p>
              @if ($sv->description)<p>{{ \Illuminate\Support\Str::limit(strip_tags((string) $sv->description), 160) }}</p>@endif
              <div class="no-add"><button type="button" class="btn" data-spa="{{ json_encode(['id' => $sv->id, 'name' => $sv->name, 'mins' => (int) $sv->duration_min, 'pence' => (int) $sv->price_pence, 'price' => $sv->price_pence ? \App\Models\Booking::money((int) $sv->price_pence) : __('Free')]) }}">{{ __('Add') }}</button></div>
            </div>
          </article>
        @endforeach
      </div>
      @if ($spMore)<p style="margin-top:18px"><a class="btn line" href="{{ $spPage }}">{{ __('See all services') }}</a></p>@endif
    </div>
  @endforeach
  @if (! $spAreas)<p class="lead">{{ __('Nothing to book online just now.') }}</p>@endif
  @php
    $spBasket = $spAreas ? app(\App\Http\Controllers\Public\LeisureController::class)->basket($r) : [];
    $spPost = $demo ? route('site.template', [$demo, \App\Support\SiteBuilder::bookingSlug('spa')]) : ($preview ? '' : $spPage);
    $spToday = $r->wallNow()->format('Y-m-d');
  @endphp
  @php
    // Stylists or therapists guests can ask for (anyone on the diary for these areas).
    $spStaff = $r->spaResources()->where('kind', 'staff')->where('active', true)->whereIn('area', $spAreas)->orderBy('sort')->get(['id', 'name']);
  @endphp
  {{-- Choose services first (Add), then one time for them all, one after another, and who with. --}}
  <a class="sp-bar sp-pickbar" href="#" data-pickbar hidden><span><b data-pcount>0</b> <span data-pword>{{ __('services') }}</span> · <span data-ptotal></span> · <span data-pmins></span></span><strong>{{ __('Choose a time') }} →</strong></a>
  <dialog class="sp-drawer" id="sp-drawer" data-chain="{{ $bsUrl(route('public.leisure.chain', $r)) }}" data-post="{{ $spPost }}" data-token="{{ csrf_token() }}" data-checkout="{{ $spPage }}?checkout=1" data-key="bs-spa-pick-{{ $r->id }}">
    <header><button type="button" data-spclose aria-label="{{ __('Close') }}">✕</button><div><small>{{ __('Your appointment') }}</small><b>{{ __('Choose a time') }}</b></div></header>
    <div class="sp-dbody">
      <div class="sp-picked" data-picked></div>
      <div class="sp-row">
        <label>{{ __('Day') }}<input type="date" data-spday min="{{ $spToday }}" value="{{ $spToday }}"></label>
        @if ($spStaff->count() > 1)<label>{{ __('With') }}<select data-spwith><option value="">{{ __('Anyone') }}</option>@foreach ($spStaff as $st)<option value="{{ $st->id }}">{{ $st->name }}</option>@endforeach</select></label>@endif
      </div>
      <p class="sp-lbl">{{ __('Start time') }}</p>
      <p class="sp-msg" data-spmsg></p>
      <div class="sp-times" data-sptimes></div>
      <div class="sp-plan" data-plan hidden></div>
      <p class="sp-err" data-sperr role="alert" hidden></p>
    </div>
    <footer><span data-spchosen>{{ __('Choose a time') }}</span><button type="button" class="sp-go" data-spadd disabled>{{ __('Book these') }}</button></footer>
  </dialog>
  <a class="sp-bar" href="{{ $spPage }}?checkout=1" data-spbar @if (! $spBasket) hidden @endif><span><b data-spcount>{{ count($spBasket) }}</b> {{ count($spBasket) === 1 ? __('appointment waiting') : __('appointments waiting') }} · {{ \App\Models\Booking::money(array_sum(array_column($spBasket, 'price'))) }}</span><strong>{{ __('Check out') }} →</strong></a>
  <script>
  (function () {
    var dl = document.getElementById('sp-drawer'); if (!dl || !dl.showModal) return;
    var q = function (s) { return dl.querySelector(s); }, picks = [], chosen = null, seq = 0, jumped = false, LANG = document.documentElement.lang || 'en-GB';
    try { picks = JSON.parse(sessionStorage.getItem(dl.dataset.key) || '[]'); } catch (e) {} if (!Array.isArray(picks)) picks = [];
    function save() { try { sessionStorage.setItem(dl.dataset.key, JSON.stringify(picks)); } catch (e) {} }
    function money(p) { return '£' + (p / 100).toFixed(2).replace(/\.00$/, ''); }
    function mins(m) { var h = Math.floor(m / 60), r = m % 60; return (h ? h + 'h ' : '') + (r ? r + 'm' : '').trim() || '0m'; }
    function refresh() {
      document.querySelectorAll('[data-spa]').forEach(function (b) { var it = JSON.parse(b.dataset.spa), on = picks.some(function (p) { return p.id === it.id; }); b.textContent = on ? @json(__('Added ✓')) : (b.dataset.spalabel || @json(__('Add'))); b.classList.toggle('sp-on', on); });
      var bar = document.querySelector('[data-pickbar]'), n = picks.length, tot = 0, m = 0; picks.forEach(function (p) { tot += p.pence; m += p.mins; });
      bar.hidden = n === 0; bar.querySelector('[data-pcount]').textContent = n; bar.querySelector('[data-pword]').textContent = n === 1 ? @json(__('service')) : @json(__('services'));
      bar.querySelector('[data-ptotal]').textContent = money(tot); bar.querySelector('[data-pmins]').textContent = mins(m);
      var basket = document.querySelector('[data-spbar]'); if (basket && n) basket.hidden = true;
      q('[data-picked]').innerHTML = picks.map(function (p, i) { return '<div class="sp-pick"><span><b>' + p.name.replace(/</g, '&lt;') + '</b><small>' + p.mins + ' ' + @json(__('min')) + ' · ' + p.price + '</small></span><button type="button" data-unpick="' + i + '" aria-label="' + @json(__('Remove')) + '">✕</button></div>'; }).join('');
    }
    function load() {
      var n = ++seq, t = q('[data-sptimes]'); t.innerHTML = ''; chosen = null; q('[data-spadd]').disabled = true; q('[data-plan]').hidden = true;
      q('[data-spchosen]').textContent = @json(__('Choose a time'));
      if (!picks.length) { q('[data-spmsg]').textContent = @json(__('Add a service first.')); return; }
      q('[data-spmsg]').textContent = @json(__('Finding times…'));
      var w = q('[data-spwith]'), url = dl.dataset.chain + '?date=' + q('[data-spday]').value + (w && w.value ? '&staff=' + w.value : '') + picks.map(function (p) { return '&services[]=' + p.id; }).join('');
      fetch(url, { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
        if (n !== seq) return;
        if (!(d.times || []).length && d.next && !jumped) { jumped = true; var dy = q('[data-spday]'); dy.value = d.next; dy.dispatchEvent(new Event('change', { bubbles: true })); return; }
        q('[data-spmsg]').textContent = (d.times || []).length ? (picks.length > 1 ? @json(__('Your services follow one after another.')) : '') : @json(__('Nothing free that day for all of these. Try another day.'));
        (d.times || []).forEach(function (s) {
          var b = document.createElement('button'); b.type = 'button'; b.textContent = s.time;
          b.onclick = function () {
            chosen = s; t.querySelectorAll('button').forEach(function (x) { x.classList.toggle('on', x === b); });
            var pl = q('[data-plan]'); pl.hidden = false;
            pl.innerHTML = s.steps.map(function (st) { return '<p><b>' + st.time + '</b> ' + st.name.replace(/</g, '&lt;') + (st.with ? ' · ' + @json(__('with')) + ' ' + String(st.with).replace(/</g, '&lt;') : '') + '</p>'; }).join('') + '<p class="sp-msg">' + @json(__('Finishing about')) + ' ' + s.ends + '</p>';
            q('[data-spchosen]').textContent = new Date(q('[data-spday]').value + 'T12:00:00').toLocaleDateString(LANG, { weekday: 'short', day: 'numeric', month: 'short' }) + ' · ' + s.time;
            q('[data-spadd]').disabled = !dl.dataset.post;
          };
          t.appendChild(b);
        });
      }).catch(function () { if (n === seq) q('[data-spmsg]').textContent = @json(__('Couldn’t load times. Please try again.')); });
    }
    // A package's "Book now": pick it (keeping anything already picked) and go straight to choosing a time.
    function pick(it) { if (!picks.some(function (p) { return p.id === it.id; }) && picks.length < 8) { picks.push(it); } save(); refresh(); jumped = false; q('[data-sperr]').hidden = true; dl.showModal(); load(); }
    document.addEventListener('click', function (e) {
      var a = e.target.closest('[data-spa]');
      if (a && a.hasAttribute('data-spago')) { e.preventDefault(); pick(JSON.parse(a.dataset.spa)); return; }
      if (a) { var it = JSON.parse(a.dataset.spa), at = picks.findIndex(function (p) { return p.id === it.id; }); if (at > -1) { picks.splice(at, 1); } else if (picks.length < 8) { picks.push(it); } save(); refresh(); return; }
      if (e.target.closest('[data-pickbar]')) { e.preventDefault(); jumped = false; q('[data-sperr]').hidden = true; dl.showModal(); load(); return; }
      var u = e.target.closest('[data-unpick]'); if (u) { picks.splice(+u.dataset.unpick, 1); save(); refresh(); if (!picks.length) { dl.close(); } else { load(); } return; }
      if (e.target.closest('[data-spclose]') || e.target === dl) { dl.close(); }
    });
    q('[data-spday]').addEventListener('change', function () { jumped = true; load(); });
    var ws = q('[data-spwith]'); if (ws) ws.addEventListener('change', load);
    q('[data-spadd]').addEventListener('click', function () {
      if (!chosen) return;
      var btn = this, err = q('[data-sperr]'); btn.disabled = true; err.hidden = true;
      var body = { spa_add_many: 1, steps: chosen.steps.map(function (st) { return { service: st.service, start: st.start, staff_id: st.staff_id }; }) };
      fetch(dl.dataset.post, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': dl.dataset.token, 'X-Requested-With': 'XMLHttpRequest' }, body: JSON.stringify(body) })
        .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
        .then(function (res) {
          if (res.ok && res.j.ok) { picks = []; save(); location.href = dl.dataset.checkout; return; }
          err.textContent = (res.j.errors ? Object.values(res.j.errors)[0][0] : '') || res.j.message || @json(__('Something went wrong. Please try again.')); err.hidden = false; btn.disabled = false; load();
        }).catch(function () { err.textContent = @json(__('No connection. Please try again.')); err.hidden = false; btn.disabled = false; });
    });
    refresh();
    // Arrived from a package's "Book now" on another page (?pick=id): pick it and open the time chooser.
    try {
      var pu = new URL(location.href), pid = +pu.searchParams.get('pick');
      if (pid) {
        var pb = Array.prototype.find.call(document.querySelectorAll('[data-spa]'), function (b) { return JSON.parse(b.dataset.spa).id === pid; });
        pu.searchParams.delete('pick'); history.replaceState(null, '', pu.pathname + pu.search + pu.hash);
        if (pb) { pick(JSON.parse(pb.dataset.spa)); }
      }
    } catch (e) {}
  })();
  </script>
@endif
@once
<style>
.sp-areas { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 18px; }
.sp-area { display: flex; flex-direction: column; gap: 6px; padding: 0 0 18px; background: var(--surface); border-radius: min(var(--r), 14px); overflow: hidden; text-decoration: none; color: var(--ink); }
.sp-area img { width: 100%; aspect-ratio: 4 / 3; object-fit: cover; margin-bottom: 8px; }
.sp-area b, .sp-area span, .sp-area small { padding: 0 18px; }
.sp-area:not(:has(img)) { padding-top: 18px; }
.sp-area b { font-family: var(--head); font-size: 21px; font-weight: 500; }
.sp-area span { color: var(--muted); font-size: 14.5px; line-height: 1.5; }
.sp-area small { color: var(--accent); font-weight: 600; font-size: 13px; text-transform: uppercase; letter-spacing: .06em; }
.sp-jump { margin-bottom: 4px; }
.sp-drawer { position: fixed; inset: 0 0 0 auto; margin: 0; height: 100%; max-height: 100%; width: min(440px, 100%); max-width: 100%; padding: 0; border: 0; background: var(--bg, #faf8f4); color: var(--ink); display: none; flex-direction: column; box-shadow: -10px 0 30px rgba(0,0,0,.15); }
.sp-drawer[open] { display: flex; } .sp-drawer::backdrop { background: rgba(20,20,20,.45); }
.sp-drawer header { display: flex; gap: 14px; align-items: center; padding: 16px 20px; border-bottom: 1px solid var(--line); background: var(--surface); }
.sp-drawer header button { background: none; border: 0; font-size: 20px; cursor: pointer; color: inherit; }
.sp-drawer header small { display: block; font-size: 12.5px; color: var(--muted); } .sp-drawer header b { font-family: var(--head); font-size: 20px; font-weight: 500; }
.sp-dbody { flex: 1; overflow: auto; padding: 20px 22px; display: grid; gap: 12px; align-content: start; }
.sp-meta { margin: 0; color: var(--muted); }
.sp-row { display: grid; grid-template-columns: 1fr 110px; gap: 10px; }
.sp-row label, .sp-with { display: grid; gap: 4px; font-size: 13px; color: var(--muted); }
.sp-row input, .sp-row select, .sp-with select { padding: 10px 12px; border: 1px solid var(--line); border-radius: min(var(--r), 10px); background: var(--surface); font: inherit; color: var(--ink); }
.sp-lbl { margin: 6px 0 0; font-weight: 600; } .sp-msg { margin: 0; color: var(--muted); font-size: 14px; }
.sp-times { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; }
.sp-times button { padding: 10px 4px; border: 1px solid var(--line); border-radius: min(var(--r), 10px); background: var(--surface); font: inherit; cursor: pointer; color: var(--ink); }
.sp-times button.on { background: var(--accent); color: var(--on-accent); border-color: var(--accent); }
.sp-err { margin: 0; color: #8e2b2b; }
.sp-added { display: grid; gap: 6px; padding: 14px; border-radius: min(var(--r), 12px); background: var(--surface); border: 1px solid var(--line); }
.sp-btns { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 6px; }
.sp-drawer footer { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 14px 20px; border-top: 1px solid var(--line); background: var(--surface); }
.sp-go { display: inline-block; border: 0; background: var(--accent); color: var(--on-accent); padding: 11px 20px; border-radius: var(--btn-r, 999px); font: inherit; font-weight: 600; cursor: pointer; text-decoration: none; }
.sp-go:disabled { opacity: .45; cursor: default; }
.sp-ghost { border: 1px solid var(--line); background: none; color: inherit; padding: 10px 16px; border-radius: var(--btn-r, 999px); font: inherit; cursor: pointer; }
.sp-bar { position: fixed; left: 50%; transform: translateX(-50%); bottom: 18px; z-index: 50; display: flex; gap: 22px; align-items: center; padding: 13px 22px; border-radius: 999px; background: var(--accent); color: var(--on-accent); text-decoration: none; box-shadow: 0 8px 24px rgba(0,0,0,.18); }
.sp-bar[hidden] { display: none; }
.no-add .btn.sp-on { background: var(--accent); color: var(--on-accent); border-color: var(--accent); }
.sp-picked { display: grid; gap: 8px; }
.sp-pick { display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 10px 12px; border: 1px solid var(--line); background: var(--surface); border-radius: min(var(--r), 10px); }
.sp-pick b { display: block; font-weight: 600; } .sp-pick small { color: var(--muted); }
.sp-pick button { background: none; border: 0; font-size: 16px; cursor: pointer; color: var(--muted); }
.sp-plan { display: grid; gap: 4px; padding: 12px 14px; border-radius: min(var(--r), 10px); background: var(--surface); border: 1px solid var(--line); } .sp-plan p { margin: 0; }
.sp-tab { font-size: 14.5px; border: 1px solid var(--line); color: var(--ink); padding: 9px 18px; border-radius: 999px; text-decoration: none; }
.sp-tab:hover { background: var(--accent); color: var(--on-accent); border-color: var(--accent); }
</style>
@endonce
