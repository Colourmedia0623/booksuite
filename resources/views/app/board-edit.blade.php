@extends('layouts.app')
@section('title', $board->name)
@section('heading', $board->name)
@php use App\Models\{MenuBoard, MenuPrint}; $r = $restaurant; $n = $board->screenCount(); $where = []; foreach ($board->screens ?? [] as $i => $s) { foreach ($s['sections'] ?? [] as $sid) { $where[(int) $sid] = $i + 1; } } @endphp
@section('actions')<a class="btn btn-ghost" href="{{ route('app.boards', $r) }}">{{ __('← Menu screens') }}</a>@endsection
@section('content')
<div class="card">
  <div class="row" style="justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:10px">
    <h2 style="margin:0">{{ __('Your screens') }}</h2>
    <div class="mb-links">
      @for ($i = 1; $i <= $n; $i++)<a class="btn btn-ghost btn-sm" href="{{ $board->screenUrl($i) }}" target="_blank" rel="noopener">{{ __('Open screen :v1', ['v1' => ($i)]) }}</a>@endfor
      <a class="btn btn-primary btn-sm" href="{{ route('public.board.wall', $board->token) }}" target="_blank" rel="noopener">{{ __('See all screens together') }}</a>
    </div>
  </div>
  <iframe class="mb-wallprev" src="{{ route('public.board.wall', $board->token) }}" title="{{ __('All screens') }}"></iframe>
  <details style="margin-top:10px"><summary><b>{{ __('How to show these on your TVs') }}</b></summary>
    <ol style="margin:8px 0 0;padding-left:20px;line-height:1.6">
      <li>{{ __('On each TV, open the web browser (or use a streaming stick or small media player plugged into the TV).') }}</li>
      <li>{{ __('Go to that screen’s link. Copy them here:') }} @for ($i = 1; $i <= $n; $i++)<button type="button" class="btn btn-ghost btn-sm" data-copy="{{ $board->screenUrl($i) }}">{{ __('Copy screen :v1', ['v1' => ($i)]) }}</button> @endfor</li>
      <li>{{ __('Double-click (or press the TV browser’s full-screen button) to fill the screen. The menu scales itself to fit, and updates within 30 seconds when you change a dish.') }}</li>
    </ol>
    <form method="post" action="{{ route('app.boards.link', [$r, $board]) }}" style="margin-top:8px" onsubmit="return confirm('Make new links? The screens showing the old links will stop working until you open the new ones.')">@csrf<button class="btn btn-ghost btn-sm">{{ __('Make new links') }}</button></form>
  </details>
</div>

