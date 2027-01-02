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
  $needScript = collect($page['sections'])->contains(fn ($x) => $x['type'] === 'sign' && $x['on'] && ($x['photo'] ?? '') === '');
  $webFonts = array_values(array_filter(array_unique([MenuPrint::WEB_FONTS[$headKey] ?? null, MenuPrint::WEB_FONTS[$bodyKey] ?? null, MenuPrint::WEB_FONTS[$t['ui'] ?? ''] ?? null, ($needScript || ! empty($t['script'])) ? MenuPrint::WEB_FONTS['greatvibes'] : null])));
  $heroStyle = $site['hero'] ?: $t['hero'];
  $barHead = ($t['header'] ?? '') === 'bar';
  $panels = ! empty($t['panels']);
  $caps = ! empty($t['caps']);
  $rail = ($t['header'] ?? '') === 'side';
  $firstOn = collect($page['sections'])->firstWhere('on', true);
  $overHero = ($t['header'] ?? '') === 'overlay' && $firstOn && $firstOn['type'] === 'hero' && $heroStyle === 'photo';
  $mark = fn (string $h) => ! empty($t['watermark']) && $h !== '' ? '<span class="mark" aria-hidden="true">' . e(mb_strtoupper(collect(preg_split('/\s+/', trim($h)))->last())) . '</span>' : '';
  $kick = fn (array $s) => ($s['kicker'] ?? '') !== '' ? '<p class="kicker">' . e($s['kicker']) . '</p>' : '';
  $panel = $t['panel'] ?? $accent; $navBg = $t['nav'] ?? $panel;
  $btnR = ($t['btn_radius'] ?? null) ?? max(6, min($t['radius'], 999));
  $dark = \App\Models\Restaurant::luminance($t['bg']) < 0.3;
  $preview = $preview ?? false;
  $demo = $demo ?? null;
  // Booking pages can open in a panel from the right (Website › Look). Inside that panel the booking page shows on its
  // own, without the site's header and footer ($embed): asked for with ?embed=1, or known from the browser loading it in a frame.
  $panelBooking = ! $preview && ($site['booking_open'] ?? '') === 'panel';
  $embed = ! $preview && ! empty($page['booking']) && (request('embed') || request()->header('Sec-Fetch-Dest') === 'iframe');
  // BookSuite pages and data, at BookSuite's own address on the demos (booksuite.co.uk only serves the marketing site).
  $bsUrl = fn (string $u) => $demo ? preg_replace('#^https?://[^/]+#', rtrim(config('booksuite.app_url'), '/'), $u) : $u;
  $onHost = ! $preview && request()->attributes->get('venue_host') === $r->id;
  $logo = DesignKit::logoUrl($r);
  $fallbackPhoto = SB::anyPhoto($r);
  // Buttons for booking, rooms, the menu, ordering or vouchers scroll to that section when this page has one.
  // Otherwise they, and the menu entries for them, open the site's own page for it: this template's header and
  // footer around the booking form, menu, order page or vouchers in the looks made for websites.
  $anchors = [];
  foreach ($page['sections'] as $as) {
      $key = ['booking' => 'book', 'stay' => 'stay', 'vouchers' => 'vouchers', 'fullmenu' => 'menu', 'order' => ($as['style'] ?? '') === 'inline' ? 'order' : null][$as['type']] ?? null;
      if ($key && $as['on'] && ! isset($anchors[$key])) {
          $anchors[$key] = '#' . $as['id'];
      }
  }
  $bookingUrl = function (string $key) use ($r, $preview, $demo, $onHost) {
      $slug = SB::bookingSlug($key);
      if (! $slug || ! SB::offers($r, $key)) { return null; }
      if ($demo) { return route('site.template', [$demo, $slug]); }
      return $preview ? null : SB::pageUrl($r, $slug, $onHost);
  };
  // One place to stay with its calendar on the home page: "Check availability" goes down to the calendar.
  if (($site['template'] ?? '') === 'home' && ($page['slug'] ?? '') === '' && SB::single($r, $site)) { $anchors['stay'] = '#dates'; }
  // With bookings in the side panel, buttons go to the booking page (it opens in the panel) rather than down the page.
  $go = fn (string $key) => ($panelBooking ? $bookingUrl($key) : null) ?? $anchors[$key] ?? $bookingUrl($key) ?? SB::target($r, $key);
  $homeHref = $demo ? route('site.template', $demo) : ($preview ? '#' : SB::pageUrl($r, '', $onHost));
  $pageHref = function (array $p) use ($r, $preview, $demo, $onHost, $anchors, $bookingUrl, $homeHref) {
      if (! empty($p['link'])) {
          return $bookingUrl($p['link']) ?? ($preview ? ($anchors[$p['link']] ?? '#') : (SB::target($r, $p['link']) ?? '#'));
      }
      if ($p['slug'] === '') { return $homeHref; }
      if ($demo && ! $preview) { return route('site.template', [$demo, $p['slug']]); }
      return $preview ? '#' : SB::pageUrl($r, $p['slug'], $onHost);
  };
  $btnHref = function (string $link) use ($r, $preview, $onHost, $go, $demo) {
      if (isset(SB::BUTTONS[$link])) { return $go($link) ?? '#'; }
      if (str_starts_with($link, '/') && ! empty($demo)) { return route('site.template', [$demo, ltrim($link, '/')]); }
      if (str_starts_with($link, '/')) { return $preview ? '#' : SB::pageUrl($r, ltrim($link, '/'), $onHost); }
      return $link ?: '#';
  };
  $addr = trim(implode(', ', array_filter([$r->address, $r->town, $r->postcode])));
  $mapQ = rawurlencode($r->name . ($addr ? ', ' . $addr : ''));
  $navPages = array_values(array_filter($site['pages'], fn ($p) => $p['nav']));
  // The header's button: a hotel (Suite with rooms) books stays; otherwise a table, then a stay, then ordering.
  $hotelSite = ($site['template'] ?? '') === 'suite' && SB::has($r, 'stays');
  $cta = $hotelSite ? ['stay', __('Book a stay')] : (SB::salonOnly($r) ? ['spa', SB::label($r, 'spa')] : null) ?? ($r->takesTables() ? ['book', __('Book a table')] : (SB::has($r, 'stays') ? ['stay', __('Book a stay')] : (SB::has($r, 'ordering') ? ['order', __('Order online')] : null)));
  // Holiday cottages: the header button takes guests to their own bookings (sign in, dates, payments, invoices).
  if (($site['template'] ?? '') === 'cottage' && SB::has($r, 'stays') && $bookingUrl('account')) { $cta = ['account', __('Your bookings')]; }
  $singleT = SB::single($r, $site);
  if (($site['template'] ?? '') === 'home' && $singleT) { $cta = ['stay', __('Check availability')]; }
  if (($site['template'] ?? '') === 'wellness' && ! $hotelSite && SB::has($r, 'leisure')) { $cta = ['spa', __('Book now')]; }
  // A wedding or events venue with nothing to book straight away: the header button asks about a date.
  if (! $cta && $r->allows('occasions') && $bookingUrl('groups')) { $cta = ['groups', SB::label($r, 'groups')]; }
  if (($site['template'] ?? '') === 'takeaway' && ! $hotelSite && SB::has($r, 'ordering')) { $cta = ['order', __('Order now')]; }
  if (($site['template'] ?? '') === 'pottery' && ! $hotelSite) { $cta = SB::has($r, 'events') ? ['events', SB::label($r, 'events')] : (SB::has($r, 'shop') ? ['shop', __('Shop')] : $cta); }
  // The header button already goes there: no menu link to the same booking page as well.
  // The header's button isn't repeated in the menu, except on the Pâtisserie, where the menu carries it (the button is hidden).
  if ($cta && ($site['template'] ?? '') !== 'patisserie') { $navPages = array_values(array_filter($navPages, fn ($p) => ($p['link'] ?? null) !== $cta[0] || $p['title'] !== $cta[1])); }
  $title = $page['slug'] === '' ? ($site['seo_title'] ?: $r->name) : $page['title'] . ' · ' . $r->name;
  if (($page['booking'] ?? '') === 'stay' && ($tw = trim((string) (request('town') ?: request('area')))) !== '') { $title = __(':v1 in :v2', ['v1' => ucfirst(SB::unitWord($r, true)), 'v2' => mb_substr($tw, 0, 60)]) . ' · ' . $r->name; }
  elseif (($page['booking'] ?? '') === 'stay' && request('deals')) { $title = __('Late deals') . ' · ' . $r->name; }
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
@if ($preview || $demo)<meta name="robots" content="noindex">@endif
@unless ($preview || $demo)<meta name="csrf-token" content="{{ csrf_token() }}">@endunless
<meta property="og:title" content="{{ $title }}">
@if ($fallbackPhoto)<meta property="og:image" content="{{ url($fallbackPhoto) }}">@endif
@if ($onHost && $canonical = SB::address($r))<link rel="canonical" href="{{ $canonical }}/{{ $page['slug'] }}">@endif
@if ($logo)<link rel="icon" href="{{ $logo }}">@endif
@if ($webFonts)<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?{{ implode('&', array_map(fn ($f) => 'family=' . $f, $webFonts)) }}&display=swap" rel="stylesheet">@endif
<style>
:root { --bg: {{ $t['bg'] }}; --surface: {{ $t['surface'] }}; --ink: {{ $t['ink'] }}; --muted: {{ $t['muted'] }}; --accent: {{ $accent }}; --on-accent: {{ $onAccent }}; --r: {{ $t['radius'] }}px; --btn-r: {{ $btnR }}px; --panel: {{ $panel }}; --on-panel: {{ DesignKit::on($panel) }}; --nav: {{ $navBg }}; --head: {!! $head !!}; --body: {!! $body !!}; --line: {{ $dark ? 'rgba(255,255,255,.12)' : 'rgba(0,0,0,.09)' }}; }
@if (! empty($t['ui'])):root { --ui: {!! MenuPrint::FONTS[$t['ui']][1] ?? 'inherit' !!}; --tint: {{ $t['tint'] ?? $panel }}; }@endif
* { box-sizing: border-box; }
html { scroll-behavior: smooth; scrollbar-gutter: stable; } /* short pages keep the scrollbar's room, so nothing shifts between pages */
main > section[id] { scroll-margin-top: 76px; }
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
.sh-brand img { max-height: 46px; width: auto; flex: none; }
.sh-brand { flex: none; }
.sh nav { display: flex; gap: 22px; }
.sh nav a { text-decoration: none; font-size: 15px; opacity: .85; padding: 6px 0; border-bottom: 2px solid transparent; }
/* One line each: the menu, the name and the button never wrap; with less room the gaps close up first. */
.sh nav a, .sh .btn, .sh-brand { white-space: nowrap; }
.sh .wrap { gap: 18px; }
.sh nav { gap: 18px; }
@media (max-width: 1240px) { .sh nav { gap: 14px; } .sh nav a { font-size: 14px; } .hb-sum { display: none; } }
.sh nav a.on, .sh nav a:hover { opacity: 1; border-color: var(--accent); }
.sh .btn { padding: 10px 18px; font-size: 14.5px; }
.sh-menu { display: none; background: none; border: 1px solid var(--line); color: inherit; border-radius: 8px; padding: 8px 12px; font: inherit; font-size: 14px; }
/* The menu folds into the Menu button before the header runs out of room (it has the basket and account too). */
@media (max-width: 1020px) {
  .sh nav { display: none; position: absolute; left: 0; right: 0; top: 100%; background: var(--bg); flex-direction: column; gap: 0; padding: 8px 20px 16px; border-bottom: 1px solid var(--line); }
  .sh.open nav { display: flex; }
  .sh nav a { padding: 12px 0; border: 0; border-bottom: 1px solid var(--line); font-size: 15px; }
  .sh-menu { display: block; }
}
@media (max-width: 760px) { .sh .btn { display: none; } }
/* Set by the header's own check when its items don't fit on one line: first the basket total and "Account" go
   (their icons stay), then the menu folds into the Menu button. */
