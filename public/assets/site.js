/* BookSuite marketing site: menus, reveals, words lighting up, the sideways module track, tabs, counters. */
(function () {
  'use strict';
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var $ = function (s, el) { return (el || document).querySelector(s); };
  var $$ = function (s, el) { return Array.prototype.slice.call((el || document).querySelectorAll(s)); };

  // Header: a line once you scroll; dropdowns; the phone menu.
  var head = $('[data-s2head]'), burger = $('[data-s2menu]'), panel = $('[data-s2panel]');
  var darkTop = $('[data-darktop]') || $('.s2-phero.has-bg');
  if (darkTop && !document.body.classList.contains('s2-darkhero')) { document.body.classList.add('s2-darkhero'); }
  function onScrollHead() {
    if (!head) { return; }
    head.classList.toggle('scrolled', window.scrollY > 10);
    if (darkTop) { head.classList.toggle('on-dark', darkTop.getBoundingClientRect().bottom > head.offsetHeight ); }
  }
  $$('[data-s2drop]').forEach(function (b) {
    var drop = b.parentNode, t;
    function open(v) { drop.classList.toggle('open', v); b.setAttribute('aria-expanded', v ? 'true' : 'false'); }
    b.addEventListener('click', function (e) { e.stopPropagation(); var v = !drop.classList.contains('open'); $$('.s2-drop.open').forEach(function (d) { d.classList.remove('open'); }); open(v); });
    drop.addEventListener('mouseenter', function () { if (window.matchMedia('(hover: hover)').matches) { clearTimeout(t); open(true); } });
    drop.addEventListener('mouseleave', function () { if (window.matchMedia('(hover: hover)').matches) { t = setTimeout(function () { open(false); }, 150); } });
  });
  document.addEventListener('click', function (e) { if (!e.target.closest('.s2-drop')) { $$('.s2-drop.open').forEach(function (d) { d.classList.remove('open'); d.querySelector('[data-s2drop]').setAttribute('aria-expanded', 'false'); }); } });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { $$('.s2-drop.open').forEach(function (d) { d.classList.remove('open'); }); } });
  if (burger && panel) {
    var track = $('[data-s2track]', panel);
    function sub(k) { $$('.s2-drawer-pane', panel).forEach(function (p) { p.hidden = k ? p.dataset.s2pane !== k : !!p.dataset.s2pane; }); if (track) { track.scrollTop = 0; } }
    function openMenu() { sub(null); panel.hidden = false; panel.classList.remove('closing'); burger.setAttribute('aria-expanded', 'true'); document.body.style.overflow = 'hidden'; var c = $('.s2-close', panel); if (c) { c.focus(); } }
    function closeMenu() { panel.classList.add('closing'); burger.setAttribute('aria-expanded', 'false'); document.body.style.overflow = ''; setTimeout(function () { panel.hidden = true; panel.classList.remove('closing'); burger.focus(); }, reduce ? 0 : 280); }
    burger.addEventListener('click', openMenu);
    $$('[data-s2close]', panel).forEach(function (b) { b.addEventListener('click', closeMenu); });
    $$('[data-s2sub]', panel).forEach(function (b) { b.addEventListener('click', function () { sub(b.dataset.s2sub); }); });
    $$('[data-s2back]', panel).forEach(function (b) { b.addEventListener('click', function () { sub(null); }); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !panel.hidden) { closeMenu(); } });
  }

  // Fade things in as they come into view.
  var rv = $$('[data-rv]');
  if (!reduce && 'IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (es) {
      es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    rv.forEach(function (el, i) {
      // Stagger siblings that arrive together.
      var sib = el.parentNode ? $$(':scope > [data-rv]', el.parentNode).indexOf(el) : 0;
      el.style.transitionDelay = Math.min(sib, 6) * 0.08 + 's';
      io.observe(el);
    });
  } else {
    rv.forEach(function (el) { el.classList.add('in'); });
  }

  // The statement: each word lights up as it scrolls past the middle of the screen.
  var words = $('[data-words]'), spans = [];
  if (words) {
    words.innerHTML = words.textContent.trim().split(/\s+/).map(function (w) { return '<span>' + w.replace(/&/g, '&amp;').replace(/</g, '&lt;') + '</span>'; }).join(' ');
    spans = $$('span', words);
    if (reduce) { spans.forEach(function (s) { s.classList.add('lit'); }); }
  }
  function lightWords() {
    if (!spans.length || reduce) { return; }
    var r = words.getBoundingClientRect(), vh = window.innerHeight;
    var p = (vh * 0.85 - r.top) / (r.height + vh * 0.35);
    var n = Math.round(Math.max(0, Math.min(1, p)) * spans.length);
    spans.forEach(function (s, i) { s.classList.toggle('lit', i < n); });
  }

  // Modules: pin the section and slide the cards sideways as you scroll down.
  var hs = $('[data-hscroll]'), track = hs && $('[data-htrack]', hs), bar = hs && $('[data-hprogress]', hs);
  var pinned = false;
  function sizeH() {
    if (!hs || !track) { return; }
    pinned = !reduce && window.innerWidth > 960 && window.innerHeight > 640;
    if (!pinned) { hs.style.height = ''; track.style.transform = ''; return; }
    var dist = Math.max(0, track.scrollWidth - track.parentNode.clientWidth + 64);
    hs.dataset.dist = dist;
    hs.style.height = (window.innerHeight + dist) + 'px';
  }
  function moveH() {
    if (!pinned) { return; }
    var r = hs.getBoundingClientRect(), dist = +hs.dataset.dist || 0;
    var p = Math.max(0, Math.min(1, -r.top / Math.max(1, dist)));
    track.style.transform = 'translate3d(' + (-p * dist) + 'px,0,0)';
    if (bar) { bar.style.width = (p * 100) + '%'; }
  }

  // Gentle drift on pictures.
  var par = $$('[data-parallax]'), pimg = $$('[data-parallax-img]');
  function drift() {
    if (reduce) { return; }
    par.forEach(function (el) { var r = el.getBoundingClientRect(); var c = (r.top + r.height / 2 - window.innerHeight / 2) / window.innerHeight; el.style.transform = 'translate3d(0,' + (c * -40).toFixed(1) + 'px,0)'; });
    pimg.forEach(function (el) { var r = el.parentNode.getBoundingClientRect(); var c = (r.top + r.height / 2 - window.innerHeight / 2) / window.innerHeight; el.style.transform = 'translate3d(0,' + (c * 40).toFixed(1) + 'px,0)'; });
  }

  // The weekend-away line draws when it comes into view.
  $$('[data-steps]').forEach(function (ol) {
    if (reduce || !('IntersectionObserver' in window)) { ol.classList.add('go'); return; }
    var o = new IntersectionObserver(function (es) { if (es[0].isIntersecting) { ol.classList.add('go'); o.disconnect(); } }, { threshold: 0.3 });
    o.observe(ol);
  });

  // Counters.
  $$('[data-count]').forEach(function (el) {
    var to = +el.dataset.count; if (reduce || !to || !('IntersectionObserver' in window)) { return; }
    el.textContent = '0';
    var o = new IntersectionObserver(function (es) {
      if (!es[0].isIntersecting) { return; } o.disconnect();
      var t0 = performance.now();
      (function step(t) { var p = Math.min(1, (t - t0) / 900); el.textContent = Math.round(to * (1 - Math.pow(1 - p, 3))); if (p < 1) { requestAnimationFrame(step); } })(t0);
    }, { threshold: 0.5 });
    o.observe(el);
  });

  // Who it's for: tabs, which also move on by themselves until someone picks one.
  $$('[data-tabs]').forEach(function (box) {
    var tabs = $$('[data-tab]', box), auto = !reduce, timer;
    function show(k) {
      tabs.forEach(function (t) { var on = t.dataset.tab === k; t.classList.toggle('on', on); t.setAttribute('aria-selected', on ? 'true' : 'false'); });
      $$('[data-pane]', box).forEach(function (p) { p.hidden = p.dataset.pane !== k; });
    }
    tabs.forEach(function (t) { t.addEventListener('click', function () { auto = false; clearInterval(timer); show(t.dataset.tab); }); });
    if (auto && 'IntersectionObserver' in window) {
      var o = new IntersectionObserver(function (es) {
        clearInterval(timer);
        if (es[0].isIntersecting && auto) {
          timer = setInterval(function () { var i = tabs.findIndex(function (t) { return t.classList.contains('on'); }); show(tabs[(i + 1) % tabs.length].dataset.tab); }, 6000);
        }
      }, { threshold: 0.4 });
      o.observe(box);
    }
  });

  // Rows you can drag sideways with a mouse.
  $$('[data-drag]').forEach(function (row) {
    var down = false, x0, s0, moved;
    row.addEventListener('mousedown', function (e) { down = true; moved = false; x0 = e.pageX; s0 = row.scrollLeft; row.classList.add('dragging'); });
    window.addEventListener('mouseup', function () { down = false; row.classList.remove('dragging'); });
    row.addEventListener('mousemove', function (e) { if (!down) { return; } var dx = e.pageX - x0; if (Math.abs(dx) > 4) { moved = true; } row.scrollLeft = s0 - dx; });
    row.addEventListener('click', function (e) { if (moved) { e.preventDefault(); } }, true);
  });

  var ticking = false;
  function frame() { ticking = false; onScrollHead(); lightWords(); moveH(); drift(); }
  window.addEventListener('scroll', function () { if (!ticking) { ticking = true; requestAnimationFrame(frame); } }, { passive: true });
  window.addEventListener('resize', function () { sizeH(); frame(); });
  window.addEventListener('load', function () { sizeH(); frame(); });
  sizeH(); frame();
})();

