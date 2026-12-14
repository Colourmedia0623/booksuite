@php $stayMgr = auth()->user()->can_($restaurant, 'manager'); @endphp
<nav class="tabs" style="margin-bottom:16px">
  <a class="{{ request()->routeIs('app.stays.desk') ? 'on' : '' }}" href="{{ route('app.stays.desk', $restaurant) }}">Front desk</a>
  <a class="{{ request()->routeIs('app.stays', 'app.stays.show', 'app.stays.folio', 'app.stays.new') ? 'on' : '' }}" href="{{ route('app.stays', $restaurant) }}">Calendar</a>
  <a class="{{ request()->routeIs('app.stays.housekeeping') ? 'on' : '' }}" href="{{ route('app.stays.housekeeping', $restaurant) }}">Housekeeping</a>
  @if ($stayMgr)
    <a class="{{ request()->routeIs('app.stays.reports') ? 'on' : '' }}" href="{{ route('app.stays.reports', $restaurant) }}">Reports</a>
    <a class="{{ request()->routeIs('app.stays.setup', 'app.stays.type.*', 'app.stays.ratecal') ? 'on' : '' }}" href="{{ route('app.stays.setup', $restaurant) }}">Rooms &amp; prices</a>
    <a class="{{ request()->routeIs('app.stays.extras') ? 'on' : '' }}" href="{{ route('app.stays.extras', $restaurant) }}">Extras</a>
    <a class="{{ request()->routeIs('app.stays.offers') ? 'on' : '' }}" href="{{ route('app.stays.offers', $restaurant) }}">Offers &amp; packages</a>
    <a class="{{ request()->routeIs('app.stays.owners', 'app.stays.owner') ? 'on' : '' }}" href="{{ route('app.stays.owners', $restaurant) }}">Owners</a>
    <a class="{{ request()->routeIs('app.stays.widgets') ? 'on' : '' }}" href="{{ route('app.stays.widgets', $restaurant) }}">Website &amp; widgets</a>
  @endif
</nav>
