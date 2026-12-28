@extends('layouts.app')
@section('title', __('Brand kit'))
@section('heading', __('Brand kit'))
@php $r = $restaurant; $fonts = \App\Support\DesignKit::fonts(); @endphp
@section('actions')<a class="btn btn-ghost" href="{{ route('app.design', $r) }}">{{ __('← Design studio') }}</a>@endsection
@section('content')
<form method="post" action="{{ route('app.design.brand.save', $r) }}" enctype="multipart/form-data" class="brand-kit">@csrf
  @if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
  <div class="card">
    <h2>{{ __('Logo') }}</h2>
    <p class="muted" style="margin-top:0">{{ __('Shown on emails, your booking page, vouchers, QR cards and posters (where switched on). A PNG with a see-through background works best. Up to 4MB.') }}</p>
    <div class="bk-row">
      <div class="bk-img bk-logo">@if ($logo)<img src="{{ $logo }}" alt="{{ __('Your logo') }}">@else<span class="muted">{{ __('No logo yet') }}</span>@endif</div>
      <div><input type="file" name="logo" accept="image/png,image/jpeg,image/webp,image/avif,image/heic,image/heif">
        @if ($logo)<label class="check" style="margin-top:8px"><input type="checkbox" name="remove_logo" value="1"> {{ __('Remove logo') }}</label>@endif</div>
    </div>
  </div>
  <div class="card">
    <h2>{{ __('Photo') }}</h2>
    <p class="muted" style="margin-top:0">{{ __('A wide photo of your food or room, for email banners, the booking page, vouchers and posters. Only use photos you own or have permission to use. Up to 8MB.') }}</p>
    <div class="bk-row">
      <div class="bk-img bk-photo">@if ($photo)<img src="{{ $photo }}" alt="{{ __('Your photo') }}">@else<span class="muted">{{ __('No photo yet') }}</span>@endif</div>
      <div><input type="file" name="photo" accept="image/jpeg,image/png,image/webp,image/avif,image/heic,image/heif">
        @if ($photo)<label class="check" style="margin-top:8px"><input type="checkbox" name="remove_photo" value="1"> {{ __('Remove photo') }}</label>@endif</div>
    </div>
  </div>
  @php $heroPhotos = array_values(array_filter((array) ($s['hero_photos'] ?? []))); $heroVideo = $s['hero_video'] ?? ''; $disk = \Illuminate\Support\Facades\Storage::disk('public'); @endphp
  <div class="card" id="slideshow">
    <h2>{{ __('Slideshow and video') }}</h2>
    <p class="muted" style="margin-top:0">{{ __('For the big panel on the left of your Modern booking and takeaway pages. Add several photos and they fade from one to the next, or add a short video that plays on a silent loop. With neither, your photo above is used. Only use photos and videos you own or have permission to use.') }}</p>
    @if ($heroPhotos)
      <p class="muted" style="font-size:13px;margin:0 0 6px">{{ __('Drag the photos into the order you want them to show, then save. The first one shows first.') }}</p>
      <div class="bk-heros" data-hero-sort>@foreach ($heroPhotos as $p)<div class="bk-hero" draggable="true"><input type="hidden" name="hero_order[]" value="{{ $p }}"><img src="{{ $disk->url($p) }}" alt="" draggable="false"><div class="bk-hero-bar"><button type="button" data-mv="-1" aria-label="{{ __('Move earlier') }}">‹</button><span class="bk-hero-n"></span><button type="button" data-mv="1" aria-label="{{ __('Move later') }}">›</button></div><label><input type="checkbox" name="hero_remove[]" value="{{ $p }}"> {{ __('Remove') }}</label></div>@endforeach</div>
      <script>
      (function () {
        var box = document.querySelector('[data-hero-sort]'); if (!box) { return; }
        var drag = null;
        function number() { box.querySelectorAll('.bk-hero').forEach(function (el, i) { el.querySelector('.bk-hero-n').textContent = i + 1; }); }
        box.addEventListener('dragstart', function (e) { drag = e.target.closest('.bk-hero'); if (drag) { drag.classList.add('dragging'); e.dataTransfer.effectAllowed = 'move'; try { e.dataTransfer.setData('text/plain', ''); } catch (x) {} } });
        box.addEventListener('dragend', function () { if (drag) { drag.classList.remove('dragging'); } drag = null; number(); });
        box.addEventListener('dragover', function (e) {
          if (!drag) { return; } e.preventDefault();
          var over = e.target.closest('.bk-hero'); if (!over || over === drag) { return; }
          var r = over.getBoundingClientRect(), after = (e.clientX - r.left) > r.width / 2;
          box.insertBefore(drag, after ? over.nextSibling : over);
        });
        box.addEventListener('click', function (e) {
          var b = e.target.closest('[data-mv]'); if (!b) { return; }
          var el = b.closest('.bk-hero');
          if (b.getAttribute('data-mv') === '-1' && el.previousElementSibling) { box.insertBefore(el, el.previousElementSibling); }
          if (b.getAttribute('data-mv') === '1' && el.nextElementSibling) { box.insertBefore(el.nextElementSibling, el); }
          number(); b.focus();
        });
        number();
      })();
      </script>
    @endif
    <label class="field"><span>{{ __('Add photos') }} <small class="muted">{{ __('(:v1 of 8; JPG, PNG or WebP, up to 8MB each. Tall or square photos fill the panel best.)', ['v1' => (count($heroPhotos))]) }}</small></span><input type="file" name="hero_photos[]" accept="image/jpeg,image/png,image/webp,image/avif,image/heic,image/heif" multiple></label>
    <div class="bk-row" style="margin-top:10px">
      <div class="bk-img bk-photo">@if ($heroVideo)<video src="{{ $disk->url($heroVideo) }}" muted loop playsinline autoplay style="width:100%;height:100%;object-fit:cover"></video>@else<span class="muted">{{ __('No video') }}</span>@endif</div>
      <div><label class="field" style="margin:0"><span>{{ __('Video') }} <small class="muted">{{ __('(MP4, WebM or MOV, up to 40MB. Plays silently on a loop; a video shows instead of the slideshow.)') }}</small></span><input type="file" name="hero_video" accept="video/mp4,video/webm,video/quicktime"></label>
        <p class="err" data-vid-err hidden></p>
        <script>
        /* Check the video's size before uploading, so a big file gets a clear message instead of a server error. */
        (function () {
          var input = document.querySelector('input[name=hero_video]'), err = document.querySelector('[data-vid-err]'); if (!input) { return; }
          input.addEventListener('change', function () {
            var f = input.files[0], mb = f ? f.size / 1048576 : 0;
            err.hidden = !(mb > 40);
            if (mb > 40) { err.textContent = 'That video is ' + Math.round(mb) + 'MB. Please use one under 40MB: a short clip (15 to 30 seconds) at 1280px wide with the sound removed is usually 3 to 10MB.'; input.value = ''; }
          });
          input.form.addEventListener('submit', function (e) {
            var total = 0; input.form.querySelectorAll('input[type=file]').forEach(function (i) { Array.prototype.forEach.call(i.files, function (f) { total += f.size; }); });
            if (total > 60 * 1048576) { e.preventDefault(); err.hidden = false; err.textContent = 'These files add up to ' + Math.round(total / 1048576) + 'MB, which is too much to upload at once. Please add fewer photos at a time, or a smaller video.'; }
          });
        })();
        </script>
        @if ($heroVideo)<label class="check" style="margin-top:8px"><input type="checkbox" name="remove_hero_video" value="1"> {{ __('Remove video') }}</label>@endif</div>
    </div>
    <label class="field" style="margin-top:12px"><span>{{ __('Or show an Instagram post') }} <small class="muted">{{ __('(paste the link to a post or reel; it shows instead of the photos and video on your booking, order and voucher pages. Leave empty to use the photos.)') }}</small></span>
      <input class="input" type="url" name="hero_instagram" value="{{ old('hero_instagram', $s['hero_instagram'] ?? '') }}" placeholder="https://www.instagram.com/p/…"></label>
    @error('hero_instagram')<p class="err">{{ $message }}</p>@enderror
  </div>
  <div class="card">
    <h2>{{ __('Colours and fonts') }}</h2>
    <div class="grid-4">
      <label class="field"><span>{{ __('Your colour') }}</span><input type="color" name="brand_colour" value="{{ $r->brand_colour ?: '#5f6d52' }}"><small class="hint">{{ __('Buttons, headers and accents.') }}</small></label>
      <label class="field"><span>{{ __('Text colour') }}</span><input type="color" name="w_text" value="{{ $s['w_text'] ?: '#2b2f27' }}"></label>
      <label class="field"><span>{{ __('Heading font') }}</span><select name="font_head">@foreach ($fonts as $k => [$l])<option value="{{ $k }}" @selected(($s['font_head'] ?? 'jakarta') === $k)>{{ $l }}</option>@endforeach</select></label>
      <label class="field"><span>{{ __('Text font') }}</span><select name="font_body">@foreach ($fonts as $k => [$l])<option value="{{ $k }}" @selected(($s['font_body'] ?? 'jakarta') === $k)>{{ $l }}</option>@endforeach</select></label>
    </div>
    <p class="muted" style="font-size:13px;margin:0">{{ __('Templates that use “your colour” change with it. In any design, “Use my brand colour and fonts” applies these.') }}</p>
  </div>
  <button class="btn btn-primary">{{ __('Save brand kit') }}</button>
</form>
@endsection