/* Support centre: search as you type, and "was this helpful". */
(function () {
  'use strict';
  document.querySelectorAll('[data-spsearch]').forEach(function (f) {
    var q = f.querySelector('[data-spq]'), box = f.querySelector('[data-spres]'), idx = [];
    try { idx = JSON.parse(f.querySelector('[data-spindex]').textContent); } catch (e) {}
    var esc = function (s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
    var hits = [], on = -1;
    function run() {
      var words = q.value.toLowerCase().trim().split(/\s+/).filter(function (w) { return w.length > 1; });
      if (!words.length) { box.hidden = true; return; }
      hits = idx.map(function (a) { var sc = 0; words.forEach(function (w) { if (a.t.toLowerCase().indexOf(w) >= 0) { sc += 3; } if (a.x.indexOf(w) >= 0) { sc += 1; } }); return [sc, a]; })
        .filter(function (h) { return h[0] >= words.length; }).sort(function (a, b) { return b[0] - a[0]; }).slice(0, 7).map(function (h) { return h[1]; });
      on = -1;
      box.innerHTML = hits.length ? hits.map(function (a) { return '<a href="' + esc(a.u) + '"><small>' + esc(a.c) + '</small><b>' + esc(a.t) + '</b><span>' + esc(a.s) + '</span></a>'; }).join('')
        : '<p>No articles match. <a href="/support/request" style="display:inline;padding:0">Ask the team</a> instead.</p>';
      box.hidden = false;
    }
    q.addEventListener('input', run);
    q.addEventListener('focus', run);
    q.addEventListener('keydown', function (e) {
      var links = box.querySelectorAll('a[href]:not([style])');
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); on = Math.max(0, Math.min(links.length - 1, on + (e.key === 'ArrowDown' ? 1 : -1))); links.forEach(function (l, i) { l.classList.toggle('on', i === on); }); }
      if (e.key === 'Enter') { e.preventDefault(); var l = links[on >= 0 ? on : 0]; if (l) { location.href = l.href; } }
      if (e.key === 'Escape') { box.hidden = true; }
    });
    f.querySelector('button').addEventListener('click', function () { run(); var l = box.querySelector('a[href]'); if (l && hits.length) { location.href = l.href; } });
    document.addEventListener('click', function (e) { if (!f.contains(e.target)) { box.hidden = true; } });
  });
  document.querySelectorAll('[data-helpful] [data-yes]').forEach(function (b) {
    b.addEventListener('click', function () { var w = b.closest('[data-helpful]'); w.querySelectorAll('button, a, span').forEach(function (x) { x.hidden = true; }); w.querySelector('em').hidden = false; });
  });
})();

