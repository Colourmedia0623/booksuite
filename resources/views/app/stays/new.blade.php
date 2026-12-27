@extends('layouts.app')
@section('title', __('New stay'))
@section('heading', __('New stay'))
@php $r = $restaurant; @endphp
@section('content')
@include('app.stays.nav')
@if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
<form method="post" action="{{ route('app.stays.store', $r) }}" class="card" style="max-width:820px">@csrf
  <h2>{{ __('When and where') }}</h2>
  <div class="grid-2">
    <label class="field"><span>{{ __('Arriving') }}</span><input type="date" name="arrival" required value="{{ old('arrival', $arrival->format('Y-m-d')) }}"></label>
    <label class="field"><span>{{ __('Nights') }}</span><input type="number" name="nights" min="1" max="120" required value="{{ old('nights', 1) }}"></label>
    <label class="field"><span>{{ __('Room type') }}</span><select name="stay_type_id" id="stType" required>
      @foreach ($types as $t)<option value="{{ $t->id }}" @selected(old('stay_type_id', $unit?->stay_type_id) == $t->id)>{{ __(':v1 (sleeps :v2)', ['v1' => ($t->name), 'v2' => ($t->sleeps)]) }}</option>@endforeach
    </select></label>
    <label class="field"><span>{{ __('Room') }}</span><select name="stay_unit_id" id="stUnit">
      <option value="">{{ __('First one free') }}</option>
      @foreach ($types as $t)@foreach ($t->units as $u)<option value="{{ $u->id }}" data-type="{{ $t->id }}" @selected(old('stay_unit_id', $unit?->id) == $u->id)>{{ $u->name }}</option>@endforeach @endforeach
    </select></label>
    <label class="field"><span>{{ __('Adults') }}</span><input type="number" name="adults" min="1" max="40" required value="{{ old('adults', 2) }}"></label>
    <label class="field"><span>{{ __('Children') }}</span><input type="number" name="children" min="0" max="40" value="{{ old('children', 0) }}"></label>
  </div>
  <h2 style="margin-top:10px">{{ __('Guest') }}</h2>
  <div class="grid-2">
    <label class="field"><span>{{ __('Name') }}</span><input name="name" required maxlength="120" value="{{ old('name') }}"></label>
    <label class="field"><span>{{ __('Booked by') }}</span><select name="source">@foreach (['phone' => 'Phone', 'walkin' => 'Walk-in', 'email' => 'Email', 'other' => 'Other'] as $k => $v)<option value="{{ $k }}" @selected(old('source') === $k)>{{ $v }}</option>@endforeach</select></label>
    <label class="field"><span>{{ __('Email') }}</span><input type="email" name="email" maxlength="190" value="{{ old('email') }}"></label>
    <label class="field"><span>{{ __('Phone') }}</span><input name="phone" maxlength="40" value="{{ old('phone') }}"></label>
    <label class="field"><span>{{ __('Arriving at (roughly)') }}</span><input name="eta" maxlength="20" placeholder="{{ __('e.g. 4pm') }}" value="{{ old('eta') }}"></label>
    <label class="field"><span>{{ __('Promo code') }} <small>{{ __('(optional; automatic offers apply anyway)') }}</small></span><input name="code" maxlength="30" value="{{ old('code') }}" style="text-transform:uppercase"></label>
    <label class="field"><span>{{ __('Price for the room (') }}@cur{{ __(', leave blank to use your prices)') }}</span><input type="number" step="0.01" min="0" name="price" value="{{ old('price') }}"></label>
  </div>
  @if ($extras->count())
    <h2 style="margin-top:10px">{{ __('Extras') }}</h2>
    <div class="xstaff">@foreach ($extras as $x)@php $multi = in_array($x->per, ['stay', 'night'], true); @endphp
      <label class="field"><span>{{ $x->name }} <small class="muted">{{ $x->price_pence ? \App\Models\Booking::money($x->price_pence) . ' ' . \App\Models\StayExtra::PER[$x->per] : __('Free') }}</small></span>
        <select name="extras[{{ $x->id }}]">@for ($n = 0; $n <= ($multi ? 5 : 1); $n++)<option value="{{ $n }}" @selected((int) old('extras.' . $x->id) === $n)>{{ $n === 0 ? __('No') : ($multi ? $n : __('Yes')) }}</option>@endfor</select>
        @if ($x->ask)<input name="extra_notes[{{ $x->id }}]" maxlength="300" placeholder="{{ $x->ask }}" value="{{ old('extra_notes.' . $x->id) }}" style="margin-top:4px">@endif</label>
    @endforeach</div>
  @endif
  @if ($types->where('breakfast', 'extra')->count())<label class="switch" style="margin-bottom:10px"><input type="checkbox" name="breakfast" value="1" @checked(old('breakfast'))> {{ __('Add breakfast') }}</label>@endif

  <h2 style="margin-top:10px">{{ __('Dogs and requests') }}</h2>
  @include('app.stays.more-fields', ['t' => null, 'petFee' => $petFee, 'opts' => $opts, 'old' => null])

  @if ($dining)
  <h2 style="margin-top:10px">{{ __('Dinner') }}</h2>
  <label class="switch" style="margin-bottom:8px"><input type="checkbox" name="dine" value="1" data-dine @checked(old('dine'))> {{ __('Book a table in the restaurant') }}</label>
  <div class="grid-2" data-dinebox @if (! old('dine')) hidden @endif>
    <label class="field"><span>{{ __('Day') }} <small>{{ __('(nights from the arrival date)') }}</small></span><select name="dine_day">@for ($n = 0; $n <= 13; $n++)<option value="{{ $n }}" @selected((int) old('dine_day', 0) === $n)>{{ $n === 0 ? __('Arrival day') : 'Day ' . ($n + 1) }}</option>@endfor</select></label>
    <label class="field"><span>{{ __('Time') }}</span><input type="time" name="dine_time" step="900" value="{{ old('dine_time', '19:00') }}"></label>
    <label class="field"><span>{{ __('People') }} <small>{{ __('(blank: everyone staying)') }}</small></span><input type="number" name="dine_party" min="1" max="40" value="{{ old('dine_party') }}"></label>
  </div>
  @endif

  <label class="field"><span>{{ __('Requests from the guest') }}</span><textarea name="requests" rows="2" maxlength="1000">{{ old('requests') }}</textarea></label>
  <label class="field"><span>{{ __('Notes for the team (the guest doesn’t see these)') }}</span><textarea name="notes" rows="2" maxlength="2000">{{ old('notes') }}</textarea></label>
  <label class="switch" style="margin-bottom:14px"><input type="checkbox" name="confirm_email" value="1" @checked(old('confirm_email', true))> {{ __('Email the guest their confirmation') }}</label>
  <div><button class="btn btn-primary">{{ __('Book the stay') }}</button> <a class="btn btn-ghost" href="{{ route('app.stays', $r) }}">{{ __('Cancel') }}</a></div>
</form>
<script>
(() => { const d = document.querySelector('[data-dine]'), b = document.querySelector('[data-dinebox]'); if (d && b) { d.addEventListener('change', () => { b.hidden = !d.checked; }); } })();
(() => { const t = document.getElementById('stType'), u = document.getElementById('stUnit');
  const f = () => { [...u.options].forEach(o => { if (o.dataset.type) { o.hidden = o.dataset.type !== t.value; if (o.hidden && o.selected) u.value = ''; } }); };
  u.addEventListener('change', () => { const o = u.selectedOptions[0]; if (o && o.dataset.type) t.value = o.dataset.type; f(); });
  t.addEventListener('change', f); f(); })();
</script>
@endsection
