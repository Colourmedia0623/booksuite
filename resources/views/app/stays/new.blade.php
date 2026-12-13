@extends('layouts.app')
@section('title', 'New stay')
@section('heading', 'New stay')
@php $r = $restaurant; @endphp
@section('content')
@include('app.stays.nav')
@if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
<form method="post" action="{{ route('app.stays.store', $r) }}" class="card" style="max-width:820px">@csrf
  <h2>When and where</h2>
  <div class="grid-2">
    <label class="field"><span>Arriving</span><input type="date" name="arrival" required value="{{ old('arrival', $arrival->format('Y-m-d')) }}"></label>
    <label class="field"><span>Nights</span><input type="number" name="nights" min="1" max="120" required value="{{ old('nights', 1) }}"></label>
    <label class="field"><span>Room type</span><select name="stay_type_id" id="stType" required>
      @foreach ($types as $t)<option value="{{ $t->id }}" @selected(old('stay_type_id', $unit?->stay_type_id) == $t->id)>{{ $t->name }} (sleeps {{ $t->sleeps }})</option>@endforeach
    </select></label>
    <label class="field"><span>Room</span><select name="stay_unit_id" id="stUnit">
      <option value="">First one free</option>
      @foreach ($types as $t)@foreach ($t->units as $u)<option value="{{ $u->id }}" data-type="{{ $t->id }}" @selected(old('stay_unit_id', $unit?->id) == $u->id)>{{ $u->name }}</option>@endforeach @endforeach
    </select></label>
    <label class="field"><span>Adults</span><input type="number" name="adults" min="1" max="40" required value="{{ old('adults', 2) }}"></label>
    <label class="field"><span>Children</span><input type="number" name="children" min="0" max="40" value="{{ old('children', 0) }}"></label>
  </div>
  <h2 style="margin-top:10px">Guest</h2>
  <div class="grid-2">
    <label class="field"><span>Name</span><input name="name" required maxlength="120" value="{{ old('name') }}"></label>
    <label class="field"><span>Booked by</span><select name="source">@foreach (['phone' => 'Phone', 'walkin' => 'Walk-in', 'email' => 'Email', 'other' => 'Other'] as $k => $v)<option value="{{ $k }}" @selected(old('source') === $k)>{{ $v }}</option>@endforeach</select></label>
    <label class="field"><span>Email</span><input type="email" name="email" maxlength="190" value="{{ old('email') }}"></label>
    <label class="field"><span>Phone</span><input name="phone" maxlength="40" value="{{ old('phone') }}"></label>
    <label class="field"><span>Arriving at (roughly)</span><input name="eta" maxlength="20" placeholder="e.g. 4pm" value="{{ old('eta') }}"></label>
    <label class="field"><span>Price for the room (@cur, leave blank to use your prices)</span><input type="number" step="0.01" min="0" name="price" value="{{ old('price') }}"></label>
  </div>
  @if ($extras->count())
    <h2 style="margin-top:10px">Extras</h2>
    <div class="grid-2">@foreach ($extras as $x)<label class="field"><span>{{ $x->name }} · {{ \App\Models\Booking::money($x->price_pence) }} {{ \App\Models\StayExtra::PER[$x->per] }}</span><input type="number" min="0" max="20" name="extras[{{ $x->id }}]" value="{{ old('extras.' . $x->id, 0) }}"></label>@endforeach</div>
  @endif
  @if ($types->where('breakfast', 'extra')->count())<label class="switch" style="margin-bottom:10px"><input type="checkbox" name="breakfast" value="1" @checked(old('breakfast'))> Add breakfast</label>@endif
  <label class="field"><span>Requests from the guest</span><textarea name="requests" rows="2" maxlength="1000">{{ old('requests') }}</textarea></label>
  <label class="field"><span>Notes for the team (the guest doesn’t see these)</span><textarea name="notes" rows="2" maxlength="2000">{{ old('notes') }}</textarea></label>
  <label class="switch" style="margin-bottom:14px"><input type="checkbox" name="confirm_email" value="1" @checked(old('confirm_email', true))> Email the guest their confirmation</label>
  <div><button class="btn btn-primary">Book the stay</button> <a class="btn btn-ghost" href="{{ route('app.stays', $r) }}">Cancel</a></div>
</form>
<script>
(() => { const t = document.getElementById('stType'), u = document.getElementById('stUnit');
  const f = () => { [...u.options].forEach(o => { if (o.dataset.type) { o.hidden = o.dataset.type !== t.value; if (o.hidden && o.selected) u.value = ''; } }); };
  u.addEventListener('change', () => { const o = u.selectedOptions[0]; if (o && o.dataset.type) t.value = o.dataset.type; f(); });
  t.addEventListener('change', f); f(); })();
</script>
@endsection
