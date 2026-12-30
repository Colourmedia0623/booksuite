@extends('layouts.bare')
@section('title', 'Your properties · ' . $r->name)
@push('head')<meta name="robots" content="noindex"><style>:root { {!! $r->widgetVars() !!} }</style>@endpush
@section('content')
@php
  $m = fn ($p) => \App\Support\Region::money((int) $p, $r);
  $logo = \App\Support\DesignKit::logoUrl($r);
  $who = fn ($name) => \App\Http\Controllers\Public\OwnerPortalController::who((string) $name);
  $link = fn ($x) => route('owner.home', [$o->token] + $x);
@endphp
<header class="vhead"><span class="vhead-brand">@if ($logo)<img src="{{ $logo }}" alt="{{ $r->name }}">@else<span>{{ $r->name }}</span>@endif</span><span class="vhead-tel">{{ $o->name }}</span></header>
<div class="op">
  <h1>Hello {{ \Illuminate\Support\Str::before($o->name, ' ') ?: $o->name }}</h1>
  <p class="muted">Your properties with {{ $r->name }}: bookings, statements{{ $o->can_block ? ' and your own dates' : '' }}.@if ($r->phone) Questions: {{ $r->phone }}.@endif</p>
  @if (session('ok'))<p class="notice notice-info">{{ session('ok') }}</p>@endif
  @if ($errors->any())<p class="notice notice-warn">{{ $errors->first() }}</p>@endif

  <section class="op-card">
    <h2>Your properties</h2>
    <div class="op-props">@foreach ($types as $t)<a href="{{ route('owner.place', [$o->token, $t->id]) }}">@if ($t->photos)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($t->photos[0]) }}" alt="">@endif<b>{{ $t->name }}</b><small class="muted">{{ $t->placeText() }}</small></a>@endforeach</div>
  </section>

  <section class="op-card">
    <h2>Coming up</h2>
    @if ($stays->isEmpty())<p class="muted">No bookings coming up.</p>@else
    <table class="table op-table"><thead><tr><th>Property</th><th>Guest</th><th>Dates</th><th>Guests</th><th></th></tr></thead><tbody>
      @foreach ($stays as $bk)@php $bu = route('owner.booking', [$o->token, $bk->id]); @endphp<tr class="op-click" onclick="location.href='{{ $bu }}'"><td><a href="{{ $bu }}">{{ $types->firstWhere('id', $bk->stay_type_id)?->name }}</a></td><td>{{ $bk->source === 'owner' ? $bk->name : $who($bk->name) }}</td><td>{{ $bk->arrival->format('D j M') }} – {{ $bk->departure->format('D j M Y') }} <small class="muted">{{ $bk->nightCount() }}n</small></td><td>{{ $bk->guests() }}</td><td class="op-go">›</td></tr>@endforeach
    </tbody></table>
    @endif
  </section>

  <section class="op-card">
    <h2>The next twelve months</h2>
    <div class="yr-key"><span><i style="background:#e5efe8"></i>Free</span><span><i style="background:#c9727a"></i>Booked</span><span><i style="background:#c49a55"></i>Your dates</span><span><i style="background:#9a9a94"></i>Blocked</span><span><i style="background:#dcd8d0"></i>Closed</span></div>
    <div class="yr">
      @for ($mo = 0; $mo < 12; $mo++)
        @php $first = $yf->addMonths($mo); $dim = $first->daysInMonth; $td = $today->format('Y-m-d'); @endphp
        <div class="yr-m"><h3>{{ $first->format('F Y') }}</h3>
          <table><tr><th></th>@for ($d = 1; $d <= $dim; $d++)<th>{{ $d }}</th>@endfor</tr>
            @foreach ($types as $t)<tr><td class="n">{{ $t->name }}</td>@for ($d = 1; $d <= $dim; $d++)@php $k = $first->day($d)->format('Y-m-d'); $st = $grid[$t->id][$k] ?? 'free'; @endphp@php $bs = $at[$t->id][$k] ?? null; @endphp<td class="d {{ $st }}{{ $k < $td ? ' past' : '' }}{{ $k === $td ? ' today' : '' }}{{ $bs ? ' go' : '' }}" title="{{ $first->day($d)->format('D j M') }}{{ $bs ? ' · ' . ($bs->source === 'owner' ? $bs->name : \App\Http\Controllers\Public\OwnerPortalController::who((string) $bs->name)) : '' }}" @if ($bs) data-href="{{ route('owner.booking', [$o->token, $bs->id]) }}" @endif></td>@endfor</tr>@endforeach
          </table></div>
      @endfor
    </div>
  </section>

  @if ($o->can_block)
  <section class="op-card">
    <h2>Your own dates</h2>
    <p class="muted" style="margin-top:0">Block dates for your own use or for work on the property. Guests can’t book them.</p>
    <form method="post" action="{{ route('owner.block', $o->token) }}" class="op-form">@csrf
      @if ($types->count() > 1)<label class="field"><span>Property</span><select name="type">@foreach ($types as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select></label>@else<input type="hidden" name="type" value="{{ $types->first()?->id }}">@endif
      <label class="field"><span>From</span><input type="date" name="date_from" min="{{ $today->format('Y-m-d') }}" value="{{ old('date_from') }}" required></label>
      <label class="field"><span>Until (the day you leave)</span><input type="date" name="date_to" min="{{ $today->addDay()->format('Y-m-d') }}" value="{{ old('date_to') }}" required></label>
      <label class="field"><span>Note <small class="muted">(optional)</small></span><input name="reason" maxlength="120" placeholder="e.g. Family stay, decorating"></label>
      <button class="btn btn-primary">Block these dates</button>
    </form>
    @foreach ($blocks as $b)
      <div class="op-row"><span>{{ \Carbon\Carbon::parse($b->date_from)->format('D j M') }} – {{ \Carbon\Carbon::parse($b->date_to)->format('D j M Y') }} · {{ $b->summary ?: 'Blocked' }}</span>
        @if ($b->source === 'owner')<form method="post" action="{{ route('owner.unblock', [$o->token, $b]) }}">@csrf<button class="linkish">Open again</button></form>@else<small class="muted">Set by {{ $r->name }}</small>@endif</div>
    @endforeach
  </section>
  @endif

  <section class="op-card">
    <div class="op-mhead"><h2>Statement · {{ $from->format('F Y') }}</h2><span><a href="{{ $link(['month' => $from->subMonth()->format('Y-m')]) }}">‹ {{ $from->subMonth()->format('M') }}</a> <a href="{{ $link(['month' => $from->addMonth()->format('Y-m')]) }}">{{ $from->addMonth()->format('M') }} ›</a></span></div>
    <p class="muted" style="margin-top:0">Stays that ended this month. {{ $r->name }}’s commission is on the accommodation price.</p>
    @if ($s['rows']->isEmpty())<p class="muted">No stays ended this month.</p>@else
    <table class="table op-table"><thead><tr><th>Property</th><th>Dates</th><th class="num">Accommodation</th><th class="num">Commission</th><th class="num">Yours</th></tr></thead><tbody>
      @foreach ($s['rows'] as $x)<tr><td>{{ $x['property'] }}</td><td>{{ $x['stay']->arrival->format('j M') }} – {{ $x['stay']->departure->format('j M') }}</td><td class="num">{{ $m($x['room']) }}</td><td class="num">{{ $m($x['commission']) }}</td><td class="num"><b>{{ $m($x['owner']) }}</b></td></tr>@endforeach
    </tbody><tfoot><tr><th colspan="2">Total</th><th class="num">{{ $m($s['room']) }}</th><th class="num">{{ $m($s['commission']) }}</th><th class="num">{{ $m($s['owner']) }}</th></tr></tfoot></table>
    @endif
    @if ($payouts->count())
      <p class="rm-facg" style="margin-top:16px">Payments to you</p>
      @foreach ($payouts as $p)<div class="op-row"><span>{{ $p->paid_on->format('j M Y') }} · for {{ $p->period_from->format('j M') }}–{{ $p->period_to->format('j M Y') }}{{ $p->reference ? ' · ' . $p->reference : '' }}</span><b>{{ $m($p->amount_pence) }}</b></div>@endforeach
    @endif
    <p style="margin:12px 0 0">Paid to you for this period: <b>{{ $m($s['paid']) }}</b>@if ($s['owner'] > $s['paid']) · still to come: <b>{{ $m($s['owner'] - $s['paid']) }}</b>@endif</p>
  </section>
</div>
<script>document.addEventListener('click', function (e) { var c = e.target.closest('[data-href]'); if (c) location.href = c.dataset.href; });</script>
@endsection
