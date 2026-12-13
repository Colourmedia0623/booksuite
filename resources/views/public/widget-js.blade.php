/* BookSuite booking widget. Tables: <div data-booksuite="slug"></div> or <a data-booksuite-button="slug">Book</a>. Rooms: <div data-booksuite-stay="slug"></div> or <a data-booksuite-stay-button="slug">Book a room</a> */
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
  function inline() {
    var els = document.querySelectorAll('[data-booksuite]:not([data-bs-done])');
    for (var i = 0; i < els.length; i++) { els[i].setAttribute('data-bs-done', '1'); els[i].appendChild(frame(els[i].getAttribute('data-booksuite'), els[i].getAttribute('data-src') === 'gdg' ? '?src=gdg' : '')); }
    var rs = document.querySelectorAll('[data-booksuite-stay]:not([data-bs-done])');
    for (var j = 0; j < rs.length; j++) { rs[j].setAttribute('data-bs-done', '1'); rs[j].appendChild(frame(rs[j].getAttribute('data-booksuite-stay'), '', true)); }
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
  window.addEventListener('message', function (e) {
    if (e.origin !== base || !e.data || e.data.booksuite !== 'height') { return; }
    var fs = document.querySelectorAll('iframe[src^="' + base + '"]');
    for (var i = 0; i < fs.length; i++) { if (fs[i].contentWindow === e.source) { fs[i].style.height = (e.data.h + 8) + 'px'; fs[i].style.minHeight = '0'; } }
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
