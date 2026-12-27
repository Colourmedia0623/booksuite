@extends('layouts.app')
@section('title', $p->name)
@section('heading', __('Printable menu'))
@php use App\Models\MenuPrint; $r = $restaurant; @endphp
@section('actions')
  <a class="btn btn-ghost" href="{{ route('app.menu.prints', $r) }}">{{ __('← All designs') }}</a>
  <a class="btn btn-primary" href="{{ route('app.menu.prints.show', [$r, $p]) }}" target="_blank" rel="noopener" data-print-link>{{ __('Print or PDF') }}</a>
@endsection
@section('content')
<div class="pe">
  <form class="card pe-form" method="post" action="{{ route('app.menu.prints.update', [$r, $p]) }}" data-pe data-live="{{ route('app.menu.prints.show', [$r, $p]) }}">@csrf
    <label class="field"><span>{{ __('Design name') }}</span><input name="name" value="{{ $p->name }}" maxlength="80"></label>
    <div class="grid-2">
      <label class="field"><span>{{ __('Menu') }}</span><select name="menu_id" data-menu-select>@foreach ($menus as $m)<option value="{{ $m->id }}" @selected($m->id === $p->menu_id)>{{ $m->name }}</option>@endforeach</select></label>
      <label class="field"><span>{{ __('Template') }}</span><select name="template" data-template>@foreach (MenuPrint::TEMPLATES as $k => $t)<option value="{{ $k }}" @selected($k === $p->template)>{{ $t['name'] }}</option>@endforeach</select></label>
    </div>
    <details open><summary>{{ __('Words') }}</summary>
      <label class="field"><span>{{ __('Title') }}</span><input name="title" value="{{ $d['title'] }}" maxlength="80"></label>
      <label class="field"><span>{{ __('Subtitle') }}</span><input name="subtitle" value="{{ $d['subtitle'] }}" maxlength="120"></label>
      <div class="grid-2">
        <label class="field"><span>{{ __('Big word') }} <small>{{ __('(e.g. Menu, Christmas, Bar)') }}</small></span><input name="word" value="{{ $d['word'] }}" maxlength="30"></label>
        <label class="field"><span>{{ __('Small word') }} <small>{{ __('(e.g. The)') }}</small></span><input name="word2" value="{{ $d['word2'] }}" maxlength="30"></label>
      </div>
      <label class="field"><span>{{ __('Introduction') }} <small>{{ __('(optional)') }}</small></span><textarea name="intro" rows="2" maxlength="600">{{ $d['intro'] }}</textarea></label>
      <label class="field"><span>{{ __('Footer') }}</span><input name="footer" value="{{ $d['footer'] }}" maxlength="300"></label>
    </details>
    <details open><summary>{{ __('Page') }}</summary>
      <div class="grid-2">
        <label class="field"><span>{{ __('Paper') }}</span><select name="paper">@foreach (MenuPrint::PAPERS as $k => $l)<option value="{{ $k }}" @selected($d['paper'] === $k)>{{ $l }}</option>@endforeach</select></label>
        <label class="field"><span>{{ __('Columns') }}</span><select name="columns">@foreach ([1, 2, 3] as $c)<option @selected($d['columns'] === $c)>{{ $c }}</option>@endforeach</select></label>
      </div>
      <label class="check"><input type="hidden" name="landscape" value="0"><input type="checkbox" name="landscape" value="1" @checked($d['landscape'])> {{ __('Landscape') }}</label>
      <label class="field"><span>{{ __('Text size') }} <small data-sizeval>{{ $d['size'] }}%</small></span><input type="range" name="size" min="70" max="140" step="5" value="{{ $d['size'] }}"></label>
    </details>
    <details open><summary>{{ __('Look') }}</summary>
      <div class="grid-2">
        <label class="field"><span>{{ __('Title style') }}</span><select name="title_style">@foreach (MenuPrint::TITLE_STYLES as $k => $l)<option value="{{ $k }}" @selected($d['title_style'] === $k)>{{ $l }}</option>@endforeach</select></label>
        <label class="field"><span>{{ __('Title font') }}</span><select name="display">@foreach (MenuPrint::FONTS as $k => [$l])<option value="{{ $k }}" @selected($d['display'] === $k)>{{ $l }}</option>@endforeach</select></label>
        <label class="field"><span>{{ __('Drawing') }}</span><select name="deco">@foreach (MenuPrint::DECOS as $k => $l)<option value="{{ $k }}" @selected($d['deco'] === $k)>{{ $l }}</option>@endforeach</select></label>
        <div class="field pe-art" data-artbox style="grid-column:1 / -1">
          <span>{{ __('Your pictures') }} <small>{{ __('(PNG, JPG or WebP, up to 6 MB. Use pictures you have the right to use.)') }}</small></span>
          <div class="pe-art-grid" data-artgrid>
            @foreach ($art as $a)
              <label class="pe-art-pic"><input type="radio" name="art" value="{{ $a }}" @checked($d['art'] === $a)><img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($a) }}" alt=""><button type="button" data-art-del="{{ $a }}" title="{{ __('Remove this picture') }}">×</button></label>
            @endforeach
            <label class="pe-art-up"><input type="file" accept="image/png,image/jpeg,image/webp,image/avif,image/heic,image/heif" data-art-up hidden><span>{{ __('+ Upload') }}</span></label>
          </div>
          <label class="field" style="margin-top:8px"><span>{{ __('Start it') }}</span><select name="art_place">@foreach (MenuPrint::ART_PLACES as $k => $l)<option value="{{ $k }}" @selected($d['art_place'] === $k)>{{ $l }}</option>@endforeach</select></label>
        </div>
        <label class="field"><span>{{ __('Drawing size') }} <small data-dsval>{{ $d['deco_size'] }}%</small></span><input type="range" name="deco_size" min="30" max="200" step="5" value="{{ $d['deco_size'] }}"></label>
        <label class="field"><span>{{ __('Space for dishes') }} <small data-roomval>{{ $d['room'] }}%</small></span><input type="range" name="room" min="40" max="100" step="2" value="{{ $d['room'] }}"></label>
        <div class="field" style="grid-column:1 / -1;margin-top:-6px"><span class="muted" style="font-size:13px">{{ __('Drag the drawing in the preview to move it.') }} <button type="button" class="linkbtn" data-deco-reset>{{ __('Reset position') }}</button></span>
          <input type="hidden" name="deco_x" value="{{ $d['deco_x'] }}"><input type="hidden" name="deco_y" value="{{ $d['deco_y'] }}"></div>
        <label class="field"><span>{{ __('Dish names') }}</span><select name="dishcase"><option value="normal" @selected($d['dishcase'] === 'normal')>{{ __('As typed') }}</option><option value="upper" @selected($d['dishcase'] === 'upper')>{{ __('SPACED CAPITALS') }}</option></select></label>
      </div>
      <div class="grid-2">
        <label class="field"><span>{{ __('Heading font') }}</span><select name="head">@foreach (MenuPrint::FONTS as $k => [$l])<option value="{{ $k }}" @selected($d['head'] === $k)>{{ $l }}</option>@endforeach</select></label>
        <label class="field"><span>{{ __('Text font') }}</span><select name="body">@foreach (MenuPrint::FONTS as $k => [$l])<option value="{{ $k }}" @selected($d['body'] === $k)>{{ $l }}</option>@endforeach</select></label>
      </div>
      <div class="grid-3">
        <label class="field"><span>{{ __('Background') }}</span><input type="color" name="bg" value="{{ $d['bg'] }}"></label>
        <label class="field"><span>{{ __('Text') }}</span><input type="color" name="ink" value="{{ $d['ink'] }}"></label>
        <label class="field"><span>{{ __('Accent') }}</span><input type="color" name="accent" value="{{ $d['accent'] }}"></label>
      </div>
      <div class="grid-2">
        <label class="field"><span>{{ __('Line up') }}</span><select name="align"><option value="left" @selected($d['align'] === 'left')>{{ __('Left') }}</option><option value="center" @selected($d['align'] === 'center')>{{ __('Centred') }}</option></select></label>
        <label class="field"><span>{{ __('Prices') }}</span><select name="price"><option value="right" @selected($d['price'] === 'right')>{{ __('On the right') }}</option><option value="dots" @selected($d['price'] === 'dots')>{{ __('Dotted line to the right') }}</option><option value="after" @selected($d['price'] === 'after')>{{ __('After the name') }}</option></select></label>
        <label class="field"><span>{{ __('Section headings') }}</span><select name="rule">@foreach (['none' => 'Plain', 'line' => 'Underlined', 'dash' => 'Dashed line', 'bar' => 'Side bar', 'pill' => 'Coloured label', 'card' => 'Boxes', 'ornament' => 'Ornament ❦', 'leaf' => 'Leaf ❧', 'wave' => 'Wave 〰', 'dot' => 'Dot •', 'short' => 'Short line between sections', 'bullets' => '• Dots either side •'] as $k => $l)<option value="{{ $k }}" @selected($d['rule'] === $k)>{{ $l }}</option>@endforeach</select></label>
        <label class="field"><span>{{ __('Border') }}</span><select name="frame"><option value="none" @selected($d['frame'] === 'none')>{{ __('None') }}</option><option value="line" @selected($d['frame'] === 'line')>{{ __('Single line') }}</option><option value="double" @selected($d['frame'] === 'double')>{{ __('Double line') }}</option></select></label>
        <label class="field"><span>{{ __('Headings') }}</span><select name="case"><option value="upper" @selected($d['case'] === 'upper')>{{ __('CAPITALS') }}</option><option value="small" @selected($d['case'] === 'small')>{{ __('Small capitals') }}</option><option value="wide" @selected($d['case'] === 'wide')>{{ __('S P A C E D CAPITALS') }}</option><option value="normal" @selected($d['case'] === 'normal')>{{ __('As typed') }}</option></select></label>
      </div>
    </details>
    <details open data-backbox><summary>{{ __('Back of the menu') }}</summary>
      <label class="field"><span>{{ __('On the back') }}</span><select name="back" data-back>@foreach (MenuPrint::BACKS as $k => $l)<option value="{{ $k }}" @selected($d['back'] === $k)>{{ $l }}</option>@endforeach</select></label>
      <div data-show="sections">
        @if ($p->menu && $p->menu->sections->isNotEmpty())
          <div class="pe-place">
            @foreach ($p->menu->sections as $s)
              @php $at = $d['place'][$s->id] ?? 'front'; @endphp
              <div class="pe-place-row"><b>{{ $s->name }}</b>
                <span class="seg seg-sm">@foreach (['front' => 'Front', 'back' => 'Back', 'off' => 'Leave off'] as $v => $l)<label><input type="radio" name="place[{{ $s->id }}]" value="{{ $v }}" @checked($at === $v)> {{ $l }}</label>@endforeach</span>
              </div>
            @endforeach
          </div>
        @else
          <p class="muted">{{ __('This menu has no sections yet.') }}</p>
        @endif
      </div>
      <div data-show="menu">
        <label class="field"><span>{{ __('Which menu goes on the back?') }}</span><select name="back_menu"><option value="0">{{ __('Choose a menu…') }}</option>@foreach ($menus as $m)@continue($m->id === $p->menu_id)<option value="{{ $m->id }}" @selected($d['back_menu'] === $m->id)>{{ $m->name }}</option>@endforeach</select></label>
      </div>
      <div data-show="sections menu cover">
        <div class="grid-2">
          <label class="field"><span>{{ __('Big word on the back') }} <small>{{ __('(e.g. Desserts, Drinks, Welcome)') }}</small></span><input name="back_word" value="{{ $d['back_word'] }}" maxlength="30"></label>
          <label class="field"><span>{{ __('Subtitle on the back') }}</span><input name="back_sub" value="{{ $d['back_sub'] }}" maxlength="120"></label>
        </div>
      </div>
      <div data-show="cover">
        <label class="field"><span>{{ __('Words for the back cover') }} <small>{{ __('(your story, opening times, private dining…)') }}</small></span><textarea name="back_text" rows="5" maxlength="1200">{{ $d['back_text'] }}</textarea></label>
      </div>
      <p class="muted" style="font-size:13px;margin:0" data-show="sections menu cover">{{ __('Both sides print together. Print on both sides, flipping on the long edge.') }}</p>
    </details>
    <details open><summary>{{ __('What to show') }}</summary>
      @foreach (['fit' => 'Shrink to fit on one page', 'show_prices' => 'Prices', 'show_currency' => 'Currency sign on prices (untick for 12.50 instead of ' . \App\Support\Region::money(1250) . ')', 'show_desc' => 'Descriptions', 'show_diet' => 'Dietary labels (V, VG, GF…) and key', 'show_allergens' => 'Allergens under each dish', 'show_kcal' => 'Calories', 'show_notice' => 'Allergy notice', 'show_soldout' => 'Include dishes marked sold out'] as $k => $l)
        <label class="check"><input type="hidden" name="{{ $k }}" value="0"><input type="checkbox" name="{{ $k }}" value="1" @checked($d[$k])> {{ $l }}</label>
      @endforeach
      @if ($p->menu && $p->menu->sections->isNotEmpty())
        <div class="field"><span>{{ __('Sections') }} <small>{{ __('(none ticked = all)') }}</small></span>
          <div class="chips">@foreach ($p->menu->sections as $s)<label class="chip"><input type="checkbox" name="sections[]" value="{{ $s->id }}" @checked(in_array($s->id, $d['sections']))> {{ $s->name }}</label>@endforeach</div></div>
      @endif
    </details>
    <div class="row" style="gap:8px;flex-wrap:wrap;margin-top:10px">
      <button class="btn btn-primary">{{ __('Save') }}</button>
      <button class="btn btn-ghost" name="reset" value="1">{{ __('Reset to template') }}</button>
    </div>
  </form>
  <div class="pe-preview">
    <iframe src="{{ route('app.menu.prints.show', [$r, $p]) }}?live={{ urlencode(json_encode(['template' => $p->template] + ($p->design ?? []))) }}" title="{{ __('Preview') }}" data-frame></iframe>
    <div class="row" style="gap:8px;justify-content:center;margin-top:8px">
      <button class="btn btn-ghost btn-sm" type="button" data-copy="{{ \App\Http\Controllers\App\MenuPrintController::shareUrl($p) }}" title="{{ __('A private link to the saved design, e.g. for a print shop') }}">{{ __('Copy share link') }}</button>
      <form method="post" action="{{ route('app.menu.prints.copy', [$r, $p]) }}">@csrf<button class="btn btn-ghost btn-sm">{{ __('Make a copy') }}</button></form>
      <form method="post" action="{{ route('app.menu.prints.destroy', [$r, $p]) }}" data-confirm="Delete this design?">@csrf<button class="btn btn-danger btn-sm">{{ __('Delete') }}</button></form>
    </div>
  </div>
