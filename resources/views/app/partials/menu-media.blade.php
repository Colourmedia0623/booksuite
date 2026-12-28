{{-- Pictures or a video beside the public menu. Needs $r. --}}
@php
  $disk = \Illuminate\Support\Facades\Storage::disk('public');
  $mPics = array_values(array_filter((array) $r->setting('menu_hero_photos')));
  $mVid = (string) $r->setting('menu_hero_video');
  $mIg = (string) $r->setting('menu_hero_instagram');
  $own = $mPics || $mVid !== '' || $mIg !== '';
  $brandPics = array_values(array_filter((array) $r->setting('hero_photos')));
  $brandVid = (string) $r->setting('hero_video');
  $classic = $r->setting('menu_layout') === 'classic';
  $focus = (array) $r->setting('menu_hero_focus');
  $fxy = fn ($k) => explode(' ', $focus[$k] ?? '50 50');
@endphp
<details class="card" style="margin-bottom:16px" @if ($errors->has('menu_hero_photos.*') || $errors->has('menu_hero_video')) open @endif>
  <summary style="cursor:pointer;font-weight:700">{{ __('Pictures or video beside your menu') }}
    <small class="muted" style="font-weight:400">· {{ $mIg !== '' ? __('Showing an Instagram post') : ($own ? __('Your menu’s own') : __('Using your Brand pictures')) }}</small></summary>
  <div style="margin-top:12px">
    @if ($classic)
      <p class="notice notice-warn" style="margin:0 0 12px">{{ __('Your menu page uses the Plain card layout, so these don’t show yet. Choose Photo beside the menu under Page layout (top right).') }}</p>
    @endif
    <p class="muted" style="margin:0 0 12px">{{ __('They fill the left of your public menu page on wide screens and sit above the menu on phones. Add several photos for a slideshow, or a video that plays silently on a loop. With none here, the menu uses the pictures from Design, Brand.') }}
      <a href="{{ route('app.design.brand', $r) }}">{{ __('Open Brand') }}</a></p>
    @if (! $own && ($brandPics || $brandVid))
      <p class="lbl" style="margin:0 0 6px">{{ __('Showing now, from Brand') }}</p>
      <div class="bk-heros">
        @if ($brandVid)<div class="bk-hero"><video src="{{ $disk->url($brandVid) }}" muted loop playsinline autoplay style="width:100%;aspect-ratio:1;object-fit:cover;border-radius:8px"></video></div>@endif
        @foreach ($brandPics as $p)<div class="bk-hero"><img src="{{ $disk->url($p) }}" alt="" style="width:100%;aspect-ratio:1;object-fit:cover;border-radius:8px"></div>@endforeach
      </div>
    @endif
    <form method="post" action="{{ route('app.menu.media', $r) }}" enctype="multipart/form-data">@csrf
      @if ($mPics)
        <p class="lbl" style="margin:0 0 6px">{{ __('Your menu’s photos') }} <small class="muted">{{ __('(click the part of each photo that should always stay in view; drag to change the order)') }}</small></p>
        <div class="bk-heros mh-grid" data-menu-hero-sort>
          @foreach ($mPics as $p)
            @php [$fx, $fy] = $fxy($p); @endphp
            <div class="bk-hero" draggable="true"><input type="hidden" name="menu_hero_order[]" value="{{ $p }}">
              <div class="mh-focus" data-focus title="{{ __('Click to set the focus') }}">
                <img src="{{ $disk->url($p) }}" alt="" draggable="false">
                <span class="mh-dot" style="left:{{ $fx }}%;top:{{ $fy }}%"></span>
                <input type="hidden" name="menu_hero_focus[{{ $p }}]" value="{{ $fx }} {{ $fy }}">
              </div>
              <label class="check" style="font-size:13px"><input type="checkbox" name="menu_hero_remove[]" value="{{ $p }}"> {{ __('Remove') }}</label></div>
          @endforeach
        </div>
        <div class="mh-preview" data-focus-preview hidden>
          <p class="lbl" style="margin:0 0 6px">{{ __('How it fills the panel') }}</p>
          <div class="row" style="gap:12px;align-items:flex-end;flex-wrap:wrap">
            <div><div class="mh-box mh-tall"><img alt=""></div><small class="muted">{{ __('Computer') }}</small></div>
            <div><div class="mh-box mh-wide"><img alt=""></div><small class="muted">{{ __('Phone') }}</small></div>
          </div>
        </div>
      @endif
      <div class="grid-2" style="gap:14px">
        <label class="field"><span>{{ __('Add photos') }} <small class="muted">{{ __('(:v1 of 8; JPG, PNG or WebP, up to 8MB each. Tall or square photos fill the panel best.)', ['v1' => count($mPics)]) }}</small></span>
          <input type="file" name="menu_hero_photos[]" accept="image/jpeg,image/png,image/webp" multiple class="input"></label>
        <div>
          <label class="field" style="margin:0"><span>{{ __('Video') }} <small class="muted">{{ __('(MP4, WebM or MOV, up to 40MB. A video shows instead of the photos.)') }}</small></span>
            <input type="file" name="menu_hero_video" accept="video/mp4,video/webm,video/quicktime" class="input"></label>
          @if ($mVid)
            @php [$vx, $vy] = $fxy('_video'); @endphp
            <div class="mh-focus" data-focus title="{{ __('Click to set the focus') }}" style="width:220px;margin-top:8px">
              <video src="{{ $disk->url($mVid) }}" muted loop playsinline autoplay></video>
              <span class="mh-dot" style="left:{{ $vx }}%;top:{{ $vy }}%"></span>
              <input type="hidden" name="menu_hero_focus[_video]" value="{{ $vx }} {{ $vy }}">
            </div>
            <small class="muted">{{ __('Click the part of the video that should stay in view.') }}</small>
            <label class="check" style="margin-top:6px"><input type="checkbox" name="remove_menu_hero_video" value="1"> {{ __('Remove video') }}</label>
          @endif
        </div>
      </div>
      <label class="field" style="margin-top:12px"><span>{{ __('Or show an Instagram post') }} <small class="muted">{{ __('(paste the link to a post or reel; it shows instead of the photos and video. Leave empty to use the photos.)') }}</small></span>
        <input class="input" type="url" name="menu_hero_instagram" value="{{ old('menu_hero_instagram', $mIg) }}" placeholder="https://www.instagram.com/p/…"></label>
      @error('menu_hero_instagram')<p class="notice notice-warn">{{ $message }}</p>@enderror
      @error('menu_hero_photos.*')<p class="notice notice-warn">{{ $message }}</p>@enderror
      @error('menu_hero_video')<p class="notice notice-warn">{{ $message }}</p>@enderror
      <button class="btn btn-primary btn-sm" style="margin-top:10px">{{ __('Save pictures') }}</button>
    </form>
  </div>
