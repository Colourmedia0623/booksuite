/* BookSuite maps: MapLibre with OpenFreeMap's "Liberty" style; if that can't load, the plain OpenStreetMap map (Leaflet).
   BSMap(el, pins, { zoom }) — pins: [{ lat, lng, name?, url?, pic?, price? }]. One pin: centred at that zoom; several: fitted. */
(function () {
  var ML = 'https://cdn.jsdelivr.net/npm/maplibre-gl@5.24.2/dist/maplibre-gl';
  var ML_JS = 'sha384-X6kbdejl82fAIaiA17OIV7LfhWyT6rQvwuUjE6h1+vcrMM+DMjVkzy6lgHDrNksF';
  var ML_CSS = 'sha384-uTttxo/aOKbdE5RlD/SPzSDoDmNvGlUYPjONi2MN/b7c9HPSvW07OIuyP7uL6jxK';
  var LF = 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min';
  var LF_JS = 'sha384-NElt3Op+9NBMCYaef5HxeJmU4Xeard/Lku8ek6hoPTvYkQPh3zLIrJP7KiRocsxO';
  var STYLE = 'https://tiles.openfreemap.org/styles/liberty';

  function load(tag, url, sri) {
    return new Promise(function (ok, fail) {
      var e = document.createElement(tag);
      if (tag === 'link') { e.rel = 'stylesheet'; e.href = url; } else { e.src = url; }
      if (sri) { e.integrity = sri; e.crossOrigin = 'anonymous'; }
      e.referrerPolicy = 'no-referrer';
      e.onload = ok; e.onerror = fail;
      document.head.appendChild(e);
    });
  }
  function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  function popup(p) { return p.url ? '<a class="px-pop" href="' + esc(p.url) + '">' + (p.pic ? '<img src="' + esc(p.pic) + '" alt="">' : '') + '<b>' + esc(p.name || '') + '</b><span>' + esc(p.price || '') + '</span></a>' : null; }
  function brand(el) { return (getComputedStyle(el).getPropertyValue('--brand') || '').trim() || '#3f5a4a'; }

  function maplibre(el, pins, o) {
    return Promise.all([load('link', ML + '.css', ML_CSS), load('script', ML + '.js', ML_JS)]).then(function () {
      return new Promise(function (ok, fail) {
        if (!window.maplibregl || !maplibregl.supported || (maplibregl.supported && maplibregl.supported() === false)) { /* WebGL missing */ }
        var done = false, map;
        try {
          map = new maplibregl.Map({ container: el, style: STYLE, scrollZoom: false, cooperativeGestures: false, attributionControl: { compact: false } });
        } catch (e) { fail(e); return; }
        map.addControl(new maplibregl.NavigationControl({ showCompass: false }), 'top-left');
        var colour = brand(el), b = new maplibregl.LngLatBounds();
        pins.forEach(function (p) {
          var m = new maplibregl.Marker({ color: colour }).setLngLat([p.lng, p.lat]);
          var h = popup(p); if (h) { m.setPopup(new maplibregl.Popup({ offset: 28, maxWidth: '240px' }).setHTML(h)); }
          m.addTo(map); b.extend([p.lng, p.lat]);
        });
        if (pins.length === 1) { map.jumpTo({ center: [pins[0].lng, pins[0].lat], zoom: o.zoom || 12 }); }
        else if (pins.length) { map.fitBounds(b, { padding: 50, maxZoom: 13, duration: 0 }); }
        else { map.jumpTo({ center: [-3, 54.5], zoom: 5 }); }
        var timer = setTimeout(function () { if (!done) { done = true; map.remove(); fail(new Error('slow')); } }, 9000);
        map.once('load', function () { if (!done) { done = true; clearTimeout(timer); ok(map); } });
        map.on('error', function (e) { if (!done) { done = true; clearTimeout(timer); map.remove(); fail(e && e.error || e); } });
      });
    });
  }

  function leaflet(el, pins, o) {
    el.innerHTML = '';
    return Promise.all([load('link', LF + '.css'), window.L ? Promise.resolve() : load('script', LF + '.js', LF_JS)]).then(function () {
      var map = L.map(el, { scrollWheelZoom: false });
      L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 18, attribution: '&copy; OpenStreetMap contributors' }).addTo(map);
      var b = [];
      pins.forEach(function (p) { var m = L.marker([p.lat, p.lng]).addTo(map); var h = popup(p); if (h) { m.bindPopup(h); } b.push([p.lat, p.lng]); });
      if (pins.length === 1) { map.setView(b[0], o.zoom || 12); } else if (b.length) { map.fitBounds(b, { padding: [40, 40], maxZoom: 13 }); } else { map.setView([54.5, -3], 6); }
      return map;
    });
  }

  window.BSMap = function (el, pins, o) {
    o = o || {};
    var webgl = (function () { try { var c = document.createElement('canvas'); return !!(c.getContext('webgl2') || c.getContext('webgl')); } catch (e) { return false; } })();
    return (webgl ? maplibre(el, pins, o) : Promise.reject(new Error('no webgl'))).catch(function () { return leaflet(el, pins, o); });
  };
})();
