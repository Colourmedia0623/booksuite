{{-- A printable invoice for a stay: who and what, the bill, payments made, and what's left to pay. --}}
@php
  $m = fn ($p) => \App\Models\Booking::money((int) $p, $r);
  $addr = collect([$r->address, $r->town, $r->postcode])->filter()->implode(', ');
  $bal = max(0, $s->balance());
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>{{ __('Invoice :v1', ['v1' => $s->ref]) }} · {{ $r->name }}</title>
<style>
body { font: 15px/1.5 -apple-system, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; color: #1d1f1b; background: #f3f2ef; margin: 0; padding: 30px 16px; }
.inv { max-width: 760px; margin: 0 auto; background: #fff; padding: 44px 48px; }
.top { display: flex; justify-content: space-between; gap: 30px; align-items: flex-start; border-bottom: 2px solid #1d1f1b; padding-bottom: 20px; }
h1 { font-size: 26px; margin: 0 0 4px; letter-spacing: .02em; }
.muted { color: #6b6e66; font-size: 13.5px; }
.meta { text-align: right; font-size: 14px; }
.meta b { display: block; font-size: 20px; letter-spacing: .06em; }
.two { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin: 24px 0; }
.two h3 { font-size: 11.5px; letter-spacing: .1em; text-transform: uppercase; color: #6b6e66; margin: 0 0 6px; }
.two p { margin: 0; }
table { width: 100%; border-collapse: collapse; margin-top: 8px; }
th { text-align: left; font-size: 11.5px; letter-spacing: .1em; text-transform: uppercase; color: #6b6e66; border-bottom: 1px solid #d9d7d2; padding: 8px 0; }
td { padding: 9px 0; border-bottom: 1px solid #eeece8; vertical-align: top; }
td:last-child, th:last-child { text-align: right; white-space: nowrap; }
tr.tot td { font-weight: 700; border-bottom: 1px solid #1d1f1b; }
tr.due td { font-weight: 700; font-size: 18px; border: 0; padding-top: 14px; }
.foot { margin-top: 30px; font-size: 12.5px; color: #6b6e66; border-top: 1px solid #eeece8; padding-top: 14px; }
.bar { max-width: 760px; margin: 0 auto 14px; display: flex; justify-content: flex-end; gap: 10px; }
.bar button, .bar a { font: inherit; font-size: 14px; padding: 9px 16px; border: 1px solid #1d1f1b; background: #1d1f1b; color: #fff; cursor: pointer; text-decoration: none; }
.bar a { background: #fff; color: #1d1f1b; }
.paid { display: inline-block; margin-top: 6px; padding: 3px 10px; background: #e3efe6; color: #24563a; font-size: 12px; letter-spacing: .08em; text-transform: uppercase; }
@media print { body { background: #fff; padding: 0; } .inv { padding: 0; } .bar { display: none; } }
@media (max-width: 600px) { .inv { padding: 26px 20px; } .two { grid-template-columns: 1fr; } .top { flex-direction: column; } .meta { text-align: left; } }
</style>
</head>
<body>
<div class="bar"><a href="{{ $s->manageUrl() }}">{{ __('Your booking') }}</a><button type="button" onclick="print()">{{ __('Print or save as PDF') }}</button></div>
<div class="inv">
  <div class="top">
    <div><h1>{{ $r->setting('legal_name') ?: $r->name }}</h1><div class="muted">{{ $addr }}@if ($r->phone)<br>{{ $r->phone }}@endif @if ($r->email)<br>{{ $r->email }}@endif</div></div>
    <div class="meta"><b>{{ __('INVOICE') }}</b>{{ __('No. :v1', ['v1' => $s->ref]) }}<br>{{ __('Date :v1', ['v1' => ($s->created_at ?? now())->format('j M Y')]) }}@if ($bal <= 0)<br><span class="paid">{{ __('Paid in full') }}</span>@endif</div>
  </div>
  <div class="two">
    <div><h3>{{ __('Billed to') }}</h3><p>{{ $s->name }}@if ($s->email)<br><span class="muted">{{ $s->email }}</span>@endif @if ($s->phone)<br><span class="muted">{{ $s->phone }}</span>@endif</p></div>
    <div><h3>{{ __('Stay') }}</h3><p><b>{{ $s->type?->name }}</b>@if ($s->unit && $s->unit->name !== $s->type?->name) ({{ $s->unit->name }})@endif<br>{{ $s->arrival->format('D j M Y') }} – {{ $s->departure->format('D j M Y') }}<br><span class="muted">{{ trans_choice(':n night|:n nights', $s->nightCount(), ['n' => $s->nightCount()]) }} · {{ trans_choice(':n guest|:n guests', $s->guests(), ['n' => $s->guests()]) }}</span></p></div>
  </div>
  <table>
    <tr><th>{{ __('Description') }}</th><th>{{ __('Amount') }}</th></tr>
    <tr><td>{{ $s->type?->name }} · {{ trans_choice(':n night|:n nights', $s->nightCount(), ['n' => $s->nightCount()]) }}</td><td>{{ $m($s->room_pence) }}</td></tr>
    @foreach ((array) $s->extras as $x)<tr><td>{{ $x['name'] }}{{ ($x['qty'] ?? 1) > 1 ? ' × ' . $x['qty'] : '' }}</td><td>{{ $m($x['pence']) }}</td></tr>@endforeach
    @foreach ($s->charges->where('kind', 'charge') as $c)<tr><td>{{ $c->description }}</td><td>{{ $m($c->amount_pence) }}</td></tr>@endforeach
    <tr class="tot"><td>{{ __('Total') }}</td><td>{{ $m($s->totalDue()) }}</td></tr>
    @foreach ($s->charges->whereIn('kind', ['payment', 'refund'])->sortBy('created_at') as $c)
      <tr><td>{{ $c->kind === 'refund' ? __('Refund') : ($c->description ?: __('Payment')) }} <span class="muted">· {{ $c->created_at?->format('j M Y') }}</span></td><td>{{ $c->kind === 'refund' ? '+' : '−' }}{{ $m($c->amount_pence) }}</td></tr>
    @endforeach
    <tr class="due"><td>{{ __('Left to pay') }}@if ($bal > 0 && $s->balance_due_on) <span class="muted" style="font-weight:400;font-size:14px">· {{ __('due by :v1', ['v1' => $s->balance_due_on->format('j M Y')]) }}</span>@endif</td><td>{{ $m($bal) }}</td></tr>
  </table>
  <p class="foot">{{ $r->legalLine() }}</p>
</div>
</body>
</html>
