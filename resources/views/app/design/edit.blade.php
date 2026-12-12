@extends('layouts.app')
@php
  use App\Support\DesignKit;
  $r = $restaurant;
  $k = DesignKit::KINDS[$kind];
  $s = $D['style'];
  $isPoster = $kind === 'poster';
  $saveUrl = $isPoster ? route('app.design.poster.save', [$r, $design]) : route('app.design.save', [$r, $kind]);
  $previewUrl = $isPoster ? route('app.design.poster.preview', [$r, $design]) : route('app.design.preview', [$r, $kind]);
  $printUrl = $isPoster ? route('app.design.poster.print', [$r, $design]) : (in_array($kind, ['voucher', 'qrcard'], true) ? route('app.design.print', [$r, $kind]) : null);
  $fonts = DesignKit::fonts();
@endphp
@section('title', $isPoster ? $design->name : $k['name'])
@section('heading', $isPoster ? $design->name : $k['name'])
@section('actions')
  <a class="btn btn-ghost" href="{{ route('app.design', $r) }}">← Design studio</a>
  @if ($kind === 'email')<a class="btn btn-ghost" href="{{ route('app.design.messages', $r) }}">Change the words</a>@endif
  @if ($kind === 'booking')<a class="btn btn-ghost" href="{{ $r->publicUrl() }}" target="_blank" rel="noopener">Open booking page</a>@endif
  @if ($printUrl)<a class="btn btn-ghost" href="{{ $printUrl }}" target="_blank" rel="noopener" title="Opens the saved design, ready to print or save as PDF">@include('partials.icon', ['name' => 'print']) Print</a>@endif
