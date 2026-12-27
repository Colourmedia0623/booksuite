<div class="plans">
  @foreach ($plans as $key => $p)
    <div class="plan {{ ! empty($p['popular']) ? 'pop' : '' }}">
      <h3>{{ $p['name'] }}</h3>
      <div class="price">£{{ $p['month'] }}<small>/month</small></div>
      <p class="muted">{{ $p['blurb'] }}</p>
      <ul>@foreach ($p['features'] as $f)<li>{{ $f }}</li>@endforeach</ul>
      @include('partials.plan-modules', ['key' => $key])
      <a class="btn {{ ! empty($p['popular']) ? 'btn-grad' : 'btn-ghost' }} btn-block" href="{{ config('booksuite.app_url') }}/signup?plan={{ $key }}">Start free trial</a>
    </div>
  @endforeach
</div>
<p class="muted" style="text-align:center;margin-top:18px">Every plan includes Tables and the Fulfilment and takeaway module. On Starter and Growth, add any other module for £{{ config('booksuite.addons.month') }} a month; Pro includes every module. Prices exclude VAT. Pay yearly and get two months free.</p>
