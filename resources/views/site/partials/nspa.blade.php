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
        <b>{{ __($A['name']) }}</b><span>{{ __($A['eg']) }}</span>
      </a>
    @endforeach
  </div>
@else
  @if (count($spAreas) > 1)<div class="fm-tabs sp-jump">@foreach ($spAreas as $ak)<a href="#area-{{ $ak }}" class="sp-tab">{{ __(\App\Support\Leisure::area($r, $ak)['name']) }}</a>@endforeach</div>@endif
  @foreach ($spAreas as $ak)
    @php $A = \App\Support\Leisure::area($r, $ak); $svcs = $r->spaServices()->where('area', $ak)->where('active', true)->orderBy('sort')->orderBy('category')->orderBy('name')->get(); $spMore = $spCap && $svcs->count() > $spCap; if ($spCap) { $svcs = $svcs->take($spCap); } @endphp
    @continue($svcs->isEmpty())
    <div class="fm-sec" id="area-{{ $ak }}">
      @unless ($spCap)<h3>{{ __($A['name']) }}</h3>@endunless
      <div class="fm-grid">
        @foreach ($svcs as $sv)
          <article class="fm-item">
            <div>
              <div class="fm-top"><b>{{ $sv->name }}</b><em>{{ $sv->price_pence ? \App\Models\Booking::money((int) $sv->price_pence) : __('Free') }}</em></div>
              <p class="nstep-small">{{ $sv->duration_min }} {{ __('minutes') }}@if ($sv->category) · {{ $sv->category }}@endif</p>
              @if ($sv->description)<p>{{ \Illuminate\Support\Str::limit(strip_tags((string) $sv->description), 160) }}</p>@endif
              <div class="no-add"><button type="button" class="btn" data-spa="{{ json_encode(['id' => $sv->id, 'name' => $sv->name, 'mins' => (int) $sv->duration_min, 'price' => $sv->price_pence ? \App\Models\Booking::money((int) $sv->price_pence) . ($sv->per_person ? ' ' . __('each') : '') : __('Free'), 'max' => max(1, (int) $sv->max_people), 'area' => __($A['name'])]) }}">{{ __('Book') }}</button></div>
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
  <dialog class="sp-drawer" id="sp-drawer" data-slots="{{ $bsUrl(route('public.leisure.slots', $r)) }}" data-post="{{ $spPost }}" data-token="{{ csrf_token() }}">
    <header><button type="button" data-spclose aria-label="{{ __('Close') }}">✕</button><div><small data-sparea></small><b data-spname></b></div></header>
    <div class="sp-dbody">
      <p class="sp-meta" data-spmeta></p>
      <div class="sp-row">
        <label>{{ __('Day') }}<input type="date" data-spday min="{{ $spToday }}" value="{{ $spToday }}"></label>
        <label data-sppplbox>{{ __('People') }}<select data-sppeople></select></label>
      </div>
      <p class="sp-lbl">{{ __('Choose a time') }}</p>
      <p class="sp-msg" data-spmsg></p>
      <div class="sp-times" data-sptimes></div>
      <label class="sp-with" data-spwithbox hidden>{{ __('With') }}<select data-spwith></select></label>
      <p class="sp-err" data-sperr role="alert" hidden></p>
      <div class="sp-added" data-spadded hidden><b>✓ {{ __('Added to your booking') }}</b><span data-spaddedtxt></span>
        <div class="sp-btns"><button type="button" class="sp-ghost" data-spclose>{{ __('Add another treatment') }}</button><a class="sp-go" href="{{ $spPage }}?checkout=1">{{ __('Check out') }}</a></div></div>
    </div>
    <footer><span data-spchosen>{{ __('Choose a time') }}</span><button type="button" class="sp-go" data-spadd disabled>{{ __('Add to booking') }}</button></footer>
  </dialog>
  <a class="sp-bar" href="{{ $spPage }}?checkout=1" data-spbar @if (! $spBasket) hidden @endif><span><b data-spcount>{{ count($spBasket) }}</b> <span data-spword>{{ count($spBasket) === 1 ? __('treatment') : __('treatments') }}</span> · <span data-sptotal>{{ \App\Models\Booking::money(array_sum(array_column($spBasket, 'price'))) }}</span></span><strong>{{ __('Check out') }} →</strong></a>
  <script>
  (function () {
    var dl = document.getElementById('sp-drawer'); if (!dl || !dl.showModal) return;
    var q = function (s) { return dl.querySelector(s); }, svc = null, chosen = null, seq = 0, jumped = false;
    var LANG = document.documentElement.lang || 'en-GB';
    function load() {
      var n = ++seq, t = q('[data-sptimes]'); t.innerHTML = ''; chosen = null; q('[data-spadd]').disabled = true; q('[data-spwithbox]').hidden = true;
      q('[data-spchosen]').textContent = @json(__('Choose a time')); q('[data-spmsg]').textContent = @json(__('Finding times…'));
      fetch(dl.dataset.slots + '?service=' + svc.id + '&date=' + q('[data-spday]').value + '&people=' + q('[data-sppeople]').value, { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
        if (n !== seq) return;
        if (!(d.slots || []).length && d.next && !jumped) { var dy = q('[data-spday]'); dy.value = d.next; dy.dispatchEvent(new Event('change', { bubbles: true })); return; }
        q('[data-spmsg]').textContent = (d.slots || []).length ? '' : (d.message || @json(__('Nothing free that day.')));
        (d.slots || []).forEach(function (s) {
          var b = document.createElement('button'); b.type = 'button'; b.textContent = s.time;
          b.onclick = function () {
            chosen = s; t.querySelectorAll('button').forEach(function (x) { x.classList.toggle('on', x === b); });
            var st = s.staff || [], ws = q('[data-spwith]'); q('[data-spwithbox]').hidden = st.length < 2;
            ws.innerHTML = '<option value="">' + @json(__('Anyone free')) + '</option>' + st.map(function (x) { return '<option value="' + x.id + '">' + String(x.name).replace(/</g, '&lt;') + '</option>'; }).join('');
            q('[data-spchosen]').textContent = new Date(q('[data-spday]').value + 'T12:00:00').toLocaleDateString(LANG, { weekday: 'short', day: 'numeric', month: 'short' }) + ' · ' + s.time;
            q('[data-spadd]').disabled = !dl.dataset.post;
          };
          t.appendChild(b);
        });
      }).catch(function () { if (n === seq) q('[data-spmsg]').textContent = @json(__('Couldn’t load times. Please try again.')); });
    }
    document.addEventListener('click', function (e) {
      var o = e.target.closest('[data-spa]');
      if (o) {
        svc = JSON.parse(o.dataset.spa); jumped = false;
        q('[data-spname]').textContent = svc.name; q('[data-sparea]').textContent = svc.area; q('[data-spmeta]').textContent = svc.mins + ' ' + @json(__('minutes')) + ' · ' + svc.price;
        var pp = q('[data-sppeople]'); pp.innerHTML = ''; for (var i = 1; i <= svc.max; i++) { pp.innerHTML += '<option value="' + i + '">' + i + '</option>'; }
        q('[data-sppplbox]').hidden = svc.max < 2; q('[data-spadded]').hidden = true; q('[data-sperr]').hidden = true; dl.querySelector('footer').hidden = false;
        dl.showModal(); load(); return;
      }
      if (e.target.closest('[data-spclose]')) { dl.close(); return; }
      if (e.target === dl) { dl.close(); }
    });
    q('[data-spday]').addEventListener('change', function () { jumped = true; load(); });
    q('[data-sppeople]').addEventListener('change', load);
    q('[data-spadd]').addEventListener('click', function () {
      if (!chosen) return;
      var btn = this, err = q('[data-sperr]'); btn.disabled = true; err.hidden = true;
      var body = { spa_add: 1, service: svc.id, start: q('[data-spday]').value + ' ' + chosen.time, people: +q('[data-sppeople]').value };
      if (q('[data-spwith]').value) body.staff_id = +q('[data-spwith]').value;
      fetch(dl.dataset.post, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': dl.dataset.token, 'X-Requested-With': 'XMLHttpRequest' }, body: JSON.stringify(body) })
        .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
        .then(function (res) {
          if (res.ok && res.j.ok) {
            q('[data-spaddedtxt]').textContent = res.j.added; q('[data-spadded]').hidden = false; dl.querySelector('footer').hidden = true;
            var bar = document.querySelector('[data-spbar]'); bar.hidden = false; bar.querySelector('[data-spcount]').textContent = res.j.count;
            bar.querySelector('[data-spword]').textContent = res.j.count === 1 ? @json(__('treatment')) : @json(__('treatments')); bar.querySelector('[data-sptotal]').textContent = res.j.total;
            return;
          }
          err.textContent = (res.j.errors ? Object.values(res.j.errors)[0][0] : '') || res.j.message || @json(__('Something went wrong. Please try again.')); err.hidden = false; btn.disabled = false;
        }).catch(function () { err.textContent = @json(__('No connection. Please try again.')); err.hidden = false; btn.disabled = false; });
    });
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
.sp-tab { font-size: 14.5px; border: 1px solid var(--line); color: var(--ink); padding: 9px 18px; border-radius: 999px; text-decoration: none; }
.sp-tab:hover { background: var(--accent); color: var(--on-accent); border-color: var(--accent); }
</style>
@endonce
