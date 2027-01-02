@extends('layouts.app')
@php
  use App\Support\SiteBuilder as SB;
  use App\Models\MenuPrint;
  $r = $restaurant;
  $siteUrl = SB::address($r);
  $types = collect($types)->map(fn ($t) => ['label' => __($t['label']), 'fields' => $t['fields'], 'icon' => $t['icon']])->all();
  $L = [
    'home' => __('Home'), 'page' => __('Page'), 'newPage' => __('New page'), 'up' => __('Move up'), 'down' => __('Move down'), 'remove' => __('Remove'),
    'edit' => __('Edit'), 'done' => __('Done'), 'show' => __('Show'), 'hidden' => __('Hidden'), 'inMenu' => __('In the menu'),
    'heading' => __('Heading'), 'kicker' => __('Small label above the heading'), 'text' => __('Text'), 'textHint' => __('Leave a blank line between paragraphs.'), 'photo' => __('Photo'), 'photos' => __('Photos'),
    'choose' => __('Choose photo'), 'chooseMany' => __('Add photos'), 'none' => __('None: use your first photo'), 'buttons' => __('Buttons'),
    'side' => __('Photo side'), 'left' => __('Left'), 'right' => __('Right'), 'behind' => __('Behind the words'), 'count' => __('Dishes to show'), 'lines' => __('One line a day, e.g. Monday: 12:00–22:00'),
    'map' => __('Show a map'), 'label' => __('Button words'), 'link' => __('Button goes to'), 'linkHint' => __('A page of your site, a BookSuite page, or a web address.'),
    'addSection' => __('Add a section'), 'noSections' => __('No sections on this page yet.'), 'confirmPage' => __('Remove this page and its sections?'),
    'confirmSection' => __('Remove this section?'), 'unsaved' => __('Changes not saved'), 'saved' => __('Saved at :v1'), 'saving' => __('Saving…'),
    'saveFail' => __('That didn’t save. Check your connection and try again.'), 'uploading' => __('Uploading…'), 'linkPage' => __('Opens'),
    'ownPage' => __('A page you build'), 'pageTitle' => __('Name in the menu'), 'webAddress' => __('Web address'), 'close' => __('Close'),
    'useBrand' => __('Template colour'), 'removePhoto' => __('Delete photo'), 'confirmPhoto' => __('Delete this photo from your website photos?'),
    'published' => __('Published'), 'items' => __('Items'), 'addItem' => __('Add an item'), 'filterAll' => __('All places to stay'), 'filterOpens' => __('Opens the places to stay showing'), 'film' => __('Film behind the words'), 'filmAdd' => __('Add a film'), 'filmNone' => __('No film: the photo shows'), 'filmHint' => __('A short, quiet clip works best. We make it small before it uploads (up to 20 seconds, no sound), and show a still while it loads.'), 'filmShrink' => __('Making it smaller…'), 'filmSend' => __('Uploading…'), 'filmBad' => __('That film can’t be read here. Try an MP4.'), 'filmBig' => __('That film is too big to send as it is. Try a shorter clip, or another browser such as Chrome.'), 'filmDel' => __('Delete this film from your website films?'), 'filmRemove' => __('Delete film'), 'icon' => __('Icon'), 'title' => __('Title'), 'itemText' => __('Words'),
    'name' => __('Name'), 'quote' => __('What they said'), 'quoteHint' => __('Use real words from guests, with their permission.'), 'layoutGrid' => __('Grid'), 'layoutStrip' => __('Strip, edge to edge'),
    'layout' => __('Layout'), 'slides' => __('More photos (a slideshow)'), 'drag' => __('Drag to move'), 'dropHere' => __('Drop here'), 'paletteHint' => __('Drag a section into the page, or click to add it at the end.'),
    'confirmLayout' => __('Replace the sections on your home page with this template’s layout? Your other pages stay as they are.'), 'sigPhoto' => __('Signature image (optional)'), 'sigName' => __('Name, written as a signature'), 'otherUrl' => __('Another web address…'), 'pagesGroup' => __('Your pages'), 'bsGroup' => __('BookSuite pages'),
  ];
  $buttons = collect(SB::BUTTONS)->filter(fn ($l, $k) => SB::offers($r, $k))->map(fn ($l) => __($l))->all();
  $fonts = collect(SB::FONTS)->mapWithKeys(fn ($k) => [$k => MenuPrint::FONTS[$k][0] ?? $k])->all();
@endphp
@section('title', __('Website'))
@section('heading', __('Website'))
@section('actions')
  @if ($live && $siteUrl)<a class="btn btn-ghost" href="{{ $siteUrl }}" target="_blank" rel="noopener">@include('partials.icon', ['name' => 'browser']) {{ __('View website') }}</a>@endif
@endsection
@section('content')
<div class="wb-bar card">
  <div class="wb-status">
    @if ($live)<span class="pill pill-ok">{{ __('Live') }}</span> <span>{{ __('Published :v1', ['v1' => \Carbon\Carbon::parse($publishedAt)->timezone($r->timezone)->format('j M, H:i')]) }} · <a href="{{ $siteUrl ?: route('public.site', $r) }}" target="_blank" rel="noopener">{{ preg_replace('#^https://#', '', $siteUrl ?: route('public.site', $r)) }}</a></span>
    @else<span class="pill">{{ __('Not published') }}</span> <span class="muted">{{ __('Build your website here, then publish it. Until then your address shows your booking page.') }}</span>@endif
  </div>
  <span class="wb-saved muted" id="wb-saved" aria-live="polite"></span>
  <div class="row" style="gap:8px">
    <button class="btn btn-ghost" type="button" id="wb-save">{{ __('Save draft') }}</button>
    <form method="post" action="{{ route('app.website.publish', $r) }}" id="wb-publish-form">@csrf<input type="hidden" name="site" id="wb-publish-site"><button class="btn btn-primary">{{ $live ? __('Publish changes') : __('Publish website') }}</button></form>
  </div>
</div>

