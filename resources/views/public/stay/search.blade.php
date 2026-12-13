@extends('layouts.bare')
@section('title', 'Stay with us · ' . $r->name)
@push('head')<style>:root { {!! $r->widgetVars() !!} }</style><meta name="robots" content="noindex">@endpush
@section('content')
@php $m = fn ($p) => \App\Models\Booking::money((int) $p); @endphp
<div class="bookpage">
  <div class="bookcard stays-card">
    <div class="bookcard-head"><h1>{{ $r->name }}</h1><p>Stay with us</p></div>
    <div class="bookcard-body">
      @if (! $open)
        <p style="font-size:16px">Rooms can’t be booked online just now. Please get in touch{{ $r->phone ? ' on ' . $r->phone : '' }}.</p>
      @else
        @if ($errors->any())<p class="err">{{ $errors->first() }}</p>@endif
        <form method="get" action="{{ route('public.stay.search', $r) }}" class="staysearch">@if ($embed ?? false)<input type="hidden" name="embed" value="1">@endif
          <label class="field"><span>Arriving</span><input type="date" name="arrival" required min="{{ $today->format('Y-m-d') }}" max="{{ $today->addDays((int) $r->setting('stays_ahead_days'))->format('Y-m-d') }}" value="{{ $arrival?->format('Y-m-d') }}"></label>
          <label class="field"><span>Nights</span><select name="nights">@for ($n = 1; $n <= 28; $n++)<option value="{{ $n }}" @selected($arrival && $departure && $arrival->diffInDays($departure) == $n || (! $arrival && $n === 2))>{{ $n }}</option>@endfor</select></label>
          <label class="field"><span>Adults</span><select name="adults">@for ($n = 1; $n <= 12; $n++)<option @selected($adults === $n)>{{ $n }}</option>@endfor</select></label>
          <label class="field"><span>Children</span><select name="children">@for ($n = 0; $n <= 8; $n++)<option @selected($children === $n)>{{ $n }}</option>@endfor</select></label>
          <button class="btn btn-primary">Check availability</button>
        </form>

        @if ($results !== null)
          <h2 class="stays-h">{{ $arrival->format(\App\Support\Region::fmt('D j M')) }} to {{ $departure->format(\App\Support\Region::fmt('D j M Y')) }}</h2>
          @forelse ($results as $x)
            @php $t = $x['type']; $q = $x['quote']; $photo = ($t->photos ?? [])[0] ?? null; @endphp
            <div class="staytype">
              @if ($photo)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($photo) }}" alt="{{ $t->name }}" loading="lazy">@endif
              <div class="staytype-in">
                <h3>{{ $t->name }}</h3>
                <p class="muted">Sleeps {{ $t->sleeps }}{{ $t->beds ? ' · ' . $t->beds : '' }}{{ $t->breakfast === 'included' ? ' · Breakfast included' : '' }}{{ $t->pets ? ' · Dogs welcome' : '' }}</p>
                @if ($t->description)<p>{{ \Illuminate\Support\Str::limit($t->description, 220) }}</p>@endif
                @if ($t->amenities)<p class="amen">@foreach ($t->amenities as $a)<span>{{ \App\Models\StayType::AMENITIES[$a] ?? $a }}</span>@endforeach</p>@endif
                <div class="staytype-foot">
                  @if ($q['problem'])
                    <p class="muted">{{ $q['problem'] }}</p>
                  @else
                    <div><b>{{ $m($q['total']) }}</b> <span class="muted">for {{ $q['count'] }} night{{ $q['count'] === 1 ? '' : 's' }}</span>@if ($x['free'] <= 2)<br><small class="left">Only {{ $x['free'] }} left</small>@endif</div>
                    <a class="btn btn-primary" href="{{ route('public.stay.show', [$r, $t, 'arrival' => $arrival->format('Y-m-d'), 'nights' => $q['count'], 'adults' => $adults, 'children' => $children] + (($embed ?? false) ? ['embed' => 1] : [])) }}">Choose</a>
                  @endif
                </div>
              </div>
            </div>
          @empty
            <p style="font-size:16px">Sorry, nothing’s free for those dates and guests. Try other dates{{ $r->phone ? ', or call us on ' . $r->phone : '' }}.</p>
          @endforelse
        @else
          @foreach ($types as $t)
            @php $photo = ($t->photos ?? [])[0] ?? null; @endphp
            <div class="staytype">
              @if ($photo)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($photo) }}" alt="{{ $t->name }}" loading="lazy">@endif
              <div class="staytype-in">
                <h3>{{ $t->name }}</h3>
                <p class="muted">Sleeps {{ $t->sleeps }}{{ $t->beds ? ' · ' . $t->beds : '' }}{{ $t->breakfast === 'included' ? ' · Breakfast included' : '' }}{{ $t->pets ? ' · Dogs welcome' : '' }}</p>
                @if ($t->description)<p>{{ \Illuminate\Support\Str::limit($t->description, 220) }}</p>@endif
                @if ($t->amenities)<p class="amen">@foreach ($t->amenities as $a)<span>{{ \App\Models\StayType::AMENITIES[$a] ?? $a }}</span>@endforeach</p>@endif
                <div class="staytype-foot"><div><span class="muted">From</span> <b>{{ $m($t->price_pence) }}</b> <span class="muted">a night</span></div><small class="muted">Choose your dates above</small></div>
              </div>
            </div>
          @endforeach
        @endif
      @endif
    </div>
  </div>
  @include('public.partials.legal-links')
  <p class="powered">Bookings by <a href="{{ config('booksuite.site_url') }}">BookSuite</a></p>
</div>
@if ($embed ?? false)
<style>body { background: transparent !important; } .bookpage { padding-top: 0; }</style>
<script>(function () { function h() { if (window.parent !== window) { window.parent.postMessage({ booksuite: 'height', h: document.documentElement.scrollHeight }, '*'); } } window.addEventListener('load', h); new ResizeObserver(h).observe(document.body); })();</script>
@endif
@endsection
