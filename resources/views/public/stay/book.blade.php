@extends('layouts.bare')
@section('title', $t->name . ' · ' . $r->name)
@push('head')<style>:root { {!! $r->widgetVars() !!} }</style><meta name="robots" content="noindex">@endpush
@section('content')
@php $m = fn ($p) => \App\Models\Booking::money((int) $p); $nights = $quote['count']; $guests = $adults + $children; @endphp
<div class="bookpage">
  <div class="bookcard stays-card">
    <div class="bookcard-head"><h1>{{ $r->name }}</h1><p>{{ $t->name }}</p></div>
    <div class="bookcard-body">
      <p><a href="{{ route('public.stay.search', [$r, 'arrival' => $arrival->format('Y-m-d'), 'nights' => $nights, 'adults' => $adults, 'children' => $children]) }}">← Other options</a></p>
      @if ($errors->any())<p class="err">{{ $errors->first() }}</p>@endif
      @if ($t->photos)<div class="stayphotos">@foreach ($t->photos as $ph)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($ph) }}" alt="{{ $t->name }}" loading="lazy">@endforeach</div>@endif
      @if ($t->description)<p>{!! nl2br(e($t->description)) !!}</p>@endif
      <p class="muted">{{ $arrival->format('D j M') }} to {{ $departure->format('D j M Y') }} · {{ $nights }} night{{ $nights === 1 ? '' : 's' }} · {{ $adults }} adult{{ $adults === 1 ? '' : 's' }}{{ $children ? ', ' . $children . ' child' . ($children === 1 ? '' : 'ren') : '' }}</p>

      @if ($quote['problem'] || ! $free)
        <p style="font-size:16px">{{ $quote['problem'] ?: 'Sorry, this has just been booked for those dates.' }}</p>
      @else
        <form method="post" action="{{ route('public.stay.book', [$r, $t]) }}" data-stayform data-room="{{ $quote['room'] }}" data-nights="{{ $nights }}" data-guests="{{ $guests }}" data-extraguests="{{ collect($quote['extras'])->firstWhere('id', 'guests')['pence'] ?? 0 }}">@csrf
          <input type="hidden" name="arrival" value="{{ $arrival->format('Y-m-d') }}"><input type="hidden" name="nights" value="{{ $nights }}"><input type="hidden" name="adults" value="{{ $adults }}"><input type="hidden" name="children" value="{{ $children }}">
          <table class="staysum">
            <tr><td>{{ $nights }} night{{ $nights === 1 ? '' : 's' }}</td><td>{{ $m($quote['room']) }}</td></tr>
            @foreach ($quote['extras'] as $x)<tr><td>{{ $x['name'] }}</td><td>{{ $m($x['pence']) }}</td></tr>@endforeach
          </table>
          @if ($t->breakfast === 'extra' && $t->breakfast_pence)
            <label class="switch stayx"><input type="checkbox" name="breakfast" value="1" data-x="{{ $t->breakfast_pence * $guests * $nights }}"> Breakfast: {{ $m($t->breakfast_pence) }} a person a morning <b>{{ $m($t->breakfast_pence * $guests * $nights) }}</b></label>
          @endif
          @foreach ($extras as $x)
            <label class="stayx"><span>{{ $x->name }} <small class="muted">{{ $m($x->price_pence) }} {{ \App\Models\StayExtra::PER[$x->per] ?? '' }}</small>@if ($x->description)<br><small class="muted">{{ $x->description }}</small>@endif</span>
              <select name="extras[{{ $x->id }}]" data-x="{{ $x->priceFor($nights, $guests) }}">@for ($n = 0; $n <= ($x->per === 'stay' || $x->per === 'night' ? 5 : 1); $n++)<option value="{{ $n }}">{{ $n === 0 ? 'No' : ($n === 1 && $x->per !== 'stay' && $x->per !== 'night' ? 'Yes' : $n) }}</option>@endfor</select></label>
          @endforeach
          <p class="staytotal">Total <b data-total>{{ $m($quote['total']) }}</b></p>

          <h3>Your details</h3>
          <label class="field"><span>Name</span><input name="name" required maxlength="120" autocomplete="name" value="{{ old('name') }}"></label>
          <div class="grid-2">
            <label class="field"><span>Email</span><input name="email" type="email" required maxlength="190" autocomplete="email" value="{{ old('email') }}"></label>
            <label class="field"><span>Phone</span><input name="phone" type="tel" required maxlength="40" autocomplete="tel" value="{{ old('phone') }}"></label>
          </div>
          <label class="field"><span>Arriving around <small>(check-in from {{ $r->setting('stays_checkin') }})</small></span><input name="eta" maxlength="20" placeholder="e.g. 4pm" value="{{ old('eta') }}"></label>
          <label class="field"><span>Anything we should know? <small>(optional)</small></span><textarea name="requests" rows="3" maxlength="1000">{{ old('requests') }}</textarea></label>

          <div class="staypolicy">
            @if ($payMode === 'deposit')<p><b>Pay a deposit of {{ $m($deposit) }} now</b>{{ $r->setting('stays_deposit') === 'percent' ? '' : ' (the first night)' }}, the rest before you arrive or on arrival.</p>
            @elseif ($payMode === 'full')<p><b>Pay {{ $m($quote['total']) }} now</b> to confirm.</p>
            @elseif ($payMode === 'guarantee')<p><b>Nothing to pay now.</b> We’ll ask for a card to guarantee your stay; it’s only charged if you don’t arrive or cancel late. You pay when you stay.</p>
            @else<p><b>Nothing to pay now.</b> You pay when you stay.</p>@endif
            @if ((int) $r->setting('stays_cancel_days') >= 0)<p>Free cancellation until {{ $arrival->subDays((int) $r->setting('stays_cancel_days'))->format('D j M Y') }}.</p>@endif
            @if ($r->setting('stays_policy'))<p class="muted">{{ $r->setting('stays_policy') }}</p>@endif
            <label class="switch"><input type="checkbox" name="terms" value="1" required> I agree to the booking terms above and the <a href="{{ route('public.legal', [$r, 'privacy']) }}" target="_blank" rel="noopener">privacy notice</a>.</label>
          </div>
          <button class="btn btn-primary btn-lg btn-block">{{ $payMode === 'deposit' ? 'Book and pay deposit' : ($payMode === 'full' ? 'Book and pay' : ($payMode === 'guarantee' ? 'Book and add card' : 'Book')) }}</button>
        </form>
      @endif
    </div>
  </div>
  @include('public.partials.legal-links')
  <p class="powered">Bookings by <a href="{{ config('booksuite.site_url') }}">BookSuite</a></p>
</div>
<script>
(function () {
  var f = document.querySelector('[data-stayform]'); if (!f) { return; }
  var base = +f.getAttribute('data-room') + +f.getAttribute('data-extraguests'), out = f.querySelector('[data-total]');
  function sum() {
    var t = base;
    f.querySelectorAll('[data-x]').forEach(function (x) { var each = +x.getAttribute('data-x'); if (x.type === 'checkbox') { if (x.checked) { t += each; } } else { t += each * (+x.value || 0); } });
    out.textContent = '£' + (t / 100).toFixed(2);
  }
  f.addEventListener('change', sum);
})();
</script>
@endsection
