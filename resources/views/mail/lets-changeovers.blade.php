@php $S = \App\Support\MailStyle::for($r); $who = fn ($s) => $s ? \App\Http\Controllers\Public\OwnerPortalController::who((string) $s->name) : '—'; @endphp
@extends('mail.pro', ['r' => $r, 'kicker' => 'Changeovers', 'title' => 'Today and tomorrow', 'preheader' => 'Who leaves and who arrives today and tomorrow'])
@section('body')
  <tr><td style="padding:34px 40px 8px">
    <h1 style="{{ $S['h1'] }}">{{ __('Changeovers') }}</h1>
    @forelse ($plan as $day => $rows)
      <p style="{{ $S['p'] }};margin-top:18px"><b>{{ \Carbon\CarbonImmutable::parse($day)->format('l j F') }}</b></p>
      @foreach ($rows as $x)
        <p style="{{ $S['p'] }};border-top:1px solid #e7e3dc;padding-top:8px">
          <b>{{ $x['type']?->name }}</b>@if ($x['in'] && $x['out']) · same-day turnaround @endif<br>
          Leaving: {{ $x['out'] ? $who($x['out']) . ', ' . $x['out']->guests() . ' guests' . ($x['out']->pets ? ', ' . $x['out']->pets . ' dog(s)' : '') : '—' }}<br>
          Arriving: {{ $x['in'] ? $who($x['in']) . ', ' . $x['in']->guests() . ' guests' . ($x['in']->pets ? ', ' . $x['in']->pets . ' dog(s)' : '') . ($x['in']->eta ? ', around ' . $x['in']->eta : '') : '—' }}
          @if ($x['in'] && ($kc = $x['in']->keyCode()))<br>Key safe code for the new guests: <b>{{ $kc }}</b>@endif
          @if ($x['in'] && $x['in']->extras)<br>Extras: {{ collect($x['in']->extras)->pluck('name')->implode(', ') }}@endif
        </p>
      @endforeach
    @empty
      <p style="{{ $S['p'] }}">No arrivals or departures today or tomorrow.</p>
    @endforelse
  </td></tr>
@endsection
