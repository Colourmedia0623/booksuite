{{--
  Favourites (a shortlist kept in the browser, shared by link) and recently viewed places, for sites with places to
  stay. Hearts: [data-fav=id]. The header link [data-favlink] shows the count and opens the shortlist. A property
  page marks itself seen with [data-seenme]; [data-seen] sections show the last few.
--}}
<script>
(function () {
  var KEY = 'bs-fav-{{ $r->id }}', SEEN = 'bs-seen-{{ $r->id }}', PAGE = @json($bookingUrl('stay') ?? '');
  var get = function (k) { try { return JSON.parse(localStorage.getItem(k) || '[]'); } catch (e) { return []; } };
  var put = function (k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} };
  var paint = function () {
    var favs = get(KEY).map(String);
    document.querySelectorAll('[data-fav]').forEach(function (b) { b.setAttribute('aria-pressed', favs.indexOf(String(b.dataset.fav)) > -1 ? 'true' : 'false'); });
    document.querySelectorAll('[data-favlink]').forEach(function (a) {
      a.hidden = !favs.length; var n = a.querySelector('b'); if (n) n.textContent = favs.length;
      if (PAGE) a.href = PAGE + '?ids=' + favs.join(',');
    });
  };
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-fav]'); if (b) {
      e.preventDefault(); var favs = get(KEY).map(String), id = String(b.dataset.fav), i = favs.indexOf(id);
      if (i > -1) favs.splice(i, 1); else favs.unshift(id);
      put(KEY, favs.slice(0, 40)); paint(); return;
    }
    var s = e.target.closest('[data-share]'); if (s) {
      var done = function () { var t = s.textContent; s.textContent = @json(__('Link copied')); setTimeout(function () { s.textContent = t; }, 1800); };
      if (navigator.share && /Mobi/i.test(navigator.userAgent)) { navigator.share({ url: location.href, title: document.title }).catch(function () {}); }
      else if (navigator.clipboard) { navigator.clipboard.writeText(location.href).then(done, function () { prompt('', location.href); }); } else { prompt('', location.href); }
    }
  });
  // A shortlist link that came from someone else: keep their places (merged with this browser's).
  try { var u = new URL(location.href); if (u.searchParams.get('ids') && PAGE && u.pathname.replace(/\/$/, '') === new URL(PAGE, location.href).pathname.replace(/\/$/, '')) {
    var mine = get(KEY).map(String); u.searchParams.get('ids').split(',').forEach(function (x) { if (x && mine.indexOf(x) < 0) mine.push(x); }); put(KEY, mine.slice(0, 40));
  } } catch (e) {}
  // Recently viewed.
  var me = document.querySelector('[data-seenme]');
  if (me) { var d = JSON.parse(me.dataset.seenme), seen = get(SEEN).filter(function (x) { return String(x.id) !== String(d.id); }); seen.unshift(d); put(SEEN, seen.slice(0, 10)); }
  document.querySelectorAll('[data-seen]').forEach(function (box) {
    var here = me ? String(JSON.parse(me.dataset.seenme).id) : null, list = get(SEEN).filter(function (x) { return String(x.id) !== here; }).slice(0, 6), row = box.querySelector('[data-seenrow]');
    if (!list.length || !row) return;
    list.forEach(function (x) {
      var a = document.createElement('a'); a.href = x.url;
      if (x.pic) { var im = document.createElement('img'); im.src = x.pic; im.alt = ''; im.loading = 'lazy'; a.appendChild(im); }
      var b = document.createElement('b'); b.textContent = x.name; a.appendChild(b);
      if (x.where) { var sm = document.createElement('small'); sm.textContent = ' · ' + x.where; a.appendChild(sm); }
      row.appendChild(a);
    });
    box.hidden = false;
  });
  paint();
})();
</script>