</details>
@once
<style>
  .mh-focus { position: relative; cursor: crosshair; border-radius: 8px; overflow: hidden; line-height: 0; background: #eee; }
  .mh-focus img, .mh-focus video { width: 100%; height: auto; display: block; }
  .mh-dot { position: absolute; width: 22px; height: 22px; margin: -11px 0 0 -11px; border-radius: 50%; border: 3px solid #fff; background: rgba(31,42,31,.55); box-shadow: 0 0 0 1px rgba(0,0,0,.35); pointer-events: none; }
  .mh-grid { grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); }
  .mh-box { border-radius: 10px; overflow: hidden; background: #eee; }
  .mh-box img { width: 100%; height: 100%; object-fit: cover; display: block; }
  .mh-tall { width: 120px; height: 170px; }
  .mh-wide { width: 220px; height: 124px; }
</style>
<script>
/* Click a photo or the video to choose the part that stays in view; the preview shows how it fills the panel. */
(function () {
  var prev = document.querySelector('[data-focus-preview]');
  function show(box, x, y) {
    if (!prev) { return; }
    var img = box.querySelector('img'); if (!img) { return; }
    prev.hidden = false;
    prev.querySelectorAll('.mh-box img').forEach(function (p) { p.src = img.src; p.style.objectPosition = x + '% ' + y + '%'; });
  }
  document.querySelectorAll('[data-focus]').forEach(function (box) {
    box.addEventListener('click', function (e) {
      var r = box.getBoundingClientRect();
      var x = Math.round(Math.max(0, Math.min(100, (e.clientX - r.left) / r.width * 100)));
      var y = Math.round(Math.max(0, Math.min(100, (e.clientY - r.top) / r.height * 100)));
      box.querySelector('.mh-dot').style.left = x + '%'; box.querySelector('.mh-dot').style.top = y + '%';
      box.querySelector('input[type=hidden]').value = x + ' ' + y;
      show(box, x, y);
    });
  });
})();
/* Drag the menu's photos into the order they should show. */
(function () {
  var box = document.querySelector('[data-menu-hero-sort]'); if (!box) { return; }
  var drag = null;
  box.addEventListener('dragstart', function (e) { drag = e.target.closest('.bk-hero'); if (drag) { drag.classList.add('dragging'); try { e.dataTransfer.setData('text/plain', ''); } catch (x) {} } });
  box.addEventListener('dragend', function () { if (drag) { drag.classList.remove('dragging'); } drag = null; });
  box.addEventListener('dragover', function (e) {
    e.preventDefault(); var over = e.target.closest('.bk-hero'); if (!over || !drag || over === drag) { return; }
    var r = over.getBoundingClientRect(); box.insertBefore(drag, (e.clientX - r.left) > r.width / 2 ? over.nextSibling : over);
  });
})();
</script>
@endonce
