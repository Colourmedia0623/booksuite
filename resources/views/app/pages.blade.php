@extends('layouts.app')
@section('title', __('Your pages'))
@section('heading', __('Your pages'))
@php $r = $restaurant; @endphp
@section('content')
<div style="max-width:1040px">
  <p class="muted" style="margin-top:0;max-width:820px">{{ __('Every page your customers use, for each part of BookSuite you have. Open one to see it as a customer does, or copy its link for your website, emails, social media or a QR code.') }} <b>{{ __('See the demo') }}</b> {{ __('opens a demo business’s version, to show someone how it works.') }}</p>
  @if (session('status'))<p class="notice">{{ session('status') }}</p>@endif
  @php $wsLive = \App\Support\SiteBuilder::live($r) !== null; @endphp
  <div class="notice" style="max-width:820px">@include('partials.icon', ['name' => 'browser'])
    @if ($wsLive)<span>{{ __('Your website is live at') }} <a href="{{ \App\Support\SiteBuilder::address($r) }}" target="_blank" rel="noopener">{{ preg_replace('#^https://#', '', (string) \App\Support\SiteBuilder::address($r)) }}</a>. <a href="{{ route('app.website', $r) }}">{{ __('Edit it') }}</a></span>
    @elseif ($r->allows('website'))<span>{{ __('No website yet? Build one with your menu and booking form built in.') }} <a href="{{ route('app.website', $r) }}">{{ __('Open Website') }}</a></span>
    @else<span>{{ __('No website yet? The Website module builds one with your menu and booking form built in, at your own address.') }} <a href="{{ route('app.settings.modules', $r) }}">{{ __('See modules') }}</a></span>@endif
  </div>

  @php $gl = \App\Support\PublicPages::google($r); @endphp
  @if ($gl)
    <section class="card yp-google" id="google">
      <h2 class="yp-h">@include('partials.icon', ['name' => 'globe']) {{ __('Put your booking links on Google') }}</h2>
      <p class="muted yp-about">{{ __('When people find :v1 on Google Search or Maps, these links give them buttons to book or order with you directly: no fees, and the bookings land in BookSuite.', ['v1' => ($r->name)]) }}</p>
      <ol class="yp-steps">
        <li>{{ __('On your phone or computer, sign in to the Google account that manages your business, then search Google for') }} <b>{{ $r->name }}</b>{{ __(':v1. Your business profile appears with editing buttons.', ['v1' => ($r->town ? ' ' . $r->town : '')]) }}</li>
        <li>{{ __('Choose') }} <b>{{ __('Edit profile') }}</b>{{ __(', then') }} <b>{{ __('Contact') }}</b>{{ __('. (On a phone:') }} <b>{{ __('Edit profile') }}</b>{{ __(', then scroll to the links.) Some businesses see a separate') }} <b>{{ __('Bookings') }}</b> {{ __('button instead.') }}</li>
        <li>{{ __('Paste each link below into the box Google names, and press') }} <b>{{ __('Save') }}</b>{{ __('. Google may take a few days to check the change.') }}</li>
      </ol>
      <ul class="yp-list">
        @foreach ($gl as [$box, $what, $url])
          <li>
            <div class="yp-name"><b>{{ $box }}</b><span class="yp-note" style="background:none;padding:0;color:inherit">{{ $what }}</span><span class="yp-url">{{ preg_replace('#^https?://#', '', $url) }}</span></div>
            <div class="yp-acts"><button type="button" class="btn btn-ghost btn-sm" data-copy="{{ $url }}">{{ __('Copy link') }}</button></div>
          </li>
        @endforeach
      </ul>
      <p class="muted" style="font-size:13px;margin:10px 0 0">{{ __('If Google already shows a booking button from another company, you can choose BookSuite’s link as the one it uses, in the same place. Don’t have a Google business profile yet? Create one free at business.google.com.') }}</p>
    </section>
  @endif

  <div class="yp-grid">
    @foreach ($mine as $key => $m)
      <section class="card yp-card" id="{{ $key }}">
        <h2 class="yp-h">@include('partials.icon', ['name' => $m['icon']]) {{ $m['name'] }}</h2>
        <p class="muted yp-about">{{ $m['about'] }}</p>
        @if ($m['pages'])
          <ul class="yp-list">
            @foreach ($m['pages'] as $pg)
              <li>
                <div class="yp-name"><b>{{ $pg[0] }}</b>@if (! empty($pg[2]))<span class="yp-note">{{ $pg[2] }}</span>@endif<span class="yp-url">{{ preg_replace('#^https?://#', '', $pg[1]) }}</span></div>
                <div class="yp-acts"><button type="button" class="btn btn-ghost btn-sm" data-copy="{{ $pg[1] }}">{{ __('Copy link') }}</button><a class="btn btn-sm" href="{{ $pg[1] }}" target="_blank" rel="noopener">{{ __('Open ↗') }}</a></div>
              </li>
            @endforeach
          </ul>
        @endif
        @if ($m['admin'])
          <p class="yp-admin">@foreach ($m['admin'] as $ad)<a href="{{ $ad[1] }}">{{ $ad[0] }} →</a>@endforeach</p>
        @endif
        @if (! empty($demoPages[$key]['pages']))
          <div class="yp-demo">
            <span>{{ __('See the demo') }} <small class="muted">· {{ $demoPages[$key]['biz']->name }}</small></span>
            <span class="yp-demo-links">@foreach ($demoPages[$key]['pages'] as $dp)<a href="{{ $dp[1] }}" target="_blank" rel="noopener">{{ $dp[0] }} ↗</a>@endforeach</span>
          </div>
        @endif
      </section>
    @endforeach
  </div>
  @if (! $mine)<p class="muted">{{ __('There are no customer pages yet. They appear here as each part of BookSuite is switched on.') }}</p>@endif
  <p class="muted" style="font-size:13.5px">{{ __('Booking forms and buttons to put on your own website are under') }} <a href="{{ route('app.settings.widget', $r) }}">{{ __('On your website') }}</a>.</p>

  @if ($super)
    <form class="card" method="post" action="{{ route('app.pages.demos', $r) }}" style="margin-top:20px">@csrf
      <h2 style="margin-top:0">{{ __('Demos for each module') }} <small class="muted">{{ __('(super admin)') }}</small></h2>
      <p class="muted" style="margin-top:0">{{ __('The business whose pages') }} <b>{{ __('See the demo') }}</b> {{ __('opens, in every business’s admin. Left on automatic, it’s the first demo business that has the module.') }}</p>
      <div class="yp-demo-grid">
        @foreach (\App\Support\Modules::LIST as $key => $mod)
          <label class="field"><span>{{ $mod[0] }}</span>
            <select name="demo[{{ $key }}]">
              <option value="">{{ __('Automatic:v1', ['v1' => (($demos[$key] ?? null) ? ': ' . $demos[$key]->name : ': none yet')]) }}</option>
              @foreach ($allBiz as $b)<option value="{{ $b->id }}" @selected(((json_decode((string) \App\Support\Platform::get('module_demos'), true) ?: [])[$key] ?? null) == $b->id)>{{ $b->name }}</option>@endforeach
            </select>
          </label>
        @endforeach
      </div>
      <button class="btn btn-primary">{{ __('Save demos') }}</button>
    </form>
  @endif
