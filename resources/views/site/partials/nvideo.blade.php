{{--
  A film behind a section: muted, looping, no controls. A still shows first; the film itself loads as the section
  comes near the screen ($now: straight away, for the welcome at the top), and never for people who prefer no motion.
--}}
<video class="vbg" muted loop playsinline preload="none" aria-hidden="true" @if (! empty($film['poster'])) poster="{{ $film['poster'] }}" @endif data-src="{{ $film['video'] }}" @if (! empty($now)) data-now @endif></video>
@once
<script>
(function () {
  var still = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  function go(v) { v.src = v.dataset.src; v.removeAttribute('data-src'); var p = v.play(); if (p) p.catch(function () {}); }
  function wire() {
    document.querySelectorAll('video.vbg[data-src]').forEach(function (v) {
      if (still) return;
      if (v.hasAttribute('data-now') || !('IntersectionObserver' in window)) { go(v); return; }
      new IntersectionObserver(function (es, o) { es.forEach(function (e) { if (e.isIntersecting) { go(v); o.disconnect(); } }); }, { rootMargin: '300px' }).observe(v);
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', wire); else wire();
})();
</script>
@endonce
