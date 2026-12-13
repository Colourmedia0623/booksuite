<nav class="tabs" style="margin-bottom:16px">
  @foreach (['app.stays' => 'Calendar', 'app.stays.housekeeping' => 'Housekeeping', 'app.stays.reports' => 'Reports', 'app.stays.setup' => 'Rooms & prices'] as $route => $label)
    <a class="{{ request()->routeIs($route) ? 'on' : '' }}" href="{{ route($route, $restaurant) }}">{{ $label }}</a>
  @endforeach
</nav>
