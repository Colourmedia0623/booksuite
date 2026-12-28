@php
  // A venue's website, built in the Website module. $site: the published site (or the draft, in the editor's preview).
  use App\Support\SiteBuilder as SB;
  use App\Support\DesignKit;
  use App\Models\MenuPrint;
  $t = SB::template($site);
  $brand = DesignKit::brand($r);
  $accent = $site['accent'] ?: ($t['accent'] === 'brand' ? $brand : $t['accent']);
  $onAccent = DesignKit::on($accent);
  $headKey = $site['head'] ?: $t['head']; $bodyKey = $site['body'] ?: $t['body'];
  $head = MenuPrint::FONTS[$headKey][1] ?? MenuPrint::FONTS['jakarta'][1];
  $body = MenuPrint::FONTS[$bodyKey][1] ?? MenuPrint::FONTS['jakarta'][1];
  $webFonts = array_values(array_filter(array_unique([MenuPrint::WEB_FONTS[$headKey] ?? null, MenuPrint::WEB_FONTS[$bodyKey] ?? null])));
  $heroStyle = $site['hero'] ?: $t['hero'];
  $barHead = ($t['header'] ?? '') === 'bar';
  $panels = ! empty($t['panels']);
  $caps = ! empty($t['caps']);
  $kick = fn (array $s) => ($s['kicker'] ?? '') !== '' ? '<p class="kicker">' . e($s['kicker']) . '</p>' : '';
  $panel = $t['panel'] ?? $accent; $navBg = $t['nav'] ?? $panel;
  $btnR = ($t['btn_radius'] ?? null) ?? max(6, min($t['radius'], 999));
  $dark = \App\Models\Restaurant::luminance($t['bg']) < 0.3;
  $preview = $preview ?? false;
  $onHost = ! $preview && request()->attributes->get('venue_host') === $r->id;
  $logo = DesignKit::logoUrl($r);
  $fallbackPhoto = SB::anyPhoto($r);
  $pageHref = fn (array $p) => $preview ? '#' : (! empty($p['link']) ? (SB::target($r, $p['link']) ?? '#') : SB::pageUrl($r, $p['slug'], $onHost));
  $btnHref = function (string $link) use ($r, $preview, $onHost) {
      if (isset(SB::BUTTONS[$link])) { return SB::target($r, $link) ?? '#'; }
      if (str_starts_with($link, '/')) { return $preview ? '#' : SB::pageUrl($r, ltrim($link, '/'), $onHost); }
      return $link ?: '#';
  };
  $addr = trim(implode(', ', array_filter([$r->address, $r->town, $r->postcode])));
  $mapQ = rawurlencode($r->name . ($addr ? ', ' . $addr : ''));
  $navPages = array_values(array_filter($site['pages'], fn ($p) => $p['nav']));
  $cta = $r->takesTables() ? ['book', __('Book a table')] : (SB::has($r, 'stays') ? ['stay', __('Book a stay')] : (SB::has($r, 'ordering') ? ['order', __('Order online')] : null));
  $title = $page['slug'] === '' ? ($site['seo_title'] ?: $r->name) : $page['title'] . ' · ' . $r->name;
  $desc = $site['seo_description'] ?: mb_substr(collect($page['sections'])->firstWhere('type', 'hero')['text'] ?? '', 0, 160);
  $para = fn (string $s) => collect(preg_split("/\n\s*\n/", trim($s)))->filter()->map(fn ($x) => '<p>' . nl2br(e(trim($x))) . '</p>')->implode('');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title }}</title>
