@php
  // Website templates that suit this kind of business, each a live demo.
  // A module page passes its own list ($stList), heading ($stHead) and words ($stText); a sector page uses its sector's.
  $stKeys = array_values(array_filter($stList ?? (\App\Support\SiteModules::SECTOR_TEMPLATES[$x['slug']] ?? []), fn ($k) => isset(\App\Support\SiteBuilder::TEMPLATES[$k]) && \App\Http\Controllers\Public\VenueSiteController::demoVenue($k)));
@endphp
@if ($stKeys)
<section class="s2-sites" id="websites">
  <div class="s2-wrap">
    <span class="s2-label" data-rv>{{ __('Your website') }}</span>
    <h2 class="s2-display" data-rv>{!! $stHead ?? e(__('Websites made for :v1', ['v1' => strtolower($x['short'])])) . ' <em>' . e(__('with booking built in.')) . '</em>' !!}</h2>
    <p class="s2-sites-p" data-rv>{{ $stText ?? __('Pick a template, add your photos and words, and your bookings, ordering and vouchers are already in place. Each one below is a live demo: click to look round.') }}</p>
    <div class="s2-sites-grid">
      @foreach ($stKeys as $k)@php $t = \App\Support\SiteBuilder::TEMPLATES[$k]; $ac = $t['accent'] === 'brand' ? '#4f5b37' : $t['accent']; @endphp
        <article class="tp-card" data-rv>
          <a class="tp-shot" href="{{ $site }}/templates/{{ $k }}" target="_blank" rel="noopener" style="background:{{ $t['bg'] }}" aria-label="{{ __('Open the :v1 demo', ['v1' => __($t['name'])]) }}">
            <iframe src="{{ $site }}/templates/{{ $k }}" loading="lazy" tabindex="-1" aria-hidden="true" title="{{ __($t['name']) }}"></iframe>
          </a>
          <div class="tp-body">
            <h3><span class="tp-dot" style="background:{{ $ac }}"></span>{{ __($t['name']) }}</h3>
            <p>{{ __($t['blurb']) }}</p>
            <a class="tp-link" href="{{ $site }}/templates/{{ $k }}" target="_blank" rel="noopener">{{ __('See the live demo') }} →</a>
          </div>
        </article>
      @endforeach
    </div>
    <p class="s2-sites-note" data-rv>{{ __('These are a sample of the templates available. We can also create a custom template for your business, in your own style.') }} <a href="{{ $site }}/contact">{{ __('Contact us for details') }}</a>.</p>
    <p class="s2-sites-all" data-rv><a class="s2-pill s2-pill-dark" href="{{ $site }}/templates">{{ __('See every template') }}</a></p>
  </div>
</section>
<style>
.s2-sites { padding: clamp(60px, 8vw, 100px) 0; }
.s2-sites-p { max-width: 640px; color: #575d50; margin: 10px 0 28px; }
.s2-sites-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 300px), 1fr)); gap: 22px; }
.s2-sites-all { margin-top: 18px; }
.s2-sites-note { margin: 26px 0 0; color: #575d50; max-width: 680px; }
.s2-sites-note a { font-weight: 700; color: inherit; }
.s2-sites .tp-card { background: #fff; border: 1px solid #ece6dd; border-radius: 18px; overflow: hidden; display: flex; flex-direction: column; }
.s2-sites .tp-shot { display: block; position: relative; aspect-ratio: 16 / 11; overflow: hidden; border-bottom: 1px solid #ece6dd; }
.s2-sites .tp-shot iframe { position: absolute; top: 0; left: 0; width: 1440px; height: 990px; border: 0; transform: scale(.25); transform-origin: 0 0; pointer-events: none; }
.s2-sites .tp-body { padding: 16px 18px 18px; }
.s2-sites .tp-body h3 { margin: 0 0 4px; display: flex; align-items: center; gap: 8px; font-size: 20px; }
.s2-sites .tp-dot { width: 12px; height: 12px; border-radius: 50%; display: inline-block; }
.s2-sites .tp-body p { margin: 0 0 10px; color: #575d50; font-size: 15px; }
.s2-sites .tp-link { font-weight: 700; text-decoration: none; }
</style>
<script>
/* Scale each live preview to its card. */
(function () { function fit() { document.querySelectorAll('.s2-sites .tp-shot').forEach(function (a) { var f = a.querySelector('iframe'); f.style.transform = 'scale(' + (a.clientWidth / 1440) + ')'; }); } addEventListener('resize', fit); addEventListener('load', fit); fit(); })();
</script>
@endif