<div class="wb">
  <aside class="card wb-side">
    <div class="wb-tabs" role="tablist">
      <button type="button" class="on" data-tab="pages" role="tab">{{ __('Pages') }}</button>
      <button type="button" data-tab="look" role="tab">{{ __('Look') }}</button>
      <button type="button" data-tab="more" role="tab">{{ __('Footer & search') }}</button>
      <button type="button" data-tab="address" role="tab">{{ __('Address') }}</button>
    </div>

    <div class="wb-pane" data-pane="pages">
      <div class="wb-pages" id="wb-pages"></div>
      <div class="row" style="gap:6px;margin:8px 0 18px;flex-wrap:wrap">
        <select id="wb-add-page" class="btn-sm wb-addsel" aria-label="{{ __('Add a page') }}">
          <option value="">+ {{ __('Add a page…') }}</option>
          <option value="blank">{{ __('Blank page') }}</option>
          <option value="about">{{ __('About us') }}</option>
          <option value="gallery">{{ __('Gallery') }}</option>
          <option value="team">{{ __('Meet the team') }}</option>
          <option value="private">{{ __('Private dining & parties') }}</option>
          <option value="faq">{{ __('Questions & answers') }}</option>
          @if (SB::has($r, 'stays'))<option value="owners">{{ __('Let your cottage (for owners)') }}</option>@endif
          <option value="contact">{{ __('Contact') }}</option>
        </select>
        <select id="wb-add-link" class="btn-sm" aria-label="{{ __('Add a menu link to a BookSuite page') }}"><option value="">+ {{ __('Menu link to…') }}</option>@foreach ($buttons as $bk => $bl)<option value="{{ $bk }}">{{ $bl }}</option>@endforeach</select>
      </div>
      <div id="wb-page-edit"></div>
    </div>

    <div class="wb-pane" data-pane="look" hidden>
      <h3 class="de-h">{{ __('Template') }}</h3>
      <div class="de-templates" id="wb-templates">
        @foreach (SB::TEMPLATES as $tk => $t)
          @php $ac = $t['accent'] === 'brand' ? \App\Support\DesignKit::brand($r) : $t['accent']; @endphp
          <button type="button" class="de-tpl" data-tpl="{{ $tk }}" title="{{ __($t['blurb']) }}">
            <span class="de-sw" style="background:{{ $t['bg'] }}"><i style="background:{{ $t['surface'] }};border-top:6px solid {{ $ac }}"></i></span>
            <b>{{ __($t['name']) }}</b><small>{{ __($t['blurb']) }}</small>
          </button>
        @endforeach
      </div>
      <p style="font-size:13px;margin:8px 0 0"><a href="{{ config('booksuite.site_url') }}/templates" target="_blank" rel="noopener">{{ __('See every template live') }} →</a></p>
      <button type="button" class="btn btn-ghost btn-sm" id="wb-layout" style="margin-top:12px">{{ __('Use this template’s full home page layout') }}</button>
      <p class="muted" style="font-size:12.5px;margin:4px 0 0">{{ __('Fills your home page with the template’s sections, your photos and wording to change.') }}</p>
      <label class="field" style="margin-top:14px"><span>{{ __('Top line') }} <small class="muted">{{ __('(Kitchen garden template: a thin bar above the menu)') }}</small></span><input data-more="topline" maxlength="120" placeholder="{{ __('e.g. Open every day 9am to 4pm') }}"></label>
      <label class="field" style="margin-top:14px"><span>{{ __('Booking pages open') }}</span><select data-more="booking_open"><option value="">{{ __('On their own page') }}</option><option value="panel">{{ __('In a panel from the right') }}</option></select><small class="muted">{{ __('Tables, rooms, packages, appointments, vouchers and groups. In a panel, guests book without leaving the page they’re on.') }}</small></label>
      <label class="field" style="margin-top:14px"><span>{{ __('Welcome section style') }}</span><select data-look="hero"><option value="">{{ __('As the template') }}</option>@foreach (SB::HEROES as $hk => $hl)<option value="{{ $hk }}">{{ __($hl) }}</option>@endforeach</select></label>
      <div class="field"><span>{{ __('Accent colour') }}</span>
        <div class="row" style="gap:8px;align-items:center"><input type="color" data-look="accent" value="{{ \App\Support\DesignKit::brand($r) }}" style="width:52px;height:38px;padding:2px"><label class="row" style="gap:6px;align-items:center;margin:0"><input type="checkbox" id="wb-accent-tpl"> {{ __('Use the template’s colour') }}</label></div>
      </div>
      <label class="field"><span>{{ __('Heading font') }}</span><select data-look="head"><option value="">{{ __('As the template') }}</option>@foreach ($fonts as $fk => $fl)<option value="{{ $fk }}">{{ $fl }}</option>@endforeach</select></label>
      <label class="field"><span>{{ __('Text font') }}</span><select data-look="body"><option value="">{{ __('As the template') }}</option>@foreach ($fonts as $fk => $fl)<option value="{{ $fk }}">{{ $fl }}</option>@endforeach</select></label>
      <p class="muted" style="font-size:13px">{{ __('Your logo, phone number and address come from') }} <a href="{{ route('app.design.brand', $r) }}">{{ __('Brand kit') }}</a> {{ __('and') }} <a href="{{ route('app.settings', $r) }}">{{ __('Settings') }}</a>.</p>
    </div>

    <div class="wb-pane" data-pane="more" hidden>
      <label class="field"><span>{{ __('Footer text') }}</span><textarea data-more="footer" rows="3" maxlength="400" placeholder="{{ __('e.g. Family run since 1998. Dogs welcome in the bar.') }}"></textarea></label>
      <label class="field"><span>Instagram</span><input data-social="instagram" type="url" placeholder="https://www.instagram.com/…"></label>
      <label class="field"><span>Facebook</span><input data-social="facebook" type="url" placeholder="https://www.facebook.com/…"></label>
      <label class="field"><span>TikTok</span><input data-social="tiktok" type="url" placeholder="https://www.tiktok.com/@…"></label>
      <h3 class="de-h">{{ __('In search results') }}</h3>
      <label class="field"><span>{{ __('Title') }} <small class="muted">{{ __('(up to 70 letters)') }}</small></span><input data-more="seo_title" maxlength="70" placeholder="{{ $r->name }}"></label>
      <label class="field"><span>{{ __('Description') }} <small class="muted">{{ __('(up to 170 letters)') }}</small></span><textarea data-more="seo_description" rows="3" maxlength="170"></textarea></label>
    </div>

    <div class="wb-pane" data-pane="address" hidden>
      <h3 class="de-h">{{ __('Your BookSuite address') }}</h3>
      <p class="muted" style="font-size:14px">{{ __('Ready within minutes, with a secure certificate. Your booking, menu and order pages live here too.') }}</p>
      <form method="post" action="{{ route('app.website.address', $r) }}" class="field">@csrf
        <div class="wb-addr"><span>https://</span><input name="subdomain" value="{{ old('subdomain', $r->setting('subdomain') ?: $suggest) }}" pattern="[a-z0-9](?:[a-z0-9-]{0,38}[a-z0-9])?" maxlength="40" required aria-label="{{ __('Your address') }}"><span>.{{ parse_url(config('booksuite.app_url'), PHP_URL_HOST) }}</span></div>
        @error('subdomain')<small class="err">{{ $message }}</small>@enderror
        @if ($address && ! $addressSecure)<small class="muted" style="display:block;margin-top:6px">{{ __('Adding the secure certificate for this address, usually within 10 minutes.') }}</small>@endif
        <button class="btn btn-ghost btn-sm" style="margin-top:8px">{{ $address ? __('Change address') : __('Save address') }}</button>
        @if ($address)<small class="muted" style="display:block;margin-top:6px">{{ __('Changing it stops the old address working, so update any links and QR codes.') }}</small>@endif
      </form>

      <h3 class="de-h" style="margin-top:22px">{{ __('Your own domain') }}</h3>
      @if ($domain === '')
        <p class="muted" style="font-size:14px">{{ __('Already have a domain, like www.yourvenue.co.uk? Show your website there. You keep the domain with your domain company; you just point it at BookSuite.') }}</p>
        <form method="post" action="{{ route('app.website.domain', $r) }}">@csrf
          <label class="field"><span>{{ __('Domain') }}</span><input name="domain" value="{{ old('domain') }}" placeholder="www.yourvenue.co.uk" required></label>
          @error('domain')<small class="err">{{ $message }}</small>@enderror
          <button class="btn btn-ghost btn-sm">{{ __('Connect domain') }}</button>
        </form>
      @else
        @php $isWww = str_starts_with($domain, 'www.'); $bare = preg_replace('/^www\./', '', $domain); @endphp
        <p><b>{{ $domain }}</b> @if ($domainOk && $domainSecure)<span class="pill pill-ok">{{ __('Connected') }}</span>@elseif ($domainOk)<span class="pill">{{ __('Adding secure certificate') }}</span>@else<span class="pill">{{ __('Waiting for DNS') }}</span>@endif</p>
        @unless ($domainOk)
          <p class="muted" style="font-size:14px">{{ __('At the company you bought the domain from (GoDaddy, 123 Reg, IONOS, Namecheap, Squarespace Domains…), open the DNS settings and add this record:') }}</p>
          <table class="wb-dns"><thead><tr><th>{{ __('Type') }}</th><th>{{ __('Name / host') }}</th><th>{{ __('Value / points to') }}</th></tr></thead><tbody>
            @foreach ($ips as $ip)<tr><td>A</td><td>{{ $isWww ? 'www' : '@' }}</td><td><code>{{ $ip }}</code></td></tr>@endforeach
          </tbody></table>
          @if ($isWww)<p class="muted" style="font-size:13px">{{ __('Also want :v1 without www? Add the same A record with the name @, or set your domain company to forward it to :v2.', ['v1' => $bare, 'v2' => $domain]) }}</p>@endif
          <p class="muted" style="font-size:13px">{{ __('Remove any other A or CNAME record with the same name first. Changes usually show within an hour, sometimes up to a day. If your domain also has email, leave the MX records alone.') }}</p>
        @else
          @if ($domainSecure)<p class="muted" style="font-size:14px">{{ __('Guests see your website at :v1. Booking, menu and order pages open at your BookSuite address.', ['v1' => 'https://' . $domain]) }}</p>
          @else<p class="muted" style="font-size:14px">{{ __('Your DNS is right. We’re adding a secure certificate for :v1, usually within 10 minutes. Refresh this page to check.', ['v1' => $domain]) }}</p>@endif
        @endunless
        <div class="row" style="gap:8px">
          <form method="post" action="{{ route('app.website.domain.check', $r) }}">@csrf<button class="btn btn-ghost btn-sm">{{ $domainOk ? __('Check again') : __('Check DNS now') }}</button></form>
          <form method="post" action="{{ route('app.website.domain.remove', $r) }}" data-confirm="{{ __('Disconnect :v1? Your website stays at your BookSuite address.', ['v1' => $domain]) }}">@csrf<button class="btn btn-ghost btn-sm">{{ __('Disconnect') }}</button></form>
        </div>
      @endif

      @if ($live)
        <h3 class="de-h" style="margin-top:22px">{{ __('Take the website offline') }}</h3>
        <form method="post" action="{{ route('app.website.unpublish', $r) }}" data-confirm="{{ __('Take your website offline? Your address shows your booking page again. Your draft is kept.') }}">@csrf<button class="btn btn-ghost btn-sm">{{ __('Unpublish') }}</button></form>
      @endif
    </div>
  </aside>

  <div class="wb-prev">
    <div class="wb-prev-bar">
      <div class="row" style="gap:6px"><select id="wb-prev-page" aria-label="{{ __('Page shown in the preview') }}"></select><button type="button" class="btn btn-ghost btn-sm" id="wb-prev-add">+ {{ __('Add a page') }}</button></div>
      <div class="wb-dev" role="group" aria-label="{{ __('Preview size') }}"><button type="button" class="on" data-dev="desk">{{ __('Computer') }}</button><button type="button" data-dev="phone">{{ __('Phone') }}</button></div>
    </div>
    <div class="wb-frame" id="wb-frame"><iframe name="wbprev" id="wb-iframe" title="{{ __('Website preview') }}"></iframe></div>
  </div>