/* From a small café to a large resort: the slider lights up the modules each kind of place uses. */
(function () {
  'use strict';
  var box = document.querySelector('[data-scale]'); if (!box) { return; }
  var data = []; try { data = JSON.parse(box.querySelector('[data-scaledata]').textContent); } catch (e) { return; }
  var range = box.querySelector('[data-scaler]'), auto = !window.matchMedia('(prefers-reduced-motion: reduce)').matches, timer;
  function show(i) {
    i = +i; range.value = i;
    box.querySelectorAll('[data-stop]').forEach(function (d) { d.hidden = +d.dataset.stop !== i; });
    box.querySelectorAll('[data-tick]').forEach(function (t) { t.classList.toggle('on', +t.dataset.tick === i); });
    box.querySelectorAll('[data-mod]').forEach(function (m, n) { var on = data[i].indexOf(m.dataset.mod) >= 0; setTimeout(function () { m.classList.toggle('on', on); }, n * 40); });
  }
  function stop() { auto = false; clearInterval(timer); }
  range.addEventListener('input', function () { stop(); show(range.value); });
  box.querySelectorAll('[data-tick]').forEach(function (t) { t.addEventListener('click', function () { stop(); show(t.dataset.tick); }); });
  if (auto && 'IntersectionObserver' in window) {
    new IntersectionObserver(function (es) {
      clearInterval(timer);
      if (es[0].isIntersecting && auto) { timer = setInterval(function () { show((+range.value + 1) % data.length); }, 2600); }
    }, { threshold: 0.45 }).observe(box);
  }
})();
