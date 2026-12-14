@extends('layouts.app')
@section('title', 'Year calendar ' . $y)
@section('heading', 'Holiday lets')
@php $r = $restaurant; $td = $today->format('Y-m-d'); @endphp
@section('content')
@include('app.lets.nav')
<div class="row" style="justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:6px">
  <h2 style="margin:0">{{ $y }}{{ $only ? ' · ' . $only->name : '' }}</h2>
  <div class="row" style="gap:6px;flex-wrap:wrap">
    <select onchange="location.href=this.value" aria-label="Property"><option value="{{ route('app.lets.year', [$r, 'year' => $y]) }}">Every property</option>@foreach ($all as $t)<option value="{{ route('app.lets.year', [$r, 'year' => $y, 'property' => $t->id]) }}" @selected($only && $only->id === $t->id)>{{ $t->name }}</option>@endforeach</select>
    <a class="btn btn-ghost btn-sm" href="{{ route('app.lets.year', [$r, 'year' => $y - 1] + ($only ? ['property' => $only->id] : [])) }}">‹ {{ $y - 1 }}</a>
    <a class="btn btn-ghost btn-sm" href="{{ route('app.lets.year', [$r, 'year' => $y + 1] + ($only ? ['property' => $only->id] : [])) }}">{{ $y + 1 }} ›</a>
  </div>
</div>
<div class="yr-key"><span><i style="background:#e5efe8"></i>Free</span><span><i style="background:#c9727a"></i>Booked</span><span><i style="background:#e9b9bd"></i>Some units booked</span><span><i style="background:#c49a55"></i>Owner’s dates</span><span><i style="background:#9a9a94"></i>Blocked</span><span><i style="background:#dcd8d0"></i>Closed</span></div>
<div class="card yr">
  @for ($mo = 0; $mo < 12; $mo++)
    @php $first = $from->addMonths($mo); $dim = $first->daysInMonth; @endphp
    <div class="yr-m">
      <h3>{{ $first->format('F') }}</h3>
      <table>
        <tr><th></th>@for ($d = 1; $d <= $dim; $d++)<th title="{{ $first->day($d)->format('D j M') }}">{{ $d }}</th>@endfor</tr>
        @foreach ($props as $t)
          @php $free = 0; @endphp
          <tr><td class="n"><a href="{{ route('app.lets.ratecal', [$r, $t, 'month' => $first->format('Y-m')]) }}">{{ $t->name }}</a></td>
            @for ($d = 1; $d <= $dim; $d++)
              @php $day = $first->day($d); $k = $day->format('Y-m-d'); $st = $grid[$t->id][$k] ?? 'free'; if ($st === 'free' && $k >= $td) $free++; @endphp
              <td class="d {{ $st }}{{ $k < $td ? ' past' : '' }}{{ $k === $td ? ' today' : '' }}{{ $day->dayOfWeekIso === 1 ? ' wk' : '' }}" title="{{ $t->name }} · {{ $day->format('D j M') }} · {{ ['free' => 'Free', 'booked' => 'Booked', 'part' => 'Some booked', 'owner' => 'Owner’s dates', 'blocked' => 'Blocked', 'closed' => 'Closed'][$st] }}"></td>
            @endfor
          </tr>
        @endforeach
      </table>
    </div>
  @endfor
</div>
@endsection
