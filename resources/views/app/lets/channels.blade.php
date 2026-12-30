@extends('layouts.app')
@section('title', __('Listing sites'))
@section('heading', __('Holiday lets'))
@php $r = $restaurant; @endphp
@section('content')
@include('app.lets.nav')
@include('partials.flash')
<div class="card" style="margin-bottom:14px">
  <h2 style="margin-top:0">{{ __('Airbnb, Vrbo, Booking.com and other sites') }}</h2>
  @if ($channex)
    <p>{{ __('Your properties are connected through the channel manager: availability and prices go to the sites within minutes, and their bookings come in here with the guest and the money. The calendar links below are a backup and aren’t needed.') }}</p>
  @else
    <p style="margin-bottom:6px"><b>{{ __('Calendar links (free, for any site).') }}</b> {{ __('Give each site the link for the property, so your bookings close the dates there. Paste each site’s own calendar link into the property, so their bookings close the dates here. They only carry dates, not prices, and the sites re-read them every hour or so.') }}</p>
    <p class="muted" style="margin:0">{{ __('For prices, minimum stays and bookings arriving with the guest’s details, ask us about connecting the channel manager.') }}@if (! $channexReady) @endif</p>
  @endif
</div>
@foreach ($types as $t)
  @foreach ($t->units as $u)
    @php $im = array_pad((array) $u->ical_imports, 3, ['name' => '', 'url' => '']); $n = count((array) $u->ical_imports); @endphp
    <div class="card" style="margin-bottom:12px">
      <div class="row" style="justify-content:space-between;gap:10px;flex-wrap:wrap;align-items:baseline">
        <h3 style="margin:0">{{ $t->name }}@if ($t->units->count() > 1) · {{ $u->name }}@endif</h3>
        <span class="muted" style="font-size:13px">@if ($n){{ trans_choice(':n site|:n sites', $n, ['n' => $n]) }} · @if ($u->ical_synced_at){{ __('synced :v1', ['v1' => $u->ical_synced_at->diffForHumans()]) }}@else{{ __('not synced yet') }}@endif @else{{ __('No sites linked') }}@endif</span>
      </div>
      @if ($u->ical_error)<p class="notice notice-warn" style="margin:8px 0">{{ __('Last sync:') }} {{ $u->ical_error }}</p>@endif
      <p style="margin:10px 0 4px;font-weight:600;font-size:13.5px">{{ __('Give the sites this link') }}</p>
      <div class="copyline"><input readonly value="{{ $u->icalUrl() }}" onclick="this.select()" aria-label="{{ $u->name }} calendar link"><button type="button" class="btn btn-ghost btn-sm" onclick="var i=this.previousElementSibling;i.select();navigator.clipboard&&navigator.clipboard.writeText(i.value);this.textContent='{{ __('Copied') }}'">{{ __('Copy') }}</button></div>
      <form method="post" action="{{ route('app.lets.channels.save', [$r, $u]) }}" style="margin-top:10px">@csrf
        <p style="margin:0 0 4px;font-weight:600;font-size:13.5px">{{ __('The sites’ calendar links') }}</p>
        @foreach ($im as $i => $x)<div class="grid-2" style="grid-template-columns:1fr 2.4fr"><label class="field"><span>{{ __('Site') }}</span><input name="imports[{{ $i }}][name]" value="{{ $x['name'] }}" placeholder="{{ ['Airbnb', 'Vrbo', 'Booking.com'][$i] }}" maxlength="50"></label><label class="field"><span>{{ __('Calendar link') }}</span><input name="imports[{{ $i }}][url]" value="{{ $x['url'] }}" placeholder="https://…" maxlength="600" inputmode="url"></label></div>@endforeach
        <div class="row" style="gap:8px"><button class="btn btn-primary btn-sm">{{ __('Save and sync') }}</button>@if ($n)<button class="btn btn-ghost btn-sm" formaction="{{ route('app.stays.unit.sync', [$r, $u]) }}">{{ __('Sync now') }}</button>@endif</div>
      </form>
    </div>
  @endforeach
@endforeach
<p class="muted" style="font-size:13px">{{ __('Where to find a site’s calendar link: Airbnb — Calendar › Availability › Connect calendars. Vrbo — Calendar › Import/export. Booking.com — Rates & availability › Sync calendars.') }}</p>
@endsection
