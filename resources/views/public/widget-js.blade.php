/* BookSuite booking widget. Holiday properties: <div data-booksuite-properties="slug"></div>, <div data-booksuite-search="slug"></div>, <div data-booksuite-calendar="slug" data-property="ID"></div>. Tables: <div data-booksuite="slug"></div> or <a data-booksuite-button="slug">Book</a>. Rooms: <div data-booksuite-stay="slug"></div> or <a data-booksuite-stay-button="slug">Book a room</a>. Takeaway: <div data-booksuite-order="slug"></div> */
(function () {
  var base = @json(rtrim(config('booksuite.app_url'), '/'));
  function frame(slug, extra, rooms) {
    var f = document.createElement('iframe');
    f.src = rooms === 'group' ? base + '/g/' + encodeURIComponent(slug) + '/stay?embed=1' : base + '/r/' + encodeURIComponent(slug) + (rooms ? '/stay?embed=1' : '/embed' + (extra || ''));
    f.title = rooms ? 'Book a room' : 'Book a table';
    f.loading = 'lazy';
    f.style.cssText = 'width:100%;border:0;min-height:640px;display:block;background:transparent';
    f.setAttribute('allow', 'payment');
    return f;
  }
  function page(path, title, h) {
    var f = document.createElement('iframe');
    f.src = base + path; f.title = title; f.loading = 'lazy';
    f.style.cssText = 'width:100%;border:0;min-height:' + h + 'px;display:block;background:transparent';
    f.setAttribute('allow', 'payment');
    return f;
  }
  // Rooms across a section: arriving, nights and guests in a row, drawn in the page's own font; opens the room search.
  function stayBar(el) {
    var slug = el.getAttribute('data-booksuite-stay'), colour = el.getAttribute('data-colour') || '#1f2420';
    var today = new Date().toISOString().slice(0, 10);
    var f = document.createElement('form');
    f.style.cssText = 'display:flex;flex-wrap:wrap;gap:18px 28px;align-items:flex-end;font:inherit;color:inherit;background:transparent';
    var line = 'font:inherit;font-size:16px;padding:9px 0;border:0;border-bottom:1px solid currentColor;background:transparent;color:inherit;width:100%;border-radius:0';
    var field = function (label, html) { return '<label style="display:flex;flex-direction:column;gap:6px;flex:1 1 150px;font-size:12px;letter-spacing:.1em;text-transform:uppercase;opacity:.85">' + label + html + '</label>'; };
    var sel = function (name, opts, v) { return '<select name="' + name + '" style="' + line + '">' + opts.map(function (o) { return '<option value="' + o[0] + '"' + (o[0] === v ? ' selected' : '') + '>' + o[1] + '</option>'; }).join('') + '</select>'; };
    var nums = function (a, b, one, many) { var o = []; for (var i = a; i <= b; i++) { o.push([i, i + ' ' + (i === 1 ? one : many)]); } return o; };
    f.innerHTML = field('Arriving', '<input type="date" name="arrival" min="' + today + '" value="' + today + '" style="' + line + '">')
      + field('Nights', sel('nights', nums(1, 14, 'night', 'nights'), 2))
      + field('Adults', sel('adults', nums(1, 10, 'adult', 'adults'), 2))
      + field('Children', sel('children', nums(0, 8, 'child', 'children'), 0))
      + '<button style="font:inherit;font-weight:600;font-size:13px;letter-spacing:.12em;text-transform:uppercase;border:0;padding:15px 28px;background:' + colour + ';color:#fff;cursor:pointer;flex:0 0 auto">Check availability</button>';
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      location.href = base + '/r/' + encodeURIComponent(slug) + '/stay?' + new URLSearchParams(new FormData(f)).toString();
    });
    el.appendChild(f);
  }
  // A search box drawn on the page itself: it opens the results (on the page in data-target, or on BookSuite).
  function searchBox(el) {
    var slug = el.getAttribute('data-booksuite-search'), target = el.getAttribute('data-target'), colour = el.getAttribute('data-colour') || '#2f5d50';
    var today = new Date().toISOString().slice(0, 10);
    var f = document.createElement('form');
    f.style.cssText = 'display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end;font:15px/1.3 system-ui,-apple-system,sans-serif;background:#fff;border:1px solid #e4e1da;border-radius:18px;padding:14px 16px;color:#2b2f27';
    var field = function (label, html) { return '<label style="display:flex;flex-direction:column;gap:4px;font-size:12.5px;color:#6f7468;flex:1 1 120px">' + label + html + '</label>'; };
    var sel = function (name, opts, v) { return '<select name="' + name + '" style="font:inherit;font-size:15px;padding:9px 10px;border:1px solid #dedad2;border-radius:10px;background:#fff;color:#2b2f27">' + opts.map(function (o) { return '<option value="' + o[0] + '"' + (String(o[0]) === String(v) ? ' selected' : '') + '>' + o[1] + '</option>'; }).join('') + '</select>'; };
    var nums = function (a, b, w) { var o = []; for (var i = a; i <= b; i++) { o.push([i, i === 0 && w ? w : i]); } return o; };
    f.innerHTML = field('Arriving', '<input type="date" name="arrival" min="' + today + '" style="font:inherit;font-size:15px;padding:8px 10px;border:1px solid #dedad2;border-radius:10px">')
      + field('For', sel('nights', [[3, '3 nights'], [4, '4 nights'], [5, '5 nights'], [7, '7 nights'], [14, '14 nights']], 7))
      + field('Dates', sel('flex', [[0, 'Exact'], [3, '± 3 days']], 0))
      + field('Guests', sel('adults', nums(1, 16), 2)) + field('Dogs', sel('dogs', nums(0, 3, 'None'), 0))
      + '<button style="font:inherit;font-weight:600;border:0;border-radius:999px;padding:12px 24px;background:' + colour + ';color:#fff;cursor:pointer;flex:0 0 auto">Search</button>';
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      var q = new URLSearchParams(new FormData(f)); if (!q.get('arrival')) { q.delete('arrival'); }
      location.href = (target || base + '/r/' + encodeURIComponent(slug) + '/properties') + (target && target.indexOf('?') > -1 ? '&' : '?') + q.toString();
    });
    el.appendChild(f);
  }
  function inline() {
    var els = document.querySelectorAll('[data-booksuite]:not([data-bs-done])');
    for (var i = 0; i < els.length; i++) {
      els[i].setAttribute('data-bs-done', '1');
      // data-booksuite-layout="inline": guests, date and times side by side across the section, with no header or footer.
      var inl = els[i].getAttribute('data-booksuite-layout') === 'inline', q = [];
      if (els[i].getAttribute('data-src') === 'gdg') { q.push('src=gdg'); }
      if (inl) { q.push('inline=1'); }
      // Arriving from a "guests and date" bar: start the booking form on that party size and day.
      var pq = new URLSearchParams(location.search), pp = pq.get('party'), pd = pq.get('date');
      if (pp && /^[0-9]{1,3}$/.test(pp)) { q.push('party=' + pp); }
      if (pd && /^[0-9]{4}-[0-9]{2}-[0-9]{2}$/.test(pd)) { q.push('date=' + pd); }
      var fr = frame(els[i].getAttribute('data-booksuite'), q.length ? '?' + q.join('&') : '');
      if (inl) { fr.style.minHeight = '300px'; }
      els[i].appendChild(fr);
    }
    var rs = document.querySelectorAll('[data-booksuite-stay]:not([data-bs-done])');
    for (var j = 0; j < rs.length; j++) {
      rs[j].setAttribute('data-bs-done', '1');
      if (rs[j].getAttribute('data-booksuite-layout') === 'inline') { stayBar(rs[j]); } else { rs[j].appendChild(frame(rs[j].getAttribute('data-booksuite-stay'), '', true)); }
    }
    // Holiday properties: the list with its filters (taking any search in this page's address), one property's calendar, a search box.
    var ps = document.querySelectorAll('[data-booksuite-properties]:not([data-bs-done])');
    for (var p = 0; p < ps.length; p++) {
      ps[p].setAttribute('data-bs-done', '1');
      var q = new URLSearchParams(ps[p].getAttribute('data-filters') || '');
      new URLSearchParams(location.search).forEach(function (v, k) { if (/^(arrival|nights|flex|adults|children|dogs|bedrooms|area|kind|sort|view|features\[\])$/.test(k)) { q.append(k, v); } });
      q.set('embed', '1');
      ps[p].appendChild(page('/r/' + encodeURIComponent(ps[p].getAttribute('data-booksuite-properties')) + '/properties?' + q.toString(), 'Places to stay', 900));
    }
    var cs = document.querySelectorAll('[data-booksuite-calendar]:not([data-bs-done])');
    for (var c = 0; c < cs.length; c++) {
      cs[c].setAttribute('data-bs-done', '1');
      cs[c].appendChild(page('/r/' + encodeURIComponent(cs[c].getAttribute('data-booksuite-calendar')) + '/stay/room/' + encodeURIComponent(cs[c].getAttribute('data-property') || '') + '?embed=1&calendar=1', 'Dates and prices', 760));
    }
    var ss = document.querySelectorAll('[data-booksuite-search]:not([data-bs-done])');
    for (var n = 0; n < ss.length; n++) { ss[n].setAttribute('data-bs-done', '1'); searchBox(ss[n]); }
    // Takeaway: <div data-booksuite-order="slug"></div> shows the menu to order from.
    var os = document.querySelectorAll('[data-booksuite-order]:not([data-bs-done])');
    for (var o = 0; o < os.length; o++) {
      os[o].setAttribute('data-bs-done', '1');
      // data-booksuite-layout="inline": the order menu across the section, three columns of dishes, as long as the menu is.
      // The basket floats at the bottom of the screen while the menu is in view.
      var oin = os[o].getAttribute('data-booksuite-layout') === 'inline';
      var of = page('/r/' + encodeURIComponent(os[o].getAttribute('data-booksuite-order')) + '/order?embed=1' + (oin ? '&site=1' : ''), 'Order online', oin ? 900 : 820);
      if (oin) { of.setAttribute('data-float', '1'); }
      os[o].appendChild(of);
    }
    // Gift vouchers on the page: <div data-booksuite-vouchers="slug"></div>. Paying opens the secure payment page in the whole window.
    var vs = document.querySelectorAll('[data-booksuite-vouchers]:not([data-bs-done])');
    for (var v = 0; v < vs.length; v++) { vs[v].setAttribute('data-bs-done', '1'); vs[v].appendChild(page('/r/' + encodeURIComponent(vs[v].getAttribute('data-booksuite-vouchers')) + '/vouchers?embed=1', 'Gift vouchers', 640)); }
    var gs = document.querySelectorAll('[data-booksuite-group]:not([data-bs-done])');
    for (var k = 0; k < gs.length; k++) { gs[k].setAttribute('data-bs-done', '1'); gs[k].appendChild(frame(gs[k].getAttribute('data-booksuite-group'), '', 'group')); }
  }
  function popup(slug, rooms) {
    var bg = document.createElement('div');
    bg.style.cssText = 'position:fixed;inset:0;background:rgba(20,20,43,.55);z-index:2147483646;display:flex;align-items:center;justify-content:center;padding:16px';
    var box = document.createElement('div');
    box.style.cssText = 'position:relative;width:100%;max-width:640px;max-height:92vh;overflow:auto;border-radius:22px;background:#fff';
    var x = document.createElement('button');
    x.textContent = '×'; x.setAttribute('aria-label', 'Close');
    x.style.cssText = 'position:absolute;top:10px;right:12px;z-index:2;width:36px;height:36px;border-radius:50%;border:0;background:rgba(255,255,255,.9);font-size:22px;cursor:pointer';
    box.appendChild(x); box.appendChild(frame(slug, '', rooms)); bg.appendChild(box); document.body.appendChild(bg);
    function close() { bg.remove(); document.removeEventListener('keydown', esc); }
    function esc(e) { if (e.key === 'Escape') { close(); } }
    x.onclick = close; bg.onclick = function (e) { if (e.target === bg) { close(); } }; document.addEventListener('keydown', esc);
  }
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('[data-booksuite-button]');
    if (a) { e.preventDefault(); popup(a.getAttribute('data-booksuite-button')); return; }
    var b = e.target.closest && e.target.closest('[data-booksuite-stay-button]');
    if (b) { e.preventDefault(); popup(b.getAttribute('data-booksuite-stay-button'), true); }
  });
  // The order basket, floating at the bottom of the screen while the order menu is in view.
  var fbar = null, fstate = {};
  function floats() { return document.querySelectorAll('iframe[data-float]'); }
  function view() {
    var fs = floats(), vh = window.innerHeight, seen = null;
    for (var i = 0; i < fs.length; i++) {
      var rc = fs[i].getBoundingClientRect();
      if (fs[i].contentWindow) { fs[i].contentWindow.postMessage({ booksuite: 'view', top: -rc.top, h: vh }, base); }
      if (rc.top < vh - 80 && rc.bottom > 120) { seen = fs[i]; }
    }
    if (fbar) { var st = seen && fstate.win === seen.contentWindow ? fstate : null; fbar.style.display = st && st.show ? 'flex' : 'none'; }
  }
  function floatBar(f, d) {
    fstate = { win: f.contentWindow, show: d.show };
    if (!fbar) {
      fbar = document.createElement('div'); fbar.className = 'booksuite-basket';
      fbar.style.cssText = 'position:fixed;left:0;right:0;bottom:14px;z-index:2147483000;display:none;justify-content:center;padding:0 12px;pointer-events:none';
      fbar.innerHTML = '<button type="button" style="pointer-events:auto;width:min(700px,100%);border:0;cursor:pointer;padding:18px 22px;font-size:18px;font-weight:700;box-shadow:0 10px 30px rgba(0,0,0,.22)"></button>';
      fbar.firstChild.onclick = function () { if (fstate.win) { fstate.win.postMessage({ booksuite: 'openBasket' }, base); } };
      document.body.appendChild(fbar);
    }
    var b = fbar.firstChild; b.textContent = d.text || 'View order';
    if (d.bg) { b.style.background = d.bg; } if (d.color) { b.style.color = d.color; } b.style.borderRadius = d.radius || '12px'; if (d.font) { b.style.fontFamily = d.font; }
    view();
  }
  window.addEventListener('scroll', view, { passive: true }); window.addEventListener('resize', view);
  window.addEventListener('message', function (e) {
    if (e.origin !== base || !e.data) { return; }
    if (e.data.booksuite === 'ready' || e.data.booksuite === 'basket') {
      var ff = floats();
      for (var j = 0; j < ff.length; j++) {
        if (ff[j].contentWindow !== e.source) { continue; }
        if (e.data.booksuite === 'ready') { e.source.postMessage({ booksuite: 'float' }, base); view(); } else { floatBar(ff[j], e.data); }
      }
      return;
    }
    if (e.data.booksuite !== 'height') { return; }
    var fs = document.querySelectorAll('iframe[src^="' + base + '"]');
    for (var i = 0; i < fs.length; i++) { if (fs[i].contentWindow === e.source && !fs[i].hasAttribute('data-fixed')) { fs[i].style.height = (e.data.h + 8) + 'px'; fs[i].style.minHeight = '0'; } }
  });
  // The chat bubble: <div data-booksuite-chat="slug"></div> anywhere on the page.
  function chat() {
    var c = document.querySelector('[data-booksuite-chat]:not([data-bs-done])'); if (!c) { return; }
    c.setAttribute('data-bs-done', '1');
    var s = document.createElement('script'); s.src = base + '/assets/chat.js'; s.async = true;
    s.setAttribute('data-chat', c.getAttribute('data-booksuite-chat')); s.setAttribute('data-base', base);
    if (c.getAttribute('data-name')) { s.setAttribute('data-name', c.getAttribute('data-name')); }
    if (c.getAttribute('data-colour')) { s.setAttribute('data-colour', c.getAttribute('data-colour')); }
    document.body.appendChild(s);
  }
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', function () { inline(); chat(); }); } else { inline(); chat(); }
})();
