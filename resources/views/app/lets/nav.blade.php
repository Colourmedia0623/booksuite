@php $r = $restaurant; @endphp
<nav class="tabs" style="margin-bottom:16px" aria-label="Holiday lets">
  <a class="{{ request()->routeIs('app.lets.index') || (request()->routeIs('app.stays.type.*') && ! request()->routeIs('app.stays.type.new')) ? 'on' : '' }}" href="{{ route('app.lets.index', $r) }}">Properties</a>
  <a class="{{ request()->routeIs('app.lets.rates', 'app.lets.ratecal') ? 'on' : '' }}" href="{{ route('app.lets.rates', $r) }}">Rates calendar</a>
  <a class="{{ request()->routeIs('app.lets.bulk', 'app.lets.bulk.run') ? 'on' : '' }}" href="{{ route('app.lets.bulk', $r) }}">Bulk rates</a>
  <a href="{{ route('app.stays', $r) }}">Bookings calendar</a>
  <a class="{{ request()->routeIs('app.lets.owners', 'app.lets.owner') ? 'on' : '' }}" href="{{ route('app.lets.owners', $r) }}">Owners</a>
  <a class="{{ request()->routeIs('app.lets.widgets') ? 'on' : '' }}" href="{{ route('app.lets.widgets', $r) }}">Website &amp; widgets</a>
  <a class="{{ request()->routeIs('app.lets.settings') ? 'on' : '' }}" href="{{ route('app.lets.settings', $r) }}">Settings</a>
</nav>