</div>
<style>
.yp-google { margin: 0 0 16px; }
.yp-steps { margin: 4px 0 14px; padding-left: 20px; line-height: 1.55; font-size: 14.5px; }
.yp-steps li { margin-bottom: 4px; }
.yp-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 480px), 1fr)); gap: 16px; margin-bottom: 16px; align-items: start; }
.yp-card { margin: 0; display: flex; flex-direction: column; }
.yp-h { display: flex; align-items: center; gap: 8px; margin: 0 0 4px; }
.yp-about { font-size: 13.5px; margin: 0 0 10px; }
.yp-list { list-style: none; padding: 0; margin: 0; }
.yp-list li { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 9px 0; border-top: 1px solid var(--line, #e6e2da); }
.yp-name { min-width: 0; }
.yp-name b { display: block; font-size: 14.5px; }
.yp-note { display: block; font-size: 12.5px; color: #8b1c1c; }
.yp-url { display: block; font-size: 12px; color: var(--ink-3, #777); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 300px; }
.yp-acts { display: flex; gap: 6px; flex-shrink: 0; }
.yp-admin { display: flex; flex-wrap: wrap; gap: 6px 16px; margin: 10px 0 0; font-size: 13.5px; }
.yp-demo { margin-top: 12px; padding-top: 12px; display: flex; flex-wrap: wrap; gap: 6px 12px; align-items: baseline; font-size: 13.5px; border-top: 1px dashed var(--line, #e6e2da); }
.yp-demo > span:first-child { font-weight: 600; }
.yp-demo-links { display: flex; flex-wrap: wrap; gap: 4px 14px; }
.yp-demo-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 0 16px; }
</style>
<script>
document.addEventListener('click', function (e) {
  var b = e.target.closest('[data-copy]'); if (!b) { return; }
  var t = b.getAttribute('data-copy'), done = function () { var o = b.textContent; b.textContent = 'Copied'; setTimeout(function () { b.textContent = o; }, 1500); };
  if (navigator.clipboard) { navigator.clipboard.writeText(t).then(done, function () {}); } else { var i = document.createElement('input'); i.value = t; document.body.appendChild(i); i.select(); try { document.execCommand('copy'); done(); } catch (x) {} i.remove(); }
});
</script>
@endsection
