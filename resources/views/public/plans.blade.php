<div class="plans">
  @foreach ($plans as $key => $p)
    <div class="plan {{ ! empty($p['popular']) ? 'pop' : '' }}" data-plan="{{ $key }}" data-all="{{ \App\Support\Addons::coversAll($key) ? 1 : 0 }}" role="button" tabindex="0" aria-pressed="false" aria-controls="modules">
      <h3>{{ $p['name'] }}</h3>
      <div class="price">£{{ $p['month'] }}<small>{{ __('/month') }}</small></div>
      <p class="muted">{{ $p['blurb'] }}</p>
      <ul>@foreach ($p['features'] as $f)<li>{{ $f }}</li>@endforeach</ul>
      @include('partials.plan-modules', ['key' => $key])
      <a class="btn {{ ! empty($p['popular']) ? 'btn-grad' : 'btn-ghost' }} btn-block" href="{{ config('booksuite.app_url') }}/signup?plan={{ $key }}">{{ __('Start free trial') }}</a>
    </div>
  @endforeach
</div>
<p class="muted" style="text-align:center;margin-top:18px">{{ __('Every plan includes Tables and the Fulfilment and takeaway module. On Starter and Growth, add any other module for £:v1 a month; Pro includes every module. Prices exclude VAT. Pay yearly and get two months free.', ['v1' => (config('booksuite.addons.month'))]) }}</p>
