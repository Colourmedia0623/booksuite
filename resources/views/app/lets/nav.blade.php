@php $r = $restaurant; $on = fn (...$n) => request()->routeIs(...$n) ? 'on' : ''; @endphp
<nav class="tabs" style="margin-bottom:16px;flex-wrap:wrap" aria-label="Holiday lets">
  <a class="{{ request()->routeIs('app.lets.index') || (request()->routeIs('app.stays.type.*') && ! request()->routeIs('app.stays.type.new')) ? 'on' : '' }}" href="{{ route('app.lets.index', $r) }}">Properties</a>
  <a class="{{ $on('app.lets.year') }}" href="{{ route('app.lets.year', $r) }}">Year calendar</a>
  <a class="{{ $on('app.lets.rates', 'app.lets.ratecal') }}" href="{{ route('app.lets.rates', $r) }}">Rates calendar</a>
  <a class="{{ $on('app.lets.bulk', 'app.lets.bulk.run') }}" href="{{ route('app.lets.bulk', $r) }}">Bulk rates</a>
  <a class="{{ $on('app.lets.payments') }}" href="{{ route('app.lets.payments', $r) }}">Guest payments</a>
  <a class="{{ $on('app.lets.owners', 'app.lets.owner') }}" href="{{ route('app.lets.owners', $r) }}">Owners</a>
  <a class="{{ $on('app.lets.payouts') }}" href="{{ route('app.lets.payouts', $r) }}">Owner payouts</a>
  <a class="{{ $on('app.lets.reports') }}" href="{{ route('app.lets.reports', $r) }}">Reports</a>
  <a class="{{ $on('app.lets.widgets') }}" href="{{ route('app.lets.widgets', $r) }}">Website &amp; widgets</a>
  <a class="{{ $on('app.lets.settings') }}" href="{{ route('app.lets.settings', $r) }}">Settings</a>
</nav>
