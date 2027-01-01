{{--
  Site search (in the header beside the heart, on sites with a shop): the magnifier opens a panel the full width of the header with a search
  box. Results show as you type: products (photo, price), classes and events (the next date), and the site's pages.
  Enter searches the shop (?q=). Everything to search is listed here, so it's instant and needs nothing from the server.
  Needs $r, $bookingUrl, $navPages, $pageHref.
--}}
@php
  $sxShop = \App\Support\SiteBuilder::has($r, 'shop') ? $r->shops()->where('visible', true)->orderBy('id')->first() : null;
  $sxShopUrl = $sxShop ? $bookingUrl('shop') : null;
  $sxMoney = fn ($p) => preg_replace('/\.00$/', '', \App\Models\Booking::money((int) $p));
  $sxItems = [];
  if ($sxShop && $sxShopUrl) {
      foreach (app(\App\Services\Orders::class)->shop($r, $sxShop)->flatMap(fn ($m) => $m->sections)->flatMap(fn ($sec) => $sec->items->map(fn ($i) => [$i, $sec->name])) as [$i, $cat]) {
          if (! $i->available || isset($sxItems['p' . $i->id])) { continue; }
          $sxItems['p' . $i->id] = ['k' => 'p', 't' => $i->name, 'c' => $cat, 'd' => $sxMoney($i->price_pence), 'i' => $i->photo ? $i->photoUrl() : null, 'u' => $sxShopUrl . '?item=' . $i->id];
          if (count($sxItems) >= 400) { break; }
      }
  }
  if ($r->allows('events')) {
      foreach ($r->events()->where('published', true)->where('starts_at', '>', $r->wallNow())->orderBy('starts_at')->limit(300)->get()->unique('title')->take(40) as $ev) {
          $sxItems['e' . $ev->id] = ['k' => 'e', 't' => $ev->title, 'c' => '', 'd' => __('Next: :v1', ['v1' => $ev->starts_at->translatedFormat('D j M, H:i')]), 'i' => $ev->photo ? \App\Support\SiteBuilder::photoUrl($ev->photo) : null, 'u' => route('public.event', [$r, $ev])];
      }
  }
  foreach ($navPages as $np) {
      $sxItems['g' . md5($np['title'])] = ['k' => 'g', 't' => $np['title'], 'c' => '', 'd' => '', 'i' => null, 'u' => $pageHref($np)];
  }
  $sxItems = array_values($sxItems);
@endphp
<button type="button" class="hb-search" data-sxopen aria-label="{{ __('Search') }}" aria-expanded="false" aria-controls="sxpanel"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.5 15.5 20 20"/></svg></button>
<div class="sx" id="sxpanel" data-sx hidden>
  <div class="sx-in">
    <form class="sx-form" role="search" @if ($sxShopUrl) action="{{ $sxShopUrl }}" method="get" @else onsubmit="return false" @endif>
      <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.5 15.5 20 20"/></svg>
      <input type="search" name="q" data-sxq autocomplete="off" placeholder="{{ $sxShopUrl ? __('Search products, classes and pages') : __('Search the site') }}" aria-label="{{ __('Search') }}">
      <button type="button" class="sx-x" data-sxclose aria-label="{{ __('Close search') }}">✕</button>
    </form>
    <div class="sx-res" data-sxres aria-live="polite"></div>
  </div>