</div>
<script>
(function () {
  var f = document.querySelector('[data-pe]'), frame = document.querySelector('[data-frame]'), timer = null;
  var T = @json(MenuPrint::TEMPLATES);
  function values() {
    var o = {};
    new FormData(f).forEach(function (v, k) {
      if (k === '_token' || k === 'name' || k === 'menu_id' || k === 'reset') { return; }
      if (k === 'sections[]') { (o.sections = o.sections || []).push(+v); return; }
      var pm = /^place\[(\d+)\]$/.exec(k); if (pm) { (o.place = o.place || {})[pm[1]] = v; return; }
      o[k] = v; // later checkbox value overrides the hidden "0"
    });
    if (!o.sections) { o.sections = []; }
    return o;
  }
  var printLink = document.querySelector('[data-print-link]');
  function update() {
    var u = f.getAttribute('data-live') + '?live=' + encodeURIComponent(JSON.stringify(values()));
    frame.src = u; printLink.href = u + '&autoprint=1';
  }
  f.addEventListener('input', function (e) {
    if (e.target.name === 'size') { document.querySelector('[data-sizeval]').textContent = e.target.value + '%'; }
    if (e.target.name === 'deco_size') { document.querySelector('[data-dsval]').textContent = e.target.value + '%'; }
    if (e.target.name === 'room') { document.querySelector('[data-roomval]').textContent = e.target.value + '%'; }
    clearTimeout(timer); timer = setTimeout(update, 350);
  });
  f.querySelector('[data-template]').addEventListener('change', function (e) {
    var t = T[e.target.value]; if (!t) { return; }
    var dflt = { display: t.head, title_style: 'name', deco: 'none', dishcase: 'normal', word: '', word2: '', deco_x: 0, deco_y: 0, deco_size: 100, room: t.deco === 'tree' ? 58 : 100 };
    ['head', 'body', 'bg', 'ink', 'accent', 'columns', 'align', 'price', 'rule', 'frame', 'case', 'display', 'title_style', 'deco', 'dishcase', 'word', 'word2', 'deco_x', 'deco_y', 'deco_size', 'room'].forEach(function (k) { var el = f.elements[k]; if (el) { el.value = t[k] !== undefined ? t[k] : dflt[k]; } });
    document.querySelector('[data-dsval]').textContent = f.elements.deco_size.value + '%'; document.querySelector('[data-roomval]').textContent = f.elements.room.value + '%';
    update();
  });
  printLink.href = frame.src + '&autoprint=1';
  // Dragged in the preview: keep where it ended up (the preview has already moved it).
  window.addEventListener('message', function (e) {
    if (e.origin !== location.origin || !e.data || !e.data.bsDeco) { return; }
    f.elements.deco_x.value = e.data.x; f.elements.deco_y.value = e.data.y;
    printLink.href = f.getAttribute('data-live') + '?live=' + encodeURIComponent(JSON.stringify(values())) + '&autoprint=1';
  });
  f.querySelector('[data-deco-reset]').addEventListener('click', function () { f.elements.deco_x.value = 0; f.elements.deco_y.value = 0; f.elements.deco_size.value = 100; document.querySelector('[data-dsval]').textContent = '100%'; update(); });
  // Your own pictures: show the library when "Your own picture" is chosen; upload and remove.
  var artBox = f.querySelector('[data-artbox]'), decoSel = f.elements.deco;
  function paintArt() { artBox.hidden = decoSel.value !== 'image'; }
  decoSel.addEventListener('change', paintArt); paintArt();
  var upUrl = @json(route('app.menu.prints.art', $r)), delUrl = @json(route('app.menu.prints.art.delete', $r)), csrf = document.querySelector('meta[name=csrf-token]').content;
  f.querySelector('[data-art-up]').addEventListener('change', function (e) {
    var file = e.target.files[0]; if (!file) { return; }
    var fd = new FormData(); fd.append('art', file);
    var lbl = e.target.nextElementSibling; lbl.textContent = 'Uploading…';
    fetch(upUrl, { method: 'POST', body: fd, headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' } })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
      .then(function (res) {
        lbl.textContent = '+ Upload'; e.target.value = '';
        if (!res.ok) { alert(res.j.message || 'That picture couldn’t be used. Try a PNG, JPG or WebP under 6 MB.'); return; }
        var ex = f.querySelector('input[name=art][value="' + res.j.path + '"]');
        if (!ex) {
          var l = document.createElement('label'); l.className = 'pe-art-pic';
          l.innerHTML = '<input type="radio" name="art"><img alt=""><button type="button" title="Remove this picture">×</button>';
          l.querySelector('input').value = res.j.path; l.querySelector('img').src = res.j.url; l.querySelector('button').setAttribute('data-art-del', res.j.path);
          f.querySelector('[data-artgrid]').insertBefore(l, f.querySelector('.pe-art-up')); ex = l.querySelector('input');
        }
        ex.checked = true; update();
      }).catch(function () { lbl.textContent = '+ Upload'; alert('Upload failed. Check your connection.'); });
  });
  f.querySelector('[data-artgrid]').addEventListener('click', function (e) {
    var b = e.target.closest('[data-art-del]'); if (!b) { return; }
    e.preventDefault();
    if (!confirm('Remove this picture? Menus using it will show no picture until you choose another.')) { return; }
    var fd = new FormData(); fd.append('path', b.getAttribute('data-art-del'));
    fetch(delUrl, { method: 'POST', body: fd, headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' } }).then(function (r) { if (r.ok) { b.closest('label').remove(); update(); } });
  });
  var backSel = f.querySelector('[data-back]');
  function paintBack() { var v = backSel.value; f.querySelectorAll('[data-show]').forEach(function (el) { el.hidden = el.getAttribute('data-show').split(' ').indexOf(v) < 0; }); }
  backSel.addEventListener('change', paintBack); paintBack();
  f.querySelector('[data-menu-select]').addEventListener('change', function () { f.requestSubmit(); });
})();
</script>
@endsection
