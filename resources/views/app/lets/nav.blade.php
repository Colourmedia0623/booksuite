@php $r = $restaurant; $on = fn (...$n) => request()->routeIs(...$n) ? 'on' : ''; @endphp
<nav class="tabs" style="margin-bottom:16px;flex-wrap:wrap" aria-label="{{ __('Holiday lets') }}">
  <a class="{{ request()->routeIs('app.lets.index') || (request()->routeIs('app.stays.type.*') && ! request()->routeIs('app.stays.type.new')) ? 'on' : '' }}" href="{{ route('app.lets.index', $r) }}">{{ __('Properties') }}</a>
  <a class="{{ $on('app.lets.year') }}" href="{{ route('app.lets.year', $r) }}">{{ __('Year calendar') }}</a>
  <a class="{{ $on('app.lets.rates', 'app.lets.ratecal') }}" href="{{ route('app.lets.rates', $r) }}">{{ __('Rates calendar') }}</a>
  <a class="{{ $on('app.lets.bulk', 'app.lets.bulk.run') }}" href="{{ route('app.lets.bulk', $r) }}">{{ __('Bulk rates') }}</a>
  <a class="{{ $on('app.lets.changeovers') }}" href="{{ route('app.lets.changeovers', $r) }}">{{ __('Changeovers') }}</a>
  <a class="{{ $on('app.lets.jobs') }}" href="{{ route('app.lets.jobs', $r) }}">{{ __('Jobs') }}</a>
  <a class="{{ $on('app.lets.channels') }}" href="{{ route('app.lets.channels', $r) }}">{{ __('Listing sites') }}</a>
  <a class="{{ $on('app.lets.payments') }}" href="{{ route('app.lets.payments', $r) }}">{{ __('Guest payments') }}</a>
  <a class="{{ $on('app.lets.owners', 'app.lets.owner') }}" href="{{ route('app.lets.owners', $r) }}">{{ __('Owners') }}</a>
  <a class="{{ $on('app.lets.payouts') }}" href="{{ route('app.lets.payouts', $r) }}">{{ __('Owner payouts') }}</a>
  <a class="{{ $on('app.lets.reviews') }}" href="{{ route('app.lets.reviews', $r) }}">{{ __('Reviews') }}</a>
  <a class="{{ $on('app.lets.reports') }}" href="{{ route('app.lets.reports', $r) }}">{{ __('Reports') }}</a>
  <a class="{{ $on('app.lets.widgets') }}" href="{{ route('app.lets.widgets', $r) }}">{{ __('Website & widgets') }}</a>
  <a class="{{ $on('app.lets.settings') }}" href="{{ route('app.lets.settings', $r) }}">{{ __('Settings') }}</a>
</nav>
