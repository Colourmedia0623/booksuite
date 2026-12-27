{{-- "Try it" demo: one moment, the old way and with BookSuite. --}}
@php $D = \App\Support\Demos::for($slug); @endphp
@if ($D)
<section class="x-sec x-tint" id="try-it">
  <div class="x-wrap x-demo-wrap">
    <div class="x-demo-intro">
      <span class="x-try">{{ __('Try it') }}</span>
      <h2>{{ __('See the difference') }}</h2>
      <p class="x-sub">{{ __('Switch between the old way and BookSuite to see how the same moment plays out.') }}</p>
      <div class="x-demo-result" data-demo-result>
        <span>{{ $D['result'][0] }}</span>
        <b data-res-old hidden>{{ $D['result'][1] }}</b><b data-res-new>{{ $D['result'][2] }}</b>
      </div>
    </div>
    <div class="x-demo" data-demo>
      <div class="x-demo-head">
        <p class="x-demo-scn">{{ $D['scenario'] }}</p>
        <div class="x-demo-seg" role="tablist" aria-label="{{ __('Compare') }}">
          <button type="button" role="tab" data-mode="old" aria-selected="false">{{ \App\Support\Demos::OLD_LABEL }}</button>
          <button type="button" role="tab" data-mode="new" aria-selected="true" class="on">{{ __('With BookSuite') }}</button>
        </div>
      </div>
      <div class="x-demo-card">
        <div class="x-demo-who"><span>{{ $D['who'][0] }}</span><div><b>{{ $D['who'][1] }}</b><small>{{ $D['who'][2] }}</small></div></div>
        @foreach (['old', 'new'] as $m)
          <ol class="x-demo-steps" data-steps="{{ $m }}" @if ($m === 'old') hidden @endif>
            @foreach ($D[$m] as [$t, $txt, $tag])
              <li><time>{{ $t }}</time><i></i><div><p>{{ $txt }}</p><small class="{{ $m }}">{{ $tag }}</small></div></li>
            @endforeach
          </ol>
        @endforeach
        @isset($D['bar'])
          @php [$bl, $bf, $bt, $bs, $be, $bn] = $D['bar']; $pos = fn ($hm) => round(((int) substr($hm, 0, 2) + (int) substr($hm, 3, 2) / 60 - $bs) / ($be - $bs) * 100, 2); @endphp
          <div class="x-demo-bar">
            <p>{{ $bl }}</p>
            <div class="x-demo-track"><span data-bar style="left:{{ $pos($bf) }}%;width:{{ $pos($bt) - $pos($bf) }}%" title="{{ $bn }}"><em>{{ $bn }}</em></span></div>
            <div class="x-demo-hours">@for ($h = $bs; $h <= $be; $h++)<span>{{ $h }}:00</span>@endfor</div>
          </div>
        @endisset
      </div>
      <button type="button" class="x-demo-replay" data-replay>{{ __('↻ Play again') }}</button>
    </div>
  </div>
</section>
@once
<script>
(function () {
  document.querySelectorAll('[data-demo]').forEach(function (d) {
    var mode = 'new', timer = null, sec = d.closest('section');
    function play() {
      clearInterval(timer);
      var list = d.querySelector('[data-steps="' + mode + '"]'), items = list.querySelectorAll('li'), bar = d.querySelector('[data-bar]'), i = 0;
      d.querySelectorAll('[data-steps]').forEach(function (l) { l.hidden = l !== list; });
      items.forEach(function (li) { li.className = ''; });
      if (bar) { bar.className = ''; }
      sec.querySelector('[data-res-old]').hidden = mode !== 'old';
      sec.querySelector('[data-res-new]').hidden = mode !== 'new';
      sec.querySelector('[data-demo-result]').className = 'x-demo-result ' + mode;
      function step() {
        if (i > 0) { items[i - 1].className = 'done'; }
        if (i < items.length) { items[i].className = 'now'; i++; return; }
        items[items.length - 1].className = 'now';
        if (bar) { bar.className = mode === 'new' ? 'on' : 'off'; }
        clearInterval(timer);
      }
      step(); timer = setInterval(step, 1300);
    }
    d.querySelectorAll('[data-mode]').forEach(function (b) {
      b.addEventListener('click', function () {
        mode = b.getAttribute('data-mode');
        d.querySelectorAll('[data-mode]').forEach(function (x) { x.classList.toggle('on', x === b); x.setAttribute('aria-selected', x === b ? 'true' : 'false'); });
        play();
      });
    });
    d.querySelector('[data-replay]').addEventListener('click', play);
    if ('IntersectionObserver' in window) {
      var io = new IntersectionObserver(function (es) { if (es[0].isIntersecting) { io.disconnect(); play(); } }, { threshold: .35 });
      io.observe(d);
    } else { play(); }
  });
})();
</script>
@endonce
@endif
