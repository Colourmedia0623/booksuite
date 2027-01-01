{{--
  Favourites on the website (Shop module): a heart on each product (the shop, product tiles and the product's own page)
  adds it to the visitor's favourites, kept in their browser (no account needed). The heart in the header shows how many
  and opens the shop with only the favourites (?fav=1). Needs $r.
--}}
<style>
.fav-btn { position: absolute; top: 10px; right: 10px; z-index: 2; width: 38px; height: 38px; border-radius: 50%; border: 0; background: rgba(255, 255, 255, .92); color: var(--ink); display: grid; place-items: center; cursor: pointer; box-shadow: 0 1px 4px rgba(0, 0, 0, .12); transition: transform .15s; padding: 0; }
.fav-btn:hover { transform: scale(1.08); }
.fav-btn svg { width: 19px; height: 19px; fill: none; stroke: currentColor; stroke-width: 1.7; }
.fav-btn[aria-pressed="true"] { color: #d0443e; } .fav-btn[aria-pressed="true"] svg { fill: currentColor; }
.fav-wide { position: static; width: auto; height: auto; border-radius: 0; box-shadow: none; background: none; border: 1px solid var(--line); padding: 0 16px; display: inline-flex; gap: 8px; align-items: center; font: inherit; font-size: 14.5px; color: var(--ink); }
.fav-wide:hover { transform: none; border-color: var(--ink); }
.hb-fav { position: relative; display: inline-flex; align-items: center; color: inherit; text-decoration: none; padding: 6px; }
.hb-fav svg { width: 21px; height: 21px; fill: none; stroke: currentColor; stroke-width: 1.6; }
.hb-fav .hb-n { position: absolute; top: -2px; right: -6px; }
.fav-empty { color: var(--muted); }
</style>
<script>
/* Favourites: kept in this browser for this site. */
(function () {
  var key = 'bs-shop-fav-{{ $r->id }}', ids = [];
  try { ids = JSON.parse(localStorage.getItem(key) || '[]'); } catch (e) {} if (!Array.isArray(ids)) ids = [];
  ids = ids.map(Number);
  var words = { add: @json(__('Add to favourites')), remove: @json(__('Remove from favourites')), saved: @json(__('In your favourites')) };
  function draw() {
    document.querySelectorAll('[data-shopfav]').forEach(function (b) {
      var on = ids.indexOf(+b.dataset.shopfav) > -1;
      b.setAttribute('aria-pressed', on ? 'true' : 'false');
      b.setAttribute('aria-label', on ? words.remove : words.add);
      var t = b.querySelector('[data-shopfavword]'); if (t) t.textContent = on ? words.saved : words.add;
    });
    document.querySelectorAll('[data-shopfavn]').forEach(function (n) { n.textContent = ids.length; n.hidden = !ids.length; });
    // The shop with only the favourites.
    var only = document.querySelector('[data-shopfavonly]');
    if (only) {
      var shown = 0;
      only.querySelectorAll('[data-item]').forEach(function (c) { var id = JSON.parse(c.dataset.item).id; var on = ids.indexOf(+id) > -1; c.hidden = !on; if (on) shown++; });
      var e = only.querySelector('[data-shopfavnone]'); if (e) e.hidden = shown > 0;
      var c = only.querySelector('.shp-count'); if (c) c.textContent = shown === 1 ? @json(__('1 favourite')) : @json(__(':v1 favourites')).replace(':v1', shown);
    }
  }
  document.addEventListener('click', function (ev) {
    var b = ev.target.closest('[data-shopfav]'); if (!b) return;
    ev.preventDefault(); ev.stopPropagation();
    var id = +b.dataset.shopfav, at = ids.indexOf(id);
    if (at > -1) ids.splice(at, 1); else ids.push(id);
    try { localStorage.setItem(key, JSON.stringify(ids)); } catch (e) {}
    draw();
  }, true);
  window.addEventListener('storage', function (e) { if (e.key === key) { try { ids = JSON.parse(e.newValue || '[]').map(Number); } catch (x) {} draw(); } });
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', draw); else draw();
})();
</script>
