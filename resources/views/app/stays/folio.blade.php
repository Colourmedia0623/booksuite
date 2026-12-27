@php $r = $restaurant; $m = fn ($p) => \App\Models\Booking::money((int) $p); @endphp
<!DOCTYPE html><html lang="en-GB"><head><meta charset="utf-8"><title>{{ __('Bill · :v1', ['v1' => ($s->name)]) }}</title>
<style>body{font:14px/1.5 system-ui,sans-serif;color:#222;max-width:680px;margin:30px auto;padding:0 20px}h1{font-size:22px;margin:0}table{width:100%;border-collapse:collapse;margin:18px 0}td{padding:6px 0;border-bottom:1px solid #ddd}td:last-child{text-align:right}.muted{color:#666}.tot td{font-weight:700;border-top:2px solid #222}@media print{.noprint{display:none}}</style></head>
<body onload="window.print()">
<h1>{{ $r->name }}</h1><p class="muted">{{ $r->address }}</p>
<p><b>{{ $s->name }}</b><br>{{ $s->unit?->name ?? $s->type->name }} · {{ $s->dates() }}<br><span class="muted">{{ __('Ref :v1', ['v1' => ($s->ref)]) }}</span></p>
<table>
  <tr><td>{{ $s->type->name }}, {{ $s->nightCount() }} {{ $s->nightCount() === 1 ? 'night' : 'nights' }}</td><td>{{ $m($s->room_pence) }}</td></tr>
  @foreach ((array) $s->extras as $x)<tr><td>{{ $x['name'] }}{{ ($x['qty'] ?? 1) > 1 ? ' × ' . $x['qty'] : '' }}</td><td>{{ $m($x['pence']) }}</td></tr>@endforeach
  @foreach ($s->charges->where('kind', 'charge') as $c)<tr><td>{{ $c->description }} <span class="muted">{{ $c->created_at->timezone($r->timezone)->format(\App\Support\Region::fmt('j M')) }}</span></td><td>{{ $m($c->amount_pence) }}</td></tr>@endforeach
  <tr class="tot"><td>{{ __('Total') }}</td><td>{{ $m($s->totalDue()) }}</td></tr>
  @foreach ($s->charges->whereIn('kind', ['payment', 'refund']) as $c)<tr><td>{{ $c->kind === 'refund' ? __('Refunded') : __('Paid') }}, {{ $c->description }} <span class="muted">{{ $c->created_at->timezone($r->timezone)->format(\App\Support\Region::fmt('j M')) }}</span></td><td>{{ $c->kind === 'refund' ? '+' : '−' }}{{ $m($c->amount_pence) }}</td></tr>@endforeach
  <tr class="tot"><td>{{ $s->balance() > 0 ? __('Left to pay') : __('Paid in full') }}</td><td>{{ $m(max(0, $s->balance())) }}</td></tr>
</table>
<p class="muted">{{ __('Thank you for staying with us.') }}</p>
<button class="noprint" onclick="window.print()">{{ __('Print') }}</button>
</body></html>
