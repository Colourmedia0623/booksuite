{{-- The big panel on Modern pages: a looping video, a fading slideshow, or one photo. Needs $r; $fallback is the single photo. --}}
@php
  $disk = \Illuminate\Support\Facades\Storage::disk('public');
  // A page can have its own pictures ($prefix, e.g. 'menu_'); without any it uses the business's Design ones.
  $pre = $prefix ?? '';
  $heroVid = (string) $r->setting($pre . 'hero_video');
  $rawPics = array_values(array_filter((array) $r->setting($pre . 'hero_photos')));
  $focusKey = $pre . 'hero_focus';
  $heroIg = (string) $r->setting($pre . 'hero_instagram');
  if ($pre !== '' && $heroIg === '' && $heroVid === '' && ! $rawPics) {
      $focusKey = 'hero_focus';
      $heroIg = (string) $r->setting('hero_instagram');
      $heroVid = (string) $r->setting('hero_video');
      $rawPics = array_values(array_filter((array) $r->setting('hero_photos')));
  }
  $focusMap = (array) $r->setting($focusKey);
  $fpos = fn ($k) => isset($focusMap[$k]) ? 'object-position:' . str_replace(' ', '% ', $focusMap[$k]) . '%' : '';
  $heroPos = array_map($fpos, $rawPics);
  $heroPics = array_map(fn ($p) => $disk->url($p), $rawPics);
  if ($fallback && ! $heroPics) { $heroPics = [$fallback]; }
  // A collection's page shows the collection's own photo.
  if (! empty($only)) { $heroVid = ''; $heroIg = ''; $heroPics = array_values((array) $only); }
@endphp
@if ($heroIg)
  <div class="hero-ig" style="height:100%;min-height:360px;display:flex;align-items:center;justify-content:center;overflow:auto;padding:24px;background:var(--brand-soft, #f3f1ec)">
    <blockquote class="instagram-media" data-instgrm-permalink="{{ $heroIg }}" data-instgrm-version="14" style="background:#fff;border:0;border-radius:12px;margin:0 auto;max-width:480px;min-width:280px;width:100%;padding:0">
      <a href="{{ $heroIg }}" target="_blank" rel="noopener" style="display:block;padding:40px 20px;text-align:center">{{ __('View this post on Instagram') }}</a>
    </blockquote>
  </div>
  @once<script async src="https://www.instagram.com/embed.js"></script>@endonce
@elseif ($heroVid)
  <video class="hero-vid" style="{{ $fpos('_video') }}" src="{{ $disk->url($heroVid) }}" @if ($heroPics) poster="{{ $heroPics[0] }}" @endif autoplay muted loop playsinline aria-label="{{ $r->name }}"></video>
@elseif (count($heroPics) > 1)
  <div class="hero-show" data-hero-show aria-label="{{ $r->name }}">
    @foreach ($heroPics as $i => $u)<img style="{{ $heroPos[$i] ?? '' }}" src="{{ $u }}" alt="{{ $i === 0 ? $r->name : '' }}" class="{{ $i === 0 ? 'on' : '' }}" @if ($i > 0) loading="lazy" @endif>@endforeach
    <div class="hero-dots">@foreach ($heroPics as $i => $u)<button type="button" class="{{ $i === 0 ? 'on' : '' }}" aria-label="Photo {{ $i + 1 }}"></button>@endforeach</div>
  </div>
  @once<script>
  /* Fade the slideshow every 5 seconds; dots jump to a photo. Stays on the first photo for people who prefer less motion. */
  document.querySelectorAll('[data-hero-show]').forEach(function (box) {
    var imgs = box.querySelectorAll('img'), dots = box.querySelectorAll('.hero-dots button'), i = 0, t;
    function go(n) { imgs[i].classList.remove('on'); dots[i].classList.remove('on'); i = (n + imgs.length) % imgs.length; imgs[i].classList.add('on'); dots[i].classList.add('on'); }
    function run() { clearInterval(t); if (!matchMedia('(prefers-reduced-motion: reduce)').matches) { t = setInterval(function () { go(i + 1); }, 5000); } }
    dots.forEach(function (d, n) { d.addEventListener('click', function () { go(n); run(); }); });
    run();
  });
  </script>@endonce
@elseif ($heroPics)
  <img style="{{ $heroPos[0] ?? '' }}" src="{{ $heroPics[0] }}" alt="{{ $r->name }}">
@else
  <span class="shc-noimg"></span>
@endif