<form method="post" action="{{ route('app.boards.update', [$r, $board]) }}" data-board-form>@csrf
  <div class="grid-2" style="gap:18px;align-items:start;margin-top:18px">
    <div class="card">
      <h2>{{ __('Screens and layout') }}</h2>
      <label class="field"><span>{{ __('Name') }}</span><input name="name" maxlength="80" value="{{ $board->name }}" required></label>
      <div class="grid-2">
        <label class="field"><span>{{ __('Number of screens') }}</span><select name="count">@for ($i = 1; $i <= 6; $i++)<option value="{{ $i }}" @selected($i === $n)>{{ $i }}</option>@endfor</select></label>
        <label class="field"><span>{{ __('Screens hang') }}</span><select name="orientation"><option value="landscape" @selected($board->orientation === 'landscape')>{{ __('Landscape (wide)') }}</option><option value="portrait" @selected($board->orientation === 'portrait')>{{ __('Portrait (tall)') }}</option></select></label>
      </div>
      <label class="check" style="margin-bottom:12px"><input type="checkbox" name="resplit" value="1"> {{ __('Share the sections out evenly again') }}</label>
      <div class="mb-screens">
        @foreach ($board->screens as $i => $s)
          <div class="mb-screen">
            <h3>{{ __('Screen :v1', ['v1' => ($i + 1)]) }}</h3>
            <label class="field"><span>{{ __('Shows') }}</span><select name="screen[{{ $i }}][mode]" data-mode>
              <option value="menu" @selected(($s['mode'] ?? 'menu') === 'menu')>{{ __('Menu') }}</option>
              <option value="mixed" @selected(($s['mode'] ?? '') === 'mixed')>{{ __('Menu and a featured panel') }}</option>
              <option value="promo" @selected(($s['mode'] ?? '') === 'promo')>{{ __('Featured dishes and offers only') }}</option></select></label>
            <label class="field"><span>{{ __('Heading') }} <small>{{ __('e.g. “Brewed Coffee”') }}</small></span><input name="screen[{{ $i }}][title]" maxlength="60" value="{{ $s['title'] ?? '' }}"></label>
            <label class="field"><span>{{ __('Columns') }}</span><select name="screen[{{ $i }}][columns]">@foreach (['auto' => 'Fit automatically', '1' => '1', '2' => '2', '3' => '3', '4' => '4'] as $v => $t)<option value="{{ $v }}" @selected((string) ($s['columns'] ?? 'auto') === (string) $v)>{{ $t }}</option>@endforeach</select></label>
            <label class="field"><span>{{ __('Offer headline') }} <small>{{ __('optional, e.g. “Hot meals for :v1”', ['v1' => (\App\Support\Region::money(499))]) }}</small></span><input name="screen[{{ $i }}][headline]" maxlength="60" value="{{ $s['headline'] ?? '' }}"></label>
            <label class="field" style="margin-bottom:0"><span>{{ __('Offer small print') }}</span><input name="screen[{{ $i }}][subline]" maxlength="120" value="{{ $s['subline'] ?? '' }}"></label>
          </div>
        @endforeach
      </div>
      <h3 style="margin:18px 0 4px">{{ __('Which section goes on which screen') }}</h3>
      <p class="muted" style="font-size:13px;margin:0 0 8px">{{ __('Sections show in menu order on each screen.') }}</p>
      @foreach ($menus as $m)
        @continue($m->sections->isEmpty())
        <p style="margin:12px 0 4px;font-weight:800">{{ $m->name }}</p>
        <div class="mb-place">
          @foreach ($m->sections as $sec)
            <span>{{ $sec->name }} <small class="muted">({{ $sec->items->count() }})</small></span>
            <select name="place[{{ $sec->id }}]"><option value="0">{{ __('Not shown') }}</option>@for ($i = 1; $i <= $n; $i++)<option value="{{ $i }}" @selected(($where[$sec->id] ?? 0) === $i)>{{ __('Screen :v1', ['v1' => ($i)]) }}</option>@endfor</select>
          @endforeach
        </div>
      @endforeach
    </div>

    <div>
      <div class="card">
        <h2>{{ __('Look') }}</h2>
        <div class="mbt-grid" style="grid-template-columns:repeat(auto-fill,minmax(150px,1fr))">
          @foreach (MenuBoard::TEMPLATES as $key => $t)
            <label class="mbt" style="--bg: {{ $t['bg'] }}; --pn: {{ $t['panel'] }}; --ink: {{ $t['ink'] }}; --ac: {{ $t['accent'] }}">
              <input type="radio" name="template" value="{{ $key }}" @checked($board->template === $key)>
              <span class="mbt-tv mbt-{{ $t['style'] }}"><span class="mbt-col"><b style="font-family: {!! MenuPrint::FONTS[$t['head']][1] !!}">{{ __('Mains') }}</b><i></i><i></i><i></i></span><span class="mbt-col"><b style="font-family: {!! MenuPrint::FONTS[$t['head']][1] !!}">{{ __('Drinks') }}</b><i></i><i></i><em></em></span></span>
              <span class="mbt-name">{{ $t['name'] }}</span>
            </label>
          @endforeach
        </div>
        <p class="muted" style="font-size:13px;margin:12px 0 4px">{{ __('Colourways: one tap sets all five colours.') }}</p>
        <div class="mb-swatches">
          @foreach (MenuBoard::PALETTES as [$pname, $bg, $panel, $ink, $muted, $accent])
            <button type="button" class="mb-sw" title="{{ $pname }}" aria-label="{{ $pname }}" style="--a: {{ $bg }}; --b: {{ $accent }}" data-palette="{{ json_encode([$bg, $panel, $ink, $muted, $accent]) }}"><span></span><span></span></button>
          @endforeach
          <button type="button" class="mb-sw" title="{{ __('Your brand colour') }}" aria-label="{{ __('Use your brand colour') }}" style="--a: #ffffff; --b: {{ $r->brand_colour }}" data-palette="{{ json_encode(['#ffffff', '#f4f1ec', '#1f2421', '#6b716c', $r->brand_colour]) }}"><span></span><span></span></button>
        </div>
        <div class="grid-2">
          @foreach (['bg' => 'Background', 'panel' => 'Panels', 'ink' => 'Text', 'muted' => 'Small text', 'accent' => 'Accent and prices'] as $k => $t)
            <label class="field"><span>{{ $t }}</span><input type="color" name="{{ $k }}" value="{{ $look[$k] }}" data-colour="{{ $k }}"></label>
          @endforeach
        </div>
        <div class="grid-2">
          <label class="field"><span>{{ __('Heading font') }}</span><select name="head">@foreach (MenuPrint::FONTS as $k => [$t]) <option value="{{ $k }}" @selected($look['head'] === $k)>{{ $t }}</option>@endforeach</select></label>
          <label class="field"><span>{{ __('Text font') }}</span><select name="body">@foreach (MenuPrint::FONTS as $k => [$t]) <option value="{{ $k }}" @selected($look['body'] === $k)>{{ $t }}</option>@endforeach</select></label>
        </div>
        <label class="check"><input type="checkbox" name="reset_look" value="1"> {{ __('Go back to the template’s own colours and fonts') }}</label>
        <p class="muted" style="font-size:12.5px;margin:6px 0 0">{{ __('Choosing a different template also starts from its own colours.') }}</p>
      </div>
      <div class="card" style="margin-top:18px">
        <h2>{{ __('What to show') }}</h2>
        @foreach (['photos' => 'Dish photos', 'descriptions' => 'Descriptions', 'dietary' => 'Vegan, vegetarian and gluten-free labels', 'currency' => 'Show the currency sign on prices', 'logo' => 'Your logo in the heading', 'clock' => 'A clock'] as $k => $t)
          <label class="check" style="margin-bottom:6px"><input type="checkbox" name="{{ $k }}" value="1" @checked($look[$k])> {{ $t }}</label>
        @endforeach
        <div class="grid-2" style="margin-top:8px">
          <label class="field"><span>{{ __('Sold-out dishes') }}</span><select name="soldout"><option value="mark" @selected($look['soldout'] === 'mark')>{{ __('Show as sold out') }}</option><option value="hide" @selected($look['soldout'] === 'hide')>{{ __('Hide them') }}</option></select></label>
          <label class="field"><span>{{ __('Featured: seconds per slide') }}</span><input type="number" name="rotate" min="4" max="60" value="{{ $look['rotate'] }}"></label>
        </div>
        <label class="field"><span>{{ __('Bottom line') }} <small>{{ __('e.g. “Order at the counter · Ask us about allergens”') }}</small></span><input name="footer" maxlength="100" value="{{ $look['footer'] }}"></label>
        <h3 style="margin:14px 0 4px">{{ __('Featured dishes') }}</h3>
        <p class="muted" style="font-size:13px;margin:0 0 6px">{{ __('Shown in the featured panel and on featured-only screens. Dishes with a photo look best (📷).') }}</p>
        <div class="mb-promo-list">
          @foreach ($menus as $m)@foreach ($m->sections as $sec)@foreach ($sec->items as $it)
            <label class="check" style="font-size:14px"><input type="checkbox" name="promo[]" value="{{ $it->id }}" @checked(in_array($it->id, $board->promo ?? []))> {{ $it->name }} {{ $it->photo ? '📷' : '' }}</label>
          @endforeach @endforeach @endforeach
        </div>
      </div>
    </div>
  </div>
  <div class="row" style="gap:10px;margin-top:18px;position:sticky;bottom:12px">
    <button class="btn btn-primary btn-lg">{{ __('Save and update the screens') }}</button>
  </div>
</form>
<form method="post" action="{{ route('app.boards.destroy', [$r, $board]) }}" style="margin-top:22px" onsubmit="return confirm('Delete these menu screens? The TVs showing them will stop.')">@csrf<button class="btn btn-ghost btn-sm">{{ __('Delete these menu screens') }}</button></form>
@endsection
@push('scripts')
<script>
document.querySelectorAll('[data-palette]').forEach(function (b) {
  b.addEventListener('click', function () {
    var p = JSON.parse(b.getAttribute('data-palette')), keys = ['bg', 'panel', 'ink', 'muted', 'accent'];
    keys.forEach(function (k, i) { var el = document.querySelector('[data-colour="' + k + '"]'); if (el) { el.value = p[i]; } });
  });
});
</script>
@endpush
