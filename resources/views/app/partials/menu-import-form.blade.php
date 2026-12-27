{{-- Upload a menu (PDF or photo) and let AI type it in. --}}
<form method="post" action="{{ route('app.menu.import', $r) }}" enctype="multipart/form-data" class="menu-import" data-menu-import>@csrf
  <p style="margin:0 0 10px"><b>{{ __('Already have a menu?') }}</b> {{ __('Upload it as a PDF or a photo and we’ll type it in for you: sections, dishes, descriptions, prices and any dietary labels it shows. It arrives hidden, so you can check it first.') }}</p>
  <div class="row" style="gap:10px;flex-wrap:wrap;align-items:center">
    <input type="file" name="file" accept="application/pdf,image/jpeg,image/png,image/webp" required aria-label="{{ __('Menu file') }}">
    <input class="input" name="name" placeholder="{{ __('Menu name (optional)') }}" maxlength="80" style="max-width:220px">
    <button class="btn btn-primary">{{ __('Upload and read') }}</button>
  </div>
  @error('file')<p class="err" style="margin:8px 0 0">{{ $message }}</p>@enderror
  <small class="muted" style="display:block;margin-top:8px">{{ __('PDF up to 100 pages, or a JPG or PNG photo. Allergens are only added where your menu lists them, so check them before you show the menu.') }}</small>
</form>
<script>document.querySelectorAll('[data-menu-import]').forEach(function (f) { f.addEventListener('submit', function () { var b = f.querySelector('button'); b.disabled = true; b.textContent = 'Uploading…'; }); });</script>
