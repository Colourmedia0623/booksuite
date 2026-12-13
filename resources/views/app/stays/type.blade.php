@extends('layouts.app')
@section('title', $t->exists ? $t->name : 'Add a room type')
@section('heading', $t->exists ? $t->name : 'Add a room type')
@php $r = $restaurant; $p = fn ($v) => $v !== null ? number_format($v / 100, 2, '.', '') : ''; @endphp
@section('content')
@include('app.stays.nav')
@if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
<form method="post" enctype="multipart/form-data" action="{{ $t->exists ? route('app.stays.type.update', [$r, $t]) : route('app.stays.type.store', $r) }}" class="card" style="max-width:820px">@csrf
  <div class="grid-2">
    <label class="field"><span>Name guests see</span><input name="name" required maxlength="80" value="{{ old('name', $t->name) }}" placeholder="e.g. Double room with garden view"></label>
    <label class="field"><span>Kind</span><select name="kind">@foreach (\App\Models\StayType::KINDS as $k => $v)<option value="{{ $k }}" @selected(old('kind', $t->kind) === $k)>{{ $v }}</option>@endforeach</select></label>
    @unless ($t->exists)<label class="field"><span>How many of these do you have?</span><input type="number" name="units" min="0" max="200" value="{{ old('units', 1) }}"></label>@endunless
    <label class="field"><span>Beds</span><input name="beds" maxlength="120" value="{{ old('beds', $t->beds) }}" placeholder="e.g. 1 king, or 2 singles"></label>
    <label class="field"><span>Sleeps up to</span><input type="number" name="sleeps" min="1" max="40" required value="{{ old('sleeps', $t->sleeps) }}"></label>
    <label class="field"><span>Price includes this many guests</span><input type="number" name="included" min="1" max="40" required value="{{ old('included', $t->included) }}"></label>
    <label class="field"><span>Price a night (@cur)</span><input type="number" step="0.01" min="0" name="price" required value="{{ old('price', $p($t->price_pence)) }}"></label>
    <label class="field"><span>Fri & Sat price (@cur, optional)</span><input type="number" step="0.01" min="0" name="weekend" value="{{ old('weekend', $p($t->weekend_pence)) }}"></label>
    <label class="field"><span>Each extra guest a night (@cur)</span><input type="number" step="0.01" min="0" name="extra_guest" value="{{ old('extra_guest', $p($t->extra_guest_pence)) }}"></label>
    <label class="field"><span>Shortest stay (nights)</span><input type="number" name="min_nights" min="1" max="60" required value="{{ old('min_nights', $t->min_nights) }}"></label>
    <label class="field"><span>Longest stay (nights)</span><input type="number" name="max_nights" min="1" max="365" required value="{{ old('max_nights', $t->max_nights) }}"></label>
    <label class="field"><span>Breakfast</span><select name="breakfast"><option value="none" @selected($t->breakfast === 'none')>Not offered</option><option value="included" @selected($t->breakfast === 'included')>Included in the price</option><option value="extra" @selected($t->breakfast === 'extra')>Guests can add it</option></select></label>
    <label class="field"><span>Breakfast price per guest per night (@cur)</span><input type="number" step="0.01" min="0" name="breakfast_price" value="{{ old('breakfast_price', $p($t->breakfast_pence)) }}"></label>
  </div>
  <p style="margin:6px 0;font-weight:700;font-size:13.5px">Guests can arrive on</p>
  <div class="row" style="gap:12px;flex-wrap:wrap;margin-bottom:6px">@foreach ([1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'] as $n => $d)<label><input type="checkbox" name="arrival_days[]" value="{{ $n }}" @checked(! $t->arrival_days || in_array($n, (array) $t->arrival_days))> {{ $d }}</label>@endforeach</div>
  <p class="muted" style="font-size:12.5px;margin:0 0 12px">Holiday cottages often take Friday or Saturday arrivals only.</p>
  <label class="field"><span>Description</span><textarea name="description" rows="5" maxlength="3000">{{ old('description', $t->description) }}</textarea></label>
  <p style="margin:6px 0;font-weight:700;font-size:13.5px">What’s included</p>
  <div class="row" style="gap:12px;flex-wrap:wrap;margin-bottom:12px">@foreach (\App\Models\StayType::AMENITIES as $k => $v)<label><input type="checkbox" name="amenities[]" value="{{ $k }}" @checked(in_array($k, (array) $t->amenities))> {{ $v }}</label>@endforeach</div>
  <label class="switch" style="margin-bottom:8px"><input type="checkbox" name="pets" value="1" @checked($t->pets)> Dogs welcome</label><br>
  <label class="switch" style="margin-bottom:8px"><input type="checkbox" name="choose_room" value="1" @checked($t->choose_room)> <span>Let guests choose their room <small class="muted">(they see each free room’s photos and description when booking; otherwise you give out rooms)</small></span></label><br>
  <label class="switch" style="margin-bottom:14px"><input type="checkbox" name="active" value="1" @checked($t->active ?? true)> Bookable</label>
  <p style="margin:6px 0;font-weight:700;font-size:13.5px">Photos (up to 8)</p>
  @if ($t->photos)<div class="row" style="gap:8px;flex-wrap:wrap;margin-bottom:8px">@foreach ($t->photos as $ph)<label style="text-align:center;font-size:12px"><img src="{{ asset('storage/' . $ph) }}" alt="" style="width:110px;height:80px;object-fit:cover;border-radius:8px;display:block"><input type="checkbox" name="remove_photos[]" value="{{ $ph }}"> Remove</label>@endforeach</div>@endif
  <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple style="margin-bottom:16px">
  <div><button class="btn btn-primary">Save</button> <a class="btn btn-ghost" href="{{ route('app.stays.setup', $r) }}">Cancel</a></div>
</form>
@endsection