</div>
<script type="application/json" data-sxdata>@json($sxItems)</script>
<style>
.hb-search { background: none; border: 0; color: inherit; padding: 8px; cursor: pointer; display: inline-flex; border-radius: 999px; }
.hb-search:hover, .hb-search[aria-expanded="true"] { background: var(--line); }
.hb-search svg, .sx-form > svg { width: 21px; height: 21px; fill: none; stroke: currentColor; stroke-width: 1.7; stroke-linecap: round; }
.sx { position: fixed; left: 0; right: 0; top: 70px; z-index: 60; background: var(--bg); color: var(--ink); border-top: 1px solid var(--line); border-bottom: 1px solid var(--line); box-shadow: 0 18px 40px rgba(0, 0, 0, .12); }
.sx[hidden] { display: none; }
.sx-in { width: min(1100px, 100% - 40px); margin: 0 auto; padding: 22px 0 26px; }
.sx-form { display: flex; align-items: center; gap: 12px; border-bottom: 2px solid var(--ink); padding-bottom: 10px; }
.sx-form input { flex: 1; border: 0; background: none; color: var(--ink); font: inherit; font-size: clamp(20px, 2.2vw, 26px); outline: none; min-width: 0; }
.sx-form input::-webkit-search-cancel-button { display: none; }
.sx-x { background: none; border: 0; font-size: 20px; cursor: pointer; color: var(--muted); }
.sx-res { margin-top: 18px; max-height: min(60vh, 520px); overflow: auto; }
.sx-res h3 { font-family: var(--body); font-size: 12px; text-transform: uppercase; letter-spacing: .12em; color: var(--muted); margin: 14px 0 8px; font-weight: 600; }
.sx-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 8px 18px; }
.sx-row { display: flex; align-items: center; gap: 12px; padding: 8px; text-decoration: none; color: var(--ink); border-radius: 6px; }
.sx-row:hover, .sx-row:focus { background: var(--surface); outline: none; }
.sx-row img, .sx-row i { width: 52px; height: 52px; object-fit: cover; background: var(--surface); flex: none; }
.sx-row span { display: grid; gap: 2px; min-width: 0; } .sx-row b { font-weight: 500; line-height: 1.3; }
.sx-row small { color: var(--muted); }
.sx-row mark { background: none; color: var(--accent); font-weight: 700; }
.sx-pages { display: flex; flex-wrap: wrap; gap: 8px; } .sx-pages a { border: 1px solid var(--line); padding: 7px 14px; border-radius: 999px; text-decoration: none; color: var(--ink); font-size: 14px; }
.sx-pages a:hover { border-color: var(--ink); }
.sx-none { color: var(--muted); }
.sx-all { display: inline-block; margin-top: 14px; font-weight: 600; color: var(--accent); }
@media (max-width: 760px) { .sx-res { max-height: 70vh; } }
</style>
<script>
(function () {
  var box = document.querySelector('[data-sx]'), open = document.querySelector('[data-sxopen]'); if (!box || !open) return;
  var q = box.querySelector('[data-sxq]'), res = box.querySelector('[data-sxres]'), data = [];
  try { data = JSON.parse(document.querySelector('[data-sxdata]').textContent || '[]'); } catch (e) {}
  var shop = @json($sxShopUrl);
  var words = { p: @json(__('Products')), e: @json(__('Classes and events')), g: @json(__('Pages')), none: @json(__('Nothing found. Try another word.')), all: @json(__('See all results in the shop')) };
  var esc = function (s) { return String(s || '').replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
  // Full width, just under the header, whatever the template's header is inside.
  var head = open.closest('header') || document.querySelector('header');
  function place() { if (head) box.style.top = Math.max(0, head.getBoundingClientRect().bottom) + 'px'; }
  window.addEventListener('scroll', function () { if (!box.hidden) place(); }, { passive: true });
  window.addEventListener('resize', function () { if (!box.hidden) place(); });
  function show(on) { if (on) place(); box.hidden = !on; open.setAttribute('aria-expanded', on ? 'true' : 'false'); if (on) { setTimeout(function () { q.focus(); }, 10); draw(); } }
  function hl(t, terms) { var out = esc(t); terms.forEach(function (w) { if (w) out = out.replace(new RegExp('(' + w.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'ig'), '<mark>$1</mark>'); }); return out; }
  function draw() {
    var v = q.value.trim().toLowerCase(), terms = v.split(/\s+/).filter(Boolean);
    var pool = terms.length ? data.filter(function (d) { var hay = (d.t + ' ' + d.c).toLowerCase(); return terms.every(function (w) { return hay.indexOf(w) > -1; }); }) : data.filter(function (d) { return d.k === 'p' && d.i; }).slice(0, 8).concat(data.filter(function (d) { return d.k === 'g'; }));
    var by = { p: [], e: [], g: [] }; pool.forEach(function (d) { by[d.k].push(d); });
    var html = '';
    [['p', 8], ['e', 4]].forEach(function (s) {
      var list = by[s[0]].slice(0, s[1]); if (!list.length) return;
      html += '<h3>' + words[s[0]] + '</h3><div class="sx-grid">' + list.map(function (d) {
        return '<a class="sx-row" href="' + esc(d.u) + '">' + (d.i ? '<img src="' + esc(d.i) + '" alt="" loading="lazy">' : '<i></i>') + '<span><b>' + hl(d.t, terms) + '</b><small>' + esc([d.c, d.d].filter(Boolean).join(' · ')) + '</small></span></a>';
      }).join('') + '</div>';
    });
    if (by.g.length) html += '<h3>' + words.g + '</h3><div class="sx-pages">' + by.g.slice(0, 10).map(function (d) { return '<a href="' + esc(d.u) + '">' + hl(d.t, terms) + '</a>'; }).join('') + '</div>';
    if (!html) html = '<p class="sx-none">' + words.none + '</p>';
    if (terms.length && shop && by.p.length > 8) html += '<a class="sx-all" href="' + esc(shop) + '?q=' + encodeURIComponent(q.value.trim()) + '">' + words.all + ' (' + by.p.length + ') →</a>';
    res.innerHTML = html;
  }
  open.addEventListener('click', function (e) { e.stopPropagation(); show(box.hidden); });
  box.querySelector('[data-sxclose]').addEventListener('click', function () { show(false); });
  q.addEventListener('input', draw);
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !box.hidden) { show(false); open.focus(); } });
  document.addEventListener('click', function (e) { if (!box.hidden && !box.contains(e.target) && !open.contains(e.target)) show(false); });
})();
</script>
