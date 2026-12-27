@extends('layouts.app')
@section('title', __('Housekeeping'))
@section('heading', __('Housekeeping'))
@php $r = $restaurant; $in = $day['inhouse']->keyBy('stay_unit_id'); $arr = $day['arrivals']->keyBy('stay_unit_id'); $dep = $day['departures']->keyBy('stay_unit_id'); @endphp
@section('content')
@include('app.stays.nav')
<p class="muted" style="margin-top:-6px">{{ __(':v1. Rooms are marked “To clean” when the guest checks out. Tap a button to change one.', ['v1' => ($today->format(\App\Support\Region::fmt('l j F')))]) }}</p>
<div class="hkgrid">
@foreach ($units as $u)
  @php $a = $arr->get($u->id); $d = $dep->get($u->id); $i = $in->get($u->id); @endphp
  <div class="card hkcard hk-{{ $u->housekeeping }}">
    <div class="row" style="justify-content:space-between"><b>{{ $u->name }}</b><small class="muted">{{ $u->type->name }}</small></div>
    <p style="margin:6px 0 10px;font-size:13.5px">
      @if ($d)<span>{{ __('Out today: :v1:v2', ['v1' => ($d->name), 'v2' => ($d->status === 'checked_out' ? ' (gone)' : '')]) }}</span><br>@endif
      @if ($a)<span>{{ __('In today:') }} <b>{{ $a->name }}</b>{{ $a->eta ? ' at ' . $a->eta : '' }}</span>@include('app.stays.tags', ['s' => $a])@elseif ($i && ! $d)<span>{{ __('Staying: :v1', ['v1' => ($i->name)]) }}</span>@elseif (! $d)<span class="muted">{{ __('Empty tonight') }}</span>@endif
    </p>
    <div class="hkbtns">@foreach (\App\Models\StayUnit::HOUSEKEEPING as $k => $label)<form method="post" action="{{ route('app.stays.hk', [$r, $u]) }}">@csrf<input type="hidden" name="housekeeping" value="{{ $k }}"><button class="{{ $u->housekeeping === $k ? 'on' : '' }}">{{ $label }}</button></form>@endforeach</div>
  </div>
@endforeach
</div>
@endsection
