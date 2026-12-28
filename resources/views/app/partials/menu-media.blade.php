{{-- Pictures or a video beside the public menu. Needs $r. --}}
@php
  $disk = \Illuminate\Support\Facades\Storage::disk('public');
  $mPics = array_values(array_filter((array) $r->setting('menu_hero_photos')));
  $mVid = (string) $r->setting('menu_hero_video');
  $own = $mPics || $mVid !== '';
  $brandPics = array_values(array_filter((array) $r->setting('hero_photos')));
  $brandVid = (string) $r->setting('hero_video');
  $classic = $r->setting('menu_layout') === 'classic';
@endphp
<details class="card" style="margin-bottom:16px" @if ($errors->has('menu_hero_photos.*') || $errors->has('menu_hero_video')) open @endif>
  <summary style="cursor:pointer;font-weight:700">{{ __('Pictures or video beside your menu') }}
    <small class="muted" style="font-weight:400">· {{ $own ? __('Your menu’s own') : __('Using your Brand pictures') }}</small></summary>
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
        <p class="lbl" style="margin:0 0 6px">{{ __('Your menu’s photos') }} <small class="muted">{{ __('(drag to change the order)') }}</small></p>
        <div class="bk-heros" data-menu-hero-sort>
          @foreach ($mPics as $p)
            <div class="bk-hero" draggable="true"><input type="hidden" name="menu_hero_order[]" value="{{ $p }}">
              <img src="{{ $disk->url($p) }}" alt="" draggable="false" style="width:100%;aspect-ratio:1;object-fit:cover;border-radius:8px">
              <label class="check" style="font-size:13px"><input type="checkbox" name="menu_hero_remove[]" value="{{ $p }}"> {{ __('Remove') }}</label></div>
          @endforeach
        </div>
      @endif
      <div class="grid-2" style="gap:14px">
        <label class="field"><span>{{ __('Add photos') }} <small class="muted">{{ __('(:v1 of 8; JPG, PNG or WebP, up to 8MB each. Tall or square photos fill the panel best.)', ['v1' => count($mPics)]) }}</small></span>
          <input type="file" name="menu_hero_photos[]" accept="image/jpeg,image/png,image/webp" multiple class="input"></label>
        <div>
          <label class="field" style="margin:0"><span>{{ __('Video') }} <small class="muted">{{ __('(MP4, WebM or MOV, up to 40MB. A video shows instead of the photos.)') }}</small></span>
            <input type="file" name="menu_hero_video" accept="video/mp4,video/webm,video/quicktime" class="input"></label>
          @if ($mVid)
            <video src="{{ $disk->url($mVid) }}" muted loop playsinline autoplay style="width:160px;aspect-ratio:1;object-fit:cover;border-radius:8px;margin-top:8px"></video>
            <label class="check" style="margin-top:6px"><input type="checkbox" name="remove_menu_hero_video" value="1"> {{ __('Remove video') }}</label>
          @endif
        </div>
      </div>
      @error('menu_hero_photos.*')<p class="notice notice-warn">{{ $message }}</p>@enderror
      @error('menu_hero_video')<p class="notice notice-warn">{{ $message }}</p>@enderror
      <button class="btn btn-primary btn-sm" style="margin-top:10px">{{ __('Save pictures') }}</button>
    </form>
  </div>
</details>
@once
<script>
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
