@php $app = config('booksuite.app_url'); $site = config('booksuite.site_url'); @endphp
<section class="x-cta">
  <div class="x-wrap x-cta-grid">
    <div>
      <h2>Less software to juggle. More time for your guests.</h2>
      <p>Set up your tables and hours this afternoon and take your first online booking tonight. Every feature is free for {{ config('booksuite.trial_days') }} days.</p>
      <div class="x-ctas"><a class="btn btn-lg x-btn-light" href="{{ $app }}/signup">Start free trial</a><a class="btn btn-lg x-btn-line" href="{{ $site }}/contact">Book a demo</a><a class="btn btn-lg x-btn-line" href="{{ $site }}/demos">Live demos</a></div>
    </div>
    @include('public.partials.ph', ['key' => 'home-cta', 'ratio' => '2 / 1', 'class' => 'x-cta-img'])
  </div>
</section>
