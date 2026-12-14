@php $r = $restaurant; $mgrNav = auth()->user()->can_($r, 'manager'); @endphp
<nav class="tabs desk-tabs reports-nav" style="margin-bottom:14px">
  @if ($mgrNav)<a class="{{ request()->routeIs('app.reports.money') ? 'on' : '' }}" href="{{ route('app.reports.money', $r) }}">Money</a>@endif
  @if ($r->allows('reports'))<a class="{{ request()->routeIs('app.reports') ? 'on' : '' }}" href="{{ route('app.reports', $r) }}">Table bookings</a>@endif
  @if ($mgrNav && $r->allows('stays'))<a href="{{ route('app.stays.reports', $r) }}">Rooms</a>@endif
  @if ($r->allows('leisure'))@foreach (\App\Support\Leisure::enabled($r) as $k)<a href="{{ route('app.spa.dashboard', [$r, 'area' => $k]) }}">{{ \App\Support\Leisure::AREAS[$k][0] }}</a>@endforeach @endif
  @if ($mgrNav && $r->allows('stock'))<a href="{{ route('app.stock.report', $r) }}">Stock</a>@endif
  @if ($mgrNav && $r->allows('pos'))<a href="{{ route('app.tills', $r) }}">Till cash-ups</a>@endif
  <a class="{{ request()->routeIs('app.reports.lists') ? 'on' : '' }}" href="{{ route('app.reports.lists', $r) }}">Printable lists</a>
</nav>