</div>

<form method="post" action="{{ route('app.website.preview', $r) }}" target="wbprev" id="wb-prev-form" hidden>@csrf<input type="hidden" name="site"><input type="hidden" name="page"></form>

<dialog class="wb-dlg" id="wb-photos">
  <div class="wb-dlg-head"><b>{{ __('Your photos') }}</b><button type="button" class="btn btn-ghost btn-sm" data-close>{{ __('Close') }}</button></div>
  <p class="muted" style="margin:0 0 10px;font-size:13.5px">{{ __('Photos from your brand kit and menus, and any you add here. Use photos you took or have the rights to.') }}</p>
  <label class="btn btn-ghost btn-sm" style="cursor:pointer">+ {{ __('Upload photos') }}<input type="file" accept="image/jpeg,image/png,image/webp" multiple hidden id="wb-upload"></label>
  <span class="muted" id="wb-up-state" style="font-size:13px;margin-left:6px"></span>
  <div class="wb-lib" id="wb-lib"></div>
</dialog>

<style>
.wb-bar { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; padding: 12px 16px; margin-bottom: 14px; }
.wb-status { display: flex; align-items: center; gap: 8px; flex: 1; min-width: 260px; font-size: 14px; flex-wrap: wrap; }
.wb-saved { font-size: 13px; }
.wb-bar form { margin: 0; }
.pill { display: inline-block; padding: 2px 10px; border-radius: 999px; background: #eee9e1; font-size: 12.5px; font-weight: 700; }
.pill-ok { background: #e3efe0; color: #2f5d2a; }
.wb { display: grid; grid-template-columns: minmax(330px, 420px) 1fr; gap: 16px; align-items: start; }
.wb-side { position: sticky; top: 12px; max-height: calc(100vh - 24px); overflow: auto; padding: 0 16px 16px; }
.wb-tabs { display: flex; gap: 2px; position: sticky; top: 0; background: #fff; z-index: 2; border-bottom: 1px solid var(--line); margin: 0 -16px 14px; padding: 8px 10px 0; }
.wb-tabs button { flex: 1; border: 0; background: none; font: inherit; font-size: 13.5px; font-weight: 600; padding: 10px 4px; border-bottom: 2px solid transparent; color: var(--ink-3); cursor: pointer; }
.wb-tabs button.on { color: var(--ink); border-color: var(--brand, #4f5b37); }
.wb-pages { display: flex; flex-direction: column; gap: 4px; }
.wb-pg { display: flex; align-items: center; gap: 6px; border: 1px solid var(--line); border-radius: 10px; padding: 6px 8px; background: #fff; cursor: pointer; font-size: 14px; }
.wb-pg.on { border-color: var(--brand, #4f5b37); background: #f4f6ef; }
.wb-pg b { flex: 1; font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.wb-pg small { color: var(--ink-3); font-size: 12px; }
.wb-ic { border: 0; background: none; cursor: pointer; padding: 3px 5px; border-radius: 6px; color: var(--ink-3); font: inherit; font-size: 13px; line-height: 1; }
.wb-ic:hover { background: #f0ede7; color: var(--ink); }
.wb-ic:disabled { opacity: .3; cursor: default; }
.wb-secs { display: flex; flex-direction: column; gap: 6px; margin: 10px 0; }
.wb-sec { border: 1px solid var(--line); border-radius: 12px; background: #fff; }
.wb-sec.off > .wb-sec-h b { color: var(--ink-3); text-decoration: line-through; }
.wb-sec-h { display: flex; align-items: center; gap: 4px; padding: 8px 10px; }
.wb-sec-h b { flex: 1; font-size: 14px; }
.wb-sec-b { border-top: 1px solid var(--line); padding: 10px 12px 12px; }
.wb-sec-b .field { margin-bottom: 10px; }
.wb-thumbs { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 6px; }
.wb-thumbs img { width: 64px; height: 64px; object-fit: cover; border-radius: 8px; }
.wb-thumbs span { position: relative; }
.wb-thumbs span button { position: absolute; top: -6px; right: -6px; width: 20px; height: 20px; border-radius: 50%; border: 0; background: #2b2f27; color: #fff; font-size: 12px; cursor: pointer; line-height: 1; }
.wb-checks { display: flex; flex-wrap: wrap; gap: 6px 14px; font-size: 14px; }
.wb-checks label { display: flex; gap: 6px; align-items: center; }
.wb-prev { position: sticky; top: 12px; }
.wb-addsel { font-weight: 600; }
.wb-prev-bar { display: flex; justify-content: space-between; gap: 10px; margin-bottom: 8px; align-items: center; }
.wb-dev { display: flex; border: 1px solid var(--line); border-radius: 10px; overflow: hidden; }
.wb-dev button { border: 0; background: #fff; font: inherit; font-size: 13px; padding: 7px 12px; cursor: pointer; }
.wb-dev button.on { background: #2b2f27; color: #fff; }
.wb-frame { background: #e9e6e0; border-radius: 14px; padding: 10px; height: calc(100vh - 110px); min-height: 520px; display: flex; justify-content: center; }
.wb-frame iframe { width: 100%; height: 100%; border: 0; background: #fff; border-radius: 8px; box-shadow: 0 4px 18px rgba(0, 0, 0, .08); transition: width .2s; }
.wb-frame.phone iframe { width: 390px; }
.wb-addr { display: flex; align-items: center; border: 1px solid var(--line); border-radius: 10px; overflow: hidden; font-size: 14px; }
.wb-addr span { padding: 0 8px; color: var(--ink-3); background: #f7f5f1; align-self: stretch; display: flex; align-items: center; }
.wb-addr input { border: 0 !important; flex: 1; min-width: 60px; padding: 9px 6px; }
.wb-dns { width: 100%; border-collapse: collapse; font-size: 13.5px; margin: 8px 0; }
.wb-dns th, .wb-dns td { text-align: left; padding: 6px 8px; border-bottom: 1px solid var(--line); }
.wb-dlg { border: 0; border-radius: 16px; padding: 18px; width: min(720px, 94vw); max-height: 86vh; }
.wb-dlg::backdrop { background: rgba(0, 0, 0, .4); }
.wb-dlg-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; }
.wb-lib { display: grid; grid-template-columns: repeat(auto-fill, minmax(110px, 1fr)); gap: 8px; margin-top: 12px; }
.wb-lib figure { margin: 0; position: relative; }
.wb-lib button.pick { padding: 0; border: 3px solid transparent; border-radius: 10px; overflow: hidden; cursor: pointer; width: 100%; aspect-ratio: 1; background: #eee; display: block; }
.wb-lib button.pick.on { border-color: var(--brand, #4f5b37); }
.wb-lib img { width: 100%; height: 100%; object-fit: cover; display: block; }
.wb-lib .del { position: absolute; top: 4px; right: 4px; border: 0; border-radius: 6px; background: rgba(0, 0, 0, .6); color: #fff; font-size: 11px; padding: 2px 6px; cursor: pointer; }
.err { color: #b3261e; }
.wb-grip { cursor: grab; color: var(--ink-3); padding: 2px 4px; font-size: 14px; letter-spacing: -2px; user-select: none; }
.wb-sec.dragging, .wb-pg.dragging, .wb-item.dragging { opacity: .4; }
.wb-drop { height: 4px; border-radius: 4px; background: var(--brand, #4f5b37); margin: -1px 0; }
.wb-pal { display: grid; grid-template-columns: repeat(2, 1fr); gap: 6px; margin-top: 6px; }
.wb-pal button { display: flex; align-items: center; gap: 6px; border: 1px dashed var(--line); background: #fff; border-radius: 10px; padding: 8px; font: inherit; font-size: 13px; cursor: grab; text-align: left; color: var(--ink); }
.wb-pal button:hover { border-color: var(--brand, #4f5b37); background: #f7f9f3; }
.wb-items { display: flex; flex-direction: column; gap: 6px; margin-bottom: 6px; }
.wb-item { border: 1px solid var(--line); border-radius: 10px; padding: 8px 10px; background: #fbfaf7; }
.wb-item-h { display: flex; align-items: center; gap: 4px; margin-bottom: 4px; }
.wb-item-h b { flex: 1; font-size: 13px; }
.wb-item .field { margin-bottom: 6px; }
@media (max-width: 1000px) { .wb { grid-template-columns: 1fr; } .wb-side, .wb-prev { position: static; max-height: none; } .wb-frame { height: 640px; } }
</style>

<script>
(function () {
  var site = @json($draft), types = @json($types), L = @json($L), btnNames = @json($buttons), itemDefs = @json(SB::ITEMS), filterNames = @json(collect(SB::stayFilters($r))->map(fn ($v) => __($v))), iconNames = @json(collect(SB::ICONS)->map(fn ($i) => __($i[0]))), styles = @json(collect(SB::STYLES)->map(fn ($o) => collect($o)->map(fn ($l) => __($l))));
  var lib = @json($library), pickedOwn = @json(array_values((array) $r->setting('site_photos')));
  @php $ownersPreset = collect(SB::ownersPage($r))->map(fn ($x) => [$x['type'], collect($x)->except(['id', 'type', 'on'])->all()])->values()->all(); @endphp
  var urls = { layout: @json(route('app.website.layout', $r)), save: @json(route('app.website.save', $r)), photo: @json(route('app.website.photo', $r)), delPhoto: @json(route('app.website.photo.remove', $r)), video: @json(route('app.website.video', $r)), delVideo: @json(route('app.website.video.remove', $r)) };
  var films = @json($videos);
  var csrf = document.querySelector('meta[name="csrf-token"]') ? document.querySelector('meta[name="csrf-token"]').content : document.querySelector('#wb-prev-form [name=_token]').value;
  var cur = 0, open = null, dirty = false, timer = null;
  var $ = function (s, el) { return (el || document).querySelector(s); }, $$ = function (s, el) { return Array.prototype.slice.call((el || document).querySelectorAll(s)); };
  function h(tag, attrs, kids) {
    var e = document.createElement(tag);
    for (var k in attrs || {}) { if (k === 'text') e.textContent = attrs[k]; else if (k.slice(0, 2) === 'on') e.addEventListener(k.slice(2), attrs[k]); else if (attrs[k] !== false && attrs[k] != null) e.setAttribute(k, attrs[k] === true ? '' : attrs[k]); }
    (kids || []).forEach(function (c) { if (c != null) e.appendChild(typeof c === 'string' ? document.createTextNode(c) : c); });
    return e;
  }
  function urlOf(path) { for (var i = 0; i < lib.length; i++) if (lib[i].path === path) return lib[i].url; return ''; }
  function sid() { return 's' + Math.random().toString(36).slice(2, 10); }
  function slugify(t) { return (t || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '').slice(0, 40); }
  function move(arr, i, d) { var j = i + d; if (j < 0 || j >= arr.length) return; var x = arr[i]; arr[i] = arr[j]; arr[j] = x; }

  /* Changes: mark unsaved, refresh the preview shortly after. */
  function changed(now) {
    dirty = true; $('#wb-saved').textContent = L.unsaved;
    clearTimeout(timer); timer = setTimeout(preview, now ? 0 : 450);
  }
  function preview() {
    var f = $('#wb-prev-form'); f.site.value = JSON.stringify(site); f.page.value = site.pages[cur] && !site.pages[cur].link ? site.pages[cur].slug : ''; f.submit();
  }
  function save() {
    $('#wb-saved').textContent = L.saving;
    var fd = new FormData(); fd.append('site', JSON.stringify(site)); fd.append('_token', csrf);
    return fetch(urls.save, { method: 'POST', body: fd, headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
      .then(function (r) { if (!r.ok) throw r; return r.json(); })
      .then(function (j) { var keep = site.pages[cur] ? site.pages[cur].slug : ''; site = j.site; cur = Math.max(0, site.pages.findIndex(function (p) { return p.slug === keep; })); dirty = false; $('#wb-saved').textContent = L.saved.replace(':v1', j.saved); renderPages(); })
      .catch(function () { $('#wb-saved').textContent = L.saveFail; });
  }
  $('#wb-save').addEventListener('click', save);
  $('#wb-publish-form').addEventListener('submit', function () { $('#wb-publish-site').value = JSON.stringify(site); dirty = false; });
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  document.addEventListener('keydown', function (e) { if ((e.metaKey || e.ctrlKey) && e.key === 's') { e.preventDefault(); save(); } });
  window.addEventListener('message', function (e) {
    if (e.origin !== location.origin || !e.data || typeof e.data.bsSitePage !== 'string') return;
    var i = site.pages.findIndex(function (p) { return !p.link && p.slug === e.data.bsSitePage; });
    if (i >= 0) { cur = i; open = null; renderPages(); preview(); }
  });

  /* Tabs and preview size */
  $$('.wb-tabs button').forEach(function (b) { b.addEventListener('click', function () {
    $$('.wb-tabs button').forEach(function (x) { x.classList.toggle('on', x === b); });
    $$('.wb-pane').forEach(function (p) { p.hidden = p.dataset.pane !== b.dataset.tab; });
  }); });
  $$('.wb-dev button').forEach(function (b) { b.addEventListener('click', function () {
    $$('.wb-dev button').forEach(function (x) { x.classList.toggle('on', x === b); });
    $('#wb-frame').classList.toggle('phone', b.dataset.dev === 'phone');
  }); });
  @if ($errors->hasAny(['subdomain', 'domain']) || session('wb_tab') === 'address')
  $('[data-tab=address]').click();
  @endif

  /* Pages list */
  function renderPages() {
    var box = $('#wb-pages'); box.innerHTML = '';
    site.pages.forEach(function (p, i) {
      var row = h('div', { class: 'wb-pg' + (i === cur ? ' on' : ''), 'data-i': i, onclick: function (e) { if (e.target.closest('button')) return; cur = i; open = null; renderPages(); preview(); } }, [
        i > 0 ? h('span', { class: 'wb-grip', title: L.drag, 'aria-hidden': 'true' }, ['⋮⋮']) : null,
        h('b', { text: p.title || L.page }),
        h('small', { text: i === 0 ? L.home : (p.link ? L.linkPage + ': ' + (btnNames[p.link] || p.link) : '/' + p.slug) }),
        i > 0 ? h('button', { type: 'button', class: 'wb-ic', title: L.up, 'aria-label': L.up, disabled: i < 2, onclick: function () { move(site.pages, i, -1); if (cur === i) cur--; else if (cur === i - 1) cur++; renderPages(); changed(); } }, ['↑']) : null,
        i > 0 ? h('button', { type: 'button', class: 'wb-ic', title: L.down, 'aria-label': L.down, disabled: i === site.pages.length - 1, onclick: function () { move(site.pages, i, 1); if (cur === i) cur++; else if (cur === i + 1) cur--; renderPages(); changed(); } }, ['↓']) : null,
        i > 0 ? h('button', { type: 'button', class: 'wb-ic', title: L.remove, 'aria-label': L.remove, onclick: function () { if (!confirm(L.confirmPage)) return; site.pages.splice(i, 1); if (cur >= i) cur = Math.max(0, cur - 1); renderPages(); changed(); } }, ['✕']) : null,
      ]);
      if (i > 0) dragRow(row, row.querySelector('.wb-grip'), 'page', i);
      box.appendChild(row);
    });
    dropZone(box, '.wb-pg', function (from, to) {
      if (from.kind !== 'page') return;
      to = Math.max(1, to); var keep = site.pages[cur]; var x = site.pages.splice(from.i, 1)[0]; if (to > from.i) to--; site.pages.splice(to, 0, x);
      cur = site.pages.indexOf(keep); renderPages(); changed(true);
    }, ['page']);
    var sel = $('#wb-prev-page'); sel.innerHTML = '';
    site.pages.forEach(function (p, i) { if (!p.link) sel.appendChild(h('option', { value: i, selected: i === cur || null, text: p.title })); });
    renderPage();
  }
  $('#wb-prev-page').addEventListener('change', function () { cur = +this.value; open = null; renderPages(); preview(); });
  function uniqueSlug(base) { var s = slugify(base) || 'page', n = 1, t = s; while (site.pages.some(function (p) { return p.slug === t; })) t = s + '-' + (++n); return t; }
  // Ready-made pages: each starts with sections that suit it (only kinds this business can use), to fill in or change.
  var PRESETS = {
    blank: [L.newPage, [['text', { heading: L.newPage, text: '' }]]],
    about: [@json(__('About us')), [['about', { heading: @json(__('Our story')), text: @json(__('Tell guests who you are: the food, the people and what makes a visit special.')), side: 'right' }], ['features', { heading: @json(__('What we care about')), items: [] }], ['gallery', { heading: '', photos: [] }]]],
    gallery: [@json(__('Gallery')), [['gallery', { heading: @json(__('Gallery')), photos: [] }]]],
    team: [@json(__('Meet the team')), [['text', { heading: @json(__('Meet the team')), text: @json(__('The people who look after you.')) }], ['cards', { heading: '', items: [] }]]],
    owners: [@json(__('Let your cottage')), {!! json_encode($ownersPreset) !!}],
    private: [@json(__('Private dining & parties')), [['about', { heading: @json(__('Private dining & parties')), text: @json(__('Birthdays, celebrations and work dos: tell us what you have in mind.')), side: 'right' }], ['groups', { heading: @json(__('Tell us about your event')), text: '' }]]],
    faq: [@json(__('Questions & answers')), [['text', { heading: @json(__('Questions & answers')), text: '' }], ['cards', { heading: '', items: [] }]]],
    contact: [@json(__('Contact')), [['contact', { heading: @json(__('Find us')), text: '', map: true }], ['form', { kicker: @json(__('Get in touch')), heading: @json(__('Send us a message')), text: '' }], ['hours', { heading: @json(__('Opening times')), lines: @json(SB::hoursLines($r)) }]]]
  };
  function addPage(kind) {
    var pr = PRESETS[kind] || PRESETS.blank;
    var secs = pr[1].filter(function (x) { return types[x[0]]; }).map(function (x) { return Object.assign({ id: sid(), type: x[0], on: true }, JSON.parse(JSON.stringify(x[1]))); });
    if (!secs.length) secs = [{ id: sid(), type: 'text', on: true, heading: pr[0], text: '' }];
    site.pages.push({ slug: uniqueSlug(pr[0]), title: pr[0], nav: true, sections: secs });
    cur = site.pages.length - 1; open = secs[0].id; $('[data-tab=pages]').click(); renderPages(); changed(true);
  }
  $('#wb-add-page').addEventListener('change', function () { if (!this.value) return; addPage(this.value); this.value = ''; });
  $('#wb-prev-add').addEventListener('click', function () { $('[data-tab=pages]').click(); var a = $('#wb-add-page'); a.focus(); if (a.showPicker) { try { a.showPicker(); } catch (e) {} } });
  $('#wb-add-link').addEventListener('change', function () {
    if (!this.value) return;
    site.pages.push({ slug: uniqueSlug('go-' + this.value), title: btnNames[this.value], nav: true, link: this.value, sections: [] });
    cur = site.pages.length - 1; this.value = ''; renderPages(); changed();
  });

  /* The page being edited: its name and sections */
  function renderPage() {
    var p = site.pages[cur], box = $('#wb-page-edit'); box.innerHTML = '';
    if (!p) return;
    var head = h('div', { class: 'row', style: 'gap:8px;align-items:end;flex-wrap:wrap' });
    var t = h('input', { value: p.title, maxlength: 40, oninput: function () { p.title = this.value; $$('.wb-pg b')[cur].textContent = this.value || L.page; changed(); } });
    head.appendChild(h('label', { class: 'field', style: 'flex:1;margin:0' }, [h('span', { text: L.pageTitle }), t]));
    if (cur > 0 && !p.link) {
      var sl = h('input', { value: p.slug, maxlength: 40, pattern: '[a-z0-9-]+', oninput: function () { var v = slugify(this.value); p.slug = v; $$('.wb-pg small')[cur].textContent = '/' + v; changed(); } });
      head.appendChild(h('label', { class: 'field', style: 'width:130px;margin:0' }, [h('span', { text: L.webAddress }), sl]));
    }
    box.appendChild(head);
    if (cur > 0) box.appendChild(h('label', { class: 'row', style: 'gap:6px;align-items:center;margin:8px 0;font-size:14px' }, [h('input', { type: 'checkbox', checked: p.nav || null, onchange: function () { p.nav = this.checked; changed(); } }), L.inMenu]));
    if (p.link) return;
    var list = h('div', { class: 'wb-secs' });
    if (!p.sections.length) list.appendChild(h('p', { class: 'muted', text: L.noSections }));
    p.sections.forEach(function (s, i) { list.appendChild(sectionBox(p, s, i)); });
    box.appendChild(list);
    dropZone(list, '.wb-sec', function (from, to) {
      if (from.kind === 'new') { var ns = newSection(from.type); p.sections.splice(to, 0, ns); open = ns.id; }
      else if (from.kind === 'sec') { var x = p.sections.splice(from.i, 1)[0]; if (to > from.i) to--; p.sections.splice(to, 0, x); }
      else return;
      renderPage(); changed(true);
    }, ['sec', 'new']);
    box.appendChild(h('h3', { class: 'de-h', style: 'margin-top:16px', text: L.addSection }));
    box.appendChild(h('p', { class: 'muted', style: 'font-size:12.5px;margin:0', text: L.paletteHint }));
    var pal = h('div', { class: 'wb-pal' });
    Object.keys(types).forEach(function (k) {
      var b = h('button', { type: 'button', draggable: 'true', onclick: function () { var ns = newSection(k); p.sections.push(ns); open = ns.id; renderPage(); changed(true); } }, ['+ ' + types[k].label]);
      b.addEventListener('dragstart', function (e) { drag = { kind: 'new', type: k }; e.dataTransfer.effectAllowed = 'copy'; e.dataTransfer.setData('text/plain', k); });
      b.addEventListener('dragend', function () { drag = null; clearDrop(); });
      pal.appendChild(b);
    });
    box.appendChild(pal);
  }
  function newSection(type) {
    var s = { id: sid(), type: type, on: true };
    (types[type].fields || []).forEach(function (f) { s[f] = f === 'photos' || f === 'buttons' || f === 'items' ? [] : f === 'count' ? 6 : f === 'map' ? true : f === 'side' ? 'right' : f === 'layout' ? 'grid' : f === 'style' ? Object.keys(styles[type] || { '': 1 })[0] : ''; });
    s.heading = types[type].label;
    if (itemDefs[type]) s.items = [blankItem(), blankItem(), blankItem()];
    return s;
  }
  function blankItem() { return { icon: '', title: '', text: '', photo: '', link: '', filter: '' }; }

  /* Drag and drop: rows carry what they are; a list shows a line where they will land. */
  var drag = null, dropLine = h('div', { class: 'wb-drop' });
  function clearDrop() { if (dropLine.parentNode) dropLine.parentNode.removeChild(dropLine); }
  function dragRow(row, grip, kind, i, extra) {
    if (!grip) return;
    grip.addEventListener('mousedown', function () { row.draggable = true; });
    grip.addEventListener('touchstart', function () { row.draggable = true; }, { passive: true });
    row.addEventListener('dragstart', function (e) { drag = Object.assign({ kind: kind, i: i }, extra || {}); row.classList.add('dragging'); e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', kind + i); });
    row.addEventListener('dragend', function () { row.draggable = false; row.classList.remove('dragging'); drag = null; clearDrop(); });
  }
  function dropZone(list, rowSel, onDrop, accept) {
    var at = function (y) {
      var rows = $$(rowSel, list).filter(function (x) { return x.parentNode === list; }), n = rows.length;
      for (var k = 0; k < rows.length; k++) { var b = rows[k].getBoundingClientRect(); if (y < b.top + b.height / 2) { n = k; break; } }
      return { n: n, rows: rows };
    };
    list.addEventListener('dragover', function (e) {
      if (!drag || accept.indexOf(drag.kind) < 0) return; e.preventDefault(); e.stopPropagation();
      var a = at(e.clientY); if (a.n < a.rows.length) list.insertBefore(dropLine, a.rows[a.n]); else list.appendChild(dropLine);
    });
    list.addEventListener('dragleave', function (e) { if (!list.contains(e.relatedTarget)) clearDrop(); });
    list.addEventListener('drop', function (e) {
      if (!drag || accept.indexOf(drag.kind) < 0) return; e.preventDefault(); e.stopPropagation();
      var a = at(e.clientY), from = drag; drag = null; clearDrop(); onDrop(from, a.n);
    });
  }

  function sectionBox(p, s, i) {
    var t = types[s.type] || { label: s.type, fields: [] };
    var isOpen = open === s.id;
    var box = h('div', { class: 'wb-sec' + (s.on ? '' : ' off') });
    var head = h('div', { class: 'wb-sec-h' }, [
      h('span', { class: 'wb-grip', title: L.drag, 'aria-hidden': 'true' }, ['⋮⋮']),
      h('b', { text: t.label + (s.heading && s.heading !== t.label ? ' · ' + s.heading : '') }),
      h('button', { type: 'button', class: 'wb-ic', title: s.on ? L.hidden : L.show, onclick: function () { s.on = !s.on; renderPage(); changed(true); } }, [s.on ? '◉' : '○']),
      h('button', { type: 'button', class: 'wb-ic', title: L.up, 'aria-label': L.up, disabled: i === 0, onclick: function () { move(p.sections, i, -1); renderPage(); changed(true); } }, ['↑']),
      h('button', { type: 'button', class: 'wb-ic', title: L.down, 'aria-label': L.down, disabled: i === p.sections.length - 1, onclick: function () { move(p.sections, i, 1); renderPage(); changed(true); } }, ['↓']),
      h('button', { type: 'button', class: 'wb-ic', title: isOpen ? L.done : L.edit, onclick: function () { open = isOpen ? null : s.id; renderPage(); if (!isOpen) scrollPreview(s.id); } }, [isOpen ? L.done : L.edit]),
      h('button', { type: 'button', class: 'wb-ic', title: L.remove, 'aria-label': L.remove, onclick: function () { if (!confirm(L.confirmSection)) return; p.sections.splice(i, 1); renderPage(); changed(true); } }, ['✕']),
    ]);
    box.appendChild(head);
    dragRow(box, head.querySelector('.wb-grip'), 'sec', i);
    if (!isOpen) return box;
    var b = h('div', { class: 'wb-sec-b' });
    t.fields.forEach(function (f) { b.appendChild(field(s, f)); });
    box.appendChild(b);
    return box;
  }
  /* A list section's items: each with its own fields, added, removed and dragged into order. */
  function itemsField(s) {
    var defs = itemDefs[s.type] || ['title', 'text'], wrap = h('div', { class: 'field' }, [h('span', { text: L.items })]);
    var list = h('div', { class: 'wb-items' });
    s.items.forEach(function (it, k) {
      var card = h('div', { class: 'wb-item' });
      var hd = h('div', { class: 'wb-item-h' }, [
        h('span', { class: 'wb-grip', title: L.drag, 'aria-hidden': 'true' }, ['⋮⋮']),
        h('b', { text: it.title || (L.items + ' ' + (k + 1)) }),
        h('button', { type: 'button', class: 'wb-ic', title: L.remove, 'aria-label': L.remove, onclick: function () { s.items.splice(k, 1); renderPage(); changed(true); } }, ['✕']),
      ]);
      card.appendChild(hd);
      dragRow(card, hd.querySelector('.wb-grip'), 'item', k, { sid: s.id });
      defs.forEach(function (f) {
        if (f === 'title' || f === 'text') {
          var lab = s.type === 'quotes' ? (f === 'title' ? L.name : L.quote) : (f === 'title' ? L.title : L.itemText);
          var inp = h(f === 'text' ? 'textarea' : 'input', { maxlength: f === 'text' ? 600 : 80, rows: f === 'text' ? 3 : null, oninput: function () { it[f] = this.value; if (f === 'title') hd.querySelector('b').textContent = this.value || L.items; changed(); } });
          inp.value = it[f] || '';
          card.appendChild(h('label', { class: 'field' }, [h('span', { text: lab }), inp, s.type === 'quotes' && f === 'text' ? h('small', { class: 'muted', text: L.quoteHint }) : null]));
        } else if (f === 'photo') {
          var u = it.photo ? urlOf(it.photo) : '';
          card.appendChild(h('div', { class: 'row', style: 'gap:8px;align-items:center;margin-bottom:6px' }, [
            u ? h('span', { class: 'wb-thumbs', style: 'margin:0' }, [h('span', {}, [h('img', { src: u, alt: '', style: 'width:44px;height:44px' }), h('button', { type: 'button', 'aria-label': L.remove, onclick: function () { it.photo = ''; renderPage(); changed(true); } }, ['×'])])]) : null,
            h('button', { type: 'button', class: 'btn btn-ghost btn-sm', onclick: function () { pick(false, it.photo ? [it.photo] : [], function (ps) { it.photo = ps[0] || ''; renderPage(); changed(true); }); } }, [L.choose]),
          ]));
        } else if (f === 'filter') {
          var fsel = h('select', { onchange: function () { it.filter = this.value; changed(true); } }, [h('option', { value: '', text: L.filterAll })].concat(
            Object.keys(filterNames).map(function (k4) { return h('option', { value: k4, selected: it.filter === k4 || null, text: filterNames[k4] }); })));
          card.appendChild(h('label', { class: 'field' }, [h('span', { text: L.filterOpens }), fsel]));
        } else if (f === 'icon') {
          var isel = h('select', { onchange: function () { it.icon = this.value; changed(true); } }, [h('option', { value: '', text: '— ' + L.icon })].concat(
            Object.keys(iconNames).map(function (k3) { return h('option', { value: k3, selected: it.icon === k3 || null, text: iconNames[k3] }); })));
          card.appendChild(h('label', { class: 'field' }, [h('span', { text: L.icon }), isel]));
        } else if (f === 'link') {
          var sel = h('select', { onchange: function () { it.link = this.value; changed(true); } }, [h('option', { value: '', text: '— ' + L.link })].concat(
            site.pages.filter(function (pg) { return !pg.link; }).map(function (pg) { return h('option', { value: '/' + pg.slug, selected: it.link === '/' + pg.slug || null, text: pg.title }); }),
            Object.keys(btnNames).map(function (k2) { return h('option', { value: k2, selected: it.link === k2 || null, text: btnNames[k2] }); })));
          card.appendChild(h('label', { class: 'field' }, [h('span', { text: L.link }), sel]));
        }
      });
      list.appendChild(card);
    });
    dropZone(list, '.wb-item', function (from, to) {
      if (from.kind !== 'item' || from.sid !== s.id) return;
      var x = s.items.splice(from.i, 1)[0]; if (to > from.i) to--; s.items.splice(to, 0, x); renderPage(); changed(true);
    }, ['item']);
    wrap.appendChild(list);
    if (s.items.length < 12) wrap.appendChild(h('button', { type: 'button', class: 'btn btn-ghost btn-sm', onclick: function () { s.items.push(blankItem()); renderPage(); changed(true); } }, ['+ ' + L.addItem]));
    return wrap;
  }
  function scrollPreview(id) {
    try { var d = $('#wb-iframe').contentDocument, el = d && d.getElementById(id); if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' }); } catch (e) {}
  }
  function txt(s, f, label, area, max, hint) {
    var inp = h(area ? 'textarea' : 'input', { maxlength: max, rows: area ? (f === 'lines' ? 7 : 5) : null, oninput: function () { s[f] = this.value; changed(); } });
    inp.value = s[f] || '';
    return h('label', { class: 'field' }, [h('span', { text: label }), inp, hint ? h('small', { class: 'muted', text: hint }) : null]);
  }
  function field(s, f) {
    // Sections saved before a field existed: lists start empty, text starts blank.
    if ((f === 'photos' || f === 'buttons' || f === 'items') && !Array.isArray(s[f])) s[f] = [];
    if (f === 'video' && typeof s.video !== 'string') s.video = '';
    switch (f) {
      case 'heading': return txt(s, f, s.type === 'sign' ? L.sigName : L.heading, false, 120);
      case 'kicker': return txt(s, f, L.kicker, false, 60);
      case 'text': return txt(s, f, L.text, true, 3000, L.textHint);
      case 'lines': return txt(s, f, L.lines, true, 1000);
      case 'label': return txt(s, f, L.label, false, 40);
      case 'photo': {
        var u = s.photo ? urlOf(s.photo) : '';
        return h('div', { class: 'field' }, [h('span', { text: s.type === 'sign' ? L.sigPhoto : L.photo }), h('div', { class: 'wb-thumbs' }, u ? [h('span', {}, [h('img', { src: u, alt: '' }), h('button', { type: 'button', 'aria-label': L.remove, onclick: function () { s.photo = ''; renderPage(); changed(true); } }, ['×'])])] : [h('small', { class: 'muted', text: L.none })]),
          h('button', { type: 'button', class: 'btn btn-ghost btn-sm', onclick: function () { pick(false, s.photo ? [s.photo] : [], function (paths) { s.photo = paths[0] || ''; renderPage(); changed(true); }); } }, [L.choose])]);
      }
      case 'video': return filmField(s);
      case 'layout': return h('label', { class: 'field' }, [h('span', { text: L.layout }), h('select', { onchange: function () { s.layout = this.value; changed(true); } }, [h('option', { value: 'grid', selected: s.layout !== 'strip' || null, text: L.layoutGrid }), h('option', { value: 'strip', selected: s.layout === 'strip' || null, text: L.layoutStrip })])]);
      case 'items': return itemsField(s);
      case 'style': { var o = styles[s.type] || {}; return h('label', { class: 'field' }, [h('span', { text: L.layout }), h('select', { onchange: function () { s.style = this.value; changed(true); } }, Object.keys(o).map(function (k) { return h('option', { value: k, selected: s.style === k || null, text: o[k] }); }))]); }
      case 'photos': {
        return h('div', { class: 'field' }, [h('span', { text: s.type === 'hero' ? L.slides : L.photos }), h('div', { class: 'wb-thumbs' }, s.photos.map(function (ph, k) { return h('span', {}, [h('img', { src: urlOf(ph), alt: '' }), h('button', { type: 'button', 'aria-label': L.remove, onclick: function () { s.photos.splice(k, 1); renderPage(); changed(true); } }, ['×'])]); })),
          h('button', { type: 'button', class: 'btn btn-ghost btn-sm', onclick: function () { pick(true, s.photos, function (paths) { s.photos = paths; renderPage(); changed(true); }); } }, [L.chooseMany])]);
      }
      case 'buttons': {
        return h('div', { class: 'field' }, [h('span', { text: L.buttons }), h('div', { class: 'wb-checks' }, Object.keys(btnNames).map(function (k) {
          return h('label', {}, [h('input', { type: 'checkbox', checked: s.buttons.indexOf(k) >= 0 || null, onchange: function () { var i = s.buttons.indexOf(k); if (this.checked && i < 0) s.buttons.push(k); if (!this.checked && i >= 0) s.buttons.splice(i, 1); changed(true); } }), btnNames[k]]);
        }))]);
      }
      case 'side': return h('label', { class: 'field' }, [h('span', { text: L.side }), h('select', { onchange: function () { s.side = this.value; changed(true); } }, [h('option', { value: 'right', selected: s.side !== 'left' || null, text: L.right }), h('option', { value: 'left', selected: s.side === 'left' || null, text: L.left }), h('option', { value: 'bg', selected: s.side === 'bg' || null, text: L.behind })])]);
      case 'count': return h('label', { class: 'field' }, [h('span', { text: L.count }), h('select', { onchange: function () { s.count = +this.value; changed(true); } }, [3, 4, 6, 8, 9, 12].map(function (n) { return h('option', { value: n, selected: +s.count === n || null, text: n }); }))]);
      case 'map': return h('label', { class: 'row', style: 'gap:6px;align-items:center;font-size:14px;margin-bottom:8px' }, [h('input', { type: 'checkbox', checked: s.map || null, onchange: function () { s.map = this.checked; changed(true); } }), L.map]);
      case 'link': {
        var other = h('input', { type: 'url', placeholder: 'https://…', value: /^(https?:|tel:|mailto:)/.test(s.link) ? s.link : '', oninput: function () { s.link = this.value.trim(); changed(); } });
        var opts = [h('option', { value: '', text: '—' })];
        var g1 = h('optgroup', { label: L.pagesGroup }); site.pages.forEach(function (pg) { if (!pg.link) g1.appendChild(h('option', { value: '/' + pg.slug, selected: s.link === '/' + pg.slug || null, text: pg.title })); }); opts.push(g1);
        var g2 = h('optgroup', { label: L.bsGroup }); Object.keys(btnNames).forEach(function (k) { g2.appendChild(h('option', { value: k, selected: s.link === k || null, text: btnNames[k] })); }); opts.push(g2);
        opts.push(h('option', { value: '_url', selected: /^(https?:|tel:|mailto:)/.test(s.link) || null, text: L.otherUrl }));
        var sel = h('select', { onchange: function () { if (this.value === '_url') { other.hidden = false; s.link = other.value.trim(); other.focus(); } else { other.hidden = true; s.link = this.value; } changed(true); } }, opts);
        other.hidden = !/^(https?:|tel:|mailto:)/.test(s.link);
        return h('label', { class: 'field' }, [h('span', { text: L.link }), sel, other, h('small', { class: 'muted', text: L.linkHint })]);
      }
    }
    return document.createTextNode('');
  }

  /* A film behind a section: choose one of the business's films, or add one (made small in the browser first). */
  function filmField(s) {
    var cur = films.filter(function (x) { return x.video === s.video; })[0];
    var st = h('small', { class: 'muted' }), inp = h('input', { type: 'file', accept: 'video/mp4,video/webm,video/quicktime,.mov', style: 'display:none' });
    var sel = h('select', { onchange: function () { s.video = this.value; renderPage(); changed(true); } }, [h('option', { value: '', text: L.filmNone })].concat(
      films.map(function (x, i) { return h('option', { value: x.video, selected: s.video === x.video || null, text: x.name || (L.film + ' ' + (films.length - i)) }); })));
    inp.addEventListener('change', function () {
      var f = this.files[0]; if (!f) return; inp.value = '';
      st.textContent = L.filmShrink;
      shrinkFilm(f, function (pc) { st.textContent = L.filmShrink + ' ' + pc + '%'; }).catch(function (e) {
        if (f.size > 40 * 1024 * 1024) throw L.filmBig;
        return { blob: f, poster: null, ext: (f.name.split('.').pop() || 'mp4').toLowerCase() };
      }).then(function (out) {
        st.textContent = L.filmSend;
        var fd = new FormData(); fd.append('video', out.blob, 'film.' + out.ext); if (out.poster) fd.append('poster', out.poster, 'still.jpg');
        fd.append('name', f.name.replace(/\.[^.]+$/, '')); fd.append('_token', csrf);
        return fetch(urls.video, { method: 'POST', body: fd, headers: { 'Accept': 'application/json' }, credentials: 'same-origin' }).then(function (r) { return r.json().then(function (j) { if (!r.ok) throw (j.message || (j.errors && j.errors.video && j.errors.video[0]) || L.saveFail); return j; }); });
      }).then(function (j) {
        films.unshift({ video: j.video, poster: j.poster, url: j.url, posterUrl: j.posterUrl, name: j.name }); s.video = j.video; renderPage(); changed(true);
      }).catch(function (e) { st.textContent = typeof e === 'string' ? e : L.filmBad; });
    });
    return h('div', { class: 'field' }, [h('span', { text: L.film }),
      cur && cur.posterUrl ? h('div', { class: 'wb-thumbs' }, [h('span', {}, [h('img', { src: cur.posterUrl, alt: '' })])]) : null,
      sel,
      h('div', { class: 'row', style: 'gap:8px;align-items:center;margin-top:6px;flex-wrap:wrap' }, [
        h('button', { type: 'button', class: 'btn btn-ghost btn-sm', onclick: function () { inp.click(); } }, [L.filmAdd]),
        cur ? h('button', { type: 'button', class: 'btn btn-ghost btn-sm', onclick: function () { delFilm(cur.video); } }, [L.filmRemove]) : null, inp]),
      st, h('small', { class: 'muted', text: L.filmHint })]);
  }
  function delFilm(path) {
    if (!confirm(L.filmDel)) return;
    var fd = new FormData(); fd.append('path', path); fd.append('_token', csrf);
    fetch(urls.delVideo, { method: 'POST', body: fd, headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { return r.json().then(function (j) { if (!r.ok) throw j; return j; }); })
      .then(function () { films = films.filter(function (x) { return x.video !== path; }); site.pages.forEach(function (pg) { pg.sections.forEach(function (x) { if (x.video === path) x.video = ''; }); }); renderPage(); changed(true); })
      .catch(function (j) { alert((j && j.message) || L.saveFail); });
  }
  /* Plays the film into a small canvas and records it again: at most 20 seconds, 960 wide, no sound, about 1.4 Mbit/s. */
  function shrinkFilm(file, prog) {
    return new Promise(function (resolve, reject) {
      var kinds = ['video/mp4;codecs=avc1.42E01F', 'video/mp4;codecs=avc1', 'video/mp4', 'video/webm;codecs=vp9', 'video/webm;codecs=vp8', 'video/webm'];
      var mime = window.MediaRecorder ? kinds.filter(function (t) { try { return MediaRecorder.isTypeSupported(t); } catch (e) { return false; } })[0] : null;
      var c = document.createElement('canvas');
      if (!mime || !c.captureStream) { reject('nocodec'); return; }
      var v = document.createElement('video'); v.muted = true; v.playsInline = true; v.preload = 'auto'; v.src = URL.createObjectURL(file);
      v.onerror = function () { reject('unreadable'); };
      v.onloadedmetadata = function () {
        var W = Math.min(960, v.videoWidth || 960), H = Math.round(W * (v.videoHeight || 540) / (v.videoWidth || 960) / 2) * 2;
        c.width = W; c.height = H; var g = c.getContext('2d');
        var rec = new MediaRecorder(c.captureStream(24), { mimeType: mime, videoBitsPerSecond: 1400000 }), parts = [], dur = Math.min(20, v.duration || 20), poster = null, stopped = false;
        rec.ondataavailable = function (e) { if (e.data && e.data.size) parts.push(e.data); };
        rec.onstop = function () {
          URL.revokeObjectURL(v.src);
          var done = function () { resolve({ blob: new Blob(parts, { type: mime.split(';')[0] }), poster: poster, ext: mime.indexOf('mp4') >= 0 ? 'mp4' : 'webm' }); };
          if (poster) done(); else c.toBlob(function (b) { poster = b; done(); }, 'image/jpeg', .78);
        };
        var draw = function () {
          if (stopped) return;
          g.drawImage(v, 0, 0, W, H);
          if (!poster && v.currentTime > Math.min(1.5, dur / 3)) { poster = 'pending'; c.toBlob(function (b) { poster = b; }, 'image/jpeg', .78); }
          prog(Math.min(99, Math.round(v.currentTime / dur * 100)));
          if (v.currentTime >= dur || v.ended) { stopped = true; v.pause(); if (poster === 'pending') poster = null; rec.stop(); return; }
          requestAnimationFrame(draw);
        };
        v.onplaying = function () { if (rec.state === 'inactive') { rec.start(1000); draw(); } };
        v.play().catch(function () { reject('noplay'); });
      };
    });
  }

  /* Photo picker */
  var dlg = $('#wb-photos'), pickMany = false, picked = [], onPick = null;
  function pick(many, current, cb) { pickMany = many; picked = current.slice(); onPick = cb; renderLib(); dlg.showModal(); }
  function renderLib() {
    var box = $('#wb-lib'); box.innerHTML = '';
    lib.forEach(function (ph) {
      var on = picked.indexOf(ph.path) >= 0;
      box.appendChild(h('figure', {}, [
        h('button', { type: 'button', class: 'pick' + (on ? ' on' : ''), 'aria-pressed': on ? 'true' : 'false', onclick: function () {
          if (!pickMany) { onPick([ph.path]); dlg.close(); return; }
          var i = picked.indexOf(ph.path); if (i >= 0) picked.splice(i, 1); else picked.push(ph.path); onPick(picked.slice()); renderLib();
        } }, [h('img', { src: ph.url, alt: '', loading: 'lazy' })]),
        pickedOwn.indexOf(ph.path) >= 0 ? h('button', { type: 'button', class: 'del', onclick: function () { delPhoto(ph.path); } }, [L.removePhoto]) : null,
      ]));
    });
  }
  dlg.querySelector('[data-close]').addEventListener('click', function () { dlg.close(); });
  $('#wb-upload').addEventListener('change', function () {
    var files = Array.prototype.slice.call(this.files), st = $('#wb-up-state'), inp = this;
    var next = function () {
      var f = files.shift();
      if (!f) { st.textContent = ''; inp.value = ''; return; }
      st.textContent = L.uploading + ' ' + f.name;
      var fd = new FormData(); fd.append('photo', f); fd.append('_token', csrf);
      fetch(urls.photo, { method: 'POST', body: fd, headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
        .then(function (r) { return r.json().then(function (j) { if (!r.ok) throw j; return j; }); })
        .then(function (j) { lib.unshift({ path: j.path, url: j.url }); pickedOwn.push(j.path); if (pickMany) { picked.push(j.path); onPick(picked.slice()); } renderLib(); next(); })
        .catch(function (j) { st.textContent = (j && (j.message || (j.errors && j.errors.photo && j.errors.photo[0]))) || L.saveFail; files = []; inp.value = ''; });
    };
    next();
  });
  function delPhoto(path) {
    if (!confirm(L.confirmPhoto)) return;
    var fd = new FormData(); fd.append('path', path); fd.append('_token', csrf);
    fetch(urls.delPhoto, { method: 'POST', body: fd, headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { return r.json().then(function (j) { if (!r.ok) throw j; return j; }); })
      .then(function () {
        lib = lib.filter(function (x) { return x.path !== path; }); picked = picked.filter(function (x) { return x !== path; });
        site.pages.forEach(function (pg) { pg.sections.forEach(function (s) { if (s.photo === path) s.photo = ''; if (s.photos) s.photos = s.photos.filter(function (x) { return x !== path; }); }); });
        renderLib(); renderPage(); changed(true);
      })
      .catch(function (j) { alert((j && j.message) || L.saveFail); });
  }

  /* Look */
  function renderLook() {
    $$('#wb-templates .de-tpl').forEach(function (b) { b.classList.toggle('on', b.dataset.tpl === site.template); });
    $('[data-look=hero]').value = site.hero || ''; $('[data-look=head]').value = site.head || ''; $('[data-look=body]').value = site.body || '';
    $('#wb-accent-tpl').checked = !site.accent; if (site.accent) $('[data-look=accent]').value = site.accent;
  }
  $$('#wb-templates .de-tpl').forEach(function (b) { b.addEventListener('click', function () { site.template = b.dataset.tpl; renderLook(); changed(true); }); });
  ['hero', 'head', 'body'].forEach(function (k) { $('[data-look=' + k + ']').addEventListener('change', function () { site[k] = this.value; changed(true); }); });
  $('[data-look=accent]').addEventListener('input', function () { site.accent = this.value; $('#wb-accent-tpl').checked = false; changed(); });
  $('#wb-accent-tpl').addEventListener('change', function () { site.accent = this.checked ? '' : $('[data-look=accent]').value; changed(true); });
  /* Footer and search */
  $$('[data-more]').forEach(function (el) { el.value = site[el.dataset.more] || ''; el.addEventListener('input', function () { site[el.dataset.more] = el.value; changed(); }); });
  $$('[data-social]').forEach(function (el) { el.value = (site.social || {})[el.dataset.social] || ''; el.addEventListener('input', function () { site.social = site.social || {}; site.social[el.dataset.social] = el.value.trim(); changed(); }); });

  $('#wb-layout').addEventListener('click', function () {
    if (!confirm(L.confirmLayout)) return;
    var fd = new FormData(); fd.append('template', site.template); fd.append('_token', csrf);
    fetch(urls.layout, { method: 'POST', body: fd, headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { if (!r.ok) throw r; return r.json(); })
      .then(function (j) { site.pages[0].sections = j.sections; cur = 0; open = null; $('[data-tab=pages]').click(); renderPages(); changed(true); })
      .catch(function () { alert(L.saveFail); });
  });
  renderLook(); renderPages(); preview();
})();
</script>
@endsection
