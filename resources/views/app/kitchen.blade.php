<!doctype html>
<html lang="en-GB"><head><meta charset="utf-8"><title>{{ __('Kitchen sheet :v1 · :v2', ['v1' => ($day), 'v2' => ($restaurant->name)]) }}</title>
<style>body{font-family:system-ui,sans-serif;color:#222;margin:24px;font-size:14px}h1{margin:0 0 4px}table{border-collapse:collapse;width:100%;margin:8px 0 18px}td,th{border:1px solid #ccc;padding:6px 8px;text-align:left;vertical-align:top}th{background:#f3f3f3}.big{font-size:18px;font-weight:800;text-align:right;width:60px}.muted{color:#666}@media print{.no-print{display:none}}</style></head>
<body>
<p class="no-print"><a href="{{ route('app.diary', [$restaurant, 'day' => $day]) }}">{{ __('← Calendar') }}</a> · <button onclick="window.print()">{{ __('Print') }}</button> · <form method="get" style="display:inline"><input type="date" name="day" value="{{ $day }}" onchange="this.form.submit()"></form></p>
<h1>{{ __('Kitchen sheet') }}</h1>
<p class="muted">{{ __(':v1 · :v2 · :v3 :v4 with a pre-order', ['v1' => ($restaurant->name), 'v2' => (\Carbon\Carbon::parse($day)->format(\App\Support\Region::fmt('l j F Y'))), 'v3' => ($bookings->count()), 'v4' => ($bookings->count() === 1 ? 'booking' : 'bookings')]) }}</p>
@if (! $total)
  <p>{{ __('No pre-orders for this day.') }}</p>
@else
  <h2>{{ __('Totals') }}</h2>
  @foreach ($total as $sec => $dishes)
    <table><tr><th colspan="2">{{ $sec }}</th></tr>@foreach (collect($dishes)->sortDesc() as $dish => $n)<tr><td>{{ $dish }}</td><td class="big">{{ $n }}</td></tr>@endforeach</table>
  @endforeach
  <h2>{{ __('By table') }}</h2>
  @foreach ($bookings as $b)
    <table>
      <tr><th colspan="{{ 2 + $b->menu->sections->count() }}">{{ __(':v1 · :v2 · :v3 people', ['v1' => ($b->starts_at->format('H:i')), 'v2' => ($b->name), 'v3' => ($b->party)]) }} @if ($b->table) · {{ $b->table->name }}@endif {{ __('· :v1 (:v2/:v3 chosen)', ['v1' => ($b->menu->name), 'v2' => ($b->preorders->count()), 'v3' => ($b->party)]) }}</th></tr>
      <tr><th>{{ __('Guest') }}</th>@foreach ($b->menu->sections as $sec)<th>{{ $sec->name }}</th>@endforeach<th>{{ __('Notes') }}</th></tr>
      @foreach ($b->preorders as $p)
        <tr><td>{{ $p->guest }}</td>@foreach ($b->menu->sections as $sec)<td>{{ $items[$p->choices[$sec->id] ?? 0] ?? '—' }}</td>@endforeach<td><b>{{ $p->notes }}</b></td></tr>
      @endforeach
    </table>
  @endforeach
@endif
</body></html>
