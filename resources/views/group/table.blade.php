@php $m = fn ($p, $r = null) => \App\Support\Region::money((int) $p, $r); $mt = fn ($k) => collect($totals['byCurrency'] ?? [])->map(fn ($c) => \App\Support\Region::money($c[$k], $c['r']))->implode(' + ') ?: \App\Support\Region::money(0); @endphp
<div class="card" style="overflow-x:auto;padding:0">
<table class="dtable gtable">
  <thead><tr><th>Restaurant</th><th>Bookings</th><th>Covers</th>@if ($today)<th>Seated now</th><th>Open bills</th>@else<th>No-shows</th>@endif<th>Till</th><th>Orders</th><th>Total takings</th><th>Per cover</th></tr></thead>
  <tbody>
  @foreach ($rows as $x)
    <tr>
      <td><a href="{{ route('app.diary', $x['r']) }}"><b>{{ $x['r']->name }}</b></a><br><small class="muted">{{ $x['r']->town }}</small></td>
      <td>{{ $x['bookings'] }}</td><td>{{ $x['covers'] }}</td>
      @if ($today)<td>{{ $x['seated'] }}</td><td>{{ $x['openBills'] }}</td>@else<td>{{ $x['noshows'] }}</td>@endif
      <td>{{ $m($x['till'], $x['r']) }}<br><small class="muted">{{ $x['bills'] }} bill{{ $x['bills'] === 1 ? '' : 's' }}</small></td>
      <td>{{ $m($x['ordersPence'], $x['r']) }}<br><small class="muted">{{ $x['orders'] }} order{{ $x['orders'] === 1 ? '' : 's' }}</small></td>
      <td><b>{{ $m($x['total'], $x['r']) }}</b></td>
      <td>{{ $x['perCover'] !== null ? $m($x['perCover'], $x['r']) : '–' }}</td>
    </tr>
  @endforeach
  </tbody>
  <tfoot><tr><td><b>All sites</b></td><td><b>{{ $totals['bookings'] }}</b></td><td><b>{{ $totals['covers'] }}</b></td>@if ($today)<td><b>{{ $totals['seated'] }}</b></td><td><b>{{ $totals['openBills'] }}</b></td>@else<td><b>{{ $totals['noshows'] }}</b></td>@endif<td><b>{{ $mt('till') }}</b></td><td><b>{{ $mt('ordersPence') }}</b></td><td><b>{{ $mt('total') }}</b></td><td></td></tr></tfoot>
</table>
</div>
