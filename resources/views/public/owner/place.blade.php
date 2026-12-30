@extends('layouts.bare')
@section('title', $t->name . ' · ' . $r->name)
@push('head')<meta name="robots" content="noindex"><style>:root { {!! $r->widgetVars() !!} }</style>@endpush
@section('content')
@php
  $m = fn ($p) => \App\Support\Region::money((int) $p, $r);
  $logo = \App\Support\DesignKit::logoUrl($r);
  $who = fn ($name) => \App\Http\Controllers\Public\OwnerPortalController::who((string) $name);
  $pics = array_slice((array) $t->photos, 0, 3);
@endphp
<header class="vhead"><a class="vhead-brand" href="{{ route('owner.home', $o->token) }}">@if ($logo)<img src="{{ $logo }}" alt="{{ $r->name }}">@else<span>{{ $r->name }}</span>@endif</a><span class="vhead-tel">{{ $o->name }}</span></header>
<div class="op">
  <p class="op-back"><a href="{{ route('owner.home', $o->token) }}">‹ All your properties</a></p>
  @if ($pics)<div class="op-pics op-n{{ count($pics) }}">@foreach ($pics as $p)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($p) }}" alt="">@endforeach</div>@endif
  <div class="op-mhead"><h1>{{ $t->name }}</h1><a href="{{ route('public.stay.room', [$r, $t]) }}" target="_blank" rel="noopener">See it on the website ↗</a></div>
  <p class="muted" style="margin-top:0">{{ $t->placeText() }}@if ($t->placeText() !== '') · @endif Sleeps {{ $t->sleeps }}@if ($t->bedrooms) · {{ $t->bedrooms }} bedrooms @endif</p>
  @if (session('ok'))<p class="notice notice-info">{{ session('ok') }}</p>@endif
  @if ($errors->any())<p class="notice notice-warn">{{ $errors->first() }}</p>@endif

  <div class="op-stats">
    <div><small>Bookings this year</small><b>{{ $stats['bookings'] }}</b></div>
    <div><small>Nights booked</small><b>{{ $stats['nights'] }}</b></div>
    <div><small>Yours so far this year</small><b>{{ $m($stats['earned']) }}</b></div>
    <div><small>Yours from bookings to come</small><b>{{ $m($stats['coming']) }}</b></div>
  </div>

  <section class="op-card">
    <h2>Coming up</h2>
    @if ($stays->isEmpty())<p class="muted">No bookings coming up.</p>@else
    <table class="table op-table"><thead><tr><th>Guest</th><th>Dates</th><th>Guests</th><th class="num">Yours</th><th></th></tr></thead><tbody>
      @foreach ($stays as $bk)@php $bu = route('owner.booking', [$o->token, $bk->id]); $c = (int) ($bk->commission_pence ?? round($bk->room_pence * $o->commission() / 100)); @endphp
        <tr class="op-click" onclick="location.href='{{ $bu }}'"><td><a href="{{ $bu }}">{{ $bk->source === 'owner' ? $bk->name : $who($bk->name) }}</a>@if ($bk->source === 'owner') <span class="op-pill">Added by you</span>@endif</td><td>{{ $bk->arrival->format('D j M') }} – {{ $bk->departure->format('D j M Y') }} <small class="muted">{{ $bk->nightCount() }}n</small></td><td>{{ $bk->guests() }}</td><td class="num">{{ $m(max(0, $bk->room_pence - $c)) }}</td><td class="op-go">›</td></tr>
      @endforeach
    </tbody></table>
    @endif
  </section>

  <section class="op-card">
    <h2>The next twelve months</h2>
    <div class="yr-key"><span><i style="background:#e5efe8"></i>Free</span><span><i style="background:#c9727a"></i>Booked</span><span><i style="background:#c49a55"></i>Your dates</span><span><i style="background:#9a9a94"></i>Blocked</span></div>
    <div class="op-months">
      @for ($mo = 0; $mo < 12; $mo++)
        @php $first = $yf->addMonths($mo); $td = $today->format('Y-m-d'); $lead = ($first->dayOfWeekIso + 6) % 7; @endphp
        <div class="op-mon"><h3>{{ $first->format('F Y') }}</h3>
          <div class="op-days">@foreach (['M', 'T', 'W', 'T', 'F', 'S', 'S'] as $dn)<span class="op-dn">{{ $dn }}</span>@endforeach
            @for ($i = 0; $i < $lead; $i++)<span></span>@endfor
            @for ($d = 1; $d <= $first->daysInMonth; $d++)@php $k = $first->day($d)->format('Y-m-d'); $st = $grid[$t->id][$k] ?? 'free'; @endphp@php $bs = $at[$t->id][$k] ?? null; @endphp<span class="d {{ $st }}{{ $k < $td ? ' past' : '' }}{{ $k === $td ? ' today' : '' }}{{ $bs ? ' go' : '' }}" title="{{ $first->day($d)->format('D j M') }}{{ $bs ? ' · ' . ($bs->source === 'owner' ? $bs->name : $who($bs->name)) : '' }}" @if ($bs) data-href="{{ route('owner.booking', [$o->token, $bs->id]) }}" role="link" tabindex="0" @endif>{{ $d }}</span>@endfor
          </div></div>
      @endfor
    </div>
  </section>

  <section class="op-card" id="jobs">
    <h2>Jobs and repairs</h2>
    <p class="muted" style="margin-top:0">Spotted something that needs doing? Tell {{ $r->name }} here, and follow it until it’s done.</p>
    @foreach ($jobs as $j)
      <div class="op-row"><span><b>{{ $j->title }}</b> · {{ \App\Models\StayJob::URGENCY[$j->urgency] ?? '' }}@if ($j->reply)<br><small class="muted">{{ $r->name }}: {{ $j->reply }}</small>@endif</span><span class="op-pill {{ $j->status === 'done' ? '' : 'off' }}">{{ \App\Models\StayJob::STATUS[$j->status] ?? $j->status }}</span></div>
    @endforeach
    <form method="post" action="{{ route('owner.job', [$o->token, $t->id]) }}" class="op-grid" style="margin-top:12px">@csrf
      <label class="field op-wide"><span>What needs doing</span><input name="title" maxlength="120" required placeholder="e.g. The shower is dripping"></label>
      <label class="field op-wide"><span>Details <small class="muted">(optional)</small></span><textarea name="body" rows="2" maxlength="3000"></textarea></label>
      <label class="field"><span>How soon</span><select name="urgency">@foreach (\App\Models\StayJob::URGENCY as $k => $l)<option value="{{ $k }}" @selected($k === 'soon')>{{ $l }}</option>@endforeach</select></label>
      <div style="align-self:end"><button class="btn">Report it</button></div>
    </form>
  </section>

  @if ($o->can_block)
  <section class="op-card" id="add">
    <h2>Add a booking</h2>
    <p class="muted" style="margin-top:0">For a guest you’ve found yourself, or friends and family. {{ $r->name }} sees it straight away and looks after it like any other booking.</p>
    <form method="post" action="{{ route('owner.book', [$o->token, $t->id]) }}" class="op-grid">@csrf
      <label class="field"><span>Arriving</span><input type="date" name="arrival" min="{{ $today->format('Y-m-d') }}" value="{{ old('arrival') }}" required></label>
      <label class="field"><span>Leaving</span><input type="date" name="departure" min="{{ $today->addDay()->format('Y-m-d') }}" value="{{ old('departure') }}" required></label>
      <label class="field"><span>Adults</span><select name="adults">@for ($i = 1; $i <= $t->sleeps; $i++)<option @selected((int) old('adults', 2) === $i)>{{ $i }}</option>@endfor</select></label>
      <label class="field"><span>Children</span><select name="children">@for ($i = 0; $i < $t->sleeps; $i++)<option @selected((int) old('children', 0) === $i)>{{ $i }}</option>@endfor</select></label>
      <label class="field op-wide"><span>Guest’s name</span><input name="name" maxlength="120" required value="{{ old('name') }}"></label>
      <label class="field"><span>Email</span><input type="email" name="email" maxlength="190" value="{{ old('email') }}"></label>
      <label class="field"><span>Phone <small class="muted">(optional)</small></span><input name="phone" maxlength="40" value="{{ old('phone') }}"></label>
      <fieldset class="op-pay op-wide"><legend>Who pays?</legend>
        <label><input type="radio" name="paying" value="guest" @checked(old('paying', 'guest') === 'guest')> <span><b>The guest pays {{ $r->name }}</b><small>At the usual price. We email them the booking and how to pay; it shows in your statement like any other.</small></span></label>
        <label><input type="radio" name="paying" value="free" @checked(old('paying') === 'free')> <span><b>Friends or family, no charge</b><small>Nothing to pay and no commission. The dates are kept for them.</small></span></label>
      </fieldset>
      <label class="field op-wide"><span>Anything we should know? <small class="muted">(optional)</small></span><textarea name="requests" rows="2" maxlength="1000">{{ old('requests') }}</textarea></label>
      <div class="op-wide"><button class="btn btn-primary">Add the booking</button></div>
    </form>
  </section>

  <section class="op-card">
    <h2>Your own dates</h2>
    <p class="muted" style="margin-top:0">Block dates for your own use or for work on the property. Guests can’t book them.</p>
    <form method="post" action="{{ route('owner.block', $o->token) }}" class="op-form">@csrf<input type="hidden" name="type" value="{{ $t->id }}">
      <label class="field"><span>From</span><input type="date" name="date_from" min="{{ $today->format('Y-m-d') }}" required></label>
      <label class="field"><span>Until (the day you leave)</span><input type="date" name="date_to" min="{{ $today->addDay()->format('Y-m-d') }}" required></label>
      <label class="field"><span>Note <small class="muted">(optional)</small></span><input name="reason" maxlength="120" placeholder="e.g. Family stay, decorating"></label>
      <button class="btn">Block these dates</button>
    </form>
    @foreach ($blocks as $b)
      <div class="op-row"><span>{{ \Carbon\Carbon::parse($b->date_from)->format('D j M') }} – {{ \Carbon\Carbon::parse($b->date_to)->format('D j M Y') }} · {{ $b->summary ?: 'Blocked' }}</span>
        @if ($b->source === 'owner')<form method="post" action="{{ route('owner.unblock', [$o->token, $b]) }}">@csrf<button class="linkish">Open again</button></form>@else<small class="muted">Set by {{ $r->name }}</small>@endif</div>
    @endforeach
  </section>
  @endif
</div>
<script>document.addEventListener('click', function (e) { var c = e.target.closest('[data-href]'); if (c) location.href = c.dataset.href; }); document.addEventListener('keydown', function (e) { var c = e.target.closest && e.target.closest('[data-href]'); if (c && e.key === 'Enter') location.href = c.dataset.href; });</script>
@endsection
