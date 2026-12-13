@extends('public.account.layout', ['title' => 'Book'])
@php $money = fn ($p) => \App\Models\Booking::money((int) $p, $r); $f = fn ($d, $x) => $d->format(\App\Support\Region::fmt($x)); @endphp
@section('acc')
<h1 class="acc-h">Book</h1>
@if ($services->isEmpty())<p class="acc-muted">Nothing to book online at the moment.</p>@else
<form class="acc-card acc-search" method="get">
  <label class="acc-f"><span>What</span><select name="service" onchange="this.form.submit()">@foreach ($services->groupBy('area') as $ak => $list)<optgroup label="{{ \App\Support\Leisure::AREAS[$ak][0] ?? 'Spa' }}">@foreach ($list as $s)<option value="{{ $s->id }}" @selected($svc->id === $s->id)>{{ $s->name }} · {{ $s->length() }}{{ $s->members_only ? ' · members' : '' }}</option>@endforeach</optgroup>@endforeach</select></label>
  <label class="acc-f"><span>Day</span><input type="date" name="day" value="{{ $day->format('Y-m-d') }}" min="{{ $today->format('Y-m-d') }}" max="{{ $today->addDays($ahead)->format('Y-m-d') }}" onchange="this.form.submit()"></label>
  @if ($svc->max_people > 1)<label class="acc-f"><span>People</span><input type="number" name="people" min="1" max="{{ $svc->max_people }}" value="{{ $people }}" onchange="this.form.submit()"></label>@endif
</form>
<p class="acc-muted">{{ $svc->description }} @if ($why)<b>{{ $why }}.</b>@endif Price {{ $price ? $money($price) . ($svc->per_person ? ' each' : '') : 'included' }}{{ $svc->per_person && $people > 1 && $why ? ' for you, ' . $money($svc->price_pence) . ' each for your guests' : '' }}. You can book up to {{ $ahead }} days ahead{{ $m && $m->plan->book_ahead_days ? ' as a member' : '' }}.</p>
<section class="acc-card">
  <h2>{{ $f($day, 'l j F') }}</h2>
  <div class="acc-slots">
  @forelse ($slots as $sl)
    <form method="post" action="{{ route('public.account.book.post', $r) }}" class="acc-slot">@csrf
      <input type="hidden" name="service_id" value="{{ $svc->id }}"><input type="hidden" name="start" value="{{ $day->format('Y-m-d') }} {{ $sl['time'] }}"><input type="hidden" name="people" value="{{ $people }}">
      <b>{{ $sl['time'] }}</b>
      @if (count($sl['staff']) > 1)<select name="staff_id" aria-label="With">@foreach ($sl['staff'] as $st)<option value="{{ $st['id'] }}">{{ $st['name'] }}</option>@endforeach</select>@elseif (count($sl['staff']) === 1)<small>with {{ $sl['staff'][0]['name'] }}</small>@endif
      <button class="acc-btn">Book</button>
    </form>
  @empty
    <p class="acc-muted">Nothing free that day. Try another.</p>
  @endforelse
  </div>
</section>
@endif
@endsection
