{{--
  Pictures for a product or collection: what's saved, as thumbnails (the first is the main one), each with a
  Remove tick; and an "Add photos" picker that takes several at once and shows them before saving.
  Needs $main (url or null), $extras (list of [id-or-key, url]); posts remove_photo, remove_photos[], photos[].
--}}
@php $hasAny = $main || count($extras); @endphp
<div class="pset">
  @if ($hasAny)
    <div class="pset-grid">
      @if ($main)
        <label class="pset-tile"><img src="{{ $main }}" alt=""><span class="pset-main">{{ __('Main') }}</span><span class="pset-rm"><input type="checkbox" name="remove_photo" value="1"> {{ __('Remove') }}</span></label>
      @endif
      @foreach ($extras as [$key, $url])
        <label class="pset-tile"><img src="{{ $url }}" alt="" loading="lazy"><span class="pset-rm"><input type="checkbox" name="remove_photos[]" value="{{ $key }}"> {{ __('Remove') }}</span></label>
      @endforeach
    </div>
  @endif
  <label class="pset-drop">
    <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp,image/avif,image/heic,image/heif" multiple data-pset-input>
    <b>{{ __('+ Add photos') }}</b> <span class="muted">{{ __('choose several at once (up to 12) · JPEG, PNG, WebP, AVIF or HEIC, up to 8 MB each') }}</span>
  </label>
  <div class="pset-grid pset-new" data-pset-new hidden></div>
  <p class="muted" style="font-size:12.5px;margin:6px 0 0">{{ $hasAny ? __('The first picture is the main one. New photos are added after the ones you have; if you remove the main one, the next becomes the main.') : __('The first photo you choose becomes the main one.') }}</p>
</div>
@once
<script>
/* Show the chosen pictures straight away, before saving; a picture can be taken out of the choice again. */
document.addEventListener('change', function (e) {
  var input = e.target.closest('[data-pset-input]'); if (!input) { return; }
  var box = input.closest('.pset').querySelector('[data-pset-new]');
  var files = Array.prototype.slice.call(input.files || []);
  box.innerHTML = ''; box.hidden = !files.length;
  if (files.length > 12) { box.innerHTML = '<p class="err" style="grid-column:1/-1;margin:0">Only the first 12 will be added. Choose up to 12 at a time.</p>'; files = files.slice(0, 12); }
  files.forEach(function (f, i) {
    var t = document.createElement('div'); t.className = 'pset-tile';
    var ok = /^image\/(jpeg|png|webp|avif|gif)$/.test(f.type);
    t.innerHTML = (ok ? '<img alt="">' : '<span class="pset-noprev">' + (f.name.split('.').pop() || '').toUpperCase() + '</span>') + '<span class="pset-rm">' + (f.size > 8 * 1048576 ? '<b style="color:#b3261e">Over 8 MB</b>' : 'New') + ' · <button type="button" class="linkish" data-pset-drop="' + i + '">Take out</button></span>';
    if (ok) { t.querySelector('img').src = URL.createObjectURL(f); }
    box.appendChild(t);
  });
});
document.addEventListener('click', function (e) {
  var b = e.target.closest('[data-pset-drop]'); if (!b) { return; }
  var input = b.closest('.pset').querySelector('[data-pset-input]'), dt = new DataTransfer(), skip = +b.getAttribute('data-pset-drop');
  Array.prototype.forEach.call(input.files, function (f, i) { if (i !== skip) { dt.items.add(f); } });
  input.files = dt.files; input.dispatchEvent(new Event('change', { bubbles: true }));
});
</script>
@endonce
