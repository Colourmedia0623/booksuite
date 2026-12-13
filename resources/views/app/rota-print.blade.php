<!doctype html>
<html lang="en-GB"><head><meta charset="utf-8"><title>Rota · week of {{ $mon->format(\App\Support\Region::fmt('j M Y')) }} · {{ $restaurant->name }}</title>
<style>
  body { font-family: "Helvetica Neue", Arial, sans-serif; color: #222; margin: 24px; }
  h1 { font-size: 20px; margin: 0 0 4px; } p { margin: 0 0 14px; color: #666; font-size: 13px; }
  table { width: 100%; border-collapse: collapse; font-size: 12.5px; }
  th, td { border: 1px solid #bbb; padding: 6px; vertical-align: top; text-align: left; }
  thead th { background: #eee; } td.off { background: #eee; color: #777; }
  small { display: block; color: #777; }
  @page { size: A4 landscape; margin: 12mm; }
</style></head>
<body onload="window.print()">
<h1>{{ $restaurant->name }} · rota</h1>
<p>Week of {{ $mon->format(\App\Support\Region::fmt('l j F Y')) }}</p>
<table>
  <thead><tr><th>Team</th>@foreach ($days as $day)<th>{{ $day->format(\App\Support\Region::fmt('D j M')) }}</th>@endforeach</tr></thead>
  @foreach ($staff as $p)
    <tr><th>{{ $p->name }}<small>{{ $p->job }}</small></th>
      @foreach ($days as $day)
        @php $key = $p->id . '|' . $day->format('Y-m-d'); $o = $off[$key] ?? null; @endphp
        <td class="{{ $o ? 'off' : '' }}">@if ($o){{ $o->label() }}@endif @foreach ($shifts[$key] ?? [] as $sh){{ $sh->label() }}@if ($sh->note)<small>{{ $sh->note }}</small>@endif<br>@endforeach</td>
      @endforeach
    </tr>
  @endforeach
</table>
</body></html>
