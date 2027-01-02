@extends('layouts.app')
@section('title', $t->exists ? $t->name : 'Add a room type')
@section('heading', $t->exists ? $t->name : 'Add a room type')
@php $r = $restaurant; $p = fn ($v) => $v !== null ? number_format($v / 100, 2, '.', '') : ''; $owners = $r->stayOwners()->get(); @endphp
@section('content')
@php $letsCtx = $restaurant->allows('lets') && ! in_array(old('kind', $t->kind), ['room', 'dorm'], true); @endphp
@if ($letsCtx)@include('app.lets.nav')@else @include('app.stays.nav')@endif
@if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
<form method="post" enctype="multipart/form-data" action="{{ $t->exists ? route('app.stays.type.update', [$r, $t]) : route('app.stays.type.store', $r) }}" class="card tf" style="max-width:820px">@csrf
  <div class="grid-2">
    <label class="field"><span>{{ __('Name guests see') }}</span><input name="name" required maxlength="80" value="{{ old('name', $t->name) }}" placeholder="{{ __('e.g. Double room with garden view') }}"></label>
    <label class="field"><span>{{ __('Kind') }}</span><select name="kind">@foreach (\App\Models\StayType::KINDS as $k => $v)<option value="{{ $k }}" @selected(old('kind', $t->kind) === $k)>{{ $v }}</option>@endforeach</select></label>
    @unless ($t->exists)<label class="field"><span>{{ __('How many of these do you have?') }}</span><input type="number" name="units" min="0" max="200" value="{{ old('units', 1) }}"></label>@endunless
    <label class="field"><span>{{ __('Beds') }}</span><input name="beds" maxlength="120" value="{{ old('beds', $t->beds) }}" placeholder="{{ __('e.g. 1 king, or 2 singles') }}"></label>
    <label class="field"><span>{{ __('Sleeps up to') }}</span><input type="number" name="sleeps" min="1" max="40" required value="{{ old('sleeps', $t->sleeps) }}"></label>
    <label class="field"><span>{{ __('Size in m² (optional)') }}</span><input type="number" name="size_m2" min="1" max="5000" value="{{ old('size_m2', $t->size_m2) }}" placeholder="{{ __('e.g. 30') }}"><small class="hint">{{ __('Shown beside the guests on your website.') }}</small></label>
    <label class="field"><span>{{ __('Price includes this many guests') }}</span><input type="number" name="included" min="1" max="40" required value="{{ old('included', $t->included) }}"></label>
    <label class="field"><span>{{ __('Price a night (') }}@cur)</span><input type="number" step="0.01" min="0" name="price" required value="{{ old('price', $p($t->price_pence)) }}"></label>
    <label class="field"><span>{{ __('Fri & Sat price (') }}@cur{{ __(', optional)') }}</span><input type="number" step="0.01" min="0" name="weekend" value="{{ old('weekend', $p($t->weekend_pence)) }}"></label>
    <label class="field"><span>{{ __('Each extra guest a night (') }}@cur)</span><input type="number" step="0.01" min="0" name="extra_guest" value="{{ old('extra_guest', $p($t->extra_guest_pence)) }}"></label>
    <label class="field"><span>{{ __('Show the price on your website') }}</span><select name="price_show"><option value="night" @selected(old('price_show', $t->price_show ?? 'night') === 'night')>{{ __('A night') }}</option><option value="week" @selected(old('price_show', $t->price_show) === 'week')>{{ __('Per week') }}</option></select></label>
    <label class="field"><span>{{ __('Price a week (') }}@cur{{ __(', optional)') }}</span><input type="number" step="0.01" min="0" name="week_price" value="{{ old('week_price', $p($t->week_pence)) }}"><small class="hint">{{ __('Shown when the price is per week. Left empty, it\'s 7 nights at the lowest nightly price.') }}</small></label>
    <label class="switch" style="align-self:end;margin-bottom:10px"><input type="checkbox" name="price_from" value="1" @checked(old('price_from', $t->exists ? $t->price_from : true))> {{ __('Put "From" before the price') }}</label>
    <label class="field"><span>{{ __('Offer banner (optional)') }}</span><input name="banner" maxlength="120" value="{{ old('banner', $t->banner) }}" placeholder="{{ __('e.g. Save up to £575 on stays booked by 6 Jan') }}"><small class="hint">{{ __('A red banner across the photo on your website.') }}</small></label>
    <label class="field"><span>{{ __('Show the banner until (optional)') }}</span><input type="date" name="banner_until" value="{{ old('banner_until', $t->banner_until?->format('Y-m-d')) }}"></label>
    <label class="field"><span>{{ __('Shortest stay (nights)') }}</span><input type="number" name="min_nights" min="1" max="60" required value="{{ old('min_nights', $t->min_nights) }}"></label>
    <label class="field"><span>{{ __('Longest stay (nights)') }}</span><input type="number" name="max_nights" min="1" max="365" required value="{{ old('max_nights', $t->max_nights) }}"></label>
    <label class="field"><span>{{ __('Breakfast') }}</span><select name="breakfast"><option value="none" @selected($t->breakfast === 'none')>{{ __('Not offered') }}</option><option value="included" @selected($t->breakfast === 'included')>{{ __('Included in the price') }}</option><option value="extra" @selected($t->breakfast === 'extra')>{{ __('Guests can add it') }}</option></select></label>
    <label class="field"><span>{{ __('Breakfast price per guest per night (') }}@cur)</span><input type="number" step="0.01" min="0" name="breakfast_price" value="{{ old('breakfast_price', $p($t->breakfast_pence)) }}"></label>
  </div>
  <p style="margin:6px 0;font-weight:700;font-size:13.5px">{{ __('Guests can arrive on') }}</p>
  <div class="row" style="gap:12px;flex-wrap:wrap;margin-bottom:6px">@foreach ([1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'] as $n => $d)<label><input type="checkbox" name="arrival_days[]" value="{{ $n }}" @checked(! $t->arrival_days || in_array($n, (array) $t->arrival_days))> {{ $d }}</label>@endforeach</div>
  <p class="muted" style="font-size:12.5px;margin:0 0 12px">{{ __('Holiday cottages often take Friday or Saturday arrivals only. Seasons can have their own arrival days.') }}</p>
  <p style="margin:6px 0;font-weight:700;font-size:13.5px">{{ __('Guests can leave on') }}</p>
  <div class="row" style="gap:12px;flex-wrap:wrap;margin-bottom:12px">@foreach (\App\Models\StayType::DAYS as $n => $dn)<label><input type="checkbox" name="depart_days[]" value="{{ $n }}" @checked(! $t->depart_days || in_array($n, (array) $t->depart_days))> {{ mb_substr($dn, 0, 3) }}</label>@endforeach</div>

  @if ($letsCtx)
  <h3 class="tf-h">{{ __('Short breaks') }}</h3>
  <p class="muted" style="font-size:12.5px;margin:0 0 8px">{{ __('For example: Weekend, Friday, 3 nights · Midweek, Monday, 4 nights · Week, Saturday, 7 nights. Guests see them as choices when they pick dates.') }}</p>
  @php $brk = array_pad((array) old('breaks', $t->breaks), 4, ['name' => '', 'start' => '', 'nights' => '']); @endphp
  @foreach ($brk as $i => $b)
    <div class="grid-3">
      <label class="field"><span>{{ __('Name') }}</span><input name="breaks[{{ $i }}][name]" maxlength="40" value="{{ $b['name'] ?? '' }}" placeholder="{{ ['Weekend', 'Midweek', 'Week', 'Long weekend'][$i] ?? '' }}"></label>
      <label class="field"><span>{{ __('Starts on') }}</span><select name="breaks[{{ $i }}][start]"><option value="">—</option>@foreach (\App\Models\StayType::DAYS as $n => $dn)<option value="{{ $n }}" @selected((int) ($b['start'] ?? 0) === $n)>{{ $dn }}</option>@endforeach</select></label>
      <label class="field"><span>{{ __('Nights') }}</span><input type="number" name="breaks[{{ $i }}][nights]" min="1" max="28" value="{{ $b['nights'] ?? '' }}"></label>
    </div>
  @endforeach
  <label class="switch" style="margin-bottom:8px"><input type="checkbox" name="breaks_only" value="1" @checked(old('breaks_only', $t->breaks_only))> <span>{{ __('Only these breaks') }} <small class="muted">{{ __('(or whole weeks from a 7-night break’s day). Seasons can change this.') }}</small></span></label><br>
  <label class="switch" style="margin-bottom:8px"><input type="checkbox" name="gap_fill" value="1" @checked(old('gap_fill', $t->gap_fill))> <span>{{ __('Gap fill') }} <small class="muted">{{ __('(a stay that exactly fills a gap between bookings can ignore the rules above)') }}</small></span></label>
  <label class="field" style="max-width:260px"><span>{{ __('Shortest gap-fill stay (nights)') }}</span><input type="number" name="gap_min" min="1" max="14" value="{{ old('gap_min', $t->gap_min ?? 2) }}"></label>
  <label class="field"><span>{{ __('Description') }}</span><textarea name="description" rows="5" maxlength="3000">{{ old('description', $t->description) }}</textarea></label>
  @endif
  <h3 class="tf-h">{{ __('Facilities') }}</h3>
  @foreach (\App\Models\StayType::FACILITY_GROUPS as $g => $list)
    <p class="tf-sub">{{ $g }}</p>
    <div class="row" style="gap:12px;flex-wrap:wrap;margin-bottom:8px">@foreach ($list as $k => $v)<label><input type="checkbox" name="amenities[]" value="{{ $k }}" @checked(in_array($k, (array) old('amenities', $t->amenities)))> {{ $v }}</label>@endforeach</div>
  @endforeach

  <h3 class="tf-h">{{ __('Dogs and smoking') }}</h3>
  <label class="switch" style="margin-bottom:8px"><input type="checkbox" name="pets" value="1" @checked(old('pets', $t->pets))> {{ __('Dogs welcome') }}</label>
  <div class="grid-2">
    <label class="field"><span>{{ __('Most dogs') }} <small class="muted">{{ __('(blank: no limit)') }}</small></span><input type="number" name="max_dogs" min="1" max="10" value="{{ old('max_dogs', $t->max_dogs) }}"></label>
    <label class="field"><span>{{ __('About dogs') }} <small class="muted">{{ __('(shown to guests)') }}</small></span><input name="dog_notes" maxlength="255" value="{{ old('dog_notes', $t->dog_notes) }}" placeholder="{{ __('e.g. Not upstairs or on beds; enclosed garden') }}"></label>
  </div>
  <label class="switch" style="margin-bottom:8px"><input type="checkbox" name="smoking" value="1" @checked(old('smoking', $t->smoking))> {{ __('Smoking allowed') }}</label><br>
  <label class="switch" style="margin-bottom:8px"><input type="checkbox" name="choose_room" value="1" @checked($t->choose_room)> <span>{{ __('Let guests choose their room') }} <small class="muted">{{ __('(they see each free room’s photos and description when booking; otherwise you give out rooms)') }}</small></span></label><br>
  <label class="switch" style="margin-bottom:14px"><input type="checkbox" name="active" value="1" @checked($t->active ?? true)> {{ __('Bookable') }}</label>
  @if ($letsCtx)
  <h3 class="tf-h">{{ __('The property') }}</h3>
  <div class="grid-2">
    <label class="field"><span>{{ __('One-line summary') }} <small class="muted">{{ __('(on the search results)') }}</small></span><input name="summary" maxlength="200" value="{{ old('summary', $t->summary) }}" placeholder="{{ __('e.g. A stone cottage by the lake with a wood-burner') }}"></label>
    <label class="field"><span>{{ __('Town or village') }}</span><input name="town" maxlength="80" value="{{ old('town', $t->town) }}"></label>
    <label class="field"><span>{{ __('Area') }} <small class="muted">{{ __('(for the search filter)') }}</small></span><input name="area" maxlength="80" value="{{ old('area', $t->area) }}" placeholder="{{ __('e.g. North Lakes') }}" list="tf-areas"></label>
    <label class="field"><span>{{ __('Postcode') }}</span><input name="postcode" maxlength="12" value="{{ old('postcode', $t->postcode) }}"></label>
    <label class="field"><span>{{ __('Latitude') }} <small class="muted">{{ __('(for the map)') }}</small></span><input name="lat" inputmode="decimal" value="{{ old('lat', $t->lat) }}" placeholder="{{ __('e.g. 54.6013') }}"></label>
    <label class="field"><span>{{ __('Longitude') }}</span><input name="lng" inputmode="decimal" value="{{ old('lng', $t->lng) }}" placeholder="{{ __('e.g. -3.1347') }}"></label>
    <label class="field"><span>{{ __('Bedrooms') }}</span><input type="number" name="bedrooms" min="0" max="40" value="{{ old('bedrooms', $t->bedrooms) }}"></label>
    <label class="field"><span>{{ __('Bathrooms') }}</span><input type="number" name="bathrooms" min="0" max="40" value="{{ old('bathrooms', $t->bathrooms) }}"></label>
    <label class="field"><span>{{ __('Check-in') }}</span><input name="check_in" maxlength="20" value="{{ old('check_in', $t->check_in) }}" placeholder="{{ __('e.g. From 4pm') }}"></label>
    <label class="field"><span>{{ __('Check-out') }}</span><input name="check_out" maxlength="20" value="{{ old('check_out', $t->check_out) }}" placeholder="{{ __('e.g. By 10am') }}"></label>
  </div>
  <datalist id="tf-areas">@foreach ($r->stayTypes()->whereNotNull('area')->distinct()->pluck('area') as $a)<option value="{{ $a }}">@endforeach</datalist>
  @if ($owners->count())
    <div class="grid-2">
      <label class="field"><span>{{ __('Owner') }}</span><select name="stay_owner_id"><option value="">{{ __('None (yours)') }}</option>@foreach ($owners as $o)<option value="{{ $o->id }}" @selected((int) old('stay_owner_id', $t->stay_owner_id) === $o->id)>{{ $o->name }}</option>@endforeach</select></label>
      <label class="field"><span>{{ __('Commission %') }} <small class="muted">{{ __('(blank: the owner’s)') }}</small></span><input type="number" step="0.01" min="0" max="100" name="commission_pct" value="{{ old('commission_pct', $t->commission_pct) }}"></label>
    </div>
  @endif

  <div class="grid-2">
    <label class="field"><span>{{ __('Refundable damage deposit (') }}@cur) <small class="muted">{{ __('(blank: none)') }}</small></span><input type="number" step="0.01" min="0" max="10000" name="damage" value="{{ old('damage', $t->damage_pence ? number_format($t->damage_pence / 100, 2, '.', '') : '') }}"></label>
  </div>
  <h3 class="tf-h">{{ __('The property’s page') }}</h3>
  <label class="field"><span>{{ __('Highlights') }} <small class="muted">{{ __('(one a line)') }}</small></span><textarea name="highlights" rows="3" maxlength="1500" placeholder="{{ __('Wood-burning stove
Lake views from every room
Pub a five-minute walk') }}">{{ old('highlights', implode("\n", (array) $t->highlights)) }}</textarea></label>
  @php $sec = array_pad((array) old('sections', $t->sections), 4, ['heading' => '', 'body' => '']); @endphp
  @foreach ($sec as $i => $x)
    <div class="grid-2" style="grid-template-columns:1fr 3fr">
      <label class="field"><span>{{ __('Heading') }}</span><input name="sections[{{ $i }}][heading]" maxlength="60" value="{{ $x['heading'] ?? '' }}" placeholder="{{ ['The cottage', 'Sleeping', 'Outside', 'Good to know'][$i] ?? '' }}"></label>
      <label class="field"><span>{{ __('Text') }}</span><textarea name="sections[{{ $i }}][body]" rows="3" maxlength="3000">{{ $x['body'] ?? '' }}</textarea></label>
    </div>
  @endforeach
  <label class="field"><span>{{ __('House rules') }}</span><textarea name="house_rules" rows="3" maxlength="2000">{{ old('house_rules', $t->house_rules) }}</textarea></label>
  <h3 style="margin:22px 0 6px">{{ __('For guests who’ve booked') }}</h3>
  <p class="muted" style="margin:0 0 10px">{{ __('Shown in the guest’s account. Arrival details appear a few days before they arrive (set how many in Settings); the house guide shows once they’ve booked.') }}</p>
  <label class="switch" style="margin-bottom:10px"><input type="checkbox" name="key_safe" value="1" @checked(old('key_safe', $t->key_safe))> {{ __('Key safe: give each booking its own code (shown in the guest’s arrival details and on the changeovers list, so it can be set before they arrive)') }}</label>
  <label class="field"><span>{{ __('Arrival details') }} <small class="muted">{{ __('(directions, parking, key safe code, wifi name and password, bins)') }}</small></span><textarea name="arrival_info" rows="5" maxlength="3000" placeholder="{{ __('Directions: …
Parking: two cars on the drive
Key safe: by the back door, code 1234
Wifi: FellDale / password') }}">{{ old('arrival_info', $t->arrival_info) }}</textarea></label>
  @php $gd = array_values((array) old('guide', $t->guide ?? [])); @endphp
  @for ($i = 0; $i < 6; $i++)
    @php $x = $gd[$i] ?? []; @endphp
    <div class="row2">
      <label class="field"><span>{{ __('House guide: heading') }}</span><input name="guide[{{ $i }}][heading]" maxlength="60" value="{{ $x['heading'] ?? '' }}" placeholder="{{ ['Heating and hot water', 'The wood burner', 'Kitchen and appliances', 'Walks from the door', 'Pubs and places to eat', 'In an emergency'][$i] }}"></label>
      <label class="field"><span>{{ __('Text') }}</span><textarea name="guide[{{ $i }}][body]" rows="2" maxlength="3000">{{ $x['body'] ?? '' }}</textarea></label>
    </div>
  @endfor
  <label class="field"><span>{{ __('Nearby') }} <small class="muted">{{ __('(one a line: place, then a dash and the distance)') }}</small></span><textarea name="nearby" rows="3" maxlength="1500" placeholder="{{ __('Keswick — 2 miles
Village pub — 5 minutes’ walk') }}">{{ old('nearby', collect((array) $t->nearby)->map(fn ($n) => $n['name'] . (($n['distance'] ?? '') !== '' ? ' — ' . $n['distance'] : ''))->implode("\n")) }}</textarea></label>

  @endif
  <p style="margin:6px 0;font-weight:700;font-size:13.5px">{{ __('Photos (up to 8)') }}</p>
  @if ($t->photos)<div class="row" style="gap:8px;flex-wrap:wrap;margin-bottom:8px">@foreach ($t->photos as $ph)<label style="text-align:center;font-size:12px"><img src="{{ asset('storage/' . $ph) }}" alt="" style="width:110px;height:80px;object-fit:cover;border-radius:8px;display:block"><input type="checkbox" name="remove_photos[]" value="{{ $ph }}"> {{ __('Remove') }}</label>@endforeach</div>@endif
  <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp,image/avif,image/heic,image/heif" multiple style="margin-bottom:16px">
  <div><button class="btn btn-primary">{{ __('Save') }}</button> <a class="btn btn-ghost" href="{{ route('app.stays.setup', $r) }}">{{ __('Cancel') }}</a></div>
</form>
@endsection
