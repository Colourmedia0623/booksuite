@php $app = config('booksuite.app_url'); $site = config('booksuite.site_url'); @endphp
<section class="x-cta">
  <div class="x-wrap x-cta-grid">
    <div>
      <h2>{{ __('Less software to juggle. More time for your guests.') }}</h2>
      <p>{{ __('Set up your tables and hours this afternoon and take your first online booking tonight. Every feature is free for :v1 days.', ['v1' => (config('booksuite.trial_days'))]) }}</p>
      <div class="x-ctas"><a class="btn btn-lg x-btn-light" href="{{ $app }}/signup">{{ __('Start free trial') }}</a><a class="btn btn-lg x-btn-line" href="{{ $site }}/contact">{{ __('Book a demo') }}</a><a class="btn btn-lg x-btn-line" href="{{ $site }}/demos">{{ __('Live demos') }}</a></div>
    </div>
    @include('public.partials.ph', ['key' => 'home-cta', 'ratio' => '2 / 1', 'class' => 'x-cta-img'])
  </div>
</section>