@if ($desc)<meta name="description" content="{{ $desc }}">@endif
@if ($preview)<meta name="robots" content="noindex">@endif
<meta property="og:title" content="{{ $title }}">
@if ($fallbackPhoto)<meta property="og:image" content="{{ url($fallbackPhoto) }}">@endif
@if ($onHost && $canonical = SB::address($r))<link rel="canonical" href="{{ $canonical }}/{{ $page['slug'] }}">@endif
@if ($logo)<link rel="icon" href="{{ $logo }}">@endif
@if ($webFonts)<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?{{ implode('&', array_map(fn ($f) => 'family=' . $f, $webFonts)) }}&display=swap" rel="stylesheet">@endif
<style>
:root { --bg: {{ $t['bg'] }}; --surface: {{ $t['surface'] }}; --ink: {{ $t['ink'] }}; --muted: {{ $t['muted'] }}; --accent: {{ $accent }}; --on-accent: {{ $onAccent }}; --r: {{ $t['radius'] }}px; --btn-r: {{ $btnR }}px; --panel: {{ $panel }}; --on-panel: {{ DesignKit::on($panel) }}; --nav: {{ $navBg }}; --head: {!! $head !!}; --body: {!! $body !!}; --line: {{ $dark ? 'rgba(255,255,255,.12)' : 'rgba(0,0,0,.09)' }}; }
* { box-sizing: border-box; }
html { scroll-behavior: smooth; }
body { margin: 0; background: var(--bg); color: var(--ink); font-family: var(--body); font-size: 17px; line-height: 1.6; -webkit-font-smoothing: antialiased; }
img { max-width: 100%; display: block; }
a { color: inherit; }
h1, h2, h3 { font-family: var(--head); line-height: 1.12; margin: 0 0 .5em; font-weight: 600; letter-spacing: -.01em; }
h1 { font-size: clamp(38px, 6vw, 72px); }
h2 { font-size: clamp(28px, 3.6vw, 44px); }
p { margin: 0 0 1em; }
.wrap { width: min(1120px, 100% - 40px); margin: 0 auto; }
.btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 13px 24px; border-radius: var(--btn-r); background: var(--accent); color: var(--on-accent); text-decoration: none; font-weight: 600; font-size: 15.5px; border: 2px solid var(--accent); transition: transform .15s; }
.btn:hover { transform: translateY(-1px); }
.btn.line { background: transparent; color: inherit; border-color: currentColor; }
.btns { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 22px; }
/* Header */
.sh { position: sticky; top: 0; z-index: 20; background: var(--bg); border-bottom: 1px solid var(--line); }
.sh .wrap { display: flex; align-items: center; gap: 22px; min-height: 70px; }
.sh-brand { font-family: var(--head); font-size: 22px; font-weight: 700; text-decoration: none; margin-right: auto; display: flex; align-items: center; }
.sh-brand img { max-height: 46px; width: auto; }
.sh nav { display: flex; gap: 22px; }
.sh nav a { text-decoration: none; font-size: 15px; opacity: .85; padding: 6px 0; border-bottom: 2px solid transparent; }
.sh nav a.on, .sh nav a:hover { opacity: 1; border-color: var(--accent); }
.sh .btn { padding: 10px 18px; font-size: 14.5px; }
.sh-menu { display: none; background: none; border: 1px solid var(--line); color: inherit; border-radius: 8px; padding: 8px 12px; font: inherit; font-size: 14px; }
@media (max-width: 760px) {
  .sh nav { display: none; position: absolute; left: 0; right: 0; top: 100%; background: var(--bg); flex-direction: column; gap: 0; padding: 8px 20px 16px; border-bottom: 1px solid var(--line); }
  .sh.open nav { display: flex; }
  .sh nav a { padding: 12px 0; border: 0; border-bottom: 1px solid var(--line); }
  .sh-menu { display: block; }
  .sh .btn { display: none; }
}
/* Sections */
.sec { padding: clamp(56px, 8vw, 100px) 0; }
.sec.alt { background: var(--surface); }
.sec-head { max-width: 720px; margin-bottom: 30px; }
.sec-head p, .lead { color: var(--muted); font-size: 18px; }
.center { text-align: center; margin-left: auto; margin-right: auto; }
/* Hero */
.hero { position: relative; }
.hero-photo { min-height: min(86vh, 760px); display: flex; align-items: flex-end; color: #fff; background: #222; }
.hero-photo > img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
.hero-photo::after { content: ""; position: absolute; inset: 0; background: rgba(0, 0, 0, .42); }
.hero-photo .wrap { position: relative; z-index: 1; padding: 120px 0 70px; }
.hero-photo .lead { color: rgba(255, 255, 255, .9); max-width: 620px; }
.hero-photo .btn.line { color: #fff; }
.hero-split .wrap { display: grid; grid-template-columns: 1.05fr 1fr; gap: 48px; align-items: center; padding: 60px 0; }
.hero-split .pic { aspect-ratio: 4 / 4.4; border-radius: var(--r); overflow: hidden; background: var(--surface); }
.hero-split .pic img { width: 100%; height: 100%; object-fit: cover; }
.hero-centred { text-align: center; padding: 90px 0 0; }
.hero-centred .lead { max-width: 640px; margin: 0 auto; }
.hero-centred .btns { justify-content: center; }
.hero-centred .pic { margin-top: 56px; aspect-ratio: 21 / 9; border-radius: var(--r) var(--r) 0 0; overflow: hidden; }
.hero-centred .pic img { width: 100%; height: 100%; object-fit: cover; }
.hero-band { background: var(--accent); color: var(--on-accent); padding: 110px 0 90px; }
.hero-band .lead { color: inherit; opacity: .9; max-width: 640px; }
.hero-band .btn { background: var(--on-accent); color: var(--accent); border-color: var(--on-accent); }
.hero-band .btn.line { background: transparent; color: var(--on-accent); }
@media (max-width: 800px) { .hero-split .wrap { grid-template-columns: 1fr; } }
/* About */
.split { display: grid; grid-template-columns: 1fr 1fr; gap: 56px; align-items: center; }
.split.left .pic { order: -1; }
.split .pic { border-radius: var(--r); overflow: hidden; aspect-ratio: 5 / 4; background: var(--surface); }
.split .pic img { width: 100%; height: 100%; object-fit: cover; }
@media (max-width: 800px) { .split { grid-template-columns: 1fr; gap: 28px; } .split.left .pic { order: 0; } }
.prose { max-width: 720px; }
/* Menu */
.dishes { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 18px 40px; }
.dish { display: grid; grid-template-columns: 1fr auto; gap: 4px 16px; padding: 14px 0; border-bottom: 1px solid var(--line); }
.dish b { font-family: var(--head); font-size: 19px; font-weight: 600; }
.dish span { grid-column: 1 / -1; color: var(--muted); font-size: 15px; }
.dish em { font-style: normal; font-weight: 600; }
/* Gallery */
.gallery { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 12px; }
.gallery img { width: 100%; aspect-ratio: 1; object-fit: cover; border-radius: min(var(--r), 14px); }
/* Hours and contact */
.cols { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 30px; }
.hours { list-style: none; padding: 0; margin: 0; max-width: 520px; }
.hours li { display: flex; justify-content: space-between; gap: 20px; padding: 10px 0; border-bottom: 1px solid var(--line); }
.hours li span:last-child { text-align: right; color: var(--muted); }
.card { background: var(--surface); border-radius: var(--r); padding: 26px; }
.sec.alt .card { background: var(--bg); }
.map { border-radius: var(--r); overflow: hidden; background: var(--surface); min-height: 300px; display: grid; place-items: center; text-align: center; padding: 20px; border: 1px solid var(--line); }
.map iframe { border: 0; width: 100%; height: 340px; display: block; }
.map.on { padding: 0; }
.contact-list { list-style: none; padding: 0; margin: 0 0 16px; }
.contact-list li { padding: 6px 0; }
/* Booking */
.booking-box { background: #fff; color: #1f2420; border-radius: var(--r); padding: 10px; max-width: 760px; margin: 0 auto; }
/* Events */
.events { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 18px; }
.event { background: var(--surface); border-radius: var(--r); overflow: hidden; text-decoration: none; display: flex; flex-direction: column; }
.sec.alt .event { background: var(--bg); }
.event img { aspect-ratio: 16 / 10; object-fit: cover; width: 100%; }
.event div { padding: 18px; }
.event small { color: var(--accent); font-weight: 700; text-transform: uppercase; letter-spacing: .06em; font-size: 12px; }
.event b { display: block; font-family: var(--head); font-size: 21px; margin-top: 4px; }
/* Banner */
.banner { background: var(--accent); color: var(--on-accent); text-align: center; }
.banner .lead { color: inherit; opacity: .9; }
.banner .btn { background: var(--on-accent); color: var(--accent); border-color: var(--on-accent); }
/* Footer */
.sf { padding: 50px 0 34px; border-top: 1px solid var(--line); font-size: 15px; color: var(--muted); }
.sf .wrap { display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 30px; }
.sf b { color: var(--ink); font-family: var(--head); font-size: 19px; display: block; margin-bottom: 6px; }
.sf a { text-decoration: none; display: block; padding: 3px 0; }
.sf a:hover { color: var(--ink); }
.sf-base { grid-column: 1 / -1; display: flex; justify-content: space-between; flex-wrap: wrap; gap: 10px; border-top: 1px solid var(--line); padding-top: 18px; margin-top: 10px; font-size: 13px; }
.sf-base a { display: inline; }
@media (max-width: 700px) { .sf .wrap { grid-template-columns: 1fr; } }
.draft-note { background: #fff4d6; color: #5a4300; text-align: center; padding: 8px 14px; font-size: 14px; font-family: system-ui, sans-serif; }
/* Header with a top line and a centred menu bar */
.sh.bar { background: var(--nav); color: #fff; border: 0; }
.sh-top { background: var(--panel); color: var(--on-panel); text-align: center; font-size: 13.5px; padding: 7px 16px; letter-spacing: .01em; }
.sh.bar .wrap { min-height: 54px; justify-content: center; }
.sh.bar .sh-brand { display: none; }
.sh.bar nav { margin: 0 auto; gap: 26px; }
.sh.bar nav a { color: #fff; opacity: .92; font-size: 14.5px; }
.sh.bar nav a.on, .sh.bar nav a:hover { border-color: #fff; }
.sh.bar .btn { padding: 8px 16px; font-size: 14px; }
.sh.bar .sh-menu { color: #fff; border-color: rgba(255,255,255,.4); margin-right: auto; }
@media (max-width: 760px) { .sh.bar nav { background: var(--nav); } .sh.bar .sh-brand { display: flex; color: #fff; } }
.hero-logo { max-height: 150px; width: auto; margin: 0 auto 18px; }
/* Opening times over a photo */
.band { position: relative; color: #fff; text-align: center; padding: clamp(70px, 9vw, 120px) 0; background: #222; }
.band > img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
.band::after { content: ""; position: absolute; inset: 0; background: rgba(0, 0, 0, .45); }
.band .wrap { position: relative; z-index: 1; }
.band .hours { margin: 0 auto; }
.band .hours li { border-color: rgba(255, 255, 255, .25); }
.band .hours li span:last-child { color: rgba(255, 255, 255, .9); }
/* Panels: a photo beside a coloured panel, a coloured band with a card */
.panels .sec.panel-row { padding: clamp(28px, 4vw, 44px) 0; background: var(--bg); }
.panels .panel-row .split { gap: 0; align-items: stretch; width: min(1400px, 100% - 40px); }
.panels .panel-row .split > div:not(.pic) { background: var(--panel); color: var(--on-panel); padding: clamp(36px, 5vw, 70px) clamp(28px, 6vw, 100px); display: flex; flex-direction: column; justify-content: center; }
.panels .panel-row .split .pic { border-radius: 0; aspect-ratio: auto; min-height: 340px; }
.panels .panel-row .btn { background: var(--accent); border-color: var(--accent); }
.panels .sec.green { background: var(--panel); }
.panels .sec.green .cols { background: var(--bg); padding: clamp(28px, 5vw, 60px); gap: 40px; }
.panels .strip { display: grid; grid-auto-flow: column; grid-auto-columns: minmax(200px, 1fr); gap: 10px; overflow-x: auto; scroll-snap-type: x mandatory; }
.panels .strip img { aspect-ratio: 1; object-fit: cover; width: 100%; scroll-snap-align: start; }
.panels h2 { font-weight: 400; }
.kicker { text-transform: uppercase; letter-spacing: .16em; font-size: 12.5px; font-weight: 600; color: var(--accent); margin: 0 0 10px; }
.hero-photo .kicker, .hero-band .kicker, .banner .kicker, .panels .panel-row .kicker { color: inherit; opacity: .85; }
/* Studio: spaced capitals, centred sections, square buttons */
.caps h1, .caps h2 { text-transform: uppercase; letter-spacing: .12em; font-weight: 600; }
.caps h1 { font-size: clamp(34px, 6.5vw, 84px); letter-spacing: .18em; }
.caps h2 { font-size: clamp(26px, 3vw, 40px); }
.caps { font-weight: 300; }
.caps .kicker { color: var(--ink); font-weight: 400; letter-spacing: .1em; font-size: 12px; }
.caps .sec-head, .caps .prose { text-align: center; margin-left: auto; margin-right: auto; }
.caps .btn { text-transform: uppercase; letter-spacing: .16em; font-size: 12px; font-weight: 600; padding: 15px 30px; }
.caps .hero-photo { align-items: center; text-align: center; }
.caps .hero-photo .wrap { padding: 140px 0 100px; }
.caps .hero-photo .lead { margin: 0 auto; }
.caps .hero-photo .btns { justify-content: center; }
.caps .hero-photo .btn { background: #fff; color: #222; border-color: #fff; }
.caps .hero-photo .btn.line { background: transparent; color: #fff; }
.caps .sh { border-bottom: 1px solid var(--line); }
.caps .sh nav a { text-transform: uppercase; letter-spacing: .12em; font-size: 12.5px; font-weight: 600; }
.caps .sh nav { margin: 0 auto; }
.caps .sh-brand { margin-right: 0; }
.caps .sec.alt { background: var(--surface); }
.caps .dish b { text-transform: uppercase; letter-spacing: .08em; font-size: 15px; }
.empty-sec { border: 2px dashed var(--line); border-radius: var(--r); padding: 30px; text-align: center; color: var(--muted); }
</style>
</head>
<body class="t-{{ $site['template'] }}{{ $panels ? ' panels' : '' }}{{ $caps ? ' caps' : '' }}">
@if (! empty($draftNote))<div class="draft-note">{{ __('Only you can see this: your website isn’t published yet. Publish it in Website.') }}</div>@endif
@if ($barHead)<div class="sh-top">{{ $site['topline'] ?? '' ?: $r->name . ($r->town ? ' · ' . $r->town : '') }}</div>@endif
<header @class(['sh', 'bar' => $barHead]) id="top">
  <div class="wrap">
    <a class="sh-brand" href="{{ $pageHref($site['pages'][0]) }}" @if ($preview) data-page="" @endif>@if ($logo)<img src="{{ $logo }}" alt="{{ $r->name }}">@else{{ $r->name }}@endif</a>
    @if (count($navPages) > 1)
    <nav aria-label="{{ $r->name }}">
      @foreach ($navPages as $np)<a href="{{ $pageHref($np) }}" @class(['on' => empty($np['link']) && $np['slug'] === $page['slug']]) @if ($preview && empty($np['link'])) data-page="{{ $np['slug'] }}" @endif>{{ $np['title'] }}</a>@endforeach
    </nav>
    <button class="sh-menu" type="button" aria-expanded="false" onclick="var h=this.closest('.sh');h.classList.toggle('open');this.setAttribute('aria-expanded',h.classList.contains('open'))">{{ __('Menu') }}</button>
    @endif
    @if ($cta && ($u = SB::target($r, $cta[0])))<a class="btn" href="{{ $u }}">{{ $cta[1] }}</a>@endif
  </div>
</header>
<main>
@php $alt = false; @endphp
@forelse (array_values(array_filter($page['sections'], fn ($s) => $s['on'])) as $i => $s)
  @php
    $photo = ($s['photo'] ?? '') !== '' ? SB::photoUrl($s['photo']) : '';
    $cls = in_array($s['type'], ['hero', 'cta']) ? '' : (($alt = ! $alt) ? '' : ' alt');
  @endphp
  @switch($s['type'])
    @case('hero')
      @php $hp = $photo ?: $fallbackPhoto; $hs = $heroStyle === 'photo' && ! $hp ? 'band' : $heroStyle; $alt = $hs !== 'band'; @endphp
      <section class="hero hero-{{ $hs }}" id="{{ $s['id'] }}">
        @if ($hs === 'photo')<img src="{{ $hp }}" alt="" fetchpriority="high">@endif
        <div class="wrap">
          <div>
            @if ($barHead && $logo)<img class="hero-logo" src="{{ $logo }}" alt="{{ $r->name }}">@endif
            {!! $kick($s) !!}
            @if ($s['heading'] !== '')<h1>{{ $s['heading'] }}</h1>@endif
            @if ($s['text'] !== '')<div class="lead">{!! $para($s['text']) !!}</div>@endif
            @if ($s['buttons'])<div class="btns">@foreach ($s['buttons'] as $bi => $b)@if ($u = SB::target($r, $b))<a class="btn{{ $bi ? ' line' : '' }}" href="{{ $u }}">{{ __(SB::BUTTONS[$b]) }}</a>@endif @endforeach</div>@endif
          </div>
          @if ($hs === 'split' && $hp)<div class="pic"><img src="{{ $hp }}" alt="" fetchpriority="high"></div>@endif
        </div>
        @if ($hs === 'centred' && $hp)<div class="wrap pic"><img src="{{ $hp }}" alt=""></div>@endif
      </section>
      @break
    @case('about')
      <section class="sec{{ $cls }}{{ $panels && $photo ? ' panel-row' : '' }}" id="{{ $s['id'] }}"><div class="wrap {{ $photo ? 'split ' . $s['side'] : 'prose' }}">
        <div>{!! $kick($s) !!}@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif {!! $para($s['text']) !!}</div>
        @if ($photo)<div class="pic"><img src="{{ $photo }}" alt="" loading="lazy"></div>@endif
      </div></section>
      @break
    @case('text')
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap prose">{!! $kick($s) !!}@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif {!! $para($s['text']) !!}</div></section>
      @break
    @case('menu')
      @php
        $dishes = \App\Models\MenuItem::where('restaurant_id', $r->id)->where('available', true)->where('on_menu_page', true)
          ->whereHas('section.menu', fn ($q) => $q->where('visible', true)->where('kind', '!=', 'products'))
          ->orderByRaw('photo is null')->orderBy('sort')->limit($s['count'])->get();
      @endphp
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap">
        <div class="sec-head">{!! $kick($s) !!}@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif @if ($s['text'] !== '')<p>{{ $s['text'] }}</p>@endif</div>
        @if ($dishes->isNotEmpty())
          <div class="dishes">@foreach ($dishes as $d)<div class="dish"><b>{{ $d->name }}</b>@if ($d->price())<em>{{ $d->price() }}</em>@endif @if ($d->description)<span>{{ \Illuminate\Support\Str::limit($d->description, 140) }}</span>@endif</div>@endforeach</div>
        @elseif ($preview)<div class="empty-sec">{{ __('Dishes from your visible menus show here.') }}</div>@endif
        <div class="btns"><a class="btn" href="{{ route('public.menu', $r) }}">{{ __('See the full menu') }}</a></div>
      </div></section>
      @break
    @case('gallery')
      @php $pics = array_map(fn ($p) => SB::photoUrl($p), $s['photos']); @endphp
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap">
        @if ($s['heading'] !== '' || ($s['kicker'] ?? '') !== '')<div class="sec-head">{!! $kick($s) !!}@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif</div>@endif
        @if ($pics)<div class="{{ $panels ? 'strip' : 'gallery' }}">@foreach ($pics as $u)<img src="{{ $u }}" alt="" loading="lazy">@endforeach</div>
        @elseif ($preview)<div class="empty-sec">{{ __('Choose photos for your gallery.') }}</div>@endif
      </div></section>
      @break
    @case('hours')
      @php $rows = collect(preg_split('/\r?\n/', $s['lines']))->map('trim')->filter()->map(fn ($l) => str_contains($l, ':') && preg_match('/^([^:]{1,40}):\s*(.+)$/u', $l, $m) ? [$m[1], $m[2]] : [$l, '']); @endphp
      <section class="{{ $photo ? 'band' : 'sec' . $cls }}" id="{{ $s['id'] }}">@if ($photo)<img src="{{ $photo }}" alt="" loading="lazy">@endif<div class="wrap">
        @if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif
        @if ($rows->isNotEmpty())<ul class="hours">@foreach ($rows as [$a, $b])<li><span>{{ $a }}</span><span>{{ $b }}</span></li>@endforeach</ul>
        @elseif ($preview)<div class="empty-sec">{{ __('Add your opening times, one line a day.') }}</div>@endif
      </div></section>
      @break
    @case('contact')
      <section class="sec{{ $panels ? ' green' : $cls }}" id="{{ $s['id'] }}"><div class="wrap cols">
        <div>
          @if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif
          @if ($s['text'] !== ''){!! $para($s['text']) !!}@endif
          <ul class="contact-list">
            @if ($addr)<li>{{ $addr }}</li>@endif
            @if ($r->phone)<li><a href="tel:{{ preg_replace('/[^\d+]/', '', $r->phone) }}">{{ $r->phone }}</a></li>@endif
            @if ($r->email)<li><a href="mailto:{{ $r->email }}">{{ $r->email }}</a></li>@endif
          </ul>
          @if ($addr)<a class="btn line" href="https://www.google.com/maps/search/?api=1&query={{ $mapQ }}" target="_blank" rel="noopener">{{ __('Get directions') }}</a>@endif
        </div>
        @if ($s['map'] && $addr)
          <div class="map" data-map="https://www.google.com/maps?q={{ $mapQ }}&output=embed"><div><p>{{ __('The map is from Google Maps, which may set cookies.') }}</p><button class="btn" type="button" onclick="var m=this.closest('.map');m.innerHTML='<iframe loading=lazy referrerpolicy=no-referrer-when-downgrade title=Map src='+JSON.stringify(m.dataset.map)+'></iframe>';m.classList.add('on')">{{ __('Show the map') }}</button></div></div>
        @endif
      </div></section>
      @break
    @case('booking')
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap">
        <div class="sec-head center" style="text-align:center">@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif @if ($s['text'] !== '')<p>{{ $s['text'] }}</p>@endif</div>
        @if ($preview)<div class="booking-box" style="text-align:center;padding:40px">{{ __('Your booking form shows here.') }}<br><a class="btn" style="margin-top:14px" href="{{ route('public.book', $r) }}" target="_blank">{{ __('Book a table') }}</a></div>
        @else<div class="booking-box"><div data-booksuite="{{ $r->slug }}"></div><noscript><a class="btn" href="{{ route('public.book', $r) }}">{{ __('Book a table') }}</a></noscript></div>@php $needWidget = true; @endphp @endif
      </div></section>
      @break
    @case('stay')
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap">
        <div class="sec-head center" style="text-align:center">@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif @if ($s['text'] !== '')<p>{{ $s['text'] }}</p>@endif</div>
        @if ($preview)<div class="booking-box" style="text-align:center;padding:40px">{{ __('Your room search shows here.') }}</div>
        @else<div class="booking-box"><div data-booksuite-stay="{{ $r->slug }}"></div><noscript><a class="btn" href="{{ route('public.stay.search', $r) }}">{{ __('Book a stay') }}</a></noscript></div>@php $needWidget = true; @endphp @endif
      </div></section>
      @break
    @case('events')
      @php $evs = $r->events()->where('published', true)->where('starts_at', '>', $r->wallNow())->limit(6)->get(); @endphp
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap">
        <div class="sec-head">@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif @if ($s['text'] !== '')<p>{{ $s['text'] }}</p>@endif</div>
        @if ($evs->isNotEmpty())
          <div class="events">@foreach ($evs as $ev)<a class="event" href="{{ route('public.event', [$r, $ev]) }}">@if ($ev->photo)<img src="{{ SB::photoUrl($ev->photo) }}" alt="" loading="lazy">@endif<div><small>{{ $ev->starts_at->translatedFormat('D j M · H:i') }}</small><b>{{ $ev->title }}</b></div></a>@endforeach</div>
        @else<p class="lead">{{ __('Nothing on just now. Check back soon.') }}</p>@endif
        <div class="btns"><a class="btn line" href="{{ route('public.events', $r) }}">{{ __('All events') }}</a></div>
      </div></section>
      @break
    @case('order')
    @case('vouchers')
      @php $u = SB::target($r, $s['type']); @endphp
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap cols" style="align-items:center">
        <div>@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif @if ($s['text'] !== ''){!! $para($s['text']) !!}@endif</div>
        <div>@if ($u)<a class="btn" href="{{ $u }}">{{ $s['type'] === 'order' ? __('Order online') : __('Buy a gift voucher') }}</a>@endif</div>
      </div></section>
      @break
    @case('cta')
      <section class="sec banner" id="{{ $s['id'] }}"><div class="wrap">
        {!! $kick($s) !!}
        @if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif
        @if ($s['text'] !== '')<div class="lead">{!! $para($s['text']) !!}</div>@endif
        @if ($s['label'] !== '' && $s['link'] !== '')<div class="btns" style="justify-content:center"><a class="btn" href="{{ $btnHref($s['link']) }}" @if (str_starts_with($s['link'], 'http')) rel="noopener" @endif @if ($preview && str_starts_with($s['link'], '/')) data-page="{{ ltrim($s['link'], '/') }}" @endif>{{ $s['label'] }}</a></div>@endif
      </div></section>
      @break
  @endswitch
@empty
  <section class="sec"><div class="wrap"><div class="empty-sec">{{ $preview ? __('This page has no sections yet. Add one on the left.') : '' }}</div></div></section>
@endforelse
</main>
<footer class="sf">
  <div class="wrap">
    <div><b>{{ $r->name }}</b>@if ($site['footer'] !== '')<p>{{ $site['footer'] }}</p>@endif @if ($addr)<span>{{ $addr }}</span>@endif</div>
    <div>@foreach ($navPages as $np)<a href="{{ $pageHref($np) }}" @if ($preview && empty($np['link'])) data-page="{{ $np['slug'] }}" @endif>{{ $np['title'] }}</a>@endforeach</div>
    <div>
      @if ($r->phone)<a href="tel:{{ preg_replace('/[^\d+]/', '', $r->phone) }}">{{ $r->phone }}</a>@endif
      @if ($r->email)<a href="mailto:{{ $r->email }}">{{ $r->email }}</a>@endif
      @foreach (['instagram' => 'Instagram', 'facebook' => 'Facebook', 'tiktok' => 'TikTok'] as $sk => $sl)@if (! empty($site['social'][$sk]))<a href="{{ $site['social'][$sk] }}" target="_blank" rel="noopener">{{ $sl }}</a>@endif @endforeach
    </div>
    <div class="sf-base"><span>© {{ now()->year }} {{ $r->name }}</span><span>@if ($r->privacyUrl())<a href="{{ $r->privacyUrl() }}">{{ __('Privacy') }}</a> · @endif <a href="{{ config('booksuite.site_url') }}" rel="nofollow">{{ __('Website by BookSuite') }}</a></span></div>
  </div>
</footer>
@if (! empty($needWidget))<script src="{{ rtrim(config('booksuite.app_url'), '/') }}/widget.js" async></script>@endif
@if ($preview)
<script>
/* In the editor's preview: page links switch the page being edited instead of leaving. */
document.addEventListener('click', function (e) {
  var a = e.target.closest('a');
  if (!a) return;
  if (a.hasAttribute('data-page')) { e.preventDefault(); parent.postMessage({ bsSitePage: a.getAttribute('data-page') }, location.origin); return; }
  if (a.getAttribute('href') === '#') e.preventDefault(); else a.target = '_blank';
});
</script>
@endif
@if (! $preview && preg_match('/^G-[A-Z0-9]{4,14}$/', (string) $r->setting('ga4_id')))
@include('partials.analytics', ['gaId' => $r->setting('ga4_id'), 'gaWho' => $r->name, 'gaPill' => true, 'gaPolicy' => rtrim(config('booksuite.site_url', 'https://booksuite.co.uk'), '/') . '/cookies'])
@endif
</body>
</html>