.sh.tight .hb-sum, .sh.tight .hb-who { display: none; }
.sh.snug nav { gap: 13px; }
.sh.snug nav a { letter-spacing: .04em; }
.sh.snug .wrap { gap: 14px; }
.sh.snug .btn { padding-left: 14px; padding-right: 14px; }
.sh.wide .wrap { width: min(1280px, 100% - 40px); }
.sh.fold nav { display: none; position: absolute; left: 0; right: 0; top: 100%; background: var(--bg); flex-direction: column; gap: 0; padding: 8px 20px 16px; border-bottom: 1px solid var(--line); margin: 0; }
.sh.fold.open nav { display: flex; }
.sh.fold nav a { padding: 12px 0; border: 0; border-bottom: 1px solid var(--line); font-size: 15px; }
.sh.fold .sh-menu { display: block; }
.sh-lines { display: none; }
/* A venue can keep its menu behind a hamburger at every size: it opens as a panel down the right. */
.sh.burger .sh-menu { display: inline-flex; align-items: center; gap: 10px; border: 0; padding: 8px 4px; font-size: 12px; letter-spacing: .14em; text-transform: uppercase; }
.sh.burger a.btn { display: none !important; }
.sh-burgright { display: none; }
/* One-line header: logo left, menu across the middle, phone and socials, then a solid Enquire now block at the edge. */
.sh.onebar .wrap { width: 100%; max-width: none; padding-left: 28px; padding-right: 28px; gap: 26px; min-height: 90px; align-items: center; }
.sh.onebar .wrap > * { align-self: center; }
.sh.onebar .sh-brand { margin-right: 0; flex: none; min-width: 0; }
.sh.onebar .sh-brand img { width: auto; height: 74px; aspect-ratio: auto; object-fit: contain; }
.sh.onebar .sh-brand img { max-height: 74px; max-width: 280px; }
.sh.onebar nav { margin: 0 auto; gap: 24px; }
.sh.onebar nav a { text-transform: uppercase; font-size: 14px; letter-spacing: .06em; }
.sh.onebar a.btn { display: none !important; }
.sh.onebar .sh-burgright { display: flex; align-items: center; gap: 14px; }
.sh.onebar .sh-burgright a { color: var(--ink); text-decoration: none; display: inline-flex; }
.sh.onebar .sh-tel { font-size: 14px; letter-spacing: .04em; white-space: nowrap; }
.sh.onebar .sh-strip-cta { align-self: center; display: flex; align-items: center; padding: 13px 24px; background: var(--accent); color: #fff; text-decoration: none; text-transform: uppercase; letter-spacing: .14em; font-size: 13px; white-space: nowrap; }
.sh.onebar .sh-strip-cta:hover { filter: brightness(1.08); }
.sh.onebar.fold .sh-menu { order: -1; }
@media (max-width: 760px) { .sh.onebar .sh-tel { display: none; } .sh.onebar .sh-strip-cta { padding: 10px 14px; letter-spacing: .08em; } .sh.onebar .sh-brand img { height: 56px; } .sh.onebar .wrap { padding-right: 14px; padding-left: 14px; min-height: 72px; } }
/* Hamburger header: the menu on the left, the logo large in the middle, phone and socials on the right; the panel slides from the left. */
.sh.burger .wrap { display: grid; grid-template-columns: 1fr auto 1fr; align-items: center; min-height: 110px; }
.sh.burger .sh-menu { grid-column: 1; grid-row: 1; justify-self: start; margin: 0; }
.sh.burger .sh-brand { grid-column: 2; grid-row: 1; margin: 0; justify-self: center; }
.sh.burger .sh-brand img { max-height: 92px; }
.sh.burger .sh-burgright { grid-column: 3; grid-row: 1; justify-self: end; display: flex; align-items: center; gap: 16px; }
.sh.burger .sh-burgright a { color: var(--ink); text-decoration: none; display: inline-flex; }
.sh.burger .sh-tel { font-size: 14px; letter-spacing: .06em; }
.sh.burger .wrap > :not(.sh-menu):not(.sh-brand):not(.sh-burgright):not(nav) { grid-row: 1; grid-column: 3; justify-self: end; }
@media (max-width: 700px) { .sh.burger .sh-tel { display: none; } .sh.burger .sh-brand img { max-height: 64px; } .sh.burger .wrap { min-height: 84px; } }
.sh.burger .sh-lines { display: inline-grid; gap: 5px; width: 26px; }
.sh.burger .sh-lines i { display: block; height: 2px; background: currentColor; transition: transform .25s, opacity .25s; }
.sh.burger.open .sh-lines i:nth-child(1) { transform: translateY(7px) rotate(45deg); }
.sh.burger.open .sh-lines i:nth-child(2) { opacity: 0; }
.sh.burger.open .sh-lines i:nth-child(3) { transform: translateY(-7px) rotate(-45deg); }
.sh.burger nav { left: 0; right: auto; width: min(340px, 100vw); padding: 18px 30px 26px; box-shadow: 0 18px 40px rgba(0,0,0,.12); border: 0; }
.sh.burger nav a { font-size: 15px; }
.sh-burgfoot { display: none; }
.sh.burger .sh-burgfoot { display: flex; flex-direction: column; gap: 6px; margin-top: 18px; padding-top: 16px; border-top: 1px solid var(--line); }
.sh.burger .sh-burgfoot a { border: 0 !important; padding: 2px 0 !important; font-size: 14px !important; text-transform: none; letter-spacing: 0; color: var(--muted); }
.sh.burger .sh-burgsoc { display: flex; gap: 16px; margin-top: 6px; }
.sh.burger .sh-burgsoc a { color: var(--ink) !important; font-size: 12px !important; letter-spacing: .12em !important; text-transform: uppercase !important; }
@media (max-width: 560px) { .sh.burger .sh-mword { display: none; } }
.sh.bar.fold nav { background: var(--nav); }
.sh.over.fold nav { background: rgba(0,0,0,.85); }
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
[hidden] { display: none !important; }
.smap { border-radius: var(--r); overflow: hidden; background: var(--surface); min-height: 360px; height: 100%; border: 1px solid var(--line); }
.mform { display: grid; gap: 16px; max-width: 760px; }
.mform-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px; }
.mform label { display: grid; gap: 6px; font-size: 14px; color: var(--muted); }
.mform input, .mform textarea, .mform select { font: inherit; font-size: 16px; color: var(--ink); background: var(--surface); border: 1px solid var(--line); border-radius: min(var(--r), 12px); padding: 13px 14px; width: 100%; box-sizing: border-box; }
.mform input:focus, .mform textarea:focus { outline: 2px solid var(--accent); outline-offset: 1px; }
.mform .btn { justify-self: start; cursor: pointer; }
.mform .hp { position: absolute; left: -9999px; width: 1px; height: 1px; overflow: hidden; }
.mform-ok, .mform-err, .mform-demo { padding: 14px 16px; border-radius: min(var(--r), 12px); background: var(--surface); border: 1px solid var(--line); margin: 0; }
.mform-err { border-color: #b3261e; color: #b3261e; }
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
@media (max-width: 1020px) { .sh.bar nav { background: var(--nav); } }
@media (max-width: 760px) { .sh.bar .sh-brand { display: flex; color: #fff; } }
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
/* Slideshow welcome */
.hero-photo .slide { opacity: 0; transition: opacity 1.2s; }
.hero-photo .slide.on { opacity: 1; }
.hs-arrow { position: absolute; top: 50%; transform: translateY(-50%); z-index: 2; background: none; border: 0; color: #fff; font-size: 54px; line-height: 1; padding: 10px 18px; cursor: pointer; opacity: .8; font-family: Georgia, serif; }
.hs-arrow:hover { opacity: 1; } .hs-prev { left: 12px; } .hs-next { right: 12px; }
.hs-dots { position: absolute; left: 0; right: 0; bottom: 26px; z-index: 2; display: flex; justify-content: center; gap: 10px; }
.hs-dots button { width: 11px; height: 11px; border-radius: 50%; border: 1.5px solid #fff; background: transparent; padding: 0; cursor: pointer; }
.hs-dots button.on { background: #fff; }
@media (max-width: 700px) { .hs-arrow { display: none; } }
/* Photos side by side */
.pair { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 24px; }
.pair img { width: 100%; aspect-ratio: 3 / 2; object-fit: cover; border-radius: min(var(--r), 18px); }
.sec.tight { padding-top: 0; }
/* Signature */
.sign { text-align: center; }
.sign .kicker { color: var(--ink); }
.sign .sig { font-family: {!! MenuPrint::FONTS['greatvibes'][1] !!}; font-size: clamp(42px, 6vw, 64px); line-height: 1.1; }
.sign img { max-height: 110px; width: auto; margin: 0 auto; }
/* Photo and words on a band */
.feature { background: var(--surface); }
.feature .split .pic { aspect-ratio: 4 / 3.4; }
.sec.feature + .sec.feature { border-top: 1px solid var(--line); }
/* Highlights */
.feats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 34px; text-align: center; }
.feats img { width: 96px; height: 96px; border-radius: 50%; object-fit: cover; margin: 0 auto 16px; background: var(--surface); }
.feats b { display: block; font-family: var(--head); font-size: 17px; margin-bottom: 6px; }
.caps .feats b { text-transform: uppercase; letter-spacing: .1em; font-size: 13.5px; font-weight: 600; }
.feats p { color: var(--muted); font-size: 15px; margin: 0; }
/* Tabbed specials */
.tabs { display: grid; grid-template-columns: 220px 1fr; gap: 40px; align-items: start; }
.tabs-list { display: flex; flex-direction: column; border-right: 1px solid var(--ink); padding-right: 24px; }
.tabs-list button { background: none; border: 0; text-align: left; font: inherit; color: var(--muted); padding: 9px 0; cursor: pointer; }
.caps .tabs-list button { text-transform: uppercase; letter-spacing: .1em; font-size: 12.5px; }
.tabs-list button.on { color: var(--ink); font-weight: 600; }
.tab { display: none; grid-template-columns: 1fr 260px; gap: 34px; align-items: center; }
.tab.on { display: grid; }
.tab img { width: 100%; aspect-ratio: 1; object-fit: cover; border-radius: min(var(--r), 18px); }
.tab h3 { font-size: 24px; }
.caps .tab h3 { text-transform: uppercase; letter-spacing: .08em; font-weight: 600; }
.tab p { color: var(--muted); }
@media (max-width: 800px) { .tabs { grid-template-columns: 1fr; } .tabs-list { flex-direction: row; flex-wrap: wrap; gap: 4px 18px; border: 0; padding: 0; } .tab { grid-template-columns: 1fr; } }
/* Cards */
.cards { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 24px; }
/* Three cards fill the row rather than leaving a gap for a fourth. */
@media (min-width: 900px) { .cards:has(> :nth-child(3):last-child), .cards:has(> :nth-child(6):last-child) { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 32px; } }
.cardx { text-decoration: none; display: block; }
.cardx img { width: 100%; aspect-ratio: 4 / 3; object-fit: cover; border-radius: min(var(--r), 18px); margin-bottom: 14px; }
.cardx b { display: block; font-family: var(--head); font-size: 19px; margin-bottom: 6px; }
.caps .cardx b { text-transform: uppercase; letter-spacing: .06em; font-size: 15px; font-weight: 600; }
.cardx p { color: var(--muted); font-size: 15px; margin: 0; }
/* Guest words */
.quotes { min-height: 380px; display: flex; align-items: center; }
.quotes .q { display: none; max-width: 760px; margin: 0 auto; }
.quotes .q.on { display: block; }
.quotes .q p { font-size: clamp(18px, 2vw, 22px); line-height: 1.6; }
.quotes .q img { width: 64px; height: 64px; border-radius: 50%; object-fit: cover; margin: 0 auto 18px; }
.quotes .q b { text-transform: uppercase; letter-spacing: .14em; font-size: 12.5px; font-weight: 600; }
.dots { display: flex; justify-content: center; gap: 8px; margin-top: 22px; }
.dots button { width: 8px; height: 8px; border-radius: 50%; border: 0; padding: 0; background: rgba(255, 255, 255, .45); cursor: pointer; }
.dots button.on { background: #fff; }
/* Booking over a photo */
.band .booking-box { text-align: left; }
.band .sec-head p { color: rgba(255, 255, 255, .9); }
/* Gallery as a strip */
.strip { display: grid; grid-auto-flow: column; grid-auto-columns: minmax(200px, 1fr); gap: 6px; overflow-x: auto; scroll-snap-type: x mandatory; }
.strip img { aspect-ratio: 1; object-fit: cover; width: 100%; scroll-snap-align: start; }
.sec.full .wrap { width: 100%; }
/* Studio menu: two columns with a line to the price */
.caps .dishes { grid-template-columns: repeat(auto-fill, minmax(360px, 1fr)); gap: 6px 60px; }
.caps .dish { grid-template-columns: auto 1fr auto; align-items: baseline; border: 0; padding: 12px 0; }
.caps .dish::after { content: ""; grid-row: 1; grid-column: 2; border-bottom: 1px solid var(--line); margin: 0 6px; }
.caps .dish em { grid-column: 3; grid-row: 1; }
.caps .dish span { grid-column: 1 / -1; font-size: 14px; }
/* Capitals for headings */
.upper h1, .upper h2, .upper h3 { text-transform: uppercase; letter-spacing: .02em; font-weight: 500; }
/* Side rail (Atelier) */
.sh.gone { display: none; }
.has-rail { padding-left: 76px; }
.rail { position: fixed; left: 0; top: 0; bottom: 0; width: 76px; background: var(--bg); border-right: 1px solid var(--line); z-index: 30; display: flex; flex-direction: column; align-items: center; }
.rail-menu { margin-top: 22px; background: none; border: 0; cursor: pointer; padding: 8px; display: flex; flex-direction: column; gap: 5px; }
.rail-menu i { display: block; width: 24px; height: 1.5px; background: var(--ink); }
.rail-menu i:nth-child(2) { width: 16px; }
.rail-mono { margin: auto 0; font-family: var(--head); font-size: 34px; text-decoration: none; }
.rail-mono img { max-width: 48px; height: auto; }
.rail-book { width: 100%; background: var(--accent); color: var(--on-accent); text-decoration: none; writing-mode: vertical-rl; transform: rotate(180deg); text-align: center; padding: 26px 0; text-transform: uppercase; letter-spacing: .14em; font-size: 11.5px; font-weight: 600; }
.navover { position: fixed; inset: 0 0 0 76px; background: var(--bg); z-index: 29; display: flex; align-items: center; justify-content: center; }
.navover[hidden] { display: none; }
.navover nav { display: flex; flex-direction: column; gap: 14px; text-align: center; }
.navover a { font-family: var(--head); font-size: clamp(28px, 4vw, 46px); text-decoration: none; text-transform: uppercase; }
@media (max-width: 760px) {
  .has-rail { padding-left: 0; padding-top: 60px; }
  .rail { bottom: auto; right: 0; width: auto; height: 60px; flex-direction: row; border: 0; border-bottom: 1px solid var(--line); padding: 0 10px; }
  .rail-menu { margin: 0; } .rail-mono { margin: 0 auto; font-size: 26px; }
  .rail-book { width: auto; writing-mode: horizontal-tb; transform: none; padding: 10px 14px; }
  .navover { inset: 60px 0 0 0; }
}
/* Header over the welcome photo (Suite) */
.sh.over { position: absolute; top: auto; left: 0; right: 0; background: transparent; border: 0; color: #fff; z-index: 20; }
.sh.over .sh-brand img { filter: brightness(0) invert(1); }
.sh.over .sh-brand { color: #fff; }
.sh.over .sh-brand { letter-spacing: .22em; text-transform: uppercase; font-size: 19px; font-weight: 500; }
.sh.over nav a { color: #fff; text-transform: uppercase; letter-spacing: .12em; font-size: 12px; }
/* The same menu type on every page, so the menu doesn't move between the home page (over the photo) and the rest. */
.t-suite .sh nav a { text-transform: uppercase; letter-spacing: .12em; font-size: 12px; }
.sh.over nav a.on, .sh.over nav a:hover { border-color: #fff; }
.sh.over .btn { background: #fff; color: #000; border-color: #fff; text-transform: uppercase; letter-spacing: .12em; font-size: 12px; }
.sh.over .sh-menu { color: #fff; border-color: rgba(255,255,255,.5); }
@media (max-width: 1020px) { .sh.over nav { background: rgba(0,0,0,.85); } }
/* Salon: blush and ivory, a script word over each heading, coral outline buttons */
.t-salon h1, .t-salon h2, .t-salon h3 { font-weight: 400; letter-spacing: 0; }
.t-salon .kicker { font-family: "Great Vibes", cursive; text-transform: none; letter-spacing: 0; font-size: 34px; font-weight: 400; line-height: 1.1; color: var(--accent); margin-bottom: 4px; }
.t-salon .hero-photo .kicker, .t-salon .hero-band .kicker { color: inherit; opacity: 1; }
.t-salon .btn { background: transparent; color: var(--accent); border: 1px solid var(--accent); text-transform: uppercase; letter-spacing: .16em; font-size: 12px; padding: 15px 30px; }
.t-salon .btn:hover { background: var(--accent); color: var(--on-accent); }
.t-salon .sh .btn, .t-salon .sp-go, .t-salon .pk-book { background: var(--accent); color: var(--on-accent); }
.t-salon .sec-head { text-align: center; margin-left: auto; margin-right: auto; } .t-salon .sec-head p { margin-left: auto; margin-right: auto; }
.t-salon .hero-split { background: var(--surface); }
.t-salon .hero-photo { text-align: center; } .t-salon .hero-photo .wrap > div { margin: 0 auto; max-width: 760px; }
.t-salon .hero-photo h1 { font-size: clamp(46px, 7vw, 92px); font-weight: 400; color: #fff; }
.t-salon .hero-photo .kicker { color: #fff; } .t-salon .hero-photo .lead { color: rgba(255,255,255,.9); margin-left: auto; margin-right: auto; }
.t-salon .hero-photo .btns { justify-content: center; }
.t-salon .hero-photo .btn { background: var(--accent); border-color: var(--accent); color: var(--on-accent); }
.t-salon .hero-photo .btn.line { background: transparent; border-color: #fff; color: #fff; }
.t-salon .fm-sec h3 { text-align: center; }
/* Takeaway: red header and menu icons, tall condensed headings, dish cards with Add, dark centred footer. */
.t-takeaway h1, .t-takeaway h2, .t-takeaway h3 { font-weight: 600; letter-spacing: 0; text-transform: none; }
.t-takeaway h2 { font-size: clamp(38px, 4.4vw, 56px); line-height: 1; color: var(--ink); }
.t-takeaway .kicker { font-family: var(--head); font-size: 22px; font-weight: 400; letter-spacing: .04em; color: var(--accent); }
.t-takeaway .btn { font-weight: 700; }
.t-takeaway .sh { background: var(--accent); border-bottom: 0; color: #fff; }
.t-takeaway .sh .wrap { min-height: 82px; }
.t-takeaway .sh-brand { color: #fff; font-family: var(--head); font-size: 38px; font-weight: 700; }
.t-takeaway .sh nav a { color: #fff; opacity: 1; font-weight: 700; font-size: 15px; }
.t-takeaway .sh nav a.on, .t-takeaway .sh nav a:hover { border-bottom-color: #fff; }
.t-takeaway .sh .btn { background: #6ea42f; color: #fff; border-color: #6ea42f; }
.t-takeaway .sh .sh-menu { color: #fff; border-color: rgba(255,255,255,.5); }
.t-takeaway .sh .bs-tool, .t-takeaway .sh .nhead a, .t-takeaway .sh button:not(.sh-menu) { color: #fff; }
.sh-phone { display: flex; flex-direction: column; line-height: 1.1; text-decoration: none; color: inherit; margin-left: auto; text-align: right; }
.sh-phone small { color: #ffd34d; font-size: 12px; }
.sh-phone b { font-family: var(--head); font-size: 26px; font-weight: 700; letter-spacing: .02em; }
@media (max-width: 1100px) { .sh-phone { display: none; } }
.ocats { background: var(--accent); color: #fff; border-top: 1px solid rgba(255,255,255,.15); }
.ocats .wrap { display: flex; justify-content: center; flex-wrap: wrap; gap: 6px 26px; padding: 12px 0 16px; }
.ocats a { display: flex; align-items: center; gap: 9px; color: #fff; text-decoration: none; font-size: 14.5px; padding: 6px 4px; opacity: .92; }
.ocats a:hover { opacity: 1; text-decoration: underline; }
.ocats .ico { flex: none; }
.t-takeaway .hero-photo { background: var(--accent); align-items: flex-start; text-align: center; min-height: min(84vh, 760px); }
.t-takeaway .hero-photo::after { background: rgba(20, 8, 8, .45); }
.t-takeaway .hero-photo h1, .t-takeaway .hero-photo .lead { text-shadow: 0 2px 12px rgba(0,0,0,.35); }
.t-takeaway .hero-photo .wrap { padding: clamp(60px, 12vh, 140px) 0 80px; }
.t-takeaway .hero-photo .wrap > div { margin: 0 auto; max-width: 900px; }
.t-takeaway .hero-photo .kicker { display: inline-flex; align-items: center; gap: 10px; color: #fff; opacity: 1; font-size: 26px; }
.t-takeaway .hero-photo .kicker::before { content: "NEW"; font-size: 15px; font-weight: 700; background: #f4b731; color: var(--accent); border-radius: 50%; width: 46px; height: 46px; display: inline-flex; align-items: center; justify-content: center; letter-spacing: 0; }
.t-takeaway .hero-photo h1 { font-size: clamp(64px, 10vw, 140px); line-height: .9; text-transform: uppercase; color: #fff; margin: 8px 0 10px; }
.t-takeaway .hero-photo .lead { color: #fff; margin: 0 auto; font-size: 18px; }
.t-takeaway .hero-photo .btns { justify-content: center; }
.t-takeaway .hero-photo .btn { background: #fff; color: var(--accent); border-color: #fff; font-size: 17px; padding: 14px 34px; }
/* Promo tiles: one big on the left, two small and one wide on the right. */
.promos { display: grid; grid-template-columns: 2fr 1fr 1fr; grid-template-rows: 220px 220px; gap: 22px; }
.promo { position: relative; overflow: hidden; color: #fff; text-decoration: none; display: block; background: var(--surface); }
.promo:first-child { grid-row: span 2; }
.promo:nth-child(4) { grid-column: span 2; }
.promo img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; transition: transform .4s; }
.promo:hover img { transform: scale(1.04); }
.promo > span { position: absolute; left: 0; top: 0; bottom: 0; padding: 26px; display: flex; flex-direction: column; justify-content: flex-start; gap: 6px; max-width: 70%; }
.promo:nth-child(2) > span, .promo:nth-child(3) > span { left: auto; right: 0; text-align: right; align-items: flex-end; max-width: 60%; }
.promo b { font-family: var(--head); font-size: clamp(30px, 3.4vw, 54px); line-height: .92; text-transform: uppercase; font-weight: 700; text-shadow: 0 1px 2px rgba(0,0,0,.25); }
.promo small { font-size: 14px; line-height: 1.4; text-shadow: 0 1px 2px rgba(0,0,0,.3); }
.promo i { font-style: normal; margin-top: 8px; background: var(--accent); color: #fff; border-radius: var(--btn-r); padding: 8px 18px; font-family: var(--head); font-size: 20px; align-self: flex-start; }
.promo:nth-child(2) i, .promo:nth-child(3) i { align-self: flex-end; }
.promo:nth-child(4) > span { color: var(--ink); }
.promo:nth-child(4) b, .promo:nth-child(4) small { text-shadow: none; }
@media (max-width: 800px) { .promos { grid-template-columns: 1fr 1fr; grid-template-rows: 260px 180px 180px; } .promo:first-child { grid-column: span 2; grid-row: auto; } }
/* Dish cards: round photo, name, words, price and Add. */
.dsh-tabs .tabs-list { display: flex; justify-content: center; gap: 34px; border-bottom: 1px solid var(--line); margin-bottom: 40px; }
.dsh-tabs .tabs-list button { background: none; border: 0; border-bottom: 3px solid transparent; padding: 0 4px 12px; font: inherit; font-family: var(--head); font-size: 30px; color: var(--muted); cursor: pointer; margin-bottom: -1px; }
.dsh-tabs .tabs-list button.on { color: var(--ink); border-bottom-color: var(--accent); font-weight: 600; }
.dsh-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 34px 26px; }
.dsh-card { text-align: center; display: flex; flex-direction: column; align-items: center; gap: 6px; }
.dsh-card > img, .dsh-nopic { width: min(220px, 100%); aspect-ratio: 1; object-fit: cover; border-radius: 50%; transition: transform .3s; }
.dsh-nopic { display: flex; align-items: center; justify-content: center; background: var(--surface); color: var(--muted); }
.dsh-card:hover > img { transform: rotate(-8deg) scale(1.03); }
.dsh-card b { font-size: 19px; font-weight: 600; color: var(--ink); margin-top: 10px; }
.dsh-card p { margin: 0; font-size: 14px; font-style: italic; color: var(--muted); max-width: 260px; }
.dsh-buy { display: flex; align-items: center; gap: 14px; margin-top: 8px; }
.dsh-buy em { font-style: normal; font-weight: 700; color: var(--accent); font-size: 18px; }
.dsh-buy .btn { padding: 8px 22px; font-size: 14px; }
.dsh-card .no-q { font-size: 13px; color: var(--muted); }
.t-takeaway .tabs-list button { font-family: var(--head); }
/* The deal banner: dark photo, words in the middle. */
.t-takeaway .banner.photo { background: #2c2c2c; padding: clamp(70px, 9vw, 120px) 0; }
.t-takeaway .banner.photo::after { background: rgba(20, 8, 8, .55); }
.t-takeaway .banner.photo h2 { color: #fff; font-size: clamp(56px, 7vw, 96px); text-transform: uppercase; line-height: .9; }
.t-takeaway .banner.photo .kicker { color: #fff; font-size: 24px; }
.t-takeaway .banner.photo .lead p:first-child { font-family: var(--head); font-size: 64px; line-height: 1; font-weight: 700; color: #fff; margin: 6px 0; }
.t-takeaway .banner.photo .lead p { color: #f4b731; font-family: var(--head); font-size: 22px; }
.t-takeaway .banner.photo .btn { background: var(--accent); color: #fff; border-color: var(--accent); border-radius: 6px; padding: 15px 46px; }
/* The featured dish on a cream band. */
.t-takeaway .feature { background: var(--surface); padding: 0; overflow: hidden; }
.t-takeaway .feature .split { min-height: 420px; }
.t-takeaway .feature .split > div:first-child { text-align: center; padding: 40px 0; }
.t-takeaway .feature h2 { font-size: clamp(40px, 4.4vw, 60px); }
.t-takeaway .feature .btns { justify-content: center; }
.t-takeaway .feature .split .pic { aspect-ratio: auto; height: 100%; background: none; border-radius: 0; }
.t-takeaway .feature .split .pic img { height: 100%; min-height: 420px; object-fit: cover; }
.t-takeaway .feats.has-icons .ico { color: #b5b5b5; width: 84px; height: 84px; stroke-width: 1; }
.t-takeaway .feats b { font-family: var(--body); font-weight: 600; font-size: 18px; }
/* Footer: dark, centred. */
.t-takeaway .sf.dark { background: #2c2c2c; }
.t-takeaway .sf.dark b { font-family: var(--head); font-size: 54px; text-transform: none; letter-spacing: 0; font-weight: 700; }
.t-takeaway .sf.dark .wrap > span + span::before { content: "|"; color: var(--accent); }
.t-takeaway .sec-head h2 { position: relative; padding-bottom: 14px; }
.t-takeaway .sec-head h2::after { content: ""; position: absolute; left: 50%; bottom: 0; width: 64px; height: 3px; margin-left: -32px; background: var(--accent); }
.t-takeaway .sec-head { text-align: center; margin-left: auto; margin-right: auto; }
.dsh-tabs { display: block; }
.dsh-tabs .tabs-list { flex-direction: row; border-right: 0; padding-right: 0; }
.dsh-tabs .tab.on { display: block; }
.sh-phone { white-space: nowrap; }
@media (max-width: 1320px) { .sh-phone { display: none; } }
.promo:nth-child(2) small, .promo:nth-child(3) small { display: none; }
.promo:nth-child(2) b, .promo:nth-child(3) b { font-size: clamp(28px, 2.8vw, 46px); }
.promo:nth-child(2) i, .promo:nth-child(3) i { font-size: 17px; padding: 6px 14px; }
.t-takeaway .sf.dark .wrap { display: flex; flex-wrap: wrap; justify-content: center; align-items: center; gap: 10px 0; }
.t-takeaway .sf.dark .wrap > b, .t-takeaway .sf.dark .wrap > p, .t-takeaway .sf.dark .wrap > div, .t-takeaway .sf.dark .sf-base { flex-basis: 100%; text-align: center; }
.t-takeaway .sf.dark .wrap > span { margin: 0 14px; }
.t-takeaway .sf.dark .wrap > span + span::before { margin-right: 14px; margin-left: -14px; }
/* Bakery & café: a thin strip above a white header, bold serif, warm tan, zigzag edges, line-drawn cakes. */
.sh-strip { background: #262626; color: rgba(255,255,255,.85); font-size: 11.5px; text-transform: uppercase; letter-spacing: .16em; }
.sh-strip .wrap { display: flex; justify-content: space-between; gap: 18px; flex-wrap: wrap; padding: 8px 0; }
.sh-strip span { display: flex; gap: 18px; flex-wrap: wrap; align-items: center; }
.sh-strip a { color: inherit; text-decoration: none; }
.sh-strip a:hover { color: #fff; }
.t-bakery { letter-spacing: .02em; }
.t-bakery h1, .t-bakery h2, .t-bakery h3 { font-weight: 700; letter-spacing: 0; color: var(--ink); }
.t-bakery h2 { font-size: clamp(36px, 4.2vw, 56px); line-height: 1.08; }
.t-bakery .kicker { font-size: 11.5px; letter-spacing: .2em; font-weight: 500; color: var(--accent); }
.t-bakery .btn { text-transform: uppercase; letter-spacing: .16em; font-size: 12px; font-weight: 500; padding: 15px 28px; }
.t-bakery .btn.line { background: transparent; color: var(--accent); border-color: var(--accent); }
.t-bakery .sh-brand { font-family: var(--head); text-transform: uppercase; letter-spacing: .08em; font-size: 24px; font-weight: 600; }
.t-bakery .sh nav a { text-transform: uppercase; letter-spacing: .16em; font-size: 12px; opacity: 1; color: var(--ink); }
.t-bakery .sh nav a.on, .t-bakery .sh nav a:hover { color: var(--accent); border-bottom-color: transparent; }
.t-bakery .sec { position: relative; padding: clamp(70px, 8vw, 110px) 0; }
.t-bakery .sec.alt { background: var(--surface); }
/* Zigzag along the foot of the welcome photo and the café banner; a soft scallop at the top of grey sections. */
.t-bakery .hero-photo::before, .t-bakery .banner.photo::before { content: ""; position: absolute; left: 0; right: 0; bottom: -1px; height: 12px; z-index: 3; background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='12'%3E%3Cpath d='M0 12 L8 2 L16 12Z' fill='%23ffffff'/%3E%3C/svg%3E") repeat-x bottom left / 16px 12px; }
.t-bakery .sec.alt::before { content: ""; position: absolute; left: 0; right: 0; top: -9px; height: 10px; background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='20' height='10'%3E%3Ccircle cx='10' cy='10' r='10' fill='%23f8f8f8'/%3E%3C/svg%3E") repeat-x top left / 20px 10px; }
.t-bakery .hero-photo::after { background: rgba(28, 20, 14, .5); }
.t-bakery .hero-photo .wrap > div { max-width: 640px; }
.t-bakery .hero-photo h1 { font-size: clamp(56px, 8vw, 110px); line-height: .95; color: #fff; margin: 10px 0 16px; }
.t-bakery .hero-photo .kicker { color: #fff; opacity: .9; }
.t-bakery .hero-photo .btn.line { color: #fff; border-color: #fff; }
/* Faint line-drawn cake and cutlery behind the bakery's story and the four reasons. */
.t-bakery .feature, .t-bakery .feats { position: relative; }
.t-bakery .feature { background: var(--bg); overflow: hidden; }
.t-bakery .feature::after { content: ""; position: absolute; right: 3%; top: 30px; width: 300px; height: 260px; pointer-events: none; background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 300 260' fill='none' stroke='%23ece6df' stroke-width='3' stroke-linecap='round'%3E%3Cpath d='M30 120h240v110H30z'/%3E%3Cpath d='M30 150c20 30 40 30 60 0s40 30 60 0 40 30 60 0 40 30 60 0'/%3E%3Cpath d='M60 120V90h180v30M90 90V70M150 90V60M210 90V70'/%3E%3Cpath d='M150 60c-8-10-8-20 0-30 8 10 8 20 0 30z'/%3E%3C/svg%3E") no-repeat center / contain; }
.t-bakery .feature .split { position: relative; z-index: 1; }
.t-bakery .feature .split .pic { aspect-ratio: 4 / 4.4; }
.t-bakery .sec:has(.feats)::after { content: ""; position: absolute; left: 2%; bottom: 20px; width: 160px; height: 280px; pointer-events: none; background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 160 280' fill='none' stroke='%23ece6df' stroke-width='3' stroke-linecap='round'%3E%3Cpath d='M30 20v60c0 15 20 15 20 0V20M40 20v260M40 90v190'/%3E%3Cpath d='M120 20c-20 10-20 70 0 80v180'/%3E%3C/svg%3E") no-repeat center / contain; }
.t-bakery .prose h2 { font-size: clamp(44px, 6vw, 80px); }
.t-bakery .feats.has-icons .ico { color: var(--accent); stroke-width: 1.1; }
.t-bakery .feats b { font-family: var(--head); font-size: 24px; font-weight: 700; }
/* Shop products: the photo fills the card, the name and price on a white label at its foot. */
.t-bakery .pr-grid { grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 26px; }
.t-bakery .pr-card { position: relative; display: block; overflow: hidden; }
.t-bakery .pr-card img, .t-bakery .pr-card .pr-noimg { aspect-ratio: 1; }
.t-bakery .pr-card:hover img { transform: scale(1.04); }
.t-bakery .pr-card b { position: absolute; left: 12%; right: 12%; bottom: 40px; background: #fff; margin: 0; padding: 10px 10px 2px; font-size: 18px; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.t-bakery .pr-card span { position: absolute; left: 12%; right: 12%; bottom: 14px; background: #fff; padding: 0 10px 8px; color: var(--ink); font-size: 13px; }
.t-bakery .prose { text-align: center; }
.t-bakery .banner.photo { padding: clamp(110px, 14vw, 190px) 0; }
.t-bakery .banner.photo::after { background: rgba(28, 20, 14, .45); }
.t-bakery .banner.photo h2 { color: #fff; font-size: clamp(40px, 5vw, 68px); }
.t-bakery .banner.photo .kicker { color: #fff; }
.t-bakery .banner.photo .btn { background: var(--accent); color: #fff; border-color: var(--accent); }
.t-bakery .gallery { grid-template-columns: repeat(3, 1fr); }
.t-bakery .dish b { font-family: var(--head); font-size: 22px; }
.t-bakery .sf { background: #262626; color: rgba(255,255,255,.7); border-top: 0; }
.t-bakery .sf b { color: #fff; }
.t-bakery .sf a:hover { color: #fff; }
.t-bakery .sf-base { border-color: rgba(255,255,255,.12); }
/* Price cards (Cards, second look): name, a big price, what's included, a button; the middle one of three stands out. */
.pcards { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 28px; margin-top: 40px; }
.pcard { background: var(--bg); border: 1px solid var(--line); padding: 46px 34px 40px; text-align: center; display: flex; flex-direction: column; align-items: center; gap: 8px; }
.pcard b { text-transform: uppercase; letter-spacing: .16em; font-size: 13px; font-weight: 600; color: var(--ink); }
.pcard em { font-family: var(--head); font-style: normal; font-size: 60px; line-height: 1; color: var(--ink); margin: 14px 0 8px; }
.pcard ul { list-style: none; padding: 0; margin: 4px 0 22px; width: 100%; color: var(--muted); }
.pcard li { padding: 8px 0; border-bottom: 1px solid var(--line); }
.pcard li:last-child { border-bottom: 0; }
.pcard .btn { margin-top: auto; }
.pcard.has-pic { padding-top: 0; overflow: hidden; }
.pcard .pcard-pic { display: block; width: calc(100% + 68px); max-width: none; margin: 0 -34px 26px; aspect-ratio: 4 / 3; object-fit: cover; }
.pcard .pcard-time { color: var(--muted); font-size: 13px; letter-spacing: .04em; margin-bottom: 4px; }
.pcard .btn.sp-on { background: var(--ink); border-color: var(--ink); color: var(--bg); }
.fm-sec.sp-pkgs .pcards { margin-top: 18px; }
.pcard.mid { background: var(--surface); }
.sf-hours { display: flex; flex-direction: column; gap: 3px; font-size: 14px; }
/* Wellness: beauty and spa. White, soft blue and blush; fine serif headings, spaced capitals for the menu, small headings and buttons. */
.t-wellness { color: var(--muted); }
.t-wellness h1, .t-wellness h2, .t-wellness h3 { color: var(--ink); font-weight: 400; letter-spacing: -.01em; }
.t-wellness h2 { font-size: clamp(36px, 4.2vw, 54px); line-height: 1.1; }
.t-wellness .kicker { font-family: var(--ui); font-weight: 500; font-size: 13px; letter-spacing: .24em; color: #85a3b3; }
.t-wellness .btn { font-family: var(--ui); text-transform: uppercase; letter-spacing: .14em; font-size: 13px; font-weight: 500; padding: 16px 34px; }
.t-wellness .sh .wrap { min-height: 92px; }
.t-wellness .sh-brand { margin-right: 0; font-family: var(--head); font-weight: 500; font-size: 28px; color: var(--ink); }
.t-wellness .sh nav { margin: 0 auto; gap: 30px; }
.t-wellness .sh nav a { font-family: var(--ui); text-transform: uppercase; letter-spacing: .12em; font-size: 13px; font-weight: 500; color: var(--ink); opacity: 1; }
.t-wellness .sh nav a:hover, .t-wellness .sh nav a.on { color: var(--accent); }
.t-wellness .sec { padding: clamp(70px, 8vw, 110px) 0; }
.t-wellness .sec.alt { background: var(--bg); }
.t-wellness .sec-head { text-align: center; margin-left: auto; margin-right: auto; } .t-wellness .sec-head p { margin-left: auto; margin-right: auto; }
/* The welcome: photos in a frame with a margin, the words on a white card. */
.t-wellness .hero-photo { margin: 0 clamp(0px, 2.4vw, 30px); min-height: min(80vh, 720px); color: var(--ink); background: var(--tint); align-items: center; }
.t-wellness .hero-photo::after { display: none; }
.t-wellness .hero-photo .wrap { padding: 70px 0; }
.t-wellness .hero-photo .wrap > div { max-width: 560px; background: rgba(255, 255, 255, .93); padding: clamp(28px, 4vw, 50px); }
.t-wellness .hero-photo h1 { font-size: clamp(46px, 6vw, 80px); line-height: 1.02; color: var(--ink); margin: 6px 0 14px; }
.t-wellness .hero-photo .kicker { color: var(--accent); opacity: 1; }
.t-wellness .hero-photo .lead { color: var(--ink); }
.t-wellness .hero-photo .btn.line { color: var(--ink); border-color: var(--ink); background: transparent; }
.t-wellness .hs-dots button { background: var(--ink); }
.t-wellness.sub .hero-photo { min-height: 400px; }
.t-wellness.sub .hero-photo h1 { font-size: clamp(40px, 5vw, 64px); }
/* Treatments as a row of line icons. */
.t-wellness .icons-row { margin-top: 10px; }
.t-wellness .icons-row > div { border-left: 0; flex-basis: 120px; }
.t-wellness .icons-row .ico { color: #85a3b3; }
.t-wellness .icons-row b { font-family: var(--ui); letter-spacing: .16em; font-size: 12px; color: var(--ink); }
/* Highlights: a full-width strip, blush and blue panels between photos. */
.t-wellness .sec:has(> .wrap > .feats) { padding: 0; }
.t-wellness .sec > .wrap:has(> .feats) { width: 100%; max-width: none; padding: 0; }
.t-wellness .feats { grid-template-columns: repeat(4, 1fr); gap: 0; }
.t-wellness .feats > div { background: var(--panel); min-height: 360px; padding: 50px 34px; display: flex; flex-direction: column; align-items: center; justify-content: center; position: relative; overflow: hidden; }
.t-wellness .feats > div:nth-child(4n+3) { background: var(--tint); }
.t-wellness .feats > div > img { position: absolute; inset: 0; width: 100%; height: 100%; border-radius: 0; margin: 0; }
.t-wellness .feats .ico { color: var(--ink); }
.t-wellness .feats b { font-family: var(--ui); text-transform: uppercase; letter-spacing: .18em; font-size: 13px; font-weight: 500; color: var(--ink); margin: 6px 0 10px; }
.t-wellness .feats p { max-width: 260px; }
/* Photo and words: the small heading runs up the side; the photo sits on a block of colour. */
.t-wellness .feature { background: var(--bg); }
.t-wellness .feature .split { gap: clamp(40px, 7vw, 100px); }
.t-wellness .feature .split > div:first-child { position: relative; padding-left: 62px; }
.t-wellness .feature .split > div:first-child > .kicker { position: absolute; left: 0; top: 4px; writing-mode: vertical-rl; transform: rotate(180deg); margin: 0; white-space: nowrap; }
.t-wellness .feature .split .pic { aspect-ratio: auto; overflow: visible; background: none; position: relative; isolation: isolate; padding: 0 0 46px 46px; }
.t-wellness .feature .split .pic::before { content: ""; position: absolute; z-index: -1; left: 0; bottom: 0; width: 74%; height: 80%; background: var(--tint); }
.t-wellness .feature .split .pic img { aspect-ratio: 4 / 3.4; display: block; }
.t-wellness .feature .split.left .pic { padding: 0 46px 46px 0; }
.t-wellness .feature .split.left .pic::before { left: auto; right: 0; background: var(--panel); }
/* A photo banner with the words on a white card. */
.t-wellness .banner.photo { background: var(--tint); padding: clamp(80px, 10vw, 140px) 0; }
.t-wellness .banner.photo::after { display: none; }
.t-wellness .banner.photo .wrap { color: var(--ink); background: rgba(255, 255, 255, .9); max-width: 620px; padding: 50px 40px; }
.t-wellness .banner.photo .btn, .t-wellness .banner .btn { background: var(--accent); color: var(--on-accent); border-color: var(--accent); }
.t-wellness .banner:not(.photo) { background: var(--panel); color: var(--ink); }
/* Price cards: white, blue in the middle, blush at the end. */
.t-wellness .pcard { border-color: #e6ecef; }
.t-wellness .pcard b { font-family: var(--ui); font-weight: 500; }
.t-wellness .pcards > .pcard.mid { background: var(--tint); border-color: var(--tint); }
.t-wellness .pcards > .pcard:nth-child(3n) { background: var(--panel); border-color: var(--panel); }
/* Photos as a mosaic. */
.t-wellness .gallery { grid-template-columns: repeat(3, 1fr); grid-auto-rows: 250px; gap: 14px; }
.t-wellness .gallery img { aspect-ratio: auto; height: 100%; border-radius: 0; }
.t-wellness .gallery img:nth-child(6n+1) { grid-column: span 2; grid-row: span 2; }
/* Kind words, one at a time, centred on white. */
.t-wellness .band.quotes { background: var(--bg); color: var(--ink); }
.t-wellness .band.quotes::after { display: none; }
.t-wellness .band.quotes > img { display: none; }
.t-wellness .quotes .q::before { content: "\201C"; display: block; font-family: var(--head); font-size: 110px; line-height: .7; color: #a1b8c4; margin-bottom: 10px; }
.t-wellness .quotes .q p { font-family: var(--head); font-size: clamp(22px, 2.6vw, 30px); line-height: 1.45; color: var(--ink); }
.t-wellness .quotes .q b { font-family: var(--ui); font-weight: 500; color: #85a3b3; }
.t-wellness .quotes .dots button { background: var(--ink); }
.t-wellness .cards .cardx b { font-family: var(--head); font-size: 24px; font-weight: 500; color: var(--ink); }
.t-wellness .nl-sec { background: var(--panel); }
.t-wellness .sf { background: #f4f5f5; border-top: 0; padding-top: 70px; }
.t-wellness .sf .wrap { grid-template-columns: 1.6fr 1fr 1fr 1fr; }
.t-wellness .sf b { font-family: var(--ui); text-transform: uppercase; letter-spacing: .16em; font-size: 13px; font-weight: 500; margin-bottom: 12px; }
.t-wellness .sf > .wrap > div:first-child > b { font-family: var(--head); text-transform: none; letter-spacing: 0; font-size: 28px; font-weight: 500; }
@media (max-width: 900px) {
  .t-wellness .feats { grid-template-columns: 1fr 1fr; }
  .t-wellness .feats > div { min-height: 260px; }
  .t-wellness .gallery { grid-template-columns: 1fr 1fr; grid-auto-rows: 170px; }
  .t-wellness .sf .wrap { grid-template-columns: 1fr 1fr; }
  .t-wellness .hero-photo { margin: 0; }
  .t-wellness .feature .split > div:first-child { padding-left: 0; }
  .t-wellness .feature .split > div:first-child > .kicker { position: static; writing-mode: horizontal-tb; transform: none; margin-bottom: 10px; }
}
/* The Patio family (Patio, Seafood, Steakhouse, Tea room, Japanese, Patisserie, Bar & pub, Coffee house, Bistro & pizza,
   Casual café, Elegant): one structure; each its own colours and type. Kickers: small capitals with rules (pk-lines),
   gold script (pk-script) or capitals between dots (pk-dots). pcaps: headings in capitals. pdark: a dark site. */
.patio h1, .patio h2 { font-family: var(--head); font-weight: 500; letter-spacing: 0; line-height: 1.1; }
.patio h2 { font-size: clamp(32px, 4vw, 54px); }
.patio.pcaps h1, .patio.pcaps h2 { text-transform: uppercase; letter-spacing: .04em; }
.patio .sec-head, .patio .prose { text-align: center; margin-left: auto; margin-right: auto; }
.patio .kicker { color: var(--accent); }
.patio.pk-lines .kicker, .patio.pk-dots .kicker { display: flex; align-items: center; gap: 14px; text-transform: uppercase; letter-spacing: .14em; font-size: 13px; font-weight: 600; font-family: var(--body); }
.patio.pk-lines .kicker::after { content: ""; width: 56px; height: 1px; background: currentColor; }
.patio.pk-lines .sec-head .kicker, .patio.pk-lines .hero-photo .kicker, .patio.pk-lines .banner .kicker, .patio.pk-dots .kicker { justify-content: center; }
.patio.pk-lines .sec-head .kicker::before, .patio.pk-lines .hero-photo .kicker::before, .patio.pk-lines .banner .kicker::before { content: ""; width: 56px; height: 1px; background: currentColor; }
.patio.pk-dots .kicker::before, .patio.pk-dots .kicker::after { content: "•"; font-size: 16px; }
.patio.pk-dots .feature .kicker { justify-content: flex-start; }
.patio.pk-script .kicker { font-family: "Great Vibes", cursive; text-transform: none; letter-spacing: 0; font-weight: 400; font-size: clamp(30px, 3vw, 44px); line-height: 1.1; margin-bottom: 0; }
.patio .btn { text-transform: uppercase; letter-spacing: .08em; font-size: 13px; font-weight: 600; padding: 14px 26px; }
.patio .btn.line { border-width: 1px; }
.patio .hero-photo .kicker, .patio .banner .kicker { color: var(--accent); opacity: 1; }
.patio.pk-lines .hero-photo .kicker { color: #fff; }
/* Header: see-through over the welcome, small capitals; the button outlined. */
.patio .sh.over nav a { font-size: 12.5px; font-weight: 600; letter-spacing: .1em; }
.patio .sh.over .btn { background: transparent; color: #fff; border: 1px solid rgba(255, 255, 255, .8); }
.patio .sh.over .sh-brand { letter-spacing: .06em; font-family: var(--head); text-transform: none; font-size: 26px; font-style: italic; }
.patio .sh:not(.over) { background: var(--bg); }
/* Pâtisserie: the name in the middle, the heart, basket and account at the right of it, and the menu on its own row
   underneath (the header's button is in the menu, as Book a table). */
.t-patisserie .sh .wrap { display: grid; grid-template-columns: 1fr auto 1fr; grid-template-areas: "left brand tools" "nav nav nav"; align-items: center; column-gap: 18px; row-gap: 2px; padding: 14px 0 8px; }
.t-patisserie .sh-brand { grid-area: brand; margin: 0; justify-self: center; font-size: clamp(26px, 2.6vw, 34px) !important; }
.t-patisserie .sh .hb { grid-area: tools; justify-self: end; }
.t-patisserie .sh nav { grid-area: nav; justify-content: center; flex-wrap: wrap; column-gap: 26px; }
.t-patisserie .sh .sh-menu { grid-area: left; justify-self: start; }
.t-patisserie .sh .wrap > .btn { display: none; }
@media (max-width: 1020px) { .t-patisserie .sh .wrap { grid-template-areas: "left brand tools"; padding: 10px 0; } .t-patisserie .sh-brand { font-size: 24px !important; } }
.patio .sh-strip { background: #111; text-transform: none; letter-spacing: .02em; }
/* The welcome: full screen, centred (Casual: at the left, in script). */
.patio .hero-photo { min-height: 100vh; align-items: center; justify-content: center; text-align: center; }
.patio .hero-photo .wrap { padding: 150px 0 110px; }
.patio .hero-photo h1 { font-size: clamp(44px, 6.4vw, 92px); max-width: 1000px; margin: 0 auto 10px; color: #fff; }
.patio .hero-photo .btns { justify-content: center; }
.patio .hero-photo .btn { background: var(--accent); border-color: var(--accent); color: #fff; }
.patio .hero-photo .btn + .btn, .patio .hero-photo .btns .btn:nth-child(2) { background: transparent; border-color: #fff; }
.patio.pleft .hero-photo { justify-content: flex-start; text-align: left; }
.patio.pleft .hero-photo .wrap { width: min(1180px, 100% - 40px); }
.patio.pleft .hero-photo h1 { margin-left: 0; font-size: clamp(46px, 6vw, 86px); }
.patio.pleft .hero-photo .btns { justify-content: flex-start; }
.patio.sub .hero-photo { min-height: 50vh; }
.t-teahouse .hero-photo::after { background: rgba(14, 44, 30, .62); }
/* Edges under the welcome: a wave (Seafood), a soft curve (Coffee house). */
.patio.pe-wave .hero-photo::before, .patio.pe-curve .hero-photo::before { content: ""; position: absolute; left: 0; right: 0; bottom: -1px; height: 70px; background: var(--bg); z-index: 2; }
.patio.pe-wave .hero-photo::before { -webkit-mask: radial-gradient(38px 24px at 50% 0, transparent 98%, #000) 0 0 / 76px 100% repeat-x; mask: radial-gradient(38px 24px at 50% 0, transparent 98%, #000) 0 0 / 76px 100% repeat-x; height: 40px; }
.patio.pe-curve .hero-photo::before { clip-path: ellipse(60% 100% at 50% 100%); }
/* The story and the second row. */
.patio .feature { background: var(--bg); }
.patio .feature .split { gap: clamp(40px, 7vw, 100px); }
.patio .feature .split .pic { aspect-ratio: 4 / 5; border-radius: 0; }
.patio .feature p { color: var(--muted); line-height: 1.85; }
.patio.pe-arch .feature .split .pic, .patio.pe-arch .strip img { border-radius: 999px 999px 0 0; }
.t-pizzeria .feature .split .pic { border-radius: 50%; aspect-ratio: 1; }
/* Photos in a row. */
.patio main > .sec:has(> .wrap > .strip) { padding: 0 0 clamp(40px, 6vw, 80px); }
.patio .strip { gap: 10px; grid-auto-columns: 1fr; }
.patio .strip img { aspect-ratio: 1; }
.patio.pe-arch .strip { gap: 28px; }
.patio.pe-arch .strip img { aspect-ratio: 3 / 4; }
/* The photo band. */
.patio main > .banner.photo { padding: clamp(90px, 11vw, 150px) 0; }
.patio main > .banner h2 { color: #fff; }
.patio main > .banner .btn { background: var(--accent); border-color: var(--accent); color: #fff; }
/* Menu: prices in the accent; Coffee house in two columns. */
.patio .dish em { color: var(--accent); }
.t-coffee .dishes { grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 60px; }
/* Guests' words. */
.patio .quotes { background: var(--surface); color: var(--ink); }
.patio .quotes::after { display: none; }
.patio .quotes .q p { font-family: var(--head); font-size: clamp(22px, 2.4vw, 30px); font-style: italic; }
.patio .quotes .q b { color: var(--accent); }
.patio .quotes .dots button { background: var(--line); } .patio .quotes .dots button.on { background: var(--accent); }
/* Dark sites. */
.patio.pdark .sec.alt, .patio.pdark .quotes { background: var(--surface); }
.patio.pdark .sf { background: #080808; border-color: #222; }
.patio.pdark .btn.line { color: var(--ink); }
/* Shop categories: a row of tiles, a small picture beside each name. */
.shopcats-sec { padding: 0 !important; }
.shopcats { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); border-top: 1px solid var(--line); border-bottom: 1px solid var(--line); }
.shopcats a { display: flex; align-items: center; gap: 14px; padding: 16px 18px; color: var(--ink); text-decoration: none; border-left: 1px solid var(--line); font-size: 17px; }
.shopcats a:first-child { border-left: 0; }
.shopcats a:hover { background: var(--surface); }
.shopcats img, .shopcats i { width: 46px; height: 46px; object-fit: contain; background: var(--surface); flex-shrink: 0; }
/* Maker's shop: white and quiet, a modern sans-serif, product tiles on soft grey, blue buttons. */
.t-pottery h1, .t-pottery h2, .t-pottery h3 { font-family: var(--head); font-weight: 600; letter-spacing: -.01em; line-height: 1.12; }
.t-pottery h2 { font-size: clamp(26px, 3vw, 38px); }
.t-pottery .sec-head { text-align: left; max-width: none; margin-bottom: 26px; }
.t-pottery .sec-head p { color: var(--muted); margin: 4px 0 0; }
.t-pottery .btn { background: var(--accent); border-color: var(--accent); color: #fff; font-weight: 600; font-size: 14px; padding: 12px 22px; }
.t-pottery .btn.line { background: #fff; color: var(--ink); border-color: #fff; }
.t-pottery .sh { border-bottom: 1px solid var(--line); }
.t-pottery .hero-photo { min-height: min(78vh, 680px); align-items: flex-end; }
.t-pottery .hero-photo::after { background: rgba(0, 0, 0, .25); }
.t-pottery .hero-photo .wrap > div { max-width: 620px; }
.t-pottery .hero-photo h1 { font-size: clamp(40px, 5vw, 66px); color: #fff; }
.t-pottery .hero-photo .kicker { display: none; }
.t-pottery .hero-band { background: var(--surface); color: var(--ink); }
.t-pottery .hero-band h1 { color: var(--ink); } .t-pottery .hero-band .lead { color: var(--muted); }
.t-pottery .hero-band .btn.line { border-color: var(--ink); }
.t-pottery.sub .hero-photo { min-height: 42vh; }
.t-pottery .pr-grid { grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 18px; }
.t-pottery .pr-card { background: var(--surface); padding: 16px 16px 18px; text-align: left; gap: 2px; }
.t-pottery .pr-card img, .t-pottery .pr-noimg { object-fit: contain; background: transparent; mix-blend-mode: multiply; }
.t-pottery .pr-card b { font-family: var(--body); font-size: 15px; font-weight: 600; margin-top: 10px; }
.t-pottery .pr-card span { color: var(--accent); font-weight: 600; font-size: 14px; }
.t-pottery .pr-all { text-align: left; }
.t-pottery .feature .split .pic { aspect-ratio: 4 / 5; }
.t-pottery .strip { gap: 18px; } .t-pottery .strip img { aspect-ratio: 1; }
.t-pottery .tk { background: var(--surface); border: 0; }
.t-pottery .tk-price { font-family: var(--head); font-size: 34px; }
.t-pottery .quotes { background: var(--surface); color: var(--ink); } .t-pottery .quotes::after { display: none; }
/* Guests' words over a pale photo (a shelf with pottery at each end): dark words in the clear middle, above the shelf. */
.t-pottery .quotes:has(> img) { min-height: clamp(360px, 34vw, 520px); padding: clamp(60px, 7vw, 100px) 0 clamp(110px, 12vw, 180px); }
.t-pottery .quotes > img { object-position: center top; }
.t-pottery .quotes h2 { color: var(--ink); font-size: clamp(24px, 2.6vw, 32px); margin-bottom: 14px; }
.t-pottery .quotes .q { max-width: 600px; }
.t-pottery .quotes .q p { color: var(--ink); font-size: clamp(19px, 2vw, 24px); }
.t-pottery .quotes .q b { color: var(--muted); font-weight: 500; }
.t-pottery .sf { background: #fff; color: var(--ink); border-top: 1px solid var(--line); }
/* Conference & events: deep aubergine, pink and sky blue, bold serif headings with a block of colour behind the first
   letter, striped cards, rooms to hire, a schedule with a tab for each day, a countdown and ticket cards. */
.t-summit { --blue: #46b6ee; --orange: #f08a4b; }
.t-summit h1, .t-summit h2, .t-summit h3 { font-family: var(--head); font-weight: 800; letter-spacing: 0; line-height: 1.08; }
.t-summit h2 { font-size: clamp(32px, 4vw, 52px); }
.t-summit .sec-head { text-align: center; max-width: 720px; margin: 0 auto 40px; }
.t-summit .sec-head p { color: var(--muted); }
.t-summit main > .sec:nth-of-type(odd) h2::first-letter { background: var(--accent); padding: 0 .05em; }
.t-summit main > .sec:nth-of-type(even) h2::first-letter { background: var(--blue); padding: 0 .05em; }
.t-summit .kicker { color: #fff; text-transform: uppercase; letter-spacing: .14em; font-size: 12px; font-weight: 700; opacity: 1; }
.t-summit .btn { background: var(--accent); border-color: var(--accent); color: #fff; text-transform: uppercase; letter-spacing: .1em; font-size: 12px; font-weight: 700; padding: 14px 24px; }
.t-summit .btn.line { background: transparent; border-color: var(--blue); color: #fff; }
.t-summit .sh.over .btn { background: var(--blue); border-color: var(--blue); }
.t-summit .sh:not(.over) { background: var(--bg); }
.t-summit .sh-brand { font-family: var(--head); font-weight: 800; }
.t-summit .sec.alt { background: var(--surface); }
/* The welcome: big words at the left. */
.t-summit .hero-photo { min-height: 100vh; align-items: center; }
.t-summit .hero-photo::after { background: rgba(20, 8, 26, .55); }
.t-summit .hero-photo .wrap { padding: 150px 0 90px; }
.t-summit .hero-photo .wrap > div { max-width: 640px; }
.t-summit .hero-photo h1 { font-size: clamp(48px, 7vw, 104px); color: #fff; margin-bottom: 18px; }
.t-summit.sub .hero-photo { min-height: 52vh; }
.t-summit.sub .hero-photo .wrap > div { max-width: none; text-align: center; }
.t-summit.sub .hero-photo .lead { margin: 0 auto; }
.t-summit .quotes { background: var(--surface); color: var(--ink); } .t-summit .quotes::after { display: none; }
.t-summit .quotes .q p { font-family: var(--head); font-size: clamp(22px, 2.4vw, 30px); }
.t-summit .quotes .q b { color: var(--blue); }
/* Photos in a row, edge to edge. */
.t-summit main > .sec:has(> .wrap > .strip) { padding: 0; }
.t-summit main > .sec:has(> .wrap > .strip) > .wrap { width: 100%; max-width: none; }
.t-summit .strip { gap: 0; grid-auto-columns: 1fr; } .t-summit .strip img { aspect-ratio: 3 / 4; border-radius: 0; }
.t-summit .gallery { gap: 0; } .t-summit .gallery img { border-radius: 0; }
/* Events and cards. */
.t-summit .event { background: var(--surface); border-radius: 0; }
.t-summit .event b { font-family: var(--head); font-size: 22px; }
.t-summit .event small { color: var(--blue); }
.t-summit .cards { grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 22px; }
.t-summit .cardx { background: var(--surface); border-radius: 0; padding: 30px 24px; border-top: 5px solid var(--blue); color: var(--ink); }
.t-summit .cardx:nth-child(4n + 2) { border-top-color: var(--accent); } .t-summit .cardx:nth-child(4n + 3) { border-top-color: var(--orange); } .t-summit .cardx:nth-child(4n) { border-top-color: #8e5cf0; }
.t-summit .cardx b { font-family: var(--head); font-size: 22px; } .t-summit .cardx p { color: var(--muted); }
.t-summit .sec.alt .cardx { background: var(--bg); }
/* Rooms to hire. */
.spaces { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 420px), 1fr)); gap: 26px; }
.space { display: flex; flex-direction: column; background: var(--surface); border: 1px solid var(--line); }
.sec.alt .space { background: var(--bg); }
.space img { width: 100%; aspect-ratio: 16 / 10; object-fit: cover; }
.space > div { padding: 24px; display: flex; flex-direction: column; gap: 12px; flex: 1; }
.space h3 { margin: 0; font-size: 24px; }
.space p { margin: 0; color: var(--muted); }
.sp-caps { list-style: none; margin: 0; padding: 0; display: grid; grid-template-columns: repeat(auto-fill, minmax(110px, 1fr)); gap: 8px; }
.sp-caps li { border: 1px solid var(--line); padding: 8px 10px; display: flex; flex-direction: column; }
.sp-caps b { font-size: 20px; font-family: var(--head); } .sp-caps span { font-size: 12px; color: var(--muted); }
.sp-foot { margin-top: auto; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
.sp-foot small { color: var(--muted); }
/* Schedule: a tab for each day. */
.sched-tabs { display: flex; flex-wrap: wrap; justify-content: center; gap: 8px; margin-bottom: 24px; }
.sched-tabs button { background: transparent; border: 0; color: var(--ink); font: inherit; font-size: 12px; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; padding: 10px 16px; cursor: pointer; }
.sched-tabs button.on { background: var(--blue, var(--accent)); color: #fff; }
.sched-day { border: 1px solid var(--line); }
.sched-row { display: grid; grid-template-columns: 140px 1fr auto auto; gap: 18px; align-items: center; padding: 18px 22px; border-bottom: 1px solid var(--line); color: var(--ink); text-decoration: none; }
.sched-row:last-child { border-bottom: 0; }
.sched-row:hover { background: rgba(255, 255, 255, .04); }
.sched-row time { color: var(--blue, var(--accent)); font-weight: 600; }
.sched-row b { font-family: var(--head); font-size: 20px; }
.sched-row em { font-style: normal; text-transform: uppercase; letter-spacing: .1em; font-size: 12px; font-weight: 700; border-left: 3px solid var(--accent); padding-left: 10px; }
/* Countdown over a photo. */
.band.cdown { position: relative; color: #fff; padding: clamp(70px, 9vw, 120px) 0; background: #160a1c; }
.band.cdown > img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
.band.cdown::after { content: ""; position: absolute; inset: 0; background: rgba(60, 14, 70, .72); }
.cd-row { position: relative; z-index: 1; display: grid; grid-template-columns: 1fr 1.3fr; gap: 40px; align-items: center; }
.cd-row h2 { color: #fff; margin: 6px 0 8px; } .cd-row p { color: rgba(255, 255, 255, .85); margin: 0 0 20px; }
.cd { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; text-align: center; }
.cd b { display: block; font-family: var(--head); font-size: clamp(44px, 6vw, 84px); line-height: 1; }
.cd small { text-transform: uppercase; letter-spacing: .14em; font-size: 11px; font-weight: 700; }
/* Tickets: price cards, with a photo beside them. */
.tickets.with-pic { display: grid; grid-template-columns: 1fr 1fr; gap: 22px; }
.tickets > img { width: 100%; height: 100%; object-fit: cover; min-height: 320px; }
.tk-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 22px; }
.tk { background: var(--surface); padding: 28px 24px; display: flex; flex-direction: column; gap: 8px; border: 1px solid var(--line); }
.sec.alt .tk { background: var(--bg); }
.tk-price { font-family: var(--head); font-size: 44px; line-height: 1; }
.tk h3 { margin: 4px 0; font-size: 20px; }
.tk ul { list-style: none; margin: 0 0 8px; padding: 0; color: var(--muted); font-size: 14px; }
.tk li::before { content: "✓ "; color: var(--blue, var(--accent)); }
.tk-go { margin-top: auto; color: var(--ink); text-transform: uppercase; letter-spacing: .1em; font-size: 12px; font-weight: 700; border-left: 3px solid var(--accent); padding-left: 10px; text-decoration: none; }
@media (max-width: 800px) {
  .sched-row { grid-template-columns: 1fr auto; } .sched-row time { grid-column: 1 / -1; }
  .cd-row, .tickets.with-pic { grid-template-columns: 1fr; } .tickets > img { display: none; }
}
/* Velvet, Noir, Archway and Gallery: arched cards and arched photos, fine serif in title case, olive and gold. */
.arm h1, .arm h2 { font-weight: 400; }
.arm .hero-photo h1 { font-size: clamp(40px, 5.2vw, 74px); line-height: 1.08; }
.arm .btn { letter-spacing: .14em; font-size: 12px; font-weight: 500; }
.arm .hero-photo .btn { background: transparent; border-color: rgba(255, 255, 255, .85); color: #fff; }
.arm .hero-photo .btn:hover { background: #fff; color: #1b1a17; }
.arm-card { position: relative; z-index: 3; width: 300px; padding: 64px 30px 34px; text-align: center; border-radius: 999px 999px 0 0; background: #f6f1e6; color: #1b1a17; font-size: 13.5px; }
.arm-card b { display: block; text-transform: uppercase; letter-spacing: .16em; font-size: 11.5px; font-weight: 600; margin-bottom: 14px; }
.arm-card ul { list-style: none; margin: 0 0 22px; padding: 0; }
.arm-card li { display: flex; flex-direction: column; align-items: center; gap: 1px; padding: 6px 0; border-bottom: 1px solid rgba(0, 0, 0, .08); }
.arm-card li span:first-child { font-weight: 600; text-transform: uppercase; letter-spacing: .12em; font-size: 10.5px; }
.arm-card small { display: block; text-transform: uppercase; letter-spacing: .16em; font-size: 10.5px; margin-bottom: 6px; }
.arm-card .arm-tel { font-family: var(--head); font-size: 26px; color: inherit; text-decoration: none; }
.arm-card p { margin: 0 0 12px; line-height: 1.6; }
.arm-card p a { color: inherit; }
.arm-orn { position: absolute; top: 20px; left: 0; right: 0; font-size: 26px; color: var(--accent); }
/* Velvet: the welcome at the left, the card standing at the foot of the photo, in the middle. */
.arm1 .hero-photo { justify-content: flex-start; text-align: left; align-items: flex-end; }
.arm1 .hero-photo .wrap { width: min(1240px, 100% - 48px); padding-bottom: 90px; }
.arm1 .hero-photo .wrap > div { max-width: 480px; }
.arm1 .hero-photo h1 { margin-left: 0; }
.arm1 .hero-photo .btns { justify-content: flex-start; }
.arm1 .hero-photo .kicker { justify-content: flex-start; } .arm1 .hero-photo .kicker::before { display: none; }
.arm1 .hero-photo .arm-card { position: absolute; left: 50%; bottom: -1px; transform: translateX(-50%); }
.arm1 .quotes { background: #3e4129; color: #f1ecdf; } .arm1 .quotes .q p { color: #f1ecdf; }
/* Noir: the photo on the left half, the words on the dark right half, an olive card. */
.arm2 .hero-photo { background: var(--bg); justify-content: flex-end; text-align: left; }
.arm2 .hero-photo > img, .arm2 .hero-photo .slide { width: 50%; }
.arm2 .hero-photo::after { right: 50%; background: rgba(0, 0, 0, .12); }
.arm2 .hero-photo .wrap { width: 50%; margin: 0; padding: 150px clamp(24px, 5vw, 80px) 90px; }
.arm2 .hero-photo h1 { margin-left: 0; color: var(--ink); }
.arm2 .hero-photo .btns { justify-content: flex-start; }
.arm2 .hero-photo .kicker { justify-content: flex-start; color: var(--accent); } .arm2 .hero-photo .kicker::before { display: none; }
.arm2 .hero-photo .arm-card { position: absolute; right: clamp(20px, 4vw, 60px); bottom: 40px; width: 240px; padding-top: 56px; background: #4a4b2d; color: #f1ecdf; }
.arm2 .hero-photo .arm-card ul { display: none; }
.arm2 .hero-photo .arm-card li { border-color: rgba(255, 255, 255, .14); }
/* Archway: three arches on black; the photo in the middle one. */
.arm3 .hero-photo { background: var(--bg); align-items: center; gap: clamp(16px, 3vw, 48px); padding: 130px clamp(16px, 4vw, 60px) 60px; }
.arm3 .hero-photo > img, .arm3 .hero-photo .slide { position: absolute; left: 50%; top: 130px; width: min(420px, 34vw); height: calc(100% - 190px); transform: translateX(-50%); border-radius: 999px 999px 0 0; }
.arm3 .hero-photo::after { left: 50%; top: 130px; bottom: 60px; right: auto; width: min(420px, 34vw); transform: translateX(-50%); border-radius: 999px 999px 0 0; background: rgba(0, 0, 0, .35); }
.arm3 .hero-photo .wrap { order: 2; width: min(380px, 30vw); padding: 60px 0 0; }
.arm3 .hero-photo h1 { font-size: clamp(30px, 3.4vw, 50px); }
.arm3 .hero-photo .btns { flex-wrap: wrap; }
.arm3 .hero-photo .arm-hours { order: 1; } .arm3 .hero-photo .arm-where { order: 3; }
.arm3 .hero-photo .arm-card { background: transparent; color: var(--ink); border: 1px solid rgba(214, 196, 157, .5); border-bottom: 0; }
.arm3 .hero-photo .arm-card li { border-color: rgba(255, 255, 255, .1); }
.arm3 .hero-photo .btn { background: #efe3c8; border-color: #efe3c8; color: #1b1a17; }
/* Gallery: a solid header, the photo framed with a margin of cream, the words over it. */
.arm4 .hero-photo { background: var(--bg); min-height: 88vh; }
.arm4 .hero-photo > img, .arm4 .hero-photo .slide { top: 24px; left: clamp(16px, 7vw, 110px); width: calc(100% - 2 * clamp(16px, 7vw, 110px)); height: calc(100% - 24px); }
.arm4 .hero-photo::after { inset: 24px clamp(16px, 7vw, 110px) 0; background: rgba(0, 0, 0, .3); }
.arm4 .hero-photo .arm-card { position: absolute; right: clamp(30px, 9vw, 140px); bottom: -1px; background: var(--bg); }
.arm4 .feature .split .pic { aspect-ratio: 3 / 4; }
.arm .sub .arm-card, .arm.sub .arm-card { display: none; }
/* Inner pages: the photo across the top, the title in the middle, an arched photo edge under it. */
.arm.sub .hero-photo { min-height: 56vh; padding: 0; justify-content: center; align-items: center; text-align: center; background: #222; }
.arm.sub .hero-photo > img, .arm.sub .hero-photo .slide { position: absolute; inset: 0; top: 0; left: 0; width: 100%; height: 100%; transform: none; border-radius: 0; }
.arm.sub .hero-photo::after { inset: 0; left: 0; right: 0; top: 0; bottom: 0; width: auto; transform: none; border-radius: 0; background: rgba(0, 0, 0, .45); }
.arm.sub .hero-photo .wrap { width: min(900px, 100% - 40px); margin: 0 auto; padding: 150px 0 90px; }
.arm.sub .hero-photo h1 { color: #fff; margin: 0 auto 8px; font-size: clamp(40px, 5vw, 68px); }
.arm.sub .hero-photo .lead { margin: 0 auto; color: rgba(255, 255, 255, .88); }
.arm.sub .hero-photo::before { content: ""; position: absolute; left: 50%; bottom: -1px; width: 120px; height: 60px; transform: translateX(-50%); background: var(--bg); border-radius: 999px 999px 0 0; z-index: 2; }
.arm .gallery img { border-radius: 0; }
.arm main > .sec:has(> .wrap > .hours) h2 { text-align: center; }
.arm .hours { max-width: 560px; margin: 0 auto; }
.arm .gallery img:nth-child(3n + 2) { border-radius: 999px 999px 0 0; }
@media (max-width: 900px) {
  .arm-card { display: none; }
  .arm2 .hero-photo > img, .arm2 .hero-photo .slide { width: 100%; } .arm2 .hero-photo::after { right: 0; background: rgba(0, 0, 0, .5); }
  .arm2 .hero-photo .wrap { width: 100%; } .arm2 .hero-photo h1 { color: #fff; }
  .arm3 .hero-photo > img, .arm3 .hero-photo .slide, .arm3 .hero-photo::after { width: 86vw; }
  .arm3 .hero-photo .wrap { width: 80vw; }
}
/* Fine dining: big capital serif headings between fine lines, everything centred; the booking button at the left of
   the header, the name in the middle and the menu behind a button at the right; a slanted white edge under the
   welcome; a navy panel over a photo. */
.t-grand { font-weight: 300; }
.t-grand .sh .wrap { position: relative; }
.t-grand .sh-brand { position: absolute; left: 50%; transform: translateX(-50%); margin: 0; font-family: var(--head); font-weight: 500; letter-spacing: .14em; text-transform: uppercase; font-size: 26px; }
.t-grand .sh .btn { order: -1; margin-right: auto; background: transparent; color: inherit; border: 1px solid currentColor; padding: 7px 14px; font-size: 12.5px; font-weight: 400; letter-spacing: .04em; }
.t-grand .sh-menu { display: block; order: 5; margin-left: 6px; position: relative; font-size: 0; width: 24px; height: 14px; padding: 0; border: 0; border-top: 1.5px solid currentColor; border-bottom: 1.5px solid currentColor; border-radius: 0; background: none; color: inherit; }
.t-grand .sh-menu::after { content: ""; position: absolute; left: 0; right: 0; top: 50%; height: 1.5px; margin-top: -.75px; background: currentColor; }
.t-grand .sh nav, .t-grand .sh.fold nav { display: none; position: absolute; left: auto; right: 0; top: 100%; width: min(320px, 100vw); flex-direction: column; gap: 0; padding: 16px 28px 22px; background: #1f2430; border: 0; margin: 0; }
.t-grand .sh.open nav { display: flex; }
.t-grand .sh nav a, .t-grand .sh.over nav a { color: #fff; font-family: var(--head); font-size: 20px; letter-spacing: .08em; text-transform: uppercase; padding: 10px 0; border: 0; border-bottom: 1px solid rgba(255, 255, 255, .12); opacity: 1; }
.t-grand .sh nav a.on, .t-grand .sh nav a:hover { color: var(--accent); }
.t-grand .sh:not(.over) { background: #fff; }
.t-grand h1, .t-grand h2 { font-family: var(--head); font-weight: 500; text-transform: uppercase; letter-spacing: .06em; line-height: 1.08; }
.t-grand h2 { font-size: clamp(34px, 4.4vw, 58px); }
.t-grand .kicker { text-transform: none; letter-spacing: .02em; font-weight: 400; color: var(--accent); font-size: 14px; }
.t-grand .sec-head, .t-grand .feature .split > div:not(.pic), .t-grand .prose { text-align: center; margin-left: auto; margin-right: auto; }
.t-grand .sec-head h2, .t-grand .feature h2 { display: flex; align-items: center; justify-content: center; gap: 26px; }
.t-grand .sec-head h2::before, .t-grand .sec-head h2::after, .t-grand .feature h2::before, .t-grand .feature h2::after { content: ""; flex: 0 1 70px; height: 1px; background: var(--accent); }
.t-grand .sec-head p, .t-grand .feature p { color: var(--muted); font-size: 15px; line-height: 1.9; }
.t-grand .feature .btns, .t-grand .sec-head + * + .btns, .t-grand .btns { justify-content: center; }
.t-grand .btn { background: transparent; color: var(--ink); border: 0; border-bottom: 1px solid var(--accent); padding: 8px 2px; font-family: var(--head); font-size: 19px; font-weight: 500; }
.t-grand .feature { background: #fff; }
.t-grand .feature .split .pic { aspect-ratio: 4 / 5; }
.t-grand .feature .split.left .pic { width: 74%; justify-self: end; }
/* The welcome. */
.t-grand .hero-photo { min-height: 100vh; align-items: center; justify-content: center; text-align: center; }
.t-grand .hero-photo::after { background: rgba(0, 0, 0, .35); }
.t-grand .hero-photo::before { content: ""; position: absolute; left: 0; right: 0; bottom: -1px; height: 9vw; background: #fff; clip-path: polygon(0 35%, 50% 100%, 0 100%); z-index: 2; }
.t-grand .hero-photo h1 { font-size: clamp(38px, 5.4vw, 74px); max-width: 900px; margin: 0 auto; letter-spacing: .08em; }
.t-grand.sub .hero-photo { min-height: 50vh; }
/* Photos: three in a row, edge to edge. */
.t-grand main > .sec:has(> .wrap > .strip) { padding: 0; }
.t-grand main > .sec:has(> .wrap > .strip) .wrap { width: 100%; }
.t-grand .strip { gap: 16px; grid-auto-columns: 1fr; }
.t-grand .strip img { aspect-ratio: 4 / 5; }
.t-grand .strip img:nth-child(2) { aspect-ratio: 3 / 4; align-self: end; }
/* The navy panel over a photo. */
.t-grand main > .banner { background: #fff; padding: 0 0 clamp(120px, 14vw, 200px); }
.t-grand main > .banner > img { top: 45%; height: 55%; }
.t-grand main > .banner::after { display: none; }
.t-grand main > .banner > .wrap { position: relative; z-index: 1; background: #252c3a; color: #fff; width: min(1100px, 100% - 40px); padding: clamp(50px, 6vw, 80px) clamp(24px, 6vw, 90px); }
.t-grand main > .banner h2 { color: var(--accent); display: flex; align-items: center; justify-content: center; gap: 26px; }
.t-grand main > .banner h2::before, .t-grand main > .banner h2::after { content: ""; flex: 0 1 70px; height: 1px; background: rgba(255, 255, 255, .3); }
.t-grand main > .banner .btn { color: var(--accent); background: transparent; border-color: var(--accent); }
.t-grand .quotes { background: #fff; color: var(--ink); }
.t-grand .quotes::after { display: none; }
.t-grand .quotes .q p { font-family: var(--head); font-size: clamp(22px, 2.4vw, 30px); font-style: italic; font-weight: 400; }
.t-grand .quotes .dots button { background: #ccc; } .t-grand .quotes .dots button.on { background: var(--accent); }
.t-grand .sf { text-align: center; border-top: 0; }
.t-grand .sf .wrap { grid-template-columns: 1fr; justify-items: center; }
.t-grand .sf b { font-family: var(--head); font-weight: 500; text-transform: uppercase; letter-spacing: .14em; font-size: 34px; border-bottom: 1px solid var(--ink); padding-bottom: 14px; }
.t-grand .sf .wrap > div:nth-child(2) { display: flex; flex-wrap: wrap; gap: 6px 22px; justify-content: center; order: 3; }
/* Dining room: navy and gold; gold script over bold capitals; photo bands; white cards over photos. */
.t-classic .sh-strip { background: var(--ink); text-transform: none; letter-spacing: 0; font-size: 12.5px; }
.t-classic .sh { border-bottom: 0; box-shadow: 0 1px 0 var(--line); }
.t-classic .sh nav a { font-size: 13.5px; font-weight: 600; }
.t-classic .sh nav a.on, .t-classic .sh nav a:hover { color: var(--accent); border-color: transparent; }
.t-classic .sh .btn { background: transparent; color: var(--ink); border: 2px solid var(--ink); border-radius: 6px; padding: 8px 18px; font-size: 13px; }
.t-classic .sh-brand { font-weight: 800; text-transform: uppercase; letter-spacing: .04em; font-size: 22px; }
.t-classic h1, .t-classic h2 { font-family: var(--head); font-weight: 700; text-transform: uppercase; letter-spacing: .01em; color: var(--ink); }
.t-classic .kicker { font-family: "Great Vibes", cursive; text-transform: none; letter-spacing: 0; font-weight: 400; font-size: clamp(30px, 3vw, 44px); color: var(--accent); margin: 0 0 -6px; line-height: 1.1; }
.t-classic .sec-head, .t-classic .prose { text-align: center; margin-left: auto; margin-right: auto; }
.t-classic .prose h2 { font-size: clamp(24px, 2.6vw, 34px); max-width: 760px; margin: 0 auto 18px; }
.t-classic .btn { text-transform: uppercase; font-size: 13px; letter-spacing: .06em; }
.t-classic .hero-photo { min-height: 86vh; align-items: center; justify-content: center; text-align: center; }
.t-classic .hero-photo h1 { color: #fff; font-size: clamp(48px, 7vw, 100px); line-height: .95; font-weight: 800; }
.t-classic .hero-photo .kicker { color: var(--accent); opacity: 1; font-size: clamp(40px, 4.4vw, 64px); }
.t-classic .hero-photo .btns { justify-content: center; }
.t-classic.sub .hero-photo { min-height: 46vh; }
/* Photo bands: gold script, white capitals. */
.t-classic main > .banner { background: #222; }
.t-classic main > .banner.photo { padding: clamp(80px, 10vw, 130px) 0; }
.t-classic main > .banner h2 { color: #fff; font-size: clamp(40px, 5vw, 64px); }
.t-classic main > .banner .kicker { color: var(--accent); opacity: 1; }
.t-classic main > .banner .btn { background: var(--accent); color: #fff; border-color: var(--accent); }
/* The story: a white card set over the edge of its photo. */
.t-classic .feature { background: #fff; }
.t-classic .feature .split { gap: 0; }
.t-classic .feature .split .pic { aspect-ratio: 4 / 5; width: 82%; }
.t-classic .feature .split.right .pic { justify-self: end; }
.t-classic .feature .split > div:not(.pic) { background: #fff; padding: clamp(36px, 5vw, 64px); box-shadow: 0 20px 50px rgba(29, 45, 68, .14); position: relative; z-index: 1; text-align: center; }
.t-classic .feature .split.left > div:not(.pic) { margin-left: -30%; }
.t-classic .feature .split.right > div:not(.pic) { margin-right: -30%; }
.t-classic .feature .btns { justify-content: center; }
@media (max-width: 800px) { .t-classic .feature .split > div:not(.pic) { margin: -60px 16px 0 !important; } .t-classic .feature .split .pic { width: 100%; } }
.t-classic .quotes { background: var(--ink); }
.t-classic .quotes::after { display: none; }
.t-classic .quotes .q b { color: var(--accent); }
/* Brasserie: a dark photo welcome with a boxed white menu bar over it, gold italic lines over bold serif headings,
   a dotted rule under each heading, photo cards with their words over them, and dark bands. */
.t-brasserie .sh-strip { background: #161616; text-transform: none; letter-spacing: 0; font-size: 13px; }
.t-brasserie .sh-strip a { color: #fff; }
.t-brasserie .sh.over { top: auto; }
.t-brasserie .sh.over .wrap, .t-brasserie .sh:not(.over) .wrap { background: #fff; color: var(--ink); padding: 0 26px; width: min(1180px, 100% - 40px); box-shadow: 0 6px 24px rgba(0, 0, 0, .12); }
.t-brasserie .sh.over .sh-brand { color: var(--ink); letter-spacing: .24em; font-family: var(--head); font-weight: 700; font-size: 20px; }
.t-brasserie .sh.over .sh-brand img { filter: none; }
.t-brasserie .sh.over nav a { color: var(--ink); font-size: 12.5px; font-weight: 600; letter-spacing: .06em; }
.t-brasserie .sh.over nav a.on, .t-brasserie .sh.over nav a:hover { color: var(--accent); border-color: transparent; }
.t-brasserie .sh.over .btn { background: transparent; color: var(--ink); border: 0; border-left: 1px solid var(--line); border-radius: 0; height: 56px; padding: 0 0 0 22px; letter-spacing: .2em; font-size: 11.5px; }
.t-brasserie .sh.over .sh-menu { color: var(--ink); border-color: var(--line); }
.t-brasserie .sh.over .bs-tool, .t-brasserie .sh.over .nhead a, .t-brasserie .sh.over button:not(.sh-menu) { color: var(--ink); }
.t-brasserie .sh:not(.over) { background: transparent; border: 0; padding-top: 10px; }
.t-brasserie h1, .t-brasserie h2 { font-family: var(--head); font-weight: 700; letter-spacing: 0; }
.t-brasserie .kicker { text-transform: none; letter-spacing: 0; font-family: var(--head); font-style: italic; font-weight: 400; font-size: 17px; color: var(--accent); margin: 0 0 8px; }
.t-brasserie .sec-head { text-align: center; margin: 0 auto 40px; }
.t-brasserie .sec-head h2::after, .t-brasserie .feature h2::after { content: ""; display: block; width: 40px; height: 4px; margin: 16px auto 0; background: radial-gradient(circle, var(--accent) 1.5px, transparent 2px) 0 0 / 8px 4px repeat-x; }
.t-brasserie .feature h2::after { margin-left: 0; }
.t-brasserie .btn { font-family: var(--head); font-weight: 700; font-size: 14px; padding: 13px 24px; }
.t-brasserie .btn::after { content: "→"; font-family: var(--body); margin-left: 6px; }
.t-brasserie .btn.line { border-width: 1px; }
/* The welcome: dark photo, the words at the left. */
.t-brasserie:not(.sub) .hero-photo { min-height: 100vh; align-items: center; }
.t-brasserie .hero-photo::after { background: rgba(0, 0, 0, .55); }
.t-brasserie .hero-photo .wrap { padding: 170px 0 110px; }
.t-brasserie .hero-photo h1 { font-family: var(--body); font-weight: 800; font-size: clamp(40px, 5vw, 66px); line-height: 1.15; max-width: 720px; }
.t-brasserie .hero-photo .kicker { color: #fff; opacity: 1; font-size: 20px; }
.t-brasserie .hero-photo .kicker::before { content: ""; display: block; width: 40px; height: 4px; margin-bottom: 22px; background: radial-gradient(circle, #fff 1.5px, transparent 2px) 0 0 / 8px 4px repeat-x; }
.t-brasserie .hero-photo .btn { background: transparent; color: #fff; border: 1px solid var(--accent); }
.t-brasserie.sub .hero-photo { min-height: 46vh; }
/* The story: the photo in a thin gold frame, set off a little. */
.t-brasserie .feature { background: #fff; }
.t-brasserie .feature .split .pic { overflow: visible; background: none; position: relative; }
.t-brasserie .feature .split .pic::before { content: ""; position: absolute; inset: 24px -24px -24px 24px; border: 1px dashed var(--accent); }
.t-brasserie .feature .split .pic img { position: relative; box-shadow: 0 14px 40px rgba(0, 0, 0, .2); }
.t-brasserie .feature .btn { background: #1b1b1b; border-color: #1b1b1b; color: #fff; }
/* Opening times: a dark band over a photo, the times in gold. */
.t-brasserie .band { background: #1b1b1b; }
.t-brasserie .band::after { background: rgba(10, 10, 10, .72); }
.t-brasserie .band .wrap { text-align: center; }
.t-brasserie .band h2 { color: #fff; }
.t-brasserie .band .hours { max-width: 520px; margin: 24px auto 0; color: #ddd; }
.t-brasserie .band .hours li { border-color: rgba(255, 255, 255, .15); }
.t-brasserie .band .hours li span:last-child { color: var(--accent); font-family: var(--head); font-size: 18px; }
/* Three reasons: photos with the words over them. */
.t-brasserie .cards { grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; }
.t-brasserie .cardx { position: relative; color: #fff; overflow: hidden; }
.t-brasserie .cardx img { aspect-ratio: 5 / 4; margin: 0; border-radius: 0; filter: brightness(.55); transition: transform .4s; }
.t-brasserie .cardx:hover img { transform: scale(1.04); }
.t-brasserie .cardx b, .t-brasserie .cardx p { position: absolute; left: 20px; right: 20px; text-align: center; }
.t-brasserie .cardx b { top: 42%; font-size: 22px; color: #fff; }
.t-brasserie .cardx p { top: calc(42% + 40px); color: #fff; text-transform: uppercase; font-size: 11.5px; letter-spacing: .16em; }
/* Dishes on a dark band, prices in gold. */
.t-brasserie main > .sec:has(.dishes) { background: #1b1b1b; color: #eee; }
.t-brasserie main > .sec:has(.dishes) h2 { color: #fff; }
.t-brasserie main > .sec:has(.dishes) .dish { border-color: rgba(255, 255, 255, .14); }
.t-brasserie main > .sec:has(.dishes) .dish em { color: var(--accent); }
.t-brasserie main > .sec:has(.dishes) .dish span { color: #aaa; }
.t-brasserie main > .sec:has(.dishes) .btns { justify-content: center; }
.t-brasserie main > .sec:has(.dishes) .btn { background: transparent; color: #fff; border: 1px solid var(--accent); }
/* Guests' words: white cards with big gold quote marks. */
.t-brasserie .qcards .qwrap { background: var(--surface); color: var(--ink); grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); width: min(1180px, 100% - 40px); margin: 0 auto; padding: clamp(50px, 7vw, 90px) 0; }
.t-brasserie .qcards.nophoto { background: var(--surface); }
.t-brasserie .sh .btn::after { content: none; }
.t-brasserie .sh:not(.over) .btn { background: transparent; color: var(--ink); border: 0; border-left: 1px solid var(--line); border-radius: 0; height: 56px; padding: 0 0 0 22px; letter-spacing: .2em; font-size: 11.5px; text-transform: uppercase; }
.t-brasserie .sh.over .btn { text-transform: uppercase; }
.t-brasserie .qcards h2 { text-align: center; }
.t-brasserie .qcards .qc { background: #fff; padding: 34px 28px; box-shadow: 0 4px 18px rgba(0, 0, 0, .06); text-align: center; }
.t-brasserie .qcards .qc i { color: var(--accent); font-family: var(--head); font-size: 56px; line-height: .6; display: block; }
.t-brasserie .qcards .qc p { font-family: var(--head); font-style: italic; color: #555; }
.t-brasserie .sf.dark { background: #1b1b1b; }
.t-brasserie .sf.dark b { font-family: var(--head); letter-spacing: .2em; }
.t-brasserie .sf.dark a { color: var(--accent); }
/* Country house: a full-screen welcome with the name in bold serif and an italic line; the menu behind a button at the
   left, the name in the middle; then each section a white card on soft grey, photo one half, words the other. */
.t-country { background: var(--surface); }
.t-country main { background: var(--surface); padding-bottom: 14px; }
.t-country .sh .wrap { position: relative; width: min(1400px, 100% - 40px); }
.t-country .sh-brand { position: absolute; left: 50%; transform: translateX(-50%); margin: 0; font-family: var(--head); font-weight: 700; letter-spacing: .02em; text-transform: none; font-size: 24px; }
.t-country .sh-menu { display: block; order: -1; margin-right: auto; position: relative; font-size: 0; width: 28px; height: 18px; padding: 0; border: 0; border-top: 2px solid currentColor; border-bottom: 2px solid currentColor; border-radius: 0; background: none; color: inherit; }
.t-country .sh-menu::after { content: ""; position: absolute; left: 0; right: 0; top: 50%; height: 2px; margin-top: -1px; background: currentColor; }
.t-country .sh:not(.over) .sh-menu { color: var(--ink); }
.t-country .sh nav, .t-country .sh.fold nav { display: none; position: absolute; left: 0; right: auto; top: 100%; width: min(340px, 100vw); flex-direction: column; gap: 0; padding: 14px 28px 22px; background: #fff; border: 0; box-shadow: 0 10px 30px rgba(0, 0, 0, .15); margin: 0; }
.t-country .sh.open nav { display: flex; }
.t-country .sh nav a, .t-country .sh.over nav a { color: var(--ink); font-family: var(--head); font-size: 20px; text-transform: none; letter-spacing: 0; padding: 10px 0; border: 0; border-bottom: 1px solid var(--line); opacity: 1; }
.t-country .sh nav a.on, .t-country .sh nav a:hover { color: var(--accent); }
.t-country .sh:not(.over) { background: #fff; }
.t-country h1, .t-country h2 { font-family: var(--head); font-weight: 700; letter-spacing: 0; }
.t-country h2 { font-size: clamp(30px, 3.4vw, 44px); margin-bottom: 4px; }
.t-country .btn { text-transform: uppercase; font-weight: 700; font-size: 13px; letter-spacing: .06em; padding: 14px 26px; }
.t-country .btn.line { border-width: 2px; }
/* The kicker becomes the italic line under each heading. */
.t-country .kicker { text-transform: none; letter-spacing: 0; font-family: var(--head); font-style: italic; font-weight: 400; font-size: 19px; color: var(--muted); margin: 0 0 22px; }
.t-country .sec-head, .t-country .split > div:not(.pic), .t-country .banner .wrap { display: flex; flex-direction: column; }
.t-country .sec-head > *, .t-country .split > div:not(.pic) > *, .t-country .banner .wrap > * { order: 3; }
.t-country .sec-head > h2, .t-country .split > div:not(.pic) > h2, .t-country .banner .wrap > h2 { order: 1; }
.t-country .sec-head > .kicker, .t-country .split > div:not(.pic) > .kicker, .t-country .banner .wrap > .kicker { order: 2; }
.t-country .split > div:not(.pic) > .btns { margin-top: 18px; }
/* The welcome: full screen, everything in the middle, a little mouse to say there's more below. */
.t-country .hero-photo { min-height: 100vh; align-items: center; justify-content: center; text-align: center; }
.t-country .hero-photo::after { background: rgba(0, 0, 0, .3); }
.t-country .hero-photo .wrap { padding: 120px 0; }
.t-country .hero-photo h1 { font-size: clamp(46px, 7vw, 96px); line-height: 1.02; margin: 0; }
.t-country .hero-photo .lead { font-family: var(--head); font-style: italic; font-size: clamp(20px, 2.2vw, 28px); color: #fff; margin: 14px auto 0; max-width: 760px; }
.t-country .hero-photo .btns { justify-content: center; }
.t-country:not(.sub) main > .hero-photo:first-child .wrap::after { content: ""; position: absolute; left: 50%; bottom: -30vh; width: 24px; height: 38px; margin-left: -12px; border: 2px solid #fff; border-radius: 14px; background: linear-gradient(#fff, #fff) center 8px / 2px 8px no-repeat; opacity: .9; }
/* Inner pages: a shorter banner, the words at the left. */
.t-country.sub .hero-photo { min-height: 52vh; text-align: left; justify-content: flex-start; align-items: flex-end; }
.t-country.sub .hero-photo .wrap { padding: 150px 0 56px; width: min(1320px, 100% - 80px); }
.t-country.sub .hero-photo h1 { font-size: clamp(40px, 5vw, 70px); }
.t-country.sub .hero-photo .lead { margin-left: 0; }
/* The cards. */
.t-country main > .sec, .t-country main > .band, .t-country main > .qcards { padding: 0; margin: 14px auto 0; width: min(1400px, 100% - 28px); background: #fff; box-shadow: 0 1px 4px rgba(0, 0, 0, .08); }
.t-country main > .sec > .wrap { width: auto; padding: clamp(40px, 6vw, 80px) clamp(24px, 6vw, 90px); }
.t-country main > .sec.alt { background: #fff; }
.t-country main > .sec.feature + .sec.feature { border-top: 0; }
.t-country .feature .wrap.split { padding: 0; gap: 0; align-items: stretch; }
.t-country .feature .split > div:not(.pic) { padding: clamp(40px, 6vw, 90px) clamp(28px, 6vw, 100px); justify-content: center; }
.t-country .feature .split .pic { border-radius: 0; aspect-ratio: auto; min-height: 480px; }
.t-country .feature .split .pic img { position: relative; }
.t-country .feature .split > div:not(.pic) p { color: #555; line-height: 1.8; }
/* Photos: the heading in a card of its own, then three squares. */
.t-country main > .sec:has(> .wrap > .strip) > .wrap { display: grid; grid-template-columns: repeat(4, 1fr); gap: 0; padding: 0; align-items: stretch; }
.t-country main > .sec:has(> .wrap > .strip) .sec-head { margin: 0; padding: 40px; justify-content: center; }
.t-country main > .sec:has(> .wrap > .strip) .strip { display: contents; }
.t-country main > .sec:has(> .wrap > .strip) .strip img { aspect-ratio: 1; }
@media (max-width: 800px) { .t-country main > .sec:has(> .wrap > .strip) > .wrap { grid-template-columns: 1fr 1fr; } .t-country main > .sec:has(> .wrap > .strip) .sec-head { grid-column: 1 / -1; } }
/* The offer band: a photo behind, white words and a white button. */
.t-country main > .banner { background: #333; color: #fff; }
.t-country main > .banner.photo { padding: 0; }
.t-country main > .banner > .wrap { padding: clamp(80px, 10vw, 140px) 24px; align-items: center; }
.t-country main > .banner .kicker { color: #fff; opacity: .9; }
.t-country main > .banner .btn { background: #fff; color: var(--ink); border-color: #fff; }
/* Guests' words: in the middle, with the dots and a button. */
.t-country main > .quotes { background: #fff; color: var(--ink); min-height: 0; }
.t-country main > .quotes::after { display: none; }
.t-country main > .quotes .dots button { background: #ccc; } .t-country main > .quotes .dots button.on { background: var(--accent); }
.t-country main > .sec > .wrap.cols h2 + p { margin-top: 0; color: var(--muted); }
.t-country main > .quotes .wrap { padding: 80px 24px; text-align: center; }
.t-country main > .quotes .q p { font-family: var(--head); font-style: italic; font-size: clamp(20px, 2.2vw, 26px); color: #444; }
.t-country main > .quotes .q b { color: var(--accent); }
/* Location: the map at the left, the words at the right. */
.t-country main > .sec > .wrap.cols { padding: 0; gap: 0; grid-template-columns: 1fr 1fr; align-items: stretch; }
.t-country main > .sec > .wrap.cols > div:first-child { order: 2; padding: clamp(40px, 6vw, 90px); }
.t-country main > .sec > .wrap.cols .smap { border: 0; border-radius: 0; min-height: 420px; }
@media (max-width: 800px) { .t-country main > .sec > .wrap.cols { grid-template-columns: 1fr; } }
.t-country .sf { background: #fff; border-top: 0; margin-top: 14px; }
.t-country .sf b { font-family: var(--head); }
.t-suite h1 { font-weight: 400; letter-spacing: 0; }
.t-suite .hero-photo { align-items: center; text-align: center; }
.t-suite .hero-photo .wrap { padding: 140px 0 90px; }
.t-suite .hero-photo .lead { margin: 0 auto; }
.t-suite .hero-photo .btns { justify-content: center; }
.t-suite .hero-photo .btn { background: #fff; color: #000; border-color: #fff; }
.t-suite .btn, .upper .btn { text-transform: uppercase; letter-spacing: .14em; font-size: 12px; padding: 14px 28px; }
.t-suite h2 { font-weight: 400; }
/* About / photo band with the photo behind the words. */
.sec-bgpic { position: relative; background-size: cover; background-position: center; padding: clamp(90px, 14vw, 170px) 0; }
.sec-bgpic::before { content: ''; position: absolute; inset: 0; background: rgba(12, 16, 12, .45); }
.sec-bgpic .wrap { position: relative; display: flex; justify-content: center; }
.sec-bgpic .bgpic-box { max-width: 680px; text-align: center; color: #fff; }
.sec-bgpic .bgpic-box h2, .sec-bgpic .bgpic-box p, .sec-bgpic .bgpic-box .kick, .sec-bgpic .bgpic-box .kicker { color: #fff; }
.sec-bgpic .bgpic-box p { font-size: 17px; line-height: 1.7; }
/* Popular collections: words on the left, tall photo cards sliding sideways on the right, with a bar for how far along. */
.colls-in { display: grid; grid-template-columns: minmax(220px, 3fr) 9fr; gap: clamp(30px, 5vw, 80px); align-items: start; }
.colls-head h2 { margin: 0; font-size: clamp(30px, 3vw, 40px); line-height: 1.15; }
.colls-head i { display: block; width: 40px; height: 1px; background: currentColor; opacity: .45; margin: 26px 0; }
.colls-head p { margin: 0; color: var(--muted); line-height: 1.7; font-size: 15.5px; }
.colls-side { min-width: 0; }
.colls-nav { display: flex; gap: 10px; margin-top: 30px; }
.colls-nav button { width: 54px; height: 54px; border-radius: 50%; border: 1.5px solid var(--accent); background: var(--accent); color: #fff; font-size: 22px; line-height: 1; cursor: pointer; box-shadow: 0 6px 16px rgba(0,0,0,.14); transition: background .2s, color .2s, opacity .2s, transform .2s; }
.colls-nav button:hover:not(:disabled) { transform: scale(1.06); filter: brightness(1.1); }
.colls-nav button:disabled { background: transparent; color: var(--accent); box-shadow: none; opacity: .45; cursor: default; }
.colls-nav[hidden] { display: none; }
.colls-track.drag { cursor: grabbing; scroll-snap-type: none; user-select: none; }
.colls-track.drag a { pointer-events: none; }
.colls-track { display: grid; grid-auto-flow: column; grid-auto-columns: calc((100% - 48px) / 2.45); gap: 24px; overflow-x: auto; scroll-snap-type: x mandatory; scrollbar-width: none; padding-bottom: 6px; }
.colls-track::-webkit-scrollbar { display: none; }
.coll { scroll-snap-align: start; text-decoration: none; color: var(--ink); display: block; }
.coll-pic { display: block; aspect-ratio: 3 / 4; overflow: hidden; background: var(--surface); }
.coll-pic img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform .5s; }
.coll:hover .coll-pic img { transform: scale(1.04); }
.coll b { display: block; margin-top: 22px; font-family: var(--head); font-weight: 400; font-size: 20px; }
.coll b em { font-style: normal; }
.coll small { display: block; margin-top: 12px; font-size: 12.5px; letter-spacing: .08em; text-transform: uppercase; color: var(--accent); }
.coll:hover small { text-decoration: underline; }
.colls-bar { position: relative; height: 1px; background: var(--line); margin-top: 40px; }
.colls-bar span { position: absolute; left: 0; top: -1px; height: 2px; width: 25%; background: var(--ink); transition: left .2s, width .2s; }
.t-cottage .colls .colls-head h2 { text-align: left; }
@media (max-width: 860px) { .colls-in { grid-template-columns: 1fr; } .colls-track { grid-auto-columns: 72%; } }
.ptiles { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 18px; }
@media (max-width: 900px) { .ptiles { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
@media (max-width: 640px) { .ptiles { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; } }
.ptiles a { position: relative; display: block; aspect-ratio: 3 / 2; border-radius: min(var(--r), 16px); overflow: hidden; text-decoration: none; background: var(--surface); }
.ptiles img { width: 100%; height: 100%; object-fit: cover; transition: transform .4s; }
.ptiles a:hover img { transform: scale(1.05); }
.ptiles span { position: absolute; left: 10px; right: 10px; bottom: 10px; padding: 9px 12px; background: rgba(20, 24, 20, .72); color: #fff; font-size: 14.5px; text-align: center; border-radius: min(var(--r), 8px); line-height: 1.35; }
.t-cottage .ptiles a { border-radius: 14px; }
.ndd { position: relative; display: flex; align-items: center; }
.ndd > a::after { content: ""; display: inline-block; width: 6px; height: 6px; border-right: 1.5px solid currentColor; border-bottom: 1.5px solid currentColor; transform: rotate(45deg); margin: 0 0 3px 7px; opacity: .7; }
.ndd-pop { position: absolute; top: 100%; left: 50%; transform: translateX(-50%); padding-top: 14px; visibility: hidden; opacity: 0; transition: opacity .15s, visibility .15s; z-index: 40; }
.ndd:hover .ndd-pop, .ndd:focus-within .ndd-pop { visibility: visible; opacity: 1; }
.ndd-list { min-width: 300px; }
.ndd-list::before, .ndd-mega > .wrap { background: var(--bg); color: var(--ink); box-shadow: 0 16px 40px rgba(0,0,0,.14); }
.ndd-list { display: grid; }
.ndd-list > a { display: grid; gap: 1px; padding: 10px 26px; background: var(--bg); color: var(--ink); text-decoration: none; border: 0 !important; text-transform: none !important; letter-spacing: 0 !important; font-size: 14.5px !important; }
.ndd-list > a:first-child { padding-top: 20px; } .ndd-list > a:last-child { padding-bottom: 20px; }
.ndd-list > a b { font-weight: 600; } .ndd-list > a small { color: var(--muted); font-size: 12.5px; }
.ndd-list > a:hover b { color: var(--accent); }
.ndd-list { box-shadow: 0 16px 40px rgba(0,0,0,.14); padding-top: 0; margin-top: 14px; }
.ndd:has(.ndd-mega) { position: static; }
.ndd-mega { position: absolute; left: 0; right: 0; top: 100%; transform: none; padding-top: 0; }
.ndd-mega > .wrap { margin: 0 auto; }
.ndd-mega > .wrap { padding: 28px 32px; text-transform: none; letter-spacing: 0; }
.ndd-mega a { text-transform: none !important; letter-spacing: 0 !important; border: 0 !important; }
.faq { max-width: 820px; margin: 0 auto; } .faq details { border-bottom: 1px solid var(--line, #e3e1dc); } .faq summary { cursor: pointer; padding: 18px 30px 18px 0; font-size: 17px; font-weight: 500; list-style: none; position: relative; }
.faq summary::-webkit-details-marker { display: none; } .faq summary::after { content: "+"; position: absolute; right: 4px; top: 14px; font-size: 24px; color: var(--accent); } .faq details[open] summary::after { content: "−"; }
.faq details > div { padding: 0 0 18px; color: var(--muted); line-height: 1.75; } .faq details > div p { margin: 0 0 8px; }
.nl { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 40px; align-items: center; background: var(--surface); padding: 44px 48px; }
.nl h2 { margin: 6px 0 8px; } .nl p { color: var(--muted); margin: 0; }
.nl form { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 10px; } .nl input { padding: 14px 16px; border: 1px solid var(--line, #d8d5cf); font: inherit; background: #fff; }
.nl small { grid-column: 1 / -1; color: var(--muted); } .nl-ok { grid-column: 1 / -1; color: var(--accent); margin: 0; font-weight: 600; }
.sr-only { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); }
@media (max-width: 800px) { .nl { grid-template-columns: 1fr; padding: 30px 22px; } }
.sf-places { display: flex; flex-direction: column; gap: 0; } .sf-places b { margin-bottom: 6px; }
/* With the places column the footer is four across: name, places to stay, pages, contact. */
.sf:not(.dark) .wrap:has(> .sf-places) { grid-template-columns: 1.6fr 1fr 1fr 1fr; }
.sf:not(.dark) .wrap:has(> .sf-places) > div:first-child { order: 1; } .sf:not(.dark) .wrap:has(> .sf-places) > .sf-places { order: 2; } .sf:not(.dark) .wrap:has(> .sf-places) > div { order: 3; } .sf:not(.dark) .wrap:has(> .sf-places) > .sf-base { order: 9; }
@media (max-width: 900px) { .sf:not(.dark) .wrap:has(> .sf-places) { grid-template-columns: 1fr 1fr; } }
@media (max-width: 560px) { .sf:not(.dark) .wrap:has(> .sf-places) { grid-template-columns: 1fr; } }
.nr-fav { position: absolute; top: 12px; right: 12px; z-index: 2; width: 40px; height: 40px; border-radius: 50%; border: 0; background: rgba(255,255,255,.92); display: grid; place-items: center; cursor: pointer; box-shadow: 0 2px 8px rgba(0,0,0,.15); }
.nr-fav svg { fill: none; stroke: #222; stroke-width: 1.8; transition: transform .15s; }
.nr-fav[aria-pressed="true"] svg { fill: #c8402e; stroke: #c8402e; }
.nr-fav:active svg { transform: scale(.85); }
.stars { display: inline-flex; gap: 1px; color: #e0a526; vertical-align: -2px; }
.nr-rev { display: inline-flex; align-items: center; gap: 5px; color: #c48a12; text-decoration: none; font-size: 13.5px; margin: 2px 0 6px; }
.nr-rev b { color: var(--ink); font-weight: 600; } .nr-rev span { color: var(--muted); }
.nr-seen { margin: 40px 0 10px; } .nr-seen h3 { font-size: 20px; margin: 0 0 14px; }
.nr-seen-row { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 14px; }
.nr-seen-row a { text-decoration: none; color: var(--ink); font-size: 14px; } .nr-seen-row img { width: 100%; aspect-ratio: 4 / 3; object-fit: cover; display: block; margin-bottom: 6px; background: var(--surface); }
.nr-seen-row small { color: var(--muted); }
.nfavlink { position: relative; display: inline-flex; align-items: center; color: inherit; margin-right: 6px; padding: 6px; }
.nfavlink[hidden] { display: none; }
.nfavlink svg { fill: #c8402e; stroke: #c8402e; stroke-width: 1.6; }
.nfavlink b { position: absolute; top: -2px; right: -4px; min-width: 17px; height: 17px; border-radius: 9px; background: var(--accent); color: #fff; font-size: 10.5px; display: grid; place-items: center; padding: 0 4px; }
.ndd-mega .dst-tabs a { display: inline-block; background: var(--surface); color: var(--ink) !important; padding: 8px 16px !important; border-radius: 99px; font-size: 14.5px !important; font-weight: 400; line-height: 1.3; opacity: 1; }
.ndd-mega .dst-tabs a.on, .ndd-mega .dst-tabs a:hover { background: var(--accent); color: #fff !important; }
.ndd-mega .dst-tabs a::after { display: none !important; }
.nhol { display: grid; grid-template-columns: 220px minmax(0, 1fr); gap: 30px; align-items: start; max-height: calc(100vh - 140px); overflow-y: auto; }
.nhol-intro b { display: block; font-size: 19px; font-weight: 600; margin-bottom: 8px; }
.nhol-intro p { font-size: 14px; color: var(--muted); line-height: 1.55; margin: 0 0 16px; }
.nhol-all { font-size: 14px; color: var(--accent) !important; text-decoration: none; }
.nhol-tiles { grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
.nhol-tiles a { aspect-ratio: 16 / 10; padding: 0 !important; }
.nhol-tiles span { left: 8px; right: 8px; bottom: 8px; padding: 6px 10px; font-size: 13.5px; display: grid; gap: 1px; }
.nhol-tiles small { font-size: 11.5px; opacity: .85; }
@media (max-width: 1100px) { .nhol { grid-template-columns: 1fr; } .nhol-tiles { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
.sh.fold .ndd { display: block; } .sh.fold .ndd-pop { display: none; }
@media (max-width: 1020px) { .ndd-pop { display: none; } }
.vidbg { position: relative; overflow: hidden; color: #fff; background: #1d2a21; }
.vidbg .vbg, .hero-photo > .vbg { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
.banner.vidbg::after { z-index: 0; }
.vidbg::after { content: ""; position: absolute; inset: 0; background: rgba(0, 0, 0, .45); }
.vidbg > .wrap { position: relative; z-index: 1; }
.vidbg h2, .vidbg p, .vidbg .kicker { color: #fff; }
.vidbg .vchip { background: rgba(255, 255, 255, .96); color: var(--ink); }
.t-cottage .vidbg { padding: clamp(100px, 13vw, 170px) 0; }

/* Cottage: white and forest green, Prompt, large faint words behind headings, icon rows, the booking bar over the photo. */
.icons-row { display: flex; flex-wrap: wrap; justify-content: center; margin-top: 44px; }
.icons-row > div { flex: 1 1 150px; max-width: 230px; padding: 4px 18px 6px; text-align: center; border-left: 1px solid var(--line); }
.icons-row > div:first-child { border-left: 0; }
.icons-row .ico { color: var(--accent); margin: 0 auto 12px; display: block; }
.icons-row b { display: block; font-size: 13.5px; font-weight: 500; text-transform: uppercase; letter-spacing: .06em; }
.feats.has-icons .ico { color: var(--accent); display: block; margin: 0 auto 14px; }
.t-cottage { font-weight: 300; font-size: 16px; }
.t-cottage h1, .t-cottage h2, .t-cottage h3, .t-cottage b, .t-cottage strong { font-weight: 500; letter-spacing: 0; }
.t-cottage h2 { font-size: clamp(28px, 3.2vw, 40px); }
.t-cottage .btn { text-transform: uppercase; letter-spacing: .06em; font-size: 13px; font-weight: 600; padding: 16px 30px; }
.t-cottage .sh .btn { padding: 12px 22px; }
.t-cottage .sh nav { margin: 0 auto; gap: 34px; }
.t-cottage .sh.snug nav { gap: 20px; } .t-cottage .sh.snug nav a { letter-spacing: .03em; }
.t-cottage .sh nav a { text-transform: uppercase; letter-spacing: .06em; font-size: 13.5px; font-weight: 500; opacity: 1; }
.t-cottage .sh nav a.on, .t-cottage .sh nav a:hover { color: var(--accent); border-color: transparent; }
.t-cottage .staybar { grid-template-columns: 1.5fr 1fr 1fr 1fr auto; }
.staybar:has(.nr-fbar) { grid-template-columns: 1.5fr 1fr 1fr 1fr auto auto; }
.t-cottage .sec { padding: clamp(70px, 9vw, 120px) 0; }
/* Cottage type: a book serif for headings and words, fine spaced capitals for buttons, labels and the menu. */
.t-cottage h1, .t-cottage h2, .t-cottage h3, .t-cottage .coll b { font-weight: 400; letter-spacing: -.005em; }
.t-cottage .btn, .t-cottage .kicker, .t-cottage .sh nav a, .t-cottage .coll small, .t-cottage .nr-go, .t-cottage label > span, .t-cottage .sh .btn { font-family: var(--ui); font-weight: 400; text-transform: uppercase; letter-spacing: .1em; }
.t-cottage .btn { font-size: 13px; padding: 16px 26px; }
.t-cottage .cv-extras label > span { font-family: inherit; text-transform: none; letter-spacing: 0; font-size: 14px; }
.t-cottage .sh nav a { font-size: 13px; }
.t-cottage .sf:not(.dark) { background: var(--surface); border-top: 0; }
.t-cottage .sec-head { position: relative; margin: 0 auto 40px; text-align: center; max-width: 680px; }
.t-cottage .sec-head h2, .t-cottage .sec-head p { position: relative; z-index: 1; }
.t-cottage .sec-head .kicker { position: absolute; left: 50%; top: -.62em; transform: translateX(-50%); margin: 0; font-family: var(--head); font-size: clamp(72px, 10vw, 140px); font-weight: 600; line-height: 1; letter-spacing: 0; text-transform: none; color: var(--ink); opacity: .045; white-space: nowrap; pointer-events: none; z-index: 0; }
.t-cottage .hero-photo .wrap { text-align: center; padding-bottom: 150px; }
.t-cottage .hero-photo .wrap > div { margin: 0 auto; max-width: 860px; }
.t-cottage .hero-photo .lead { margin: 0 auto; }
.t-cottage .hero-photo h1 { font-weight: 500; }
.t-cottage .hero-photo .btns { justify-content: center; }
.t-cottage.sub .hero-photo { min-height: min(44vh, 400px); align-items: center; }
.t-cottage.sub .hero-photo .wrap { padding: 90px 0 100px; }
.t-cottage.sub .hero-photo h1 { font-size: clamp(34px, 4.4vw, 58px); }
.t-cottage .hero-photo .kicker { letter-spacing: .2em; }
.t-cottage .hero-photo + .sec { padding: 0; background: transparent; position: relative; z-index: 3; }
.t-cottage .hero-photo + .sec .wrap { margin-top: -66px; background: #fff; padding: 26px 30px; box-shadow: 0 14px 40px rgba(0,0,0,.09); max-width: 1000px; }
.t-cottage .hero-photo + .sec .sec-head { display: none; }
.t-cottage .hero-photo + .sec.sec-property { padding: 0 0 20px; }
.t-cottage:not(.sub) .hero-photo + .sec .wrap { max-width: 1120px; }
.t-cottage .hero-photo + .sec .wrap:has(.nr-grid) { max-width: 1280px; width: min(1280px, 100% - 40px); }
.t-cottage .nr-grid-cot { grid-template-columns: repeat(4, minmax(0, 1fr)); }
@media (max-width: 1200px) { .t-cottage .nr-grid-cot { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
@media (max-width: 980px) { .t-cottage .nr-grid-cot { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 620px) { .t-cottage .nr-grid-cot { grid-template-columns: 1fr; } }
.t-cottage .hero-photo + .sec.sec-property > .wrap { margin-top: 0; background: transparent; padding: 0; box-shadow: none; max-width: none; width: 100%; }
.t-cottage .hero-photo + .sec.sec-property > .wrap .wrap { margin-top: 0; background: transparent; padding: 0; box-shadow: none; max-width: none; }
.t-cottage .staybar .btn { background: transparent; color: var(--ink); border: 1px solid var(--ink); }
.t-cottage .staybar .btn:hover { background: var(--accent); color: #fff; border-color: var(--accent); }
.t-cottage .cards { grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 26px; }
.t-cottage .cardx { text-align: center; }
.t-cottage .cardx img { aspect-ratio: 4 / 5; margin-bottom: 22px; }
.t-cottage .cardx b { font-size: 24px; }
.t-cottage .icons-sec + .sec { padding-top: 0; }
.t-cottage .icons-sec + .sec.alt { padding-top: clamp(70px, 9vw, 120px); }
.t-cottage .sec .wrap:has(> .feats.has-icons) { display: grid; grid-template-columns: 5fr 7fr; gap: 70px; align-items: start; }
.t-cottage .sec .wrap:has(> .feats.has-icons) > .sec-head { text-align: right; margin: 90px 0 0; position: sticky; top: 120px; }
.t-cottage .sec .wrap:has(> .feats.has-icons) > .sec-head .kicker { left: auto; right: 0; transform: none; }
.t-cottage .feats.has-icons { grid-template-columns: 1fr 1fr; gap: 56px 44px; text-align: left; }
.t-cottage .feats.has-icons > div:nth-child(even) { margin-top: 90px; }
.t-cottage .feats.has-icons .ico { margin: 0 0 18px; width: 86px; height: 86px; stroke-width: 1.1; }
.t-cottage .feats.has-icons b { font-size: 24px; margin-bottom: 10px; }
.t-cottage .banner.photo { padding: clamp(110px, 15vw, 190px) 0; }
.t-cottage .banner.photo h2 { color: #fff; font-size: clamp(34px, 4.6vw, 58px); max-width: 820px; margin: 0 auto 26px; }
.t-cottage .banner .btn { background: var(--accent); color: #fff; border-color: var(--accent); }
.t-cottage .qcards .qwrap { background: var(--bg); color: var(--ink); }
.t-cottage .qcards .qc::before { content: "★★★★★"; display: block; letter-spacing: .3em; font-size: 15px; margin-bottom: 14px; color: var(--ink); }
.t-cottage .strip { gap: 0; }
@media (max-width: 860px) {
  .t-cottage .sec .wrap:has(> .feats.has-icons) { grid-template-columns: 1fr; gap: 30px; }
  .t-cottage .sec .wrap:has(> .feats.has-icons) > .sec-head { text-align: center; margin: 0 auto; position: static; }
  .t-cottage .sec .wrap:has(> .feats.has-icons) > .sec-head .kicker { left: 50%; right: auto; transform: translateX(-50%); }
  .t-cottage .feats.has-icons > div:nth-child(even) { margin-top: 0; }
  .t-cottage .hero-photo + .sec .wrap { margin-top: -40px; padding: 20px; } .t-cottage .hero-photo + .sec.sec-property > .wrap { margin-top: 0; padding: 0; }
  .icons-row > div { flex-basis: 45%; border-left: 0; margin-bottom: 20px; }
}
/* Words beside round photos (Atelier) */
.hero-round { position: relative; overflow: hidden; min-height: min(92vh, 820px); display: flex; align-items: center; }
.hero-round .wrap { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; align-items: center; position: relative; z-index: 1; }
.hero-round .plates { position: relative; aspect-ratio: 1; }
.hero-round .plates img { position: absolute; border-radius: 50%; object-fit: cover; box-shadow: 0 20px 50px rgba(0,0,0,.12); }
.hero-round .plates img:first-child { width: 78%; height: 78%; right: 0; bottom: 0; }
.hero-round .plates img:nth-child(2) { width: 46%; height: 46%; left: 0; top: 0; }
.hero-round .btn { background: transparent; color: var(--ink); border: 0; border-bottom: 1px solid currentColor; border-radius: 0; padding: 6px 0; }
.hero-round .btns { gap: 26px; }
@media (max-width: 800px) { .hero-round .wrap { grid-template-columns: 1fr; } }
/* Giant faint word behind a section */
.has-mark { position: relative; overflow: hidden; }
.has-mark > .wrap { position: relative; z-index: 1; }
.mark { position: absolute; left: 50%; top: 50%; transform: translate(-50%, -50%); font-family: var(--head); font-size: clamp(110px, 19vw, 300px); line-height: 1; color: var(--ink); opacity: .045; white-space: nowrap; pointer-events: none; z-index: 0; }
.hero-round .mark { top: auto; bottom: -4%; left: 62%; }
/* Times and services */
.timetable { display: grid; grid-template-columns: 1fr 1.2fr; gap: 50px; align-items: start; }
.tt-items { display: grid; grid-template-columns: repeat(2, 1fr); gap: 26px 40px; }
.tt-items b { display: block; font-family: var(--head); font-size: 18px; margin-bottom: 4px; }
.upper .tt-items b { text-transform: uppercase; }
.tt-items span { color: var(--muted); font-size: 15px; white-space: pre-line; }
@media (max-width: 800px) { .timetable { grid-template-columns: 1fr; } }
/* Menu with photos either side */
.menu-sides { display: grid; grid-template-columns: 1fr 1.3fr 1fr; gap: 40px; align-items: center; }
.menu-sides > img { width: 100%; aspect-ratio: 3 / 4; object-fit: cover; }
.menu-sides > img:last-child { margin-top: 120px; }
.menu-sides .dishes { grid-template-columns: 1fr; text-align: center; gap: 4px; }
.menu-sides .dish { grid-template-columns: 1fr; border: 0; padding: 10px 0; }
.menu-sides .dish::after { display: none; }
.menu-sides .dish em, .menu-sides .dish span { grid-column: 1; grid-row: auto; }
.menu-sides .btns { justify-content: center; }
@media (max-width: 900px) { .menu-sides { grid-template-columns: 1fr; } .menu-sides > img { display: none; } }
/* Booking bar */
.bookbar { display: grid; grid-template-columns: auto 1fr 1fr auto; gap: 24px; align-items: end; }
.bookbar h2 { margin: 0; font-size: 22px; }
.bookbar label { display: flex; flex-direction: column; font-size: 12px; color: var(--muted); text-transform: uppercase; letter-spacing: .08em; }
.bookbar select, .bookbar input { border: 0; border-bottom: 1px solid var(--ink); background: transparent; font: inherit; font-size: 15px; color: var(--ink); padding: 8px 0; text-transform: none; letter-spacing: 0; }
@media (max-width: 800px) { .bookbar { grid-template-columns: 1fr 1fr; } .bookbar h2, .bookbar .btn { grid-column: 1 / -1; } }
/* Guest words side by side (Suite) */
.qcards { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 2fr); }
.qcards > img { width: 100%; height: 100%; object-fit: cover; min-height: 420px; }
.qcards .qwrap { background: var(--panel); color: var(--on-panel); padding: clamp(40px, 6vw, 90px); display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 40px; align-content: center; text-align: center; }
.qcards.nophoto { grid-template-columns: 1fr; }
.qcards .qc img { width: 100%; max-width: 240px; aspect-ratio: 4 / 5; object-fit: cover; margin: 0 auto 16px; }
.qcards .qc i { display: block; font-family: var(--head); font-size: 40px; line-height: .6; font-style: normal; margin: 8px 0; }
.qcards .qc p { font-size: 15.5px; }
.qcards .qc b { text-transform: uppercase; letter-spacing: .12em; font-size: 11.5px; font-weight: 600; }
@media (max-width: 800px) { .qcards { grid-template-columns: 1fr; } .qcards > img { min-height: 260px; } }
/* Banner over a photo, Find us with a photo */
.banner.photo { background: #222; position: relative; }
.banner.photo > img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
.banner.photo::after { content: ""; position: absolute; inset: 0; background: rgba(0,0,0,.45); }
.banner.photo .wrap { position: relative; z-index: 1; color: #fff; }
.banner.photo .btn { background: #fff; color: #111; border-color: #fff; }
.contact-pic { width: 100%; aspect-ratio: 1; object-fit: cover; }
/* Tall photo strip (Suite) */
.tall .strip { grid-auto-columns: minmax(220px, 1fr); }
.tall .strip img { aspect-ratio: 3 / 4; }
/* Dark centred footer (Atelier) */
.sf.dark { background: #1e1e1e; color: #b9b9b9; border: 0; text-align: center; }
.sf.dark .wrap { grid-template-columns: 1fr; justify-items: center; gap: 8px; }
.sf.dark b { color: #fff; font-size: 28px; text-transform: uppercase; letter-spacing: .04em; }
.sf.dark a { display: inline-block; margin: 0 8px; }
.sf.dark a:hover { color: #fff; }
.sf.dark .sf-base { border-color: rgba(255,255,255,.1); justify-content: center; }
/* Booking across the section */
.booking-inline { width: 100%; }
.booking-box.wide { max-width: none; padding: 22px 26px; }
.inline-ph { display: grid; grid-template-columns: .8fr 1.4fr 1.6fr; gap: 40px; border-top: 1px solid var(--line); border-bottom: 1px solid var(--line); padding: 22px 0; }
.inline-ph b { display: block; text-transform: uppercase; letter-spacing: .1em; font-size: 12px; color: var(--muted); margin-bottom: 8px; }
.staybar { grid-template-columns: repeat(4, minmax(0, 1fr)) auto; }
@media (max-width: 800px) { .staybar { grid-template-columns: 1fr 1fr; } .staybar .btn { grid-column: 1 / -1; } }
/* Gift vouchers across the section */
.vrow { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.6fr); gap: 50px; align-items: center; }
.vchips { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 12px; }
.vchip { display: flex; flex-direction: column; gap: 4px; padding: 18px; border: 1px solid var(--line); border-radius: min(var(--r), 16px); text-decoration: none; background: var(--bg); transition: border-color .15s, transform .15s; }
.sec.alt .vchip { background: var(--bg); }
.vchip:hover { border-color: var(--accent); transform: translateY(-2px); }
.vchip b { font-family: var(--head); font-size: 22px; font-weight: 600; }
.vchip span { color: var(--muted); font-size: 13.5px; }
@media (max-width: 800px) { .vrow { grid-template-columns: 1fr; gap: 20px; } }
/* Full menu on the page */
.fm-tabs { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 8px; }
.fm-tabs button { font: inherit; font-size: 14.5px; border: 1px solid var(--line); background: transparent; color: var(--ink); padding: 9px 18px; border-radius: 999px; cursor: pointer; }
.fm-tabs button.on { background: var(--accent); color: var(--on-accent); border-color: var(--accent); }
.fm-sec { margin-top: 38px; }
.fm-sec h3 { font-size: clamp(22px, 2.4vw, 30px); font-weight: 400; padding-bottom: 10px; border-bottom: 1px solid var(--ink); margin-bottom: 4px; }
.upper .fm-sec h3, .caps .fm-sec h3 { font-size: 20px; }
.fm-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); column-gap: 44px; }
.fm-item { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 14px; padding: 18px 0; border-bottom: 1px solid var(--line); align-items: start; }
.fm-item img { width: 72px; height: 72px; object-fit: cover; border-radius: min(var(--r), 8px); }
.lbx { border: 0; padding: 0; background: transparent; max-width: none; max-height: none; width: 100vw; height: 100vh; overflow: hidden; }
.lbx::backdrop { background: rgba(0,0,0,.9); }
.lbx img { position: absolute; inset: 0; margin: auto; max-width: 92vw; max-height: 86vh; object-fit: contain; }
.lbx button { position: absolute; background: none; border: 0; color: #fff; cursor: pointer; font-size: 40px; line-height: 1; padding: 14px; }
.lbx .lbx-x { top: 10px; right: 14px; font-size: 30px; } .lbx .lbx-p { left: 10px; top: 50%; transform: translateY(-50%); } .lbx .lbx-n { right: 10px; top: 50%; transform: translateY(-50%); }
.lbx .lbx-c { position: absolute; bottom: 16px; left: 0; right: 0; text-align: center; color: rgba(255,255,255,.75); font-size: 14px; }
[data-lb] img { cursor: zoom-in; }
.vpop { border: 0; padding: 0; background: transparent; width: min(1100px, 92vw); max-width: none; overflow: visible; }
.vpop::backdrop { background: rgba(0,0,0,.85); }
.vpop-frame { position: relative; aspect-ratio: 16 / 9; background: #000; }
.vpop-frame iframe { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; }
.vpop-x { position: absolute; top: -44px; right: 0; background: none; border: 0; color: #fff; font-size: 26px; cursor: pointer; }
a.btn[href*="vimeo.com"]::before, a.btn[href*="youtube.com"]::before, a.btn[href*="youtu.be"]::before { content: '▶'; margin-right: 8px; font-size: .9em; }
.avail { position: relative; }
.avail-nav { display: flex; justify-content: flex-end; gap: 8px; margin-bottom: 14px; }
.avail-nav button { width: 42px; height: 42px; border-radius: 50%; border: 1px solid var(--accent); background: var(--accent); color: #fff; font-size: 20px; cursor: pointer; }
.avail-nav button:disabled { background: transparent; color: var(--accent); opacity: .4; cursor: default; }
.avail-months { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 28px; }
.avail-m[hidden] { display: none; }
.avail-m > b { display: block; text-align: center; font-family: var(--head); font-weight: 500; font-size: 20px; margin-bottom: 12px; }
.avail-g { display: grid; grid-template-columns: repeat(7, 1fr); gap: 4px; text-align: center; font-size: 14px; }
.avail-g i { font-style: normal; font-size: 11px; letter-spacing: .08em; text-transform: uppercase; color: var(--muted); padding-bottom: 4px; }
.avail-g span { padding: 8px 0; border-radius: 4px; }
.av-free { background: #e6efe0; color: #2f4a25; }
.av-taken { background: #f1dcdc; color: #8a2a2a; text-decoration: line-through; }
.av-past { color: var(--muted); opacity: .4; }
.avail-key { margin-top: 18px; display: flex; gap: 10px; align-items: center; justify-content: center; font-size: 14px; color: var(--muted); }
.avail-key span { display: inline-block; width: 26px; padding: 3px 0; text-align: center; border-radius: 4px; }
@media (max-width: 860px) { .avail-months { grid-template-columns: 1fr; } }
.fm-item.has-pic { display: block; }
/* The groups and parties enquiry form sits in the middle of the page. */
.nstep.ngq { max-width: none; width: 100%; }
.nstep.ngq .mform { max-width: none; }
.nstep.ngq .mform > .btn, .nstep.ngq .mform button[type=submit] { align-self: center; }
.fm-item img.fm-svpic { display: block; width: 100%; height: auto; aspect-ratio: 4 / 3; margin-bottom: 14px; }
.fm-top { display: flex; justify-content: space-between; gap: 12px; align-items: baseline; }
.fm-top b { font-family: var(--head); font-size: 19px; font-weight: 500; }
.caps .fm-top b { text-transform: uppercase; letter-spacing: .06em; font-size: 14.5px; font-weight: 600; }
.fm-top em { font-style: normal; font-weight: 700; white-space: nowrap; }
.fm-tags { display: flex; gap: 4px; margin-top: 6px; }
.fm-tags span { font-size: 10.5px; font-weight: 700; padding: 2px 6px; border-radius: 4px; background: var(--surface); color: var(--muted); letter-spacing: .04em; }
.sec.alt .fm-tags span { background: var(--bg); }
.fm-item p { color: var(--muted); font-size: 15px; margin: 6px 0 4px; }
.fm-all { font-size: 12.5px; color: var(--muted); }
.fm-all summary { cursor: pointer; }
.fm-out { color: var(--accent); font-weight: 600; }
.fm-item.soldout .fm-top { opacity: .55; }
.fm-note { color: var(--muted); font-size: 14px; }
.empty-sec { border: 2px dashed var(--line); border-radius: var(--r); padding: 30px; text-align: center; color: var(--muted); }
/* A booking page inside the side panel: just the booking, closer together. */
.embed main > section { padding: 26px 0 34px; }
.embed .wrap { width: calc(100% - 44px); }
.embed .sec-head { margin-bottom: 18px; }
.embed h2 { font-size: 30px; }
.embed .sec.alt { background: var(--bg); }
/* The side panel */
.bp { position: fixed; inset: 0; z-index: 90; display: flex; justify-content: flex-end; }
.bp[hidden] { display: none; }
.bp-shade { position: absolute; inset: 0; background: rgba(0,0,0,.45); opacity: 0; transition: opacity .25s; }
.bp-box { position: relative; width: min(620px, 100%); height: 100%; background: var(--bg); box-shadow: -12px 0 40px rgba(0,0,0,.2); display: flex; flex-direction: column; transform: translateX(100%); transition: transform .3s ease; }
.bp.on .bp-shade { opacity: 1; }
.bp.on .bp-box { transform: none; }
.bp-top { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 14px 18px 14px 24px; border-bottom: 1px solid var(--line); }
.bp-top b { font-family: var(--head); font-size: 15px; font-weight: 500; color: var(--muted); }
.bp-x { background: none; border: 1px solid var(--line); color: inherit; border-radius: 99px; width: 38px; height: 38px; font-size: 20px; line-height: 1; cursor: pointer; }
.bp-box iframe { flex: 1; width: 100%; border: 0; background: var(--bg); }
.bp-load { position: absolute; top: 90px; left: 0; right: 0; text-align: center; color: var(--muted); font-size: 14px; }
body.bp-open { overflow: hidden; }
</style>
</head>
<body class="t-{{ $site['template'] }}{{ ($site['template'] ?? '') === 'home' ? ' t-cottage' : '' }}{{ ! empty($t['patio']) ? ' patio pk-' . $t['patio'] : '' }}{{ ! empty($t['dark']) ? ' pdark' : '' }}{{ ! empty($t['caps']) ? ' pcaps' : '' }}{{ ! empty($t['edge']) ? ' pe-' . $t['edge'] : '' }}{{ ! empty($t['hero_left']) ? ' pleft' : '' }}{{ ! empty($t['arm']) ? ' arm arm' . $t['arm'] : '' }}{{ $panels ? ' panels' : '' }}{{ $caps ? ' caps' : '' }}{{ ! empty($t['upper']) ? ' upper' : '' }}{{ $rail ? ' has-rail' : '' }}{{ ! empty($t['tall']) ? ' tall' : '' }}{{ ($page['slug'] ?? '') !== '' ? ' sub' : '' }}{{ $embed ? ' embed' : '' }}{{ $page['slug'] !== '' ? ' sub' : '' }}">
@unless ($embed)
@if ($demo)<div class="draft-note" style="background:#1f2420;color:#fff">{{ __(':v1 template, shown with a BookSuite demo business.', ['v1' => __(SB::TEMPLATES[$demo]['name'])]) }} <a href="{{ config('booksuite.site_url') }}/templates" style="color:#fff">{{ __('All templates') }}</a> · <a href="{{ config('booksuite.site_url') }}/modules/website" style="color:#fff">{{ __('Get your own website') }}</a> · {{ __('Bookings open:') }} <a href="?booking=page" style="color:#fff;{{ $panelBooking ? '' : 'font-weight:700' }}">{{ __('on a page') }}</a> / <a href="?booking=panel" style="color:#fff;{{ $panelBooking ? 'font-weight:700' : '' }}">{{ __('in a side panel') }}</a></div>@endif
@if (! empty($draftNote))<div class="draft-note">{{ __('Only you can see this: your website isn’t published yet. Publish it in Website.') }}</div>@endif
@if ($barHead)<div class="sh-top">{{ $site['topline'] ?? '' ?: $r->name . ($r->town ? ' · ' . $r->town : '') }}</div>@endif
@if ($rail)
<aside class="rail">
  <button type="button" class="rail-menu" aria-label="{{ __('Menu') }}" aria-expanded="false" onclick="var o=document.getElementById('navover');o.hidden=!o.hidden;this.setAttribute('aria-expanded',!o.hidden)"><i></i><i></i><i></i></button>
  <a class="rail-mono" href="{{ $pageHref($site['pages'][0]) }}" @if ($preview) data-page="" @endif>@if ($logo)<img src="{{ $logo }}" alt="{{ $r->name }}">@else{{ mb_strtoupper(mb_substr($r->name, 0, 1)) }}@endif</a>
  @if ($cta && ($u = $go($cta[0])))<a class="rail-book" href="{{ $u }}">{{ $cta[1] }}</a>@endif
</aside>
<div class="navover" id="navover" hidden><nav aria-label="{{ $r->name }}">@foreach ($navPages as $np)<a href="{{ $pageHref($np) }}" @if ($preview && empty($np['link'])) data-page="{{ $np['slug'] }}" @endif>{{ $np['title'] }}</a>@endforeach</nav></div>
@endif
@if (! empty($t['topbar']))
<div class="sh-strip"><div class="wrap">
  <span>@if ($r->town){{ $r->town }}@endif @if ($r->phone)<a href="tel:{{ preg_replace('/[^\d+]/', '', $r->phone) }}">{{ $r->phone }}</a>@endif @if ($r->email)<a href="mailto:{{ $r->email }}">{{ $r->email }}</a>@endif</span>
  <span>@foreach (['instagram' => 'Instagram', 'facebook' => 'Facebook', 'tiktok' => 'TikTok'] as $sk => $sl)@if (! empty($site['social'][$sk]))<a href="{{ $site['social'][$sk] }}" target="_blank" rel="noopener">{{ $sl }}</a>@endif @endforeach @if ($vu = $bookingUrl('vouchers'))<a href="{{ $vu }}">{{ __('Gift vouchers') }}</a>@endif</span>
</div></div>
@endif
<header @class(['sh', 'bar' => $barHead, 'over' => $overHero, 'gone' => $rail, 'fold burger' => (bool) $r->setting('site_burger'), 'onebar' => (bool) $r->setting('site_strip')]) id="top">
  <div class="wrap">
    <a class="sh-brand" href="{{ $pageHref($site['pages'][0]) }}" @if ($preview) data-page="" @endif>@if ($logo)<img src="{{ $logo }}" alt="{{ $r->name }}">@else{{ $r->name }}@endif</a>
    @if (count($navPages) > 1)
    @php
      // Drop-downs: the places to stay by area (when they're in more than one), and holidays through the year.
      $navDest = SB::destinations($r, $site);
      $navStay = $bookingUrl('stay');
    @endphp
    <nav aria-label="{{ $r->name }}">
      @foreach ($navPages as $np)
        @php $npOn = empty($np['link']) ? $np['slug'] === $page['slug'] : ($page['booking'] ?? '') === $np['link']; @endphp
        @if (($np['link'] ?? '') === 'stay' && $np['slug'] === 'go-holidays' && $navStay)
          @php $hbPics = SB::stayTypes($r)->get()->map(fn ($t) => collect((array) $t->photos)->first())->filter()->unique()->values()->all(); if (! $hbPics) { $hbPics = array_column(SB::library($r), 'path'); } $hbPic = fn ($k) => $hbPics ? SB::photoUrl($hbPics[($k * 7 + 2) % count($hbPics)]) : ''; @endphp
          <div class="ndd"><a href="{{ $pageHref($np) }}" aria-haspopup="true">{{ $np['title'] }}</a><div class="ndd-pop ndd-mega"><div class="wrap nhol">
            <div class="nhol-intro"><b>{{ __('Holidays and short breaks') }}</b><p>{{ __('School holidays, bank holidays and the best times of year for a break. Choose one to see what’s free.') }}</p><a class="nhol-all" href="{{ $navStay }}">{{ __('All places to stay') }} →</a></div>
            <div class="ptiles nhol-tiles">@foreach (SB::holidayBreaks($r) as $k => $hb)<a href="{{ $navStay }}?{{ http_build_query(['arrival' => $hb['arrival'], 'nights' => $hb['nights'], 'adults' => 2, 'children' => 0]) }}">@if ($hbPic($k))<img src="{{ $hbPic($k) }}" alt="" loading="lazy">@endif<span>{{ __($hb['name']) }}<small>{{ $hb['when'] }} · {{ $hb['nights'] }} {{ __('nights') }}</small></span></a>@endforeach<a href="{{ $navStay }}?f%5B%5D=romantic">@if ($hbPic(99))<img src="{{ $hbPic(99) }}" alt="" loading="lazy">@endif<span>{{ __('Romantic breaks') }}<small>{{ __('Any time of year') }}</small></span></a></div>
          </div></div></div>
        @elseif (($np['link'] ?? '') === 'stay' && $navDest && $navStay)
          <div class="ndd"><a href="{{ $pageHref($np) }}" @class(['on' => $npOn]) aria-haspopup="true">{{ $np['title'] }}</a><div class="ndd-pop ndd-mega"><div class="wrap">@include('site.partials.ndest', ['dest' => $navDest, 'destId' => 'nav'])</div></div></div>
        @else
          <a href="{{ $pageHref($np) }}" @class(['on' => $npOn]) @if ($preview && empty($np['link'])) data-page="{{ $np['slug'] }}" @endif>{{ $np['title'] }}</a>
        @endif
      @endforeach
      @if ($r->setting('site_burger'))
        {{-- The hamburger panel ends with how to get in touch. --}}
        <div class="sh-burgfoot">
          @if ($r->phone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $r->phone) }}">{{ __('Tel') }}: {{ $r->phone }}</a>@endif
          @if ($r->email)<a href="mailto:{{ $r->email }}">{{ $r->email }}</a>@endif
          @php $bfSoc = array_filter(['instagram' => 'Instagram', 'facebook' => 'Facebook', 'tiktok' => 'TikTok'], fn ($l, $k) => ! empty($site['social'][$k]), ARRAY_FILTER_USE_BOTH); @endphp
          @if ($bfSoc)<span class="sh-burgsoc">@foreach ($bfSoc as $sk => $sl)<a href="{{ $site['social'][$sk] }}" target="_blank" rel="noopener">{{ $sl }}</a>@endforeach</span>@endif
        </div>
      @endif
    </nav>
    <button class="sh-menu" type="button" aria-expanded="false" onclick="var h=this.closest('.sh');h.classList.toggle('open');this.setAttribute('aria-expanded',h.classList.contains('open'))"><span class="sh-lines" aria-hidden="true"><i></i><i></i><i></i></span><span class="sh-mword">{{ __('Menu') }}</span></button>
    @if ($r->setting('site_burger') || $r->setting('site_strip'))
      <div class="sh-burgright">
        @if ($r->phone)<a class="sh-tel" href="tel:{{ preg_replace('/[^0-9+]/', '', $r->phone) }}">{{ $r->phone }}</a>@endif
        @if (! empty($site['social']['instagram']))<a class="sh-soc" href="{{ $site['social']['instagram'] }}" target="_blank" rel="noopener" aria-label="Instagram"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"/></svg></a>@endif
        @if (! empty($site['social']['facebook']))<a class="sh-soc" href="{{ $site['social']['facebook'] }}" target="_blank" rel="noopener" aria-label="Facebook"><svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M14 8h3V4h-3c-2.8 0-4.5 1.8-4.5 4.6V11H7v4h2.5v8h4v-8h3l.5-4h-3.5V8.8c0-.5.3-.8.5-.8z"/></svg></a>@endif
      </div>
    @endif
    @if ($r->setting('site_strip') && ($u = $go('groups')))<a class="sh-strip-cta" href="{{ $u }}">{{ __('Enquire now') }}</a>@endif
    @endif
    @if (($site['template'] ?? '') === 'cottage' && ! $singleT && SB::has($r, 'stays'))<a class="nfavlink" data-favlink href="{{ $bookingUrl('stay') ?? '#' }}" hidden aria-label="{{ __('Your shortlist') }}"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M12 20.5s-7.5-4.6-7.5-10.2A4.3 4.3 0 0 1 12 7.6a4.3 4.3 0 0 1 7.5 2.7c0 5.6-7.5 10.2-7.5 10.2z"/></svg><b>0</b></a>@endif
    @if (($site['template'] ?? '') === 'takeaway' && $r->phone)<a class="sh-phone" href="tel:{{ preg_replace('/[^\d+]/', '', $r->phone) }}"><small>{{ __('Call to order') }}</small><b>{{ $r->phone }}</b></a>@endif
    @include('site.partials.nheadtools')
    {{-- Suite (the hotel template) books from its hero and pages: the header keeps just the basket and account. --}}
    @if ($cta && (($t['header'] ?? '') !== 'overlay' || in_array($site['template'] ?? '', ['brasserie', 'grand'], true)) && ($u = $go($cta[0])))<a class="btn" href="{{ $u }}">{{ $cta[1] }}</a>@endif
  </div>
</header>
@endunless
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
      @php if ($hs === 'round') { $alt = true; $plates = array_values(array_unique(array_filter(array_merge($s['photo'] ? [$s['photo']] : [], $s['photos'] ?? [])))); } @endphp
      @if ($hs === 'round')
      <section class="hero hero-round" id="{{ $s['id'] }}">
        {!! $mark($s['heading']) !!}
        <div class="wrap">
          <div>{!! $kick($s) !!}@if ($s['heading'] !== '')<h1>{{ $s['heading'] }}</h1>@endif
            @if ($s['text'] !== '')<div class="lead">{!! $para($s['text']) !!}</div>@endif
            @if ($s['buttons'])<div class="btns">@foreach ($s['buttons'] as $b)@if ($u = $go($b))<a class="btn" href="{{ $u }}">{{ SB::label($r, $b) }}</a>@endif @endforeach</div>@endif</div>
          <div class="plates">@forelse (array_slice($plates, 0, 2) as $pp)<img src="{{ SB::photoUrl($pp) }}" alt="" @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif>@empty @if ($fallbackPhoto)<img src="{{ $fallbackPhoto }}" alt="">@endif @endforelse</div>
        </div>
      </section>
      @else
      <section class="hero hero-{{ $hs }}" id="{{ $s['id'] }}">
        @php $hVid = $hs === 'photo' ? SB::sectionVideo($r, $s, ! empty($page['booking'])) : null; @endphp
        @if ($hVid)
          @include('site.partials.nvideo', ['film' => ['video' => $hVid['video'], 'poster' => $hVid['poster'] ?? $hp], 'now' => true])
        @elseif ($hs === 'photo')
          @php $slides = array_values(array_unique(array_filter(array_merge($s['photo'] ? [$s['photo']] : [], $s['photos'] ?? [])))); @endphp
          @if (count($slides) > 1)@foreach ($slides as $si => $sp)<img class="slide{{ $si ? '' : ' on' }}" src="{{ SB::photoUrl($sp) }}" alt="" @if ($si) loading="lazy" @else fetchpriority="high" @endif>@endforeach
            <button type="button" class="hs-arrow hs-prev" data-hs="-1" aria-label="{{ __('Previous photo') }}">‹</button><button type="button" class="hs-arrow hs-next" data-hs="1" aria-label="{{ __('Next photo') }}">›</button>
            <div class="hs-dots">@foreach ($slides as $si => $sp)<button type="button" data-hsd="{{ $si }}" @class(['on' => ! $si]) aria-label="{{ __('Photo :v1', ['v1' => $si + 1]) }}"></button>@endforeach</div>
          @else<img src="{{ $hp }}" alt="" fetchpriority="high">@endif
        @endif
        <div class="wrap">
          <div>
            @if ($barHead && $logo)<img class="hero-logo" src="{{ $logo }}" alt="{{ $r->name }}">@endif
            {!! $kick($s) !!}
            @if ($s['heading'] !== '')<h1>{{ $s['heading'] }}</h1>@endif
            @if ($s['text'] !== '')<div class="lead">{!! $para($s['text']) !!}</div>@endif
            @if ($s['buttons'])<div class="btns">@foreach ($s['buttons'] as $bi => $b)@if ($u = $go($b))<a class="btn{{ $bi ? ' line' : '' }}" href="{{ $u }}">{{ SB::label($r, $b) }}</a>@endif @endforeach</div>@endif
          </div>
          @if ($hs === 'split' && $hp)<div class="pic"><img src="{{ $hp }}" alt="" fetchpriority="high"></div>@endif
        </div>
        @if ($hs === 'centred' && $hp)<div class="wrap pic"><img src="{{ $hp }}" alt=""></div>@endif
        @if (! empty($t['arm']) && $hs === 'photo' && ($page['slug'] ?? '') === '')
          {{-- Velvet, Noir, Archway, Gallery: an arched card with the opening times and the number (Archway: a second with the address). --}}
          @php $armRows = SB::hoursRows($r); $armTel = $r->phone ? preg_replace('/[^\d+]/', '', $r->phone) : ''; @endphp
          <aside class="arm-card arm-hours"><span class="arm-orn" aria-hidden="true">❦</span>
            @if ($armRows)<b>{{ __('Opening hours') }}</b><ul>@foreach ($armRows as [$ad, $at])<li><span>{{ $ad }}</span><span>{{ $at }}</span></li>@endforeach</ul>@endif
            @if ($r->phone)<small>{{ __('Call to reserve') }}</small><a class="arm-tel" href="tel:{{ $armTel }}">{{ $r->phone }}</a>@endif
          </aside>
          @if ((int) $t['arm'] === 3)<aside class="arm-card arm-where"><span class="arm-orn" aria-hidden="true">❦</span><b>{{ __('Find us') }}</b>@if ($addr)<p>{{ $addr }}</p>@endif @if ($r->phone)<a class="arm-tel" href="tel:{{ $armTel }}">{{ $r->phone }}</a>@endif @if ($r->email)<p><a href="mailto:{{ $r->email }}">{{ $r->email }}</a></p>@endif</aside>@endif
        @endif
      </section>
      @endif
      @break
    @case('about')
      @if ($photo && $s['side'] === 'bg')
      <section class="sec sec-bgpic" id="{{ $s['id'] }}" style="background-image: url('{{ $photo }}')"><div class="wrap"><div class="bgpic-box">{!! $kick($s) !!}@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif {!! $para($s['text']) !!}</div></div></section>
      @break
      @endif
      <section class="sec{{ $cls }}{{ $panels && $photo ? ' panel-row' : '' }}" id="{{ $s['id'] }}"><div class="wrap {{ $photo ? 'split ' . $s['side'] : 'prose' }}">
        <div>{!! $kick($s) !!}@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif {!! $para($s['text']) !!}</div>
        @if ($photo)<div class="pic"><img src="{{ $photo }}" alt="" loading="lazy"></div>@endif
      </div></section>
      @break
    @case('text')
      <section class="sec{{ $cls }}{{ $mark($s['heading']) ? ' has-mark' : '' }}" id="{{ $s['id'] }}">{!! $mark($s['heading']) !!}<div class="wrap prose">{!! $kick($s) !!}@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif {!! $para($s['text']) !!}</div></section>
      @break
    @case('menu')
      @php
        $dishes = \App\Models\MenuItem::where('restaurant_id', $r->id)->where('available', true)->where('on_menu_page', true)
          ->whereHas('section.menu', fn ($q) => $q->where('visible', true)->where('kind', '!=', 'products'))
          ->orderByRaw('photo is null')->orderBy('sort')->limit($s['count'])->get();
      @endphp
      @php $sides = array_slice($s['photos'] ?? [], 0, 2); @endphp
      <section class="sec{{ $cls }}{{ $mark($s['heading']) ? ' has-mark' : '' }}" id="{{ $s['id'] }}">{!! $mark($s['heading']) !!}<div class="wrap{{ $sides ? ' menu-sides' : '' }}">
        @if ($sides)<img src="{{ SB::photoUrl($sides[0]) }}" alt="" loading="lazy"><div>@endif
        <div class="sec-head" @if ($sides) style="text-align:center;margin:0 auto 20px" @endif>{!! $kick($s) !!}@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif @if ($s['text'] !== '')<p>{{ $s['text'] }}</p>@endif</div>
        @if ($dishes->isNotEmpty())
          <div class="dishes">@foreach ($dishes as $d)<div class="dish"><b>{{ $d->name }}</b>@if ($d->price())<em>{{ $d->price() }}</em>@endif @if ($d->description)<span>{{ \Illuminate\Support\Str::limit($d->description, 140) }}</span>@endif</div>@endforeach</div>
        @elseif ($preview)<div class="empty-sec">{{ __('Dishes from your visible menus show here.') }}</div>@endif
        <div class="btns"><a class="btn" href="{{ $go('menu') }}">{{ __('See the full menu') }}</a></div>
        @if ($sides)</div>@if (isset($sides[1]))<img src="{{ SB::photoUrl($sides[1]) }}" alt="" loading="lazy">@endif @endif
      </div></section>
      @break
    @case('gallery')
      @php $pics = array_map(fn ($p) => SB::photoUrl($p), $s['photos']); @endphp
      <section class="sec{{ $cls }}{{ ($s['layout'] ?? '') === 'strip' && $s['heading'] === '' ? ' full' : '' }}" id="{{ $s['id'] }}"><div class="wrap">
        @if ($s['heading'] !== '' || ($s['kicker'] ?? '') !== '')<div class="sec-head">{!! $kick($s) !!}@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif</div>@endif
        @if ($pics)<div class="{{ $panels || ($s['layout'] ?? '') === 'strip' ? 'strip' : 'gallery' }}" data-lb>@foreach ($pics as $u)<img src="{{ $u }}" alt="" loading="lazy">@endforeach</div>
        @elseif ($preview)<div class="empty-sec">{{ __('Choose photos for your gallery.') }}</div>@endif
      </div></section>
      @break
    @case('hours')
      @php $rows = collect(preg_split('/\r?\n/', $s['lines']))->map(fn ($l) => trim($l))->filter()->map(fn ($l) => str_contains($l, ':') && preg_match('/^([^:]{1,40}):\s*(.+)$/u', $l, $m) ? [$m[1], $m[2]] : [$l, '']); @endphp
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
        @if (($s['photo'] ?? '') !== '')<img class="contact-pic" src="{{ SB::photoUrl($s['photo']) }}" alt="" loading="lazy">
        @elseif ($s['map'] && ($ll = SB::coords($r)))
          <div class="smap" data-lat="{{ $ll[0] }}" data-lng="{{ $ll[1] }}" style="--brand: {{ $accent }}" role="img" aria-label="{{ __('Map showing where we are') }}"></div>@php $needMap = true; @endphp
        @endif
      </div></section>
      @break
    @case('form')
      @php $fake = $demo || $preview; @endphp
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap">
        <div class="sec-head">{!! $kick($s) !!}@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif @if ($s['text'] !== '')<p>{{ $s['text'] }}</p>@endif</div>
        <div id="message">
          @if (request('sent') === '1')<p class="mform-ok" role="status">{{ __('Thank you. Your message has been sent, and we’ll reply by email.') }}</p>
          @else
          <form class="mform" method="post" action="{{ $fake ? '#' : SB::pageUrl($r, $page['slug'], $onHost) . '#message' }}" @if ($fake) onsubmit="event.preventDefault();this.querySelector('.mform-demo').hidden=false" @endif>
            @unless ($fake)@csrf @endunless
            @if ($errors->any())<p class="mform-err" role="alert">{{ $errors->first() }}</p>@endif
            <div class="mform-row">
              <label><span>{{ __('Your name') }}</span><input name="name" required maxlength="120" autocomplete="name" value="{{ old('name') }}"></label>
              <label><span>{{ __('Email') }}</span><input name="email" type="email" required maxlength="190" autocomplete="email" value="{{ old('email') }}"></label>
            </div>
            <label><span>{{ __('Phone (optional)') }}</span><input name="phone" type="tel" maxlength="40" autocomplete="tel" value="{{ old('phone') }}"></label>
            <label><span>{{ __('Your message') }}</span><textarea name="message" rows="6" required maxlength="3000">{{ old('message') }}</textarea></label>
            <label class="hp" aria-hidden="true">{{ __('Website') }}<input name="website" tabindex="-1" autocomplete="off"></label>
            <button class="btn" type="submit">{{ __('Send message') }}</button>
            @if ($fake)<p class="mform-demo" hidden>{{ __('This is a demo, so the message wasn’t sent.') }}</p>@endif
          </form>
          @endif
        </div>
      </div></section>
      @break
    @case('bookdetails')
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap">
        <div class="sec-head">@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif</div>
        @include('site.partials.nbookdetails')
      </div></section>
      @break
    @case('property')
      @if ($singleT)
      <section class="sec{{ $cls }} sec-property" id="{{ $s['id'] }}"><div class="wrap">
        @include('site.partials.nroomview', ['rvForce' => $singleT])
      </div></section>
      @endif
      @break
    @case('rooms')
      @if ($singleT && ! empty($page['booking']))
      <section class="sec{{ $cls }} sec-property" id="{{ $s['id'] }}"><div class="wrap">
        @include('site.partials.nroomview', ['rvForce' => $singleT])
      </div></section>
      @break
      @endif
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap">
        <div class="sec-head">{!! $kick($s) !!}@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif @if ($s['text'] !== '')<p>{{ $s['text'] }}</p>@endif</div>
        @include('site.partials.nrooms', ['limit' => ! empty($page['booking']) ? null : ($s['count'] ?? 3)])
        @if (empty($page['booking']) && ($ru = $bookingUrl('stay')))<div class="btns" style="margin-top:26px"><a class="btn line" href="{{ $ru }}">{{ __('See all :v1 and prices', ['v1' => SB::unitWord($r, true)]) }}</a></div>@endif
      </div></section>
      @break
    @case('roombook')
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap">
        <div class="sec-head">@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif</div>
        @include('site.partials.nroombook')
      </div></section>
      @break
    @case('productview')
      @include('site.partials.nproductview')
      @break
    @case('roomview')
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap">
        @include('site.partials.nroomview')
      </div></section>
      @break
    @case('roomcheckout')
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap">
        <div class="sec-head">@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif</div>
        @include('site.partials.nroomcheckout')
      </div></section>
      @break
    @case('spa')
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap">
        <div class="sec-head">{!! $kick($s) !!}@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif @if ($s['text'] !== '')<p>{{ $s['text'] }}</p>@endif</div>
        @include('site.partials.nspa', ['limit' => ! empty($page['booking']) ? null : ($s['count'] ?? 8)])
      </div></section>
      @break
    @case('ordercats')
      @include('site.partials.nordercats')
      @break
    @case('dishes')
      <section class="sec{{ $cls }} dsh-sec" id="{{ $s['id'] }}"><div class="wrap">
        @if ($s['heading'] !== '' || $s['kicker'] !== '' || $s['text'] !== '')<div class="sec-head">{!! $kick($s) !!}@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif @if ($s['text'] !== '')<p>{{ $s['text'] }}</p>@endif</div>@endif
        @include('site.partials.ndishes', ['style' => $s['style'] ?? 'tabs', 'count' => $s['count'] ?? 6])
      </div></section>
      @break
    @case('spapackages')
      @if (SB::spaPackages($r)->isNotEmpty())
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap">
        <div class="sec-head">{!! $kick($s) !!}@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif @if ($s['text'] !== '')<p>{{ $s['text'] }}</p>@endif</div>
        @include('site.partials.nspapkg', ['limit' => $s['count'] ?? 3])
      </div></section>
      @elseif ($preview)
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap"><div class="empty-sec">{{ __('Add a treatment in a category called Packages: its price shows big, and each line of its description as something included.') }}</div></div></section>
      @endif
      @break
    @case('packages')
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap">
        <div class="sec-head">{!! $kick($s) !!}@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif @if ($s['text'] !== '')<p>{{ $s['text'] }}</p>@endif</div>
        @include('site.partials.npackages', ['limit' => ! empty($page['booking']) ? null : ($s['count'] ?? 3)])
      </div></section>
      @break
    @case('packageview')
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap">
        @include('site.partials.npackageview')
      </div></section>
      @break
    @case('shopgrid')
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap">
        <div class="sec-head">{!! $kick($s) !!}@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif @if ($s['text'] !== '')<p>{{ $s['text'] }}</p>@endif</div>
        @include('site.partials.nshop')
      </div></section>
      @break
    @case('products')
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap">
        <div class="sec-head">{!! $kick($s) !!}@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif @if ($s['text'] !== '')<p>{{ $s['text'] }}</p>@endif</div>
        @include('site.partials.nproducts', ['limit' => $s['count'] ?? 8])
      </div></section>
      @break
    @case('account')
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap">
        <div class="sec-head">@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif</div>
        @include('site.partials.naccount')
      </div></section>
      @break
    @case('spacheckout')
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap">
        <div class="sec-head">@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif</div>
        @include('site.partials.nspacheckout')
      </div></section>
      @break
    @case('spabook')
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap">
        <div class="sec-head">@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif</div>
        @include('site.partials.nspabook')
      </div></section>
      @break
    @case('groups')
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap">
        <div class="sec-head">{!! $kick($s) !!}@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif @if ($s['text'] !== '')<p>{{ $s['text'] }}</p>@endif</div>
        @include('site.partials.ngroups')
      </div></section>
      @break
    @case('vouchercheckout')
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap">
        <div class="sec-head">@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif</div>
        @include('site.partials.nvoucher')
      </div></section>
      @break
    @case('basketcheckout')
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap">
        <div class="sec-head">@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif</div>
        @include('site.partials.nbasket')
      </div></section>
      @break
    @case('checkout')
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap">
        <div class="sec-head">@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif</div>
        @include('site.partials.ncheckout')
      </div></section>
      @break
    @case('booking')
      @if (($s['style'] ?? 'form') === 'inline')
      <section class="{{ $photo ? 'band' : 'sec' . $cls }}" id="{{ $s['id'] }}">@if ($photo)<img src="{{ $photo }}" alt="" loading="lazy">@endif<div class="wrap">
        <div class="sec-head">{!! $kick($s) !!}@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif @if ($s['text'] !== '')<p>{{ $s['text'] }}</p>@endif</div>
        <div class="{{ $photo ? 'booking-box wide' : 'booking-inline' }}">
          @include('site.partials.nbook')
        </div>
      </div></section>
      @break
      @endif
      @if (($s['style'] ?? 'form') === 'bar')
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap">
        <form class="bookbar" method="get" action="{{ $bookingUrl('book') ?? route('public.book', $r) }}" @if ($preview) onsubmit="return false" @endif>
          @if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif
          <label>{{ __('Guests') }}<select name="party">@for ($n = 1; $n <= 12; $n++)<option value="{{ $n }}" @selected($n === 2)>{{ $n }} {{ $n === 1 ? __('person') : __('people') }}</option>@endfor</select></label>
          <label>{{ __('Date') }}<input type="date" name="date" value="{{ $r->wallNow()->format('Y-m-d') }}" min="{{ $r->wallNow()->format('Y-m-d') }}"></label>
          <button class="btn">{{ __('Book a table') }}</button>
        </form>
      </div></section>
      @break
      @endif
      <section class="{{ $photo ? 'band' : 'sec' . $cls }}" id="{{ $s['id'] }}">@if ($photo)<img src="{{ $photo }}" alt="" loading="lazy">@endif<div class="wrap">
        <div class="sec-head center" style="text-align:center">{!! $kick($s) !!}@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif @if ($s['text'] !== '')<p>{{ $s['text'] }}</p>@endif</div>
        @include('site.partials.nbook')
      </div></section>
      @break
    @case('stay')
      @if (in_array($s['style'] ?? 'inline', ['inline', 'form'], true))
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap">
        <div class="sec-head">{!! $kick($s) !!}@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif @if ($s['text'] !== '')<p>{{ $s['text'] }}</p>@endif</div>
        <form class="bookbar staybar" method="get" action="{{ $bookingUrl('stay') ?? $bsUrl(route('public.stay.search', $r)) }}" @if ($preview) onsubmit="return false" @endif>
          <label>{{ __('Arriving') }}<input type="date" name="arrival" value="{{ $r->wallNow()->format('Y-m-d') }}" min="{{ $r->wallNow()->format('Y-m-d') }}"></label>
          <label>{{ __('Nights') }}<select name="nights">@for ($n = 1; $n <= 14; $n++)<option value="{{ $n }}" @selected($n === 2)>{{ $n }} {{ $n === 1 ? __('night') : __('nights') }}</option>@endfor</select></label>
          <label>{{ __('Adults') }}<select name="adults">@for ($n = 1; $n <= 10; $n++)<option value="{{ $n }}" @selected($n === 2)>{{ $n }}</option>@endfor</select></label>
          <label>{{ __('Children') }}<select name="children">@for ($n = 0; $n <= 8; $n++)<option value="{{ $n }}">{{ $n }}</option>@endfor</select></label>
          @php $sbAll = SB::has($r, 'stays') ? SB::stayTypes($r)->get() : collect(); $sbFx = $sbAll->count() > 3 && ! $preview && ($bookingUrl('stay') ?? null); @endphp
          @if ($sbFx)<button type="button" class="nr-fbar" data-fx-open><svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M7 12h10M10 18h4"/></svg>{{ __('Filters') }}</button>@endif
          <button class="btn">{{ __('Check availability') }}</button>
        </form>
      </div></section>
      @if ($sbFx)@include('site.partials.nfilters', ['fxAll' => $sbAll, 'fxF' => ['f' => [], 'k' => [], 'dogs' => false, 'bed' => 0, 'bath' => 0], 'fxBase' => [], 'fxAction' => $bookingUrl('stay'), 'fxFrom' => '#' . $s['id'] . ' .staybar'])@endif
      @break
      @endif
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
    @case('shopcats')
      @php $scShop = $r->allows('shop') ? $r->shops()->where('visible', true)->orderBy('id')->first() : null;
        $scSecs = $scShop ? app(\App\Services\Orders::class)->shop($r, $scShop)->flatMap(fn ($m) => $m->sections)->filter(fn ($x) => $x->items->isNotEmpty())->values() : collect();
        $scUrl = $bookingUrl('shop') ?? ($scShop ? $bsUrl(route('public.shop', [$r, $scShop->slug])) : null); @endphp
      @if ($scSecs->isNotEmpty() && $scUrl)
      <section class="sec shopcats-sec" id="{{ $s['id'] }}"><div class="wrap">
        @if ($s['heading'] !== '' || ($s['kicker'] ?? '') !== '')<div class="sec-head">{!! $kick($s) !!}@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif</div>@endif
        <div class="shopcats">@foreach ($scSecs->take(6) as $sc)@php $scPic = $sc->items->first(fn ($i) => $i->photo); @endphp
          <a href="{{ $scUrl }}?c={{ $sc->id }}">@if ($scPic)<img src="{{ $scPic->photoUrl() }}" alt="" loading="lazy">@else<i></i>@endif<span>{{ $sc->name }}</span></a>
        @endforeach</div>
      </div></section>
      @elseif ($preview)<section class="sec"><div class="wrap"><div class="empty-sec">{{ __('Your shop’s collections show here.') }}</div></div></section>@endif
      @break
    @case('spaces')
      @php $sps = $r->functionSpaces()->where('active', true)->get(); $enq = $go('groups'); @endphp
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap">
        <div class="sec-head">{!! $kick($s) !!}@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif @if ($s['text'] !== '')<p>{{ $s['text'] }}</p>@endif</div>
        @if ($sps->isNotEmpty())
        <div class="spaces">@foreach ($sps as $sp)@php $spFrom = collect([$sp->half_day_pence, $sp->day_pence, $sp->evening_pence])->filter()->min(); @endphp
          <article class="space">@if ($sp->photo)<img src="{{ SB::photoUrl($sp->photo) }}" alt="" loading="lazy">@endif
            <div><h3>{{ $sp->name }}</h3>@if ($sp->description)<p>{{ \Illuminate\Support\Str::limit($sp->description, 170) }}</p>@endif
              @if (array_filter((array) $sp->layouts))<ul class="sp-caps">@foreach ((array) $sp->layouts as $lk => $ln)@if ($ln)<li><b>{{ $ln }}</b><span>{{ __(\App\Models\FunctionSpace::LAYOUTS[$lk] ?? $lk) }}</span></li>@endif @endforeach</ul>@endif
              <div class="sp-foot">@if ($spFrom)<small>{{ __('Room hire from :v1', ['v1' => \App\Models\Booking::money($spFrom)]) }}</small>@endif @if ($enq)<a class="btn line" href="{{ $enq }}">{{ __('Enquire') }}</a>@endif</div>
            </div></article>@endforeach</div>
        @elseif ($preview)<div class="empty-sec">{{ __('Add your function rooms under Conferencing to show them here.') }}</div>@endif
      </div></section>
      @break
    @case('schedule')
      @php $sEv = $r->events()->where('published', true)->where('starts_at', '>', $r->wallNow())->orderBy('starts_at')->limit(60)->get()->groupBy(fn ($e) => $e->starts_at->format('Y-m-d'))->take(6); @endphp
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap">
        <div class="sec-head">{!! $kick($s) !!}@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif @if ($s['text'] !== '')<p>{{ $s['text'] }}</p>@endif</div>
        @if ($sEv->isNotEmpty())
        <div class="sched" data-sched>
          <div class="sched-tabs" role="tablist">@foreach ($sEv as $sd => $sl)<button type="button" role="tab" data-d="{{ $sd }}" @class(['on' => $loop->first])>{{ \Carbon\CarbonImmutable::parse($sd)->translatedFormat('D j M') }}</button>@endforeach</div>
          @foreach ($sEv as $sd => $sl)<div class="sched-day" data-day="{{ $sd }}" @if (! $loop->first) hidden @endif>@foreach ($sl as $ev)
            <a class="sched-row" href="{{ route('public.event', [$r, $ev]) }}"><time>{{ $ev->starts_at->format('H:i') }}–{{ $ev->ends_at->format('H:i') }}</time><b>{{ $ev->title }}</b><span>{{ $ev->price_pence ? \App\Models\Booking::money($ev->price_pence) : __('Free') }}</span><em>{{ $ev->left() > 0 ? __('Book') : __('Sold out') }}</em></a>
          @endforeach</div>@endforeach
        </div>
        @else<p class="lead">{{ __('Nothing on just now. Check back soon.') }}</p>@endif
      </div></section>
      @break
    @case('countdown')
      @php $nx = $r->events()->where('published', true)->where('starts_at', '>', $r->wallNow())->orderBy('starts_at')->first(); $cdp = $photo ?: ($nx && $nx->photo ? SB::photoUrl($nx->photo) : $fallbackPhoto); @endphp
      @if ($nx)
      <section class="band cdown" id="{{ $s['id'] }}">@if ($cdp)<img src="{{ $cdp }}" alt="" loading="lazy">@endif<div class="wrap cd-row">
        <div>{!! $kick($s) !!}<h2>{{ $nx->title }}</h2><p>{{ $nx->starts_at->translatedFormat('l j F · H:i') }}</p><a class="btn" href="{{ route('public.event', [$r, $nx]) }}">{{ __('Get tickets') }}</a></div>
        <div class="cd" data-cd="{{ $nx->starts_at->format('Y-m-d\TH:i:s') }}">@foreach (['d' => __('Days'), 'h' => __('Hours'), 'm' => __('Minutes'), 's' => __('Seconds')] as $cu => $cl)<span><b data-u="{{ $cu }}">00</b><small>{{ $cl }}</small></span>@endforeach</div>
      </div></section>
      @elseif ($preview)<section class="sec"><div class="wrap"><div class="empty-sec">{{ __('The countdown shows when you have an event coming up.') }}</div></div></section>@endif
      @break
    @case('tickets')
      @php $tEv = $r->events()->where('published', true)->where('starts_at', '>', $r->wallNow())->orderBy('starts_at')->limit(4)->get(); @endphp
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap">
        <div class="sec-head">{!! $kick($s) !!}@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif @if ($s['text'] !== '')<p>{{ $s['text'] }}</p>@endif</div>
        @if ($tEv->isNotEmpty())
        <div @class(['tickets', 'with-pic' => $photo])><div class="tk-grid">@foreach ($tEv as $ev)
          <div class="tk"><b class="tk-price">{{ $ev->price_pence ? \App\Models\Booking::money($ev->price_pence) : __('Free') }}</b><h3>{{ $ev->title }}</h3>
            <ul><li>{{ $ev->starts_at->translatedFormat('D j M Y') }}</li><li>{{ $ev->starts_at->format('H:i') }}–{{ $ev->ends_at->format('H:i') }}</li><li>{{ $ev->left() > 0 ? __(':v1 places left', ['v1' => $ev->left()]) : __('Sold out') }}</li></ul>
            <a class="tk-go" href="{{ route('public.event', [$r, $ev]) }}">{{ __('Book tickets') }}</a></div>
        @endforeach</div>@if ($photo)<img src="{{ $photo }}" alt="" loading="lazy">@endif</div>
        @else<p class="lead">{{ __('Nothing on just now. Check back soon.') }}</p>@endif
      </div></section>
      @break
    @case('vouchers')
      @if (in_array($s['style'] ?? 'row', ['row', 'embed'], true) && ($vu = SB::target($r, 'vouchers')))
      @php $vu = $bookingUrl('vouchers') ?? $bsUrl($vu); $vAll = ($s['style'] ?? 'row') === 'embed'; @endphp
      @php $vAmounts = $r->voucherAmounts(); $vExp = $r->voucherExperiences(); @endphp
      @php $vVid = SB::sectionVideo($r, $s, ! empty($page['booking'])); @endphp
      <section class="sec{{ $cls }}{{ $vVid ? ' vidbg' : '' }}" id="{{ $s['id'] }}">
        @if ($vVid)@include('site.partials.nvideo', ['film' => $vVid])@endif
        <div class="wrap vrow">
        <div>{!! $kick($s) !!}@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif @if ($s['text'] !== ''){!! $para($s['text']) !!}@endif</div>
        <div class="vchips">
          @foreach (array_slice($vExp, 0, $vAll ? 30 : 3) as $vi => [$vt, $vp])<a class="vchip" href="{{ $vu }}?choice=e{{ $vi }}"><b>{{ $vt }}</b><span>{{ \App\Models\Booking::money($vp) }}</span></a>@endforeach
          @foreach (array_slice($vAmounts, 0, $vAll ? 30 : 5) as $vp)<a class="vchip" href="{{ $vu }}?choice={{ $vp }}"><b>{{ \App\Models\Booking::money($vp) }}</b><span>{{ __('to spend') }}</span></a>@endforeach
          @if ($r->setting('voucher_custom'))<a class="vchip" href="{{ $vu }}?choice=custom"><b>{{ __('Your amount') }}</b><span>{{ __('you choose') }}</span></a>@endif
          @if (! $vExp && ! $vAmounts && ! $r->setting('voucher_custom'))<a class="btn" href="{{ $vu }}">{{ __('Buy a gift voucher') }}</a>@endif
        </div>
      </div></section>

      @break
      @endif
    @case('order')
      @if (($s['style'] ?? 'inline') === 'inline' && SB::target($r, 'order'))
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap">
        <div class="sec-head">{!! $kick($s) !!}@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif @if ($s['text'] !== '')<p>{{ $s['text'] }}</p>@endif</div>
        @include('site.partials.norder')
      </div></section>
      @break
      @endif
      @php $u = SB::target($r, $s['type']); @endphp
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap cols" style="align-items:center">
        <div>@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif @if ($s['text'] !== ''){!! $para($s['text']) !!}@endif</div>
        <div>@if ($u)<a class="btn" href="{{ $u }}">{{ $s['type'] === 'order' ? __('Order online') : __('Buy a gift voucher') }}</a>@endif</div>
      </div></section>
      @break
    @case('fullmenu')
      @php
        $fmMenus = $r->menus()->where('visible', true)->where('kind', '!=', 'products')->with('sections.items')->get()
          ->each(fn ($m) => $m->sections->each(fn ($sx) => $sx->setRelation('items', $sx->items->filter(fn ($i) => $i->on_menu_page)->values())))
          ->filter(fn ($m) => $m->sections->sum(fn ($sx) => $sx->items->count()) > 0)->values();
      @endphp
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap" data-fm>
        <div class="sec-head">{!! $kick($s) !!}@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif @if ($s['text'] !== '')<p>{{ $s['text'] }}</p>@endif</div>
        @if ($fmMenus->count() > 1)<div class="fm-tabs" role="tablist">@foreach ($fmMenus as $fmi => $m)<button type="button" role="tab" @class(['on' => ! $fmi]) aria-selected="{{ $fmi ? 'false' : 'true' }}">{{ $m->name }}</button>@endforeach</div>@endif
        @forelse ($fmMenus as $fmi => $m)
          <div class="fm-menu" @if ($fmi) hidden @endif>
            @if ($m->note)<p class="fm-note">{{ $m->note }}</p>@endif
            @foreach ($m->sections as $sx)
              @continue($sx->items->isEmpty())
              <div class="fm-sec">
                <h3>{{ $sx->name }}</h3>
                @if ($sx->note)<p class="fm-note">{{ $sx->note }}</p>@endif
                <div class="fm-grid">
                  @foreach ($sx->items as $it)
                    <article @class(['fm-item', 'soldout' => ! $it->available])>
                      <div>
                        <div class="fm-top"><b>{{ $it->name }}</b><em>{{ $m->is_set ? ($it->price_pence ? '+' . $it->price() : '') : $it->shownPrice($r) }}</em></div>
                        @if ($it->dietary)<div class="fm-tags">@foreach ($it->dietary as $dk)<span title="{{ \App\Models\MenuItem::DIETARY[$dk][1] ?? $dk }}">{{ \App\Models\MenuItem::DIETARY[$dk][0] ?? $dk }}</span>@endforeach</div>@endif
                        @if ($it->description)<p>{{ $it->description }}</p>@endif
                        @unless ($it->available)<small class="fm-out">{{ __('Sold out today') }}</small>@endunless
                        <details class="fm-all"><summary>{{ __('Allergens') }}</summary><span>{{ $it->allergens ? __('Contains') . ' ' . collect($it->allergens)->map(fn ($a) => strtolower(\App\Models\MenuItem::ALLERGENS[$a] ?? $a))->implode(', ') . '.' : __('None of the 14 major allergens listed.') }}</span></details>
                      </div>
                      @if ($it->photoUrl())<img src="{{ $it->photoUrl() }}" alt="" loading="lazy">@endif
                    </article>
                  @endforeach
                </div>
              </div>
            @endforeach
          </div>
        @empty
          @if ($preview)<div class="empty-sec">{{ __('Your visible menus show here in full.') }}</div>@endif
        @endforelse
        @if ($fmMenus->isNotEmpty())<p class="fm-note" style="margin-top:22px">{{ $r->setting('allergy_statement') ?: __('Please tell us about any allergies before you order.') }}</p>@endif
      </div></section>
      @break
    @case('timetable')
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap timetable">
        <div>@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif {!! $para($s['text']) !!}</div>
        <div class="tt-items">@foreach ($s['items'] as $it)<div><b>{{ $it['title'] }}</b><span>{{ $it['text'] }}</span></div>@endforeach</div>
      </div></section>
      @break
    @case('pair')
      @if ($s['photos'])<section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap pair">@foreach ($s['photos'] as $pp)<img src="{{ SB::photoUrl($pp) }}" alt="" loading="lazy">@endforeach</div></section>
      @elseif ($preview)<section class="sec" id="{{ $s['id'] }}"><div class="wrap"><div class="empty-sec">{{ __('Choose two or three photos.') }}</div></div></section>@endif
      @break
    @case('sign')
      <section class="sec tight sign" id="{{ $s['id'] }}"><div class="wrap">{!! $kick($s) !!}@if ($photo)<img src="{{ $photo }}" alt="{{ $s['heading'] }}">@elseif ($s['heading'] !== '')<div class="sig">{{ $s['heading'] }}</div>@endif</div></section>
      @break
    @case('feature')
      @if ($photo && $s['side'] === 'bg')
      <section class="sec sec-bgpic" id="{{ $s['id'] }}" style="background-image: url('{{ $photo }}')"><div class="wrap"><div class="bgpic-box">{!! $kick($s) !!}@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif {!! $para($s['text']) !!}
        @if ($s['label'] !== '' && $s['link'] !== '')<div class="btns"><a class="btn" href="{{ $btnHref($s['link']) }}">{{ $s['label'] }}</a></div>@endif</div></div></section>
      @break
      @endif
      <section class="sec feature" id="{{ $s['id'] }}"><div class="wrap {{ $photo ? 'split ' . $s['side'] : 'prose' }}">
        <div>{!! $kick($s) !!}@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif {!! $para($s['text']) !!}
          @if ($s['label'] !== '' && $s['link'] !== '')<div class="btns"><a class="btn" href="{{ $btnHref($s['link']) }}" @if ($preview && str_starts_with($s['link'], '/')) data-page="{{ ltrim($s['link'], '/') }}" @endif>{{ $s['label'] }}</a></div>@endif</div>
        @if ($photo)<div class="pic"><img src="{{ $photo }}" alt="" loading="lazy"></div>@endif
      </div></section>
      @break
    @case('tiles')
      @if ($s['items'] && ($tStay = $bookingUrl('stay')))
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap">
        @if ($s['heading'] !== '' || $s['kicker'] !== '')<div class="sec-head">{!! $kick($s) !!}@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif</div>@endif
        <div class="ptiles">@foreach ($s['items'] as $it)@php $tq = SB::filterQuery($it['filter'] ?? ''); @endphp<a href="{{ $tStay }}{{ $tq ? '?' . http_build_query($tq) : '' }}">@if ($it['photo'])<img src="{{ SB::photoUrl($it['photo']) }}" alt="" loading="lazy">@endif<span>{{ $it['title'] }}</span></a>@endforeach</div>
      </div></section>
      @endif
      @break
    @case('availability')
      @php
        // Days the venue is taken: every live wedding or event, from its date to its last day.
        $avStart = $r->wallNow()->startOfMonth();
        $avEnd = $avStart->addMonths(36);
        $avTaken = [];
        foreach (\App\Models\FunctionBooking::where('restaurant_id', $r->id)->whereIn('status', ['provisional', 'confirmed'])->where('date', '<=', $avEnd->format('Y-m-d'))
            ->where(fn ($q) => $q->where('date', '>=', $avStart->format('Y-m-d'))->orWhere('date_to', '>=', $avStart->format('Y-m-d')))->get(['date', 'date_to']) as $fb) {
            for ($d = $fb->date; $d <= ($fb->date_to ?? $fb->date); $d = $d->addDay()) { $avTaken[$d->format('Y-m-d')] = true; }
        }
        $avToday = $r->wallNow()->format('Y-m-d');
      @endphp
      <section class="sec{{ $cls }} avail-sec" id="{{ $s['id'] }}"><div class="wrap">
        @if ($s['heading'] !== '' || $s['kicker'] !== '' || $s['text'] !== '')<div class="sec-head">{!! $kick($s) !!}@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif @if ($s['text'] !== '')<p>{{ $s['text'] }}</p>@endif</div>@endif
        <div class="avail" data-avail>
          <div class="avail-nav"><button type="button" data-availgo="-1" aria-label="{{ __('Earlier months') }}">‹</button><button type="button" data-availgo="1" aria-label="{{ __('Later months') }}">›</button></div>
          <div class="avail-months">
            @for ($mi = 0; $mi < 36; $mi++)
              @php $mo = $avStart->addMonths($mi); $lead = ((int) $mo->format('N')) - 1; @endphp
              <div class="avail-m" data-availm="{{ $mi }}" @if ($mi > 2) hidden @endif>
                <b>{{ $mo->translatedFormat('F Y') }}</b>
                <div class="avail-g">
                  @foreach (['Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa', 'Su'] as $dn)<i>{{ __($dn) }}</i>@endforeach
                  @for ($k = 0; $k < $lead; $k++)<span></span>@endfor
                  @for ($dd = 1; $dd <= (int) $mo->format('t'); $dd++)
                    @php $ds = $mo->format('Y-m-') . str_pad((string) $dd, 2, '0', STR_PAD_LEFT); $st = $ds < $avToday ? 'past' : (isset($avTaken[$ds]) ? 'taken' : 'free'); @endphp
                    <span class="av-{{ $st }}" title="{{ $st === 'taken' ? __('Booked') : ($st === 'free' ? __('Available') : '') }}">{{ $dd }}</span>
                  @endfor
                </div>
              </div>
            @endfor
          </div>
          <p class="avail-key"><span class="av-free">1</span> {{ __('Available') }} <span class="av-taken">1</span> {{ __('Booked') }}</p>
        </div>
      </div></section>
      @break
    @case('collections')
      @php $cStay = $bookingUrl('stay'); $cItems = collect($s['items'])->filter(fn ($it) => $it['photo'] || $it['title'] !== '')->values(); @endphp
      @if ($cItems->isNotEmpty() && $cStay)
      <section class="sec{{ $cls }} colls" id="{{ $s['id'] }}"><div class="wrap colls-in">
        <div class="colls-head">@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif<i></i>@if ($s['text'] !== '')<p>{{ $s['text'] }}</p>@endif
          <div class="colls-nav" data-collsnav><button type="button" data-collsgo="-1" aria-label="{{ __('Previous') }}">←</button><button type="button" data-collsgo="1" aria-label="{{ __('Next') }}">→</button></div></div>
        <div class="colls-side">
          <div class="colls-track" data-colls>
            @foreach ($cItems as $it)
              @php $cq = SB::filterQuery($it['filter'] ?? ''); $cHref = $cStay . ($cq ? '?' . http_build_query($cq) : ''); $cN = ($it['filter'] ?? '') !== '' ? SB::filterCount($r, $it['filter']) : 0; @endphp
              <a class="coll" href="{{ $cHref }}"><span class="coll-pic">@if ($it['photo'])<img src="{{ SB::photoUrl($it['photo']) }}" alt="" loading="lazy">@endif</span><b>{{ $it['title'] }}@if ($cN) <em>/ {{ $cN }}</em>@endif</b><small>{{ __('View collection') }}</small></a>
            @endforeach
          </div>
          <div class="colls-bar" aria-hidden="true"><span data-collsbar></span></div>
        </div>
      </div></section>
      @endif
      @break
    @case('destinations')
      @php $dAll = SB::destinations($r, $site); @endphp
      @if ($dAll && $bookingUrl('stay'))
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap">
        @if ($s['heading'] !== '' || $s['kicker'] !== '')<div class="sec-head">{!! $kick($s) !!}@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif</div>@endif
        @include('site.partials.ndest', ['dest' => $dAll, 'destId' => $s['id']])
      </div></section>
      @endif
      @break
    @case('faq')
      @if ($s['items'])
      <section class="sec{{ $cls }} faq-sec" id="{{ $s['id'] }}"><div class="wrap">
        @if ($s['heading'] !== '' || $s['kicker'] !== '' || $s['text'] !== '')<div class="sec-head">{!! $kick($s) !!}@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif @if ($s['text'] !== '')<p>{{ $s['text'] }}</p>@endif</div>@endif
        <div class="faq">@foreach ($s['items'] as $it)<details><summary>{{ $it['title'] }}</summary><div>{!! $para($it['text'] ?? '') !!}</div></details>@endforeach</div>
      </div></section>
      <script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => collect($s['items'])->map(fn ($it) => ['@type' => 'Question', 'name' => $it['title'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $it['text'] ?? '']])->values()], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
      @endif
      @break
    @case('newsletter')
      @php $nlPost = $preview ? '#' : ($demo ? route('site.template.post', [$demo, 'account']) : (($nlAcc = $bookingUrl('account')) ? $nlAcc : null)); @endphp
      @if ($nlPost)
      <section class="sec{{ $cls }} nl-sec" id="{{ $s['id'] }}"><div class="wrap">
        <div class="nl">
          <div>{!! $kick($s) !!}@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif @if ($s['text'] !== '')<p>{{ $s['text'] }}</p>@endif</div>
          <form method="post" action="{{ $nlPost }}" @if ($preview) onsubmit="return false" @endif>@csrf<input type="hidden" name="acc" value="newsletter"><input type="hidden" name="back" value="{{ url()->current() }}#{{ $s['id'] }}">
            <label class="sr-only" for="nl-{{ $s['id'] }}">{{ __('Your email') }}</label><input id="nl-{{ $s['id'] }}" type="email" name="email" required maxlength="190" placeholder="{{ __('Your email') }}" autocomplete="email">
            <button class="btn" type="submit">{{ __('Sign up') }}</button>
            @if (session('nl_ok'))<p class="nl-ok" role="status">{{ session('nl_ok') }}</p>@endif
            <small>{{ __('Now and then: offers, late deals and news. Unsubscribe any time.') }}</small>
          </form>
        </div>
      </div></section>
      @endif
      @break
    @case('icons')
      <section class="sec{{ $cls }} icons-sec" id="{{ $s['id'] }}"><div class="wrap">
        @if ($s['heading'] !== '' || $s['kicker'] !== '' || $s['text'] !== '')<div class="sec-head">{!! $kick($s) !!}@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif @if ($s['text'] !== '')<p>{{ $s['text'] }}</p>@endif</div>@endif
        @if ($s['items'])<div class="icons-row">@foreach ($s['items'] as $it)<div>{!! SB::icon($it['icon'] ?: 'star', 64) !!}<b>{{ $it['title'] }}</b></div>@endforeach</div>@endif
      </div></section>
      @break
    @case('features')
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap">
        @if ($s['heading'] !== '' || $s['kicker'] !== '')<div class="sec-head">{!! $kick($s) !!}@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif</div>@endif
        <div @class(['feats', 'has-icons' => collect($s['items'])->contains(fn ($x) => ($x['icon'] ?? '') !== '')])>@foreach ($s['items'] as $it)<div>@if (($it['icon'] ?? '') !== ''){!! SB::icon($it['icon'], 72) !!}@elseif ($it['photo'])<img src="{{ SB::photoUrl($it['photo']) }}" alt="" loading="lazy">@endif<b>{{ $it['title'] }}</b>@if ($it['text'] !== '')<p>{{ $it['text'] }}</p>@endif</div>@endforeach</div>
      </div></section>
      @break
    @case('tabs')
      @if ($s['items'])
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap">
        @if ($s['heading'] !== '')<div class="sec-head"><h2>{{ $s['heading'] }}</h2></div>@endif
        <div class="tabs" data-tabs>
          <div class="tabs-list" role="tablist">@foreach ($s['items'] as $ti => $it)<button type="button" role="tab" @class(['on' => ! $ti]) aria-selected="{{ $ti ? 'false' : 'true' }}">{{ $it['title'] }}</button>@endforeach</div>
          <div>@foreach ($s['items'] as $ti => $it)<div @class(['tab', 'on' => ! $ti]) role="tabpanel"><div><h3>{{ $it['title'] }}</h3>{!! $para($it['text']) !!}</div>@if ($it['photo'])<img src="{{ SB::photoUrl($it['photo']) }}" alt="" loading="lazy">@endif</div>@endforeach</div>
        </div>
      </div></section>
      @endif
      @break
    @case('cards')
      <section class="sec{{ $cls }}" id="{{ $s['id'] }}"><div class="wrap">
        <div class="sec-head">{!! $kick($s) !!}@if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif @if ($s['text'] !== '')<p>{{ $s['text'] }}</p>@endif</div>
        @if (($s['style'] ?? '') === 'promos')
        <div class="promos">@foreach ($s['items'] as $it)@php $ih = $it['link'] !== '' ? $btnHref($it['link']) : null; @endphp<{{ $ih ? 'a' : 'div' }} class="promo" @if ($ih) href="{{ $ih }}" @endif>@if ($it['photo'])<img src="{{ SB::photoUrl($it['photo']) }}" alt="" loading="lazy">@endif<span><b>{{ $it['title'] }}</b>@if ($it['text'] !== '')<small>{{ $it['text'] }}</small>@endif @if ($ih)<i>{{ __('Order now') }}</i>@endif</span></{{ $ih ? 'a' : 'div' }}>@endforeach</div>
        @elseif (($s['style'] ?? '') === 'prices')
        <div class="pcards">@foreach ($s['items'] as $pi => $it)@php $pl = collect(preg_split('/\r?\n/', $it['text']))->map(fn ($l) => trim($l))->filter()->values(); $ih = $it['link'] !== '' ? $btnHref($it['link']) : null; @endphp
          <div @class(['pcard', 'mid' => $pi === 1 && count($s['items']) === 3])><b>{{ $it['title'] }}</b>@if ($pl->isNotEmpty())<em>{{ $pl->first() }}</em>@endif
            @if ($pl->count() > 1)<ul>@foreach ($pl->slice(1) as $pli)<li>{{ $pli }}</li>@endforeach</ul>@endif
            @if ($ih)<a class="btn" href="{{ $ih }}">{{ __('Book now') }}</a>@endif</div>
        @endforeach</div>
        @else
        <div class="cards">@foreach ($s['items'] as $it)@php $ih = $it['link'] !== '' ? $btnHref($it['link']) : null; @endphp<{{ $ih ? 'a' : 'div' }} class="cardx" @if ($ih) href="{{ $ih }}" @endif>@if ($it['photo'])<img src="{{ SB::photoUrl($it['photo']) }}" alt="" loading="lazy">@endif<b>{{ $it['title'] }}</b>@if ($it['text'] !== '')<p>{{ $it['text'] }}</p>@endif</{{ $ih ? 'a' : 'div' }}>@endforeach</div>
        @endif
      </div></section>
      @break
    @case('quotes')
      @if ($s['items'] && ($s['style'] ?? 'rotate') === 'cards')
      <section class="qcards{{ $photo ? '' : ' nophoto' }}" id="{{ $s['id'] }}">@if ($photo)<img src="{{ $photo }}" alt="" loading="lazy">@endif
        <div class="qwrap">@if ($s['heading'] !== '')<h2 style="grid-column:1/-1;margin:0">{{ $s['heading'] }}</h2>@endif @foreach ($s['items'] as $it)<div class="qc">@if ($it['photo'])<img src="{{ SB::photoUrl($it['photo']) }}" alt="" loading="lazy">@endif<i>&rdquo;</i><p>{{ $it['text'] }}</p>@if ($it['title'] !== '')<b>{{ $it['title'] }}</b>@endif</div>@endforeach</div>
      </section>
      @elseif ($s['items'])
      <section class="band quotes" id="{{ $s['id'] }}">@if ($photo)<img src="{{ $photo }}" alt="" loading="lazy">@endif<div class="wrap" data-rotate>
        @if ($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif
        @foreach ($s['items'] as $qi => $it)<div @class(['q', 'on' => ! $qi])>@if ($it['photo'])<img src="{{ SB::photoUrl($it['photo']) }}" alt="" loading="lazy">@endif<p>{{ $it['text'] }}</p>@if ($it['title'] !== '')<b>{{ $it['title'] }}</b>@endif</div>@endforeach
        @if (count($s['items']) > 1)<div class="dots">@foreach ($s['items'] as $qi => $it)<button type="button" @class(['on' => ! $qi]) aria-label="{{ $qi + 1 }}"></button>@endforeach</div>@endif
      </div></section>
      @endif
      @break
    @case('cta')
      @php $cVid = SB::sectionVideo($r, $s, ! empty($page['booking'])); @endphp
      <section class="sec banner{{ $photo || $cVid ? ' photo' : '' }}{{ $cVid ? ' vidbg' : '' }}" id="{{ $s['id'] }}">@if ($cVid)@include('site.partials.nvideo', ['film' => ['video' => $cVid['video'], 'poster' => $cVid['poster'] ?? $photo]])@elseif ($photo)<img src="{{ $photo }}" alt="" loading="lazy">@endif<div class="wrap">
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
@unless ($embed)
@if (($t['footer'] ?? '') === 'dark')
<footer class="sf dark">
  <div class="wrap">
    <b>{{ $r->name }}</b>
    @if ($r->phone)<span>{{ __('Telephone') }}: <a href="tel:{{ preg_replace('/[^\d+]/', '', $r->phone) }}">{{ $r->phone }}</a></span>@endif
    @if ($addr)<span>{{ __('Address') }}: {{ $addr }}</span>@endif
    @if ($r->email)<span>{{ __('Email') }}: <a href="mailto:{{ $r->email }}">{{ $r->email }}</a></span>@endif
    @if ($site['footer'] !== '')<p>{{ $site['footer'] }}</p>@endif
    <div>@foreach (['instagram' => 'Instagram', 'facebook' => 'Facebook', 'tiktok' => 'TikTok'] as $sk => $sl)@if (! empty($site['social'][$sk]))<a href="{{ $site['social'][$sk] }}" target="_blank" rel="noopener">{{ $sl }}</a>@endif @endforeach</div>
    @if (in_array($site['template'] ?? '', ['cottage', 'home'], true) && ! $singleT && SB::has($r, 'stays') && ($fsu = $bookingUrl('stay')))
      <div class="sf-places"><b>{{ __('Places to stay') }}</b><a href="{{ $fsu }}?deals=1">{{ __('Late deals') }}</a>@if (collect($site['pages'])->contains(fn ($p) => $p['slug'] === 'journal'))<a href="{{ $btnHref('/journal') }}">{{ __('Journal') }}</a>@endif<a href="{{ route('owner.login', $r) }}" rel="nofollow">{{ __('Owner login') }}</a></div>
    @endif
    <div class="sf-base"><span>© {{ now()->year }} {{ $r->name }} · @if ($r->privacyUrl())<a href="{{ $r->privacyUrl() }}">{{ __('Privacy') }}</a> · @endif<a href="{{ config('booksuite.site_url') }}" rel="nofollow">{{ __('Website by BookSuite') }}</a></span></div>
  </div>
</footer>
@else
<footer class="sf">
  <div class="wrap">
    <div><b>{{ $r->name }}</b>@if ($site['footer'] !== '')<p>{{ $site['footer'] }}</p>@endif @if ($addr)<span>{{ $addr }}</span>@endif</div>
    <div>@foreach ($navPages as $np)<a href="{{ $pageHref($np) }}" @if ($preview && empty($np['link'])) data-page="{{ $np['slug'] }}" @endif>{{ $np['title'] }}</a>@endforeach</div>
    <div>
      @if ($r->phone)<a href="tel:{{ preg_replace('/[^\d+]/', '', $r->phone) }}">{{ $r->phone }}</a>@endif
      @if ($r->email)<a href="mailto:{{ $r->email }}">{{ $r->email }}</a>@endif
      @foreach (['instagram' => 'Instagram', 'facebook' => 'Facebook', 'tiktok' => 'TikTok'] as $sk => $sl)@if (! empty($site['social'][$sk]))<a href="{{ $site['social'][$sk] }}" target="_blank" rel="noopener">{{ $sl }}</a>@endif @endforeach
    </div>
    @php
      // Wellness: opening hours in the footer, from the opening times, or else the hours appointments can be booked.
      $fHours = ($site['template'] ?? '') === 'wellness' ? trim(SB::hoursLines($r)) : '';
      if (($site['template'] ?? '') === 'wellness' && $fHours === '' && ($fArea = \App\Support\Leisure::enabled($r))) { [$fOpen, $fClose] = \App\Support\Leisure::hours($r, $fArea[0]); $fHours = __('Every day') . ': ' . $fOpen . '–' . $fClose; }
    @endphp
    @if ($fHours !== '')
      <div class="sf-hours"><b>{{ __('Opening hours') }}</b>@foreach (preg_split('/\r?\n/', $fHours) as $fh)<span>{{ $fh }}</span>@endforeach</div>
    @endif
    @if (in_array($site['template'] ?? '', ['cottage', 'home'], true) && ! $singleT && SB::has($r, 'stays') && ($fsu = $bookingUrl('stay')))
      <div class="sf-places"><b>{{ __('Places to stay') }}</b><a href="{{ $fsu }}?deals=1">{{ __('Late deals') }}</a>@if (collect($site['pages'])->contains(fn ($p) => $p['slug'] === 'journal'))<a href="{{ $btnHref('/journal') }}">{{ __('Journal') }}</a>@endif<a href="{{ route('owner.login', $r) }}" rel="nofollow">{{ __('Owner login') }}</a></div>
    @endif
    <div class="sf-base"><span>© {{ now()->year }} {{ $r->name }}</span><span>@if ($r->privacyUrl())<a href="{{ $r->privacyUrl() }}">{{ __('Privacy') }}</a> · @endif <a href="{{ config('booksuite.site_url') }}" rel="nofollow">{{ __('Website by BookSuite') }}</a></span></div>
  </div>
</footer>
@endif
@endunless
<script>
/* Slideshow, tabs and rotating guest words. */
// Popular collections: the bar under the cards shows how much is in view and how far along.
// The wedding date calendar: three months at a time (one on a phone), with arrows.
document.querySelectorAll('[data-avail]').forEach(function (a) {
  var ms = a.querySelectorAll('[data-availm]'), at = 0;
  var per = function () { return window.matchMedia('(max-width: 860px)').matches ? 1 : 3; };
  var show = function () { var n = per(); ms.forEach(function (m, i) { m.hidden = i < at || i >= at + n; }); a.querySelector('[data-availgo="-1"]').disabled = at <= 0; a.querySelector('[data-availgo="1"]').disabled = at + n >= ms.length; };
  a.querySelectorAll('[data-availgo]').forEach(function (b) { b.addEventListener('click', function () { var n = per(); at = Math.max(0, Math.min(ms.length - n, at + n * +b.dataset.availgo)); show(); }); });
  window.addEventListener('resize', show); show();
});
// Gallery photos open large in a pop-up, with arrows, keys and swipe to move through every gallery photo on the page.
(function () {
  var pics = [].slice.call(document.querySelectorAll('[data-lb] img')); if (!pics.length) return;
  var dlg, img, cap, at = 0;
  var show = function (i) { at = (i + pics.length) % pics.length; img.src = pics[at].currentSrc || pics[at].src; cap.textContent = (at + 1) + ' / ' + pics.length; };
  var build = function () {
    dlg = document.createElement('dialog'); dlg.className = 'lbx';
    dlg.innerHTML = '<img alt=""><button type="button" class="lbx-x" aria-label="{{ __('Close') }}">✕</button><button type="button" class="lbx-p" aria-label="{{ __('Previous') }}">‹</button><button type="button" class="lbx-n" aria-label="{{ __('Next') }}">›</button><span class="lbx-c"></span>';
    document.body.appendChild(dlg); img = dlg.querySelector('img'); cap = dlg.querySelector('.lbx-c');
    dlg.querySelector('.lbx-x').onclick = function () { dlg.close(); };
    dlg.querySelector('.lbx-p').onclick = function () { show(at - 1); };
    dlg.querySelector('.lbx-n').onclick = function () { show(at + 1); };
    dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
    dlg.addEventListener('keydown', function (e) { if (e.key === 'ArrowLeft') show(at - 1); if (e.key === 'ArrowRight') show(at + 1); });
    var x0 = null; dlg.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
    dlg.addEventListener('touchend', function (e) { if (x0 === null) return; var dx = e.changedTouches[0].clientX - x0; if (Math.abs(dx) > 40) show(at + (dx < 0 ? 1 : -1)); x0 = null; });
  };
  pics.forEach(function (p, i) { p.addEventListener('click', function () { if (!dlg) build(); show(i); dlg.showModal(); }); });
})();
// Vimeo and YouTube links play in a pop-up on the page instead of leaving the site.
(function () {
  var vid = function (h) {
    var m = /vimeo\.com\/(?:video\/)?(\d+)/.exec(h); if (m) { return 'https://player.vimeo.com/video/' + m[1] + '?autoplay=1&dnt=1'; }
    m = /(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([\w-]{6,})/.exec(h); return m ? 'https://www.youtube-nocookie.com/embed/' + m[1] + '?autoplay=1&rel=0' : null;
  };
  var dlg = null;
  document.addEventListener('click', function (e) {
    var a = e.target.closest('a[href]'); if (!a) return;
    var src = vid(a.getAttribute('href')); if (!src) return;
    e.preventDefault();
    if (!dlg) {
      dlg = document.createElement('dialog'); dlg.className = 'vpop';
      dlg.innerHTML = '<button type="button" class="vpop-x" aria-label="{{ __('Close') }}">✕</button><div class="vpop-frame"></div>';
      document.body.appendChild(dlg);
      var close = function () { dlg.querySelector('.vpop-frame').innerHTML = ''; if (dlg.open) dlg.close(); };
      dlg.querySelector('.vpop-x').addEventListener('click', close);
      dlg.addEventListener('click', function (ev) { if (ev.target === dlg) close(); });
      dlg.addEventListener('close', function () { dlg.querySelector('.vpop-frame').innerHTML = ''; });
    }
    var f = document.createElement('iframe'); f.src = src; f.allow = 'autoplay; fullscreen; picture-in-picture'; f.allowFullscreen = true; f.title = a.textContent.trim() || 'Video';
    dlg.querySelector('.vpop-frame').appendChild(f); dlg.showModal();
  });
})();
document.querySelectorAll('[data-colls]').forEach(function (t) {
  var bar = t.parentNode.querySelector('[data-collsbar]');
  function upd() { var w = t.scrollWidth || 1; bar.style.width = Math.min(100, t.clientWidth / w * 100) + '%'; bar.style.left = (t.scrollLeft / w * 100) + '%'; bar.parentNode.hidden = t.scrollWidth <= t.clientWidth + 2; }
  var nav = t.closest('.colls').querySelector('[data-collsnav]');
  var step = function () { var c = t.querySelector('.coll'); return c ? c.getBoundingClientRect().width + 24 : t.clientWidth * .8; };
  nav.querySelectorAll('[data-collsgo]').forEach(function (b) { b.addEventListener('click', function () { t.scrollBy({ left: step() * +b.dataset.collsgo, behavior: 'smooth' }); }); });
  var upd2 = function () { nav.hidden = t.scrollWidth <= t.clientWidth + 2; nav.children[0].disabled = t.scrollLeft < 4; nav.children[1].disabled = t.scrollLeft + t.clientWidth >= t.scrollWidth - 4; };
  t.addEventListener('scroll', upd2, { passive: true }); window.addEventListener('resize', upd2); upd2();
  // Drag sideways with the mouse; a real drag doesn't open the card.
  var down = false, x0 = 0, s0 = 0, moved = false;
  t.addEventListener('mousedown', function (e) { down = true; moved = false; x0 = e.pageX; s0 = t.scrollLeft; e.preventDefault(); });
  window.addEventListener('mousemove', function (e) { if (!down) return; var dx = e.pageX - x0; if (Math.abs(dx) > 5) { moved = true; t.classList.add('drag'); } t.scrollLeft = s0 - dx; });
  window.addEventListener('mouseup', function () { if (!down) return; down = false; if (moved) { t.classList.remove('drag'); var c = step(); t.scrollTo({ left: Math.round(t.scrollLeft / c) * c, behavior: 'smooth' }); } });
  t.addEventListener('click', function (e) { if (moved) { e.preventDefault(); moved = false; } }, true);
  t.addEventListener('scroll', upd, { passive: true }); window.addEventListener('resize', upd); upd();
});
(function () {
  // Event schedule: a tab for each day.
  document.querySelectorAll('[data-sched]').forEach(function (w) {
    w.querySelectorAll('.sched-tabs button').forEach(function (b) {
      b.addEventListener('click', function () {
        w.querySelectorAll('.sched-tabs button').forEach(function (x) { x.classList.toggle('on', x === b); });
        w.querySelectorAll('.sched-day').forEach(function (d) { d.hidden = d.dataset.day !== b.dataset.d; });
      });
    });
  });
  // Countdown to the next event.
  document.querySelectorAll('[data-cd]').forEach(function (c) {
    var end = new Date(c.dataset.cd).getTime();
    var tick = function () {
      var t = Math.max(0, Math.floor((end - Date.now()) / 1000));
      var v = { d: Math.floor(t / 86400), h: Math.floor(t / 3600) % 24, m: Math.floor(t / 60) % 60, s: t % 60 };
      Object.keys(v).forEach(function (k) { var e = c.querySelector('[data-u="' + k + '"]'); if (e) { e.textContent = String(v[k]).padStart(2, '0'); } });
    };
    tick(); setInterval(tick, 1000);
  });
  // Welcome photos that slide: on their own every 6 seconds, or with the arrows and dots.
  document.querySelectorAll('.hero-photo').forEach(function (h) {
    var s = h.querySelectorAll('.slide'), d = h.querySelectorAll('[data-hsd]'), i = 0, t = null; if (s.length < 2) return;
    function show(n) { s[i].classList.remove('on'); if (d[i]) d[i].classList.remove('on'); i = (n + s.length) % s.length; s[i].classList.add('on'); if (d[i]) d[i].classList.add('on'); }
    function auto() { clearInterval(t); t = setInterval(function () { show(i + 1); }, 6000); }
    h.addEventListener('click', function (e) { var a = e.target.closest('[data-hs]'), b = e.target.closest('[data-hsd]'); if (a) { show(i + +a.dataset.hs); auto(); } else if (b) { show(+b.dataset.hsd); auto(); } });
    auto();
  });
  document.querySelectorAll('[data-tabs]').forEach(function (t) { var b = t.querySelectorAll('.tabs-list button'), p = t.querySelectorAll('.tab'); b.forEach(function (x, i) { x.addEventListener('click', function () { b.forEach(function (y, j) { y.classList.toggle('on', i === j); y.setAttribute('aria-selected', i === j); p[j].classList.toggle('on', i === j); }); }); }); });
  document.querySelectorAll('[data-fm]').forEach(function (w) { var b = w.querySelectorAll('.fm-tabs button'), m = w.querySelectorAll('.fm-menu'); b.forEach(function (x, i) { x.addEventListener('click', function () { b.forEach(function (y, j) { y.classList.toggle('on', i === j); y.setAttribute('aria-selected', i === j); m[j].hidden = i !== j; }); }); }); });
  document.querySelectorAll('[data-rotate]').forEach(function (w) { var q = w.querySelectorAll('.q'), d = w.querySelectorAll('.dots button'), i = 0, go = function (n) { q[i].classList.remove('on'); if (d[i]) d[i].classList.remove('on'); i = n; q[i].classList.add('on'); if (d[i]) d[i].classList.add('on'); }; d.forEach(function (x, n) { x.addEventListener('click', function () { go(n); }); }); if (q.length > 1) setInterval(function () { go((i + 1) % q.length); }, 7000); });
})();
</script>
@include('site.partials.bsdate')
@if (SB::has($r, 'stays') && ! $preview)@include('site.partials.nfav')@endif
@if (SB::has($r, 'shop') && ! $preview)@include('site.partials.nshopfav')@endif
@if (! empty($needMap))<script src="{{ asset('assets/bsmap.js') }}?v={{ @filemtime(public_path('assets/bsmap.js')) }}"></script>
<script>document.querySelectorAll('.smap').forEach(function (el) { if (window.BSMap) { BSMap(el, [{ lat: +el.dataset.lat, lng: +el.dataset.lng }], { zoom: 15 }); } });</script>@endif
@if (! empty($needWidget))<script src="{{ rtrim(config('booksuite.app_url'), '/') }}/widget.js?v={{ @filemtime(resource_path('views/public/widget-js.blade.php')) }}" async></script>@endif
@if ($preview)
<script>
/* In the editor's preview: page links switch the page being edited instead of leaving. */
document.addEventListener('click', function (e) {
  var a = e.target.closest('a');
  if (!a) return;
  if (a.hasAttribute('data-page')) { e.preventDefault(); parent.postMessage({ bsSitePage: a.getAttribute('data-page') }, location.origin); return; }
  var href = a.getAttribute('href') || '';
  if (href.charAt(0) === '#') { if (href === '#') e.preventDefault(); return; } // a section of this page: scroll to it
  a.target = '_blank';
});
</script>
@endif
@if (! $preview && preg_match('/^G-[A-Z0-9]{4,14}$/', (string) $r->setting('ga4_id')))
@include('partials.analytics', ['gaId' => $r->setting('ga4_id'), 'gaWho' => $r->name, 'gaPill' => true, 'gaPolicy' => rtrim(config('booksuite.site_url', 'https://booksuite.co.uk'), '/') . '/cookies'])
@endif
@if ($panelBooking && ! $embed)
  @php
    // The booking pages that open in the panel: tables, rooms, packages, appointments and spa, vouchers, groups.
    $bpPaths = collect(['book', 'stay', 'packages', 'spa', 'vouchers', 'groups'])->map(fn ($k) => $bookingUrl($k))->filter()
        ->map(fn ($u) => rtrim(parse_url($u, PHP_URL_PATH) ?: '/', '/'))->unique()->values();
  @endphp
  <div class="bp" id="bp" hidden role="dialog" aria-modal="true" aria-labelledby="bp-title">
    <div class="bp-shade" data-bpx></div>
    <div class="bp-box">
      <div class="bp-top"><b id="bp-title"></b><button type="button" class="bp-x" data-bpx aria-label="{{ __('Close') }}">×</button></div>
      <p class="bp-load">{{ __('Loading…') }}</p>
      <iframe title="{{ __('Booking') }}"></iframe>
    </div>
  </div>
  <script>
  (function () {
    // Only a booking opens in the panel. For places to stay that means a chosen place (type) or the basket: lists of places,
    // with or without dates or filters, open as a page.
    var stayPath = @json(($su = $bookingUrl('stay')) ? rtrim(parse_url($su, PHP_URL_PATH) ?: '', '/') : '');
    var browsing = function (u) { return stayPath && u.pathname.replace(/\/$/, '') === stayPath && !u.searchParams.get('type') && !u.searchParams.get('basket'); };
    var paths = @json($bpPaths), bp = document.getElementById('bp'), fr = bp.querySelector('iframe'), last = null;
    var ld = bp.querySelector('.bp-load');
    fr.addEventListener('load', function () { if (fr.src !== 'about:blank') { ld.hidden = true; fr.style.visibility = ''; } });
    function close() { bp.classList.remove('on'); document.body.classList.remove('bp-open'); setTimeout(function () { bp.hidden = true; fr.src = 'about:blank'; }, 300); if (last) last.focus(); }
    function open(u, title) {
      u.searchParams.set('embed', '1');
      bp.querySelector('#bp-title').textContent = @json($r->name); bp.hidden = false; document.body.classList.add('bp-open');
      ld.hidden = false; fr.style.visibility = 'hidden'; fr.src = u.toString(); requestAnimationFrame(function () { requestAnimationFrame(function () { bp.classList.add('on'); }); });
      bp.querySelector('.bp-x').focus();
    }
    document.addEventListener('click', function (e) {
      var a = e.target.closest('a[href]'); if (!a || e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || a.target === '_blank') return;
      var u; try { u = new URL(a.href, location.href); } catch (x) { return; }
      if (u.origin !== location.origin || u.hash && u.pathname === location.pathname) return;
      if (paths.indexOf(u.pathname.replace(/\/$/, '')) === -1 || u.pathname === location.pathname) return;
      // Browsing links (areas, towns, photo tiles, the menu's drop-downs) open the results as a page, not the panel.
      if (a.closest('[data-dst], .ptiles, .ndd-pop, [data-nopanel]')) return;
      if (browsing(u)) return;
      e.preventDefault(); last = a; open(u, (a.textContent || '').trim());
    });
    // A booking form on the page (the reservations bar: guests and a date) opens its result in the panel too.
    document.addEventListener('submit', function (e) {
      var f = e.target; if ((f.method || 'get').toLowerCase() !== 'get' || f.target) return;
      var u; try { u = new URL(f.action || location.href, location.href); } catch (x) { return; }
      if (u.origin !== location.origin || paths.indexOf(u.pathname.replace(/\/$/, '')) === -1 || u.pathname === location.pathname) return;
      var probe = new URL(u.toString()); new FormData(f).forEach(function (v, k) { if (typeof v === 'string') probe.searchParams.set(k, v); }); if (browsing(probe)) return;
      e.preventDefault(); new FormData(f).forEach(function (v, k) { if (typeof v === 'string') u.searchParams.set(k, v); });
      last = f.querySelector('[type=submit]'); open(u, (last && last.textContent || '').trim());
    });
    bp.addEventListener('click', function (e) { if (e.target.closest('[data-bpx]')) close(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !bp.hidden) close(); });
  })();
  </script>
@endif
@if ($embed)
  <script>
  (function () {
    // In the side panel: the booking's own steps stay here; anything else (other pages, paying) opens on the whole page.
    window.__bsTop = window.top;
    var stay = ['add_room', 'basket_extra', 'basket_remove', 'spa_remove', 'spa_add', 'spa_add_many', 'pkg_add'];
    document.addEventListener('click', function (e) {
      var a = e.target.closest('a[href]'); if (!a || a.target === '_blank') return;
      var u; try { u = new URL(a.href, location.href); } catch (x) { return; }
      if (u.origin === location.origin && u.pathname === location.pathname) { if (!u.hash || u.search !== location.search) { u.searchParams.set('embed', '1'); a.href = u.toString(); } return; }
      if (/^(mailto|tel):/.test(a.href)) return;
      a.target = '_top';
    }, true);
    document.addEventListener('submit', function (e) {
      var f = e.target;
      if ((f.method || 'get').toLowerCase() === 'get') { if (!f.querySelector('[name=embed]')) { var i = document.createElement('input'); i.type = 'hidden'; i.name = 'embed'; i.value = '1'; f.appendChild(i); } return; }
      if (!stay.some(function (n) { return f.querySelector('[name=' + n + ']'); }) && !(e.submitter && stay.indexOf(e.submitter.name) > -1)) f.target = '_top';
    }, true);
  })();
  </script>
@endif
</body>
</html>
