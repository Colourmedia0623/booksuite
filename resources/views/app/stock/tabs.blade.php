@php $r = $restaurant; @endphp
<div class="menu-tabs">
  @foreach (['app.stock' => 'Stock', 'app.stock.delivery' => 'Book in a delivery', 'app.stock.counts' => 'Stock counts', 'app.stock.orders' => 'Ordering', 'app.stock.suppliers' => 'Suppliers', 'app.stock.moves' => 'History', 'app.stock.report' => 'Reports', 'app.stock.labels' => 'Barcode labels'] as $route => $label)
    <a href="{{ route($route, $r) }}" class="{{ request()->routeIs($route) || ($route === 'app.stock' && request()->routeIs('app.stock.item', 'app.stock.new')) || ($route === 'app.stock.counts' && request()->routeIs('app.stock.count')) || ($route === 'app.stock.orders' && request()->routeIs('app.stock.order')) ? 'on' : '' }}">{{ $label }}</a>
  @endforeach
</div>
