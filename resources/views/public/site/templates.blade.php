@extends('layouts.site')
@section('title', __('Website templates · BookSuite'))
@section('description', 'Website templates for restaurants, cafés, pubs and hotels, with your menu and booking form built in. See each one live.')
@php $site = config('booksuite.site_url'); $app = config('booksuite.app_url'); @endphp
@section('content')
<div class="page-head center">
  <p class="eyebrow">{{ __('Website module') }}</p>
  <h1>{{ __('Website templates') }}</h1>
  <p class="sub">{{ __('Pick a look, then make it yours: your words, your photos, your colours. Your menu, opening times and booking form are built in. Each demo below is live, made from one of our demo businesses.') }}</p>
  <p class="tp-note">{{ __('These are a sample of the templates available. We can also create a custom template for your business, in your own style.') }} <a href="{{ $site }}/contact">{{ __('Contact us for details') }}</a>.</p>
</div>
<section class="section" style="padding-top:10px">
  <div class="tp-grid">
    @foreach ($templates as $k => $t)
      @php $ac = $t['accent'] === 'brand' ? '#4f5b37' : $t['accent']; @endphp
      <article class="tp-card">
        <a class="tp-shot" href="{{ $site }}/templates/{{ $k }}" target="_blank" rel="noopener" style="background:{{ $t['bg'] }}" aria-label="{{ __('Open the :v1 demo', ['v1' => __($t['name'])]) }}">
          <iframe src="{{ $site }}/templates/{{ $k }}" loading="lazy" tabindex="-1" aria-hidden="true" title="{{ __($t['name']) }}"></iframe>
        </a>
        <div class="tp-body">
          <h3><span class="tp-dot" style="background:{{ $ac }}"></span>{{ __($t['name']) }}</h3>
          <p>{{ __($t['blurb']) }}</p>
          <a class="tp-link" href="{{ $site }}/templates/{{ $k }}" target="_blank" rel="noopener">{{ __('See the live demo') }} →</a>
        </div>
      </article>
    @endforeach
  </div>
</section>
<section class="section center" style="padding-top:0">
  <div class="tp-custom"><b>{{ __('Want something of your own?') }}</b><p>{{ __('These are a sample of the templates available. We can also design a custom template for your business: your layout, your fonts and colours, with booking, ordering and vouchers built in.') }}</p><a class="btn" href="{{ $site }}/contact">{{ __('Contact us for details') }}</a></div>
  <p class="muted" style="max-width:620px;margin:0 auto 16px">{{ __('Every template has the same sections to drag into place: photos side by side, highlights, tabbed specials, guest words, opening times over a photo, a booking bar and more.') }}</p>
  <a class="btn btn-grad" href="{{ $app }}/signup">{{ __('Start free trial') }}</a> <a class="btn" href="{{ $site }}/modules/website">{{ __('About the Website module') }}</a>
</section>
<style>
.tp-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 22px; max-width: 1180px; margin: 0 auto; }
.tp-card { background: #fff; border: 1px solid #ece6dd; border-radius: 18px; overflow: hidden; display: flex; flex-direction: column; }
.tp-shot { display: block; position: relative; aspect-ratio: 16 / 11; overflow: hidden; border-bottom: 1px solid #ece6dd; }
.tp-shot iframe { position: absolute; top: 0; left: 0; width: 1440px; height: 990px; border: 0; transform: scale(.25); transform-origin: 0 0; pointer-events: none; }
.tp-body { padding: 16px 18px 18px; }
.tp-body h3 { margin: 0 0 4px; display: flex; align-items: center; gap: 8px; }
.tp-dot { width: 12px; height: 12px; border-radius: 50%; display: inline-block; }
.tp-body p { margin: 0 0 10px; color: #575d50; }
.tp-link { font-weight: 700; text-decoration: none; }
.tp-note { max-width: 680px; margin: 14px auto 0; font-size: 15px; color: #575d50; }
.tp-note a { font-weight: 700; }
.tp-custom { max-width: 720px; margin: 0 auto 30px; background: #fff; border: 1px solid #ece6dd; border-radius: 18px; padding: 26px 28px; }
.tp-custom b { display: block; font-size: 20px; margin-bottom: 6px; }
.tp-custom p { margin: 0 0 16px; color: #575d50; }
</style>
<script>
/* Scale each live preview to its card. */
(function () { function fit() { document.querySelectorAll('.tp-shot').forEach(function (a) { var f = a.querySelector('iframe'); f.style.transform = 'scale(' + (a.clientWidth / 1440) + ')'; }); } addEventListener('resize', fit); fit(); })();
</script>
@endsection