@endsection
@section('content')
<p class="muted" style="margin-top:0">{{ $k['blurb'] }} Pick a starting template, then change anything: colours, fonts, and which parts show, in any order. The preview updates as you go.@if (! $D['logo'] || ! $D['photo']) Add your logo and a photo in the <a href="{{ route('app.design.brand', $r) }}">Brand kit</a>.@endif</p>
<div class="de">
  <form class="card de-form" method="post" action="{{ $saveUrl }}" data-de data-preview="{{ $previewUrl }}">@csrf
    <input type="hidden" name="template" value="{{ $D['template'] }}" data-template>
    <input type="hidden" name="blocks" value="{{ json_encode($D['blocks']) }}" data-blocks-json>
    @if ($isPoster)<label class="field"><span>Poster name <small>(just for you)</small></span><input name="name" value="{{ $design->name }}" maxlength="80"></label>@endif

    <h3 class="de-h">Start from</h3>
    <div class="de-templates">
      @foreach (DesignKit::TEMPLATES[$kind] as $key => $t)
        @php $ts = $starts[$key]['style']; @endphp
        <button type="button" class="de-tpl {{ $key === $D['template'] ? 'on' : '' }}" data-tpl="{{ $key }}" title="{{ $t['blurb'] }}">
          <span class="de-sw" style="background:{{ $ts['bg'] }}"><i style="background:{{ $ts['panel'] }};border-top:6px solid {{ $ts['accent'] }}"></i></span>
          <b>{{ $t['name'] }}</b><small>{{ $t['blurb'] }}</small>
        </button>
      @endforeach
    </div>

    @if (isset(DesignKit::PURPOSES[$kind]))
      <div class="grid-2">
        <label class="field"><span>{{ $kind === 'qrcard' ? 'The code takes guests to' : 'What it’s for' }}</span><select name="style[purpose]" data-purpose>@foreach (DesignKit::PURPOSES[$kind] as $pk => $pl)<option value="{{ $pk }}" @selected(($s['purpose'] ?? '') === $pk) @disabled($pk === 'order' && ! $r->allows('ordering'))>{{ $pl }}{{ $pk === 'order' && ! $r->allows('ordering') ? ' (Growth plan)' : '' }}</option>@endforeach</select></label>
        @if ($kind === 'poster')<label class="field"><span>Paper</span><select name="style[paper]">@foreach (DesignKit::PAPERS as $pk => $pl)<option value="{{ $pk }}" @selected(($s['paper'] ?? 'A4') === $pk)>{{ $pl }}</option>@endforeach</select></label>@endif
        @if ($kind === 'qrcard')<label class="field"><span>Card size</span><select name="style[size]">@foreach (DesignKit::CARD_SIZES as $pk => $pl)<option value="{{ $pk }}" @selected(($s['size'] ?? 'small') === $pk)>{{ $pl }}</option>@endforeach</select></label>@endif
      </div>
    @endif

    <h3 class="de-h">Look</h3>
    <label class="field"><span>Layout</span><select name="style[layout]" data-s="layout">@foreach (DesignKit::LAYOUTS[$kind] as $lk => $ll)<option value="{{ $lk }}" @selected($s['layout'] === $lk)>{{ $ll }}</option>@endforeach</select></label>
    <div class="grid-4 de-colours">
      <label class="field"><span>Background</span><input type="color" name="style[bg]" value="{{ $s['bg'] }}" data-s="bg"></label>
      <label class="field"><span>{{ in_array($kind, ['email', 'booking'], true) ? 'Card' : 'Panel' }}</span><input type="color" name="style[panel]" value="{{ $s['panel'] }}" data-s="panel"></label>
      <label class="field"><span>Text</span><input type="color" name="style[ink]" value="{{ $s['ink'] }}" data-s="ink"></label>
      <label class="field"><span>Accent</span><input type="color" name="style[accent]" value="{{ $s['accent'] }}" data-s="accent"></label>
    </div>
    <div class="grid-2">
      <label class="field"><span>Heading font</span><select name="style[head]" data-s="head">@foreach ($fonts as $fk => [$fl])<option value="{{ $fk }}" @selected($s['head'] === $fk)>{{ $fl }}</option>@endforeach</select></label>
      <label class="field"><span>Text font</span><select name="style[body]" data-s="body">@foreach ($fonts as $fk => [$fl])<option value="{{ $fk }}" @selected($s['body'] === $fk)>{{ $fl }}</option>@endforeach</select></label>
    </div>
    <label class="field"><span>Rounded corners <small data-radius-val>{{ $s['radius'] }}px</small></span><input type="range" min="0" max="40" step="2" name="style[radius]" value="{{ $s['radius'] }}" data-s="radius"></label>
    <button type="button" class="btn btn-ghost btn-sm" data-use-brand>Use my brand colour and fonts</button>
    @if ($kind === 'email')<p class="muted" style="font-size:12.5px;margin:8px 0 0">Some email apps only show standard fonts; others fall back to a similar one.</p>@endif

    <h3 class="de-h">What shows, and in what order</h3>
    <p class="muted" style="margin:0 0 8px;font-size:13px">Drag ⠿ to move a part, or use the arrows. Untick to hide it.</p>
    <ul class="de-blocks" data-block-list></ul>
    <button type="button" class="btn btn-ghost btn-sm" data-add-note>+ Add your own text</button>

    <div class="row de-save" style="gap:8px;flex-wrap:wrap;margin-top:18px">
      <button class="btn btn-primary">Save design</button>
      <button class="btn btn-ghost" name="reset" value="1" data-confirm="Go back to the starting template? Your changes here will be lost.">Reset</button>
    </div>
  </form>
  <div class="de-preview">
    <div class="de-preview-bar">
      <b>Preview</b>
      @if ($kind === 'email')
        <select class="input" style="width:auto;height:34px" data-sample aria-label="Which email">
          @foreach (\App\Support\Wording::EMAILS as $ek => $ed)@if ($ed['fills'] === 'booking' && $ek !== 'preorder' || $ek === 'voucher_gift')<option value="{{ $ek }}">{{ $ed['label'] }}</option>@endif @endforeach
        </select>
      @endif
      @if ($kind === 'booking')<label class="check" style="margin:0"><input type="checkbox" data-embed> As the website widget</label>@endif
      <span class="muted" data-pv-state style="font-size:12.5px"></span>
    </div>
    <iframe class="de-frame de-frame-{{ $kind }}" title="Preview" data-frame></iframe>
    @if ($isPoster)
      <div class="row" style="gap:8px;justify-content:center;margin-top:8px">
        <form method="post" action="{{ route('app.design.poster.copy', [$r, $design]) }}">@csrf<button class="btn btn-ghost btn-sm">Make a copy</button></form>
        <form method="post" action="{{ route('app.design.poster.delete', [$r, $design]) }}" data-confirm="Delete this poster?">@csrf<button class="btn btn-danger btn-sm">Delete</button></form>
      </div>
    @endif
  </div>
</div>
@php
  $cat = [];
  foreach (DesignKit::BLOCKS[$kind] as $bk => $bd) { $cat[$bk] = ['label' => $bd['label'], 'fixed' => ! empty($bd['fixed']), 'multi' => ! empty($bd['multi']), 'text' => array_key_exists('text', $bd), 'hint' => $bd['hint'] ?? '']; }
  $deConfig = json_encode(['catalogue' => $cat, 'starts' => $starts, 'brand' => $brand, 'purposeWords' => DesignKit::PURPOSE_WORDS, 'long' => ['terms', 'text', 'note', 'intro']], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
@endphp
<script>window.BookSuiteDesign = {!! $deConfig !!};</script>
<script src="{{ asset('assets/design.js') }}?v={{ @filemtime(public_path('assets/design.js')) }}"></script>
@endsection
