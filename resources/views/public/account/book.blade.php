@extends('public.account.layout', ['title' => 'Book'])
@php $money = fn ($p) => \App\Models\Booking::money((int) $p, $r); $f = fn ($d, $x) => $d->format(\App\Support\Region::fmt($x)); @endphp
@section('acc')
<h1 class="acc-h">{{ __('Book') }}</h1>
@if ($services->isEmpty())<p class="acc-muted">{{ __('Nothing to book online at the moment.') }}</p>@else
<form class="acc-card acc-search" method="get">
  <label class="acc-f"><span>{{ __('What') }}</span><select name="service" onchange="this.form.submit()">@foreach ($services->groupBy('area') as $ak => $list)<optgroup label="{{ \App\Support\Leisure::AREAS[$ak][0] ?? 'Spa' }}">@foreach ($list as $s)<option value="{{ $s->id }}" @selected($svc->id === $s->id)>{{ $s->name }} · {{ $s->length() }}{{ $s->members_only ? __(' · members') : '' }}</option>@endforeach</optgroup>@endforeach</select></label>
  <label class="acc-f"><span>{{ __('Day') }}</span><input type="date" name="day" value="{{ $day->format('Y-m-d') }}" min="{{ $today->format('Y-m-d') }}" max="{{ $today->addDays($ahead)->format('Y-m-d') }}" onchange="this.form.submit()"></label>
  @if ($svc->max_people > 1)<label class="acc-f"><span>{{ __('People') }}</span><input type="number" name="people" min="1" max="{{ $svc->max_people }}" value="{{ $people }}" onchange="this.form.submit()"></label>@endif
</form>
<p class="acc-muted">{{ $svc->description }} @if ($why)<b>{{ $why }}.</b>@endif {{ __('Price :v1:v2. You can book up to :v3 days ahead:v4.', ['v1' => ($price ? $money($price) . ($svc->per_person ? ' each' : '') : 'included'), 'v2' => ($svc->per_person && $people > 1 && $why ? ' for you, ' . $money($svc->price_pence) . ' each for your guests' : ''), 'v3' => ($ahead), 'v4' => ($m && $m->plan->book_ahead_days ? ' as a member' : '')]) }}</p>
<section class="acc-card">
  <h2>{{ $f($day, 'l j F') }}</h2>
  <div class="acc-slots">
  @forelse ($slots as $sl)
    <form method="post" action="{{ route('public.account.book.post', $r) }}" class="acc-slot">@csrf
      <input type="hidden" name="service_id" value="{{ $svc->id }}"><input type="hidden" name="start" value="{{ $day->format('Y-m-d') }} {{ $sl['time'] }}"><input type="hidden" name="people" value="{{ $people }}">
      <b>{{ $sl['time'] }}</b>
      @if (count($sl['staff']) > 1)<select name="staff_id" aria-label="{{ __('With') }}">@foreach ($sl['staff'] as $st)<option value="{{ $st['id'] }}">{{ $st['name'] }}</option>@endforeach</select>@elseif (count($sl['staff']) === 1)<small>{{ __('with :v1', ['v1' => ($sl['staff'][0]['name'])]) }}</small>@endif
      <button class="acc-btn">{{ __('Book') }}</button>
    </form>
  @empty
    <p class="acc-muted">{{ __('Nothing free that day. Try another.') }}</p>
  @endforelse
  </div>
</section>
@endif
@endsection
