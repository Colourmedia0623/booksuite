@extends('layouts.app')
@section('title', 'Rooms & prices')
@section('heading', 'Rooms & prices')
@php $r = $restaurant; $m = fn ($p) => \App\Models\Booking::money((int) $p); $set = fn ($k) => $r->setting($k); @endphp
@section('actions')@unless ($r->allows('lets'))<a class="btn btn-ghost" href="{{ route('app.stays.bulk', $r) }}">Bulk rates</a> @endunless<a class="btn btn-primary" href="{{ route('app.stays.type.new', $r) }}">@include('partials.icon', ['name' => 'plus']) Add a room type</a>@endsection
@section('content')
@include('app.stays.nav')
@if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
@if ($set('stays_on') && $types->count())<div class="notice">Guests book at <a href="{{ route('public.stay.search', $r) }}" target="_blank">{{ route('public.stay.search', $r) }}</a>. <a href="{{ route('app.settings.widget', $r) }}">Put the booking form on your own website →</a></div>@endif

@forelse ($types as $t)
  <div class="card">
    <div class="row" style="justify-content:space-between;gap:10px;align-items:flex-start">
      <div><h2 style="margin:0">{{ $t->name }}@if (! $t->active) <span class="badge">Hidden</span>@endif</h2>
        <small class="muted">{{ \App\Models\StayType::KINDS[$t->kind] ?? '' }} · sleeps {{ $t->sleeps }} · from {{ $m($t->price_pence) }} a night{{ $t->weekend_pence ? ' (' . $m($t->weekend_pence) . ' Fri & Sat)' : '' }} · {{ $t->min_nights }}+ night{{ $t->min_nights === 1 ? '' : 's' }}</small></div>
      <div class="row" style="gap:6px"><a class="btn btn-ghost btn-sm" href="{{ route('app.stays.type.edit', [$r, $t]) }}">Change</a><a class="btn btn-ghost btn-sm" href="{{ $r->allows('lets') ? route('app.lets.ratecal', [$r, $t]) : route('app.stays.ratecal', [$r, $t]) }}">Rates calendar</a>
        <form method="post" action="{{ route('app.stays.type.delete', [$r, $t]) }}" onsubmit="return confirm('Delete {{ addslashes($t->name) }}?')">@csrf<button class="btn btn-ghost btn-sm">Delete</button></form></div>
    </div>

    <h3 style="font-size:14px;margin:14px 0 6px">{{ $t->noun() === 'room' ? 'Rooms' : 'Units' }} ({{ $t->units->count() }})</h3>
    @foreach ($t->units as $u)
      <details class="unitrow"><summary><b>{{ $u->name }}</b>@if (! $u->active) <small class="muted">not in use</small>@endif @if (count((array) $u->ical_imports))<small class="muted"> · syncs with {{ count($u->ical_imports) }} calendar{{ count($u->ical_imports) === 1 ? '' : 's' }}{{ $u->ical_synced_at ? ', ' . $u->ical_synced_at->diffForHumans() : '' }}</small>@endif @if ($u->ical_error)<small style="color:var(--red)"> · {{ $u->ical_error }}</small>@endif</summary>
        <form method="post" enctype="multipart/form-data" action="{{ route('app.stays.unit.save', [$r, $u]) }}" style="padding:10px 0">@csrf
          <div class="grid-2"><label class="field"><span>Name</span><input name="name" value="{{ $u->name }}" maxlength="60" required></label>
            <label class="switch" style="align-self:center"><input type="checkbox" name="active" value="1" @checked($u->active)> In use</label></div>
          <label class="field"><span>About this room <small>(optional; shown to guests: the view, the bed, a bath, stairs…)</small></span><textarea name="description" rows="3" maxlength="2000" placeholder="e.g. Corner room with views over Derwentwater, king-size bed and a roll-top bath.">{{ $u->description }}</textarea></label>
          <label class="field"><span>Features <small>(one per line; guests see them as a list)</small></span><textarea name="features" rows="4" maxlength="2000" placeholder="Views over the lake&#10;Roll-top bath&#10;Nespresso machine&#10;Ground floor">{{ implode("\n", (array) $u->features) }}</textarea></label>
          <div class="unitfacts">
            <label class="field"><span>Sleeps</span><input type="number" name="sleeps" min="1" max="{{ $t->sleeps }}" value="{{ $u->sleeps }}" placeholder="{{ $t->sleeps }}"></label>
            @foreach (\App\Models\StayUnit::BEDS as $bk => [$one, $many])<label class="field"><span>{{ $many }}</span><input type="number" name="beds[{{ $bk }}]" min="0" max="12" value="{{ ($u->beds ?? [])[$bk] ?? '' }}" placeholder="0"></label>@endforeach
          </div>
          <div class="row" style="gap:18px;flex-wrap:wrap;margin:2px 0 12px;align-items:center">
            <label class="switch"><input type="checkbox" name="family" value="1" @checked($u->family)> Family room</label>
            <label class="switch"><input type="checkbox" name="cot" value="1" @checked($u->cot)> Cot available</label>
            <label class="field" style="margin:0"><span>Dogs</span><select name="dogs"><option value="type" @selected($u->dogs === null)>As the room type ({{ $t->pets ? 'welcome' : 'not allowed' }})</option><option value="yes" @selected($u->dogs === true)>Welcome in this room</option><option value="no" @selected($u->dogs === false)>Not in this room</option></select></label>
          </div>
          <p style="margin:6px 0;font-weight:700;font-size:13.5px">Photos of this room <small class="muted" style="font-weight:400">(up to 6; guests see them with the {{ strtolower($t->name) }} photos)</small></p>
          @if ($u->photos)<div class="row" style="gap:8px;flex-wrap:wrap;margin-bottom:8px">@foreach ($u->photos as $ph)<label style="text-align:center;font-size:12px"><img src="{{ asset('storage/' . $ph) }}" alt="" style="width:110px;height:80px;object-fit:cover;border-radius:8px;display:block"><input type="checkbox" name="remove_photos[]" value="{{ $ph }}"> Remove</label>@endforeach</div>@endif
          <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp,image/avif,image/heic,image/heif" multiple style="margin-bottom:14px">
          <p style="margin:6px 0;font-weight:700;font-size:13.5px">Calendar sync</p>
          <p class="muted" style="font-size:13px;margin:0 0 8px">If this room is also on Airbnb, Booking.com or Vrbo, paste each site’s calendar (iCal) link here, so their bookings block it here. Then give them this link, so your bookings block it there:</p>
          <div class="copyline"><input readonly value="{{ $u->icalUrl() }}" onclick="this.select()" aria-label="{{ $u->name }} calendar link"><button type="button" class="btn btn-ghost btn-sm" onclick="var i=this.previousElementSibling;i.select();navigator.clipboard&&navigator.clipboard.writeText(i.value);this.textContent='Copied'">Copy</button></div>
          @php $im = array_pad((array) $u->ical_imports, 3, ['name' => '', 'url' => '']); @endphp
          @foreach ($im as $i => $x)<div class="grid-2" style="grid-template-columns:1fr 2fr"><label class="field"><span>Site</span><input name="imports[{{ $i }}][name]" value="{{ $x['name'] }}" placeholder="e.g. Airbnb" maxlength="50"></label><label class="field"><span>Calendar link</span><input name="imports[{{ $i }}][url]" value="{{ $x['url'] }}" placeholder="https://…ics" maxlength="600"></label></div>@endforeach
          <div class="row" style="gap:8px"><button class="btn btn-primary btn-sm">Save</button>
            @if (count((array) $u->ical_imports))<button class="btn btn-ghost btn-sm" formaction="{{ route('app.stays.unit.sync', [$r, $u]) }}">Sync now</button>@endif
            <button class="btn btn-ghost btn-sm" formaction="{{ route('app.stays.unit.delete', [$r, $u]) }}" onclick="return confirm('Delete {{ addslashes($u->name) }}?')">Delete</button></div>
        </form>
      </details>
    @endforeach
    <form method="post" action="{{ route('app.stays.unit.add', [$r, $t]) }}" class="row" style="gap:8px;margin-top:8px">@csrf<input name="name" maxlength="60" required placeholder="e.g. Room 5"><button class="btn btn-ghost btn-sm">Add</button></form>

    <h3 style="font-size:14px;margin:16px 0 6px">Seasons and special prices</h3>
    @foreach ($t->rates as $rate)
      <div class="row" style="justify-content:space-between;padding:5px 0;border-bottom:1px solid var(--line);font-size:13.5px"><span><b>{{ $rate->name }}</b> · {{ $rate->date_from->format(\App\Support\Region::fmt('j M')) }} to {{ $rate->date_to->format(\App\Support\Region::fmt('j M Y')) }} · {{ $m($rate->price_pence) }}{{ $rate->weekend_pence ? ' / ' . $m($rate->weekend_pence) . ' Fri & Sat' : '' }}{{ $rate->week_pence ? ' · ' . $m($rate->week_pence) . ' a week' : '' }}{{ $rate->min_nights ? ' · ' . $rate->min_nights . '+ nights' : '' }}</span>
        @if ($rate->arrival_days || $rate->breaks_only !== null)<small class="muted">{{ $rate->arrival_days ? 'Arrive ' . collect($rate->arrival_days)->map(fn ($x) => mb_substr(\App\Models\StayType::DAYS[(int) $x], 0, 3))->implode('/') : '' }}{{ $rate->breaks_only === true ? ' · breaks only' : ($rate->breaks_only === false ? ' · any length' : '') }}</small>@endif
        <form method="post" action="{{ route('app.stays.rate.delete', [$r, $rate]) }}">@csrf<button class="linkish">Remove</button></form></div>
    @endforeach
    <details style="margin-top:8px"><summary class="muted" style="cursor:pointer">Add a season</summary>
      <form method="post" action="{{ route('app.stays.rate.add', [$r, $t]) }}" style="margin-top:8px">@csrf
        <div class="grid-2">
          <label class="field"><span>Name</span><input name="name" required maxlength="60" placeholder="e.g. Summer"></label>
          <label class="field"><span>Price a night (@cur)</span><input type="number" step="0.01" min="0" name="price" required></label>
          <label class="field"><span>From</span><input type="date" name="date_from" required></label>
          <label class="field"><span>To</span><input type="date" name="date_to" required></label>
          <label class="field"><span>Fri & Sat price (@cur, optional)</span><input type="number" step="0.01" min="0" name="weekend"></label>
          <label class="field"><span>Price for 7 nights (@cur, optional)</span><input type="number" step="0.01" min="0" name="week"></label>
          <label class="field"><span>Shortest stay in this season (optional)</span><input type="number" min="1" max="60" name="min_nights"></label>
          <label class="field"><span>Stays in this season</span><select name="breaks_only"><option value="">As the property is set</option><option value="1">Only the set breaks (or whole weeks)</option><option value="0">Any length</option></select></label>
        </div>
        <p style="margin:2px 0 6px;font-weight:700;font-size:13px">Arrival days in this season <span class="muted" style="font-weight:400">(none ticked: as the property is set)</span></p>
        <div class="row" style="gap:12px;flex-wrap:wrap;margin-bottom:10px">@foreach (\App\Models\StayType::DAYS as $n => $dn)<label><input type="checkbox" name="arrival_days[]" value="{{ $n }}"> {{ mb_substr($dn, 0, 3) }}</label>@endforeach</div>
        <button class="btn btn-ghost btn-sm">Add season</button>
      </form>
    </details>
  </div>
@empty
  <div class="card"><h2>Nothing set up yet</h2><p class="muted">Start with what guests can book, for example “Double room” with 4 rooms, or “Shepherd’s hut” with 1.</p><a class="btn btn-primary" href="{{ route('app.stays.type.new', $r) }}">Add a room type</a></div>
@endforelse

<div class="card"><h2>Extras</h2><p class="muted" style="margin:0 0 8px">Flowers, champagne, cots, late check-out: guests add them when they book.</p><a class="btn btn-ghost btn-sm" href="{{ route('app.stays.extras', $r) }}">Manage extras ({{ $extras->count() }})</a></div>

<form method="post" enctype="multipart/form-data" action="{{ route('app.stays.settings', $r) }}" class="card" id="settings">@csrf
  <h2>Booking and payment</h2>
  <label class="switch" style="margin-bottom:12px"><input type="checkbox" name="stays_on" value="1" @checked($set('stays_on'))> Let guests book rooms online</label>
  <div class="grid-2">
    <label class="field"><span>When guests book online</span><select name="stays_pay">@foreach (\App\Models\Stay::PAY as $k => $v)<option value="{{ $k }}" @selected($set('stays_pay') === $k)>{{ $v }}</option>@endforeach</select></label>
    <label class="field"><span>Deposit</span><select name="stays_deposit"><option value="night" @selected($set('stays_deposit') === 'night')>The first night</option><option value="percent" @selected($set('stays_deposit') === 'percent')>A percentage of the stay</option></select></label>
    <label class="field"><span>Deposit percentage</span><input type="number" min="1" max="100" name="stays_deposit_percent" value="{{ $set('stays_deposit_percent') }}"></label>
    <label class="field"><span>Free cancellation up to (days before arrival, -1 for never)</span><input type="number" min="-1" max="90" name="stays_cancel_days" value="{{ $set('stays_cancel_days') }}"></label>
    <label class="field"><span>Charge for a no-show or late cancellation</span><select name="stays_noshow"><option value="night" @selected($set('stays_noshow') === 'night')>The first night</option><option value="full" @selected($set('stays_noshow') === 'full')>The full stay</option><option value="none" @selected($set('stays_noshow') === 'none')>Nothing</option></select></label>
    <label class="field"><span>Book up to (days ahead)</span><input type="number" min="7" max="730" name="stays_ahead_days" value="{{ $set('stays_ahead_days') }}"></label>
    <label class="field"><span>Check-in from</span><input type="time" name="stays_checkin" value="{{ $set('stays_checkin') }}"></label>
    <label class="field"><span>Check-out by</span><input type="time" name="stays_checkout" value="{{ $set('stays_checkout') }}"></label>
    <label class="field"><span>Reminder email (days before arrival, 0 for none)</span><input type="number" min="0" max="14" name="stays_reminder_days" value="{{ $set('stays_reminder_days') }}"></label>
  </div>
  <h3 style="font-size:15px;margin:14px 0 8px">Dogs and special requests</h3>
  <div class="grid-2">
    <label class="field"><span>Charge per dog per stay (@cur, 0 for free)</span><input type="number" step="0.01" min="0" name="stays_pet_fee" value="{{ number_format(((int) $set('stays_pet_fee')) / 100, 2, '.', '') }}"></label>
    <label class="field"><span>Quick requests guests can tick <small>(one per line)</small></span><textarea name="stays_requests" rows="4" maxlength="1500">{{ $set('stays_requests') }}</textarea></label>
  </div>
  <p class="muted" style="font-size:13px;margin:-4px 0 8px">Guests are only asked about dogs for rooms marked “Dogs welcome”.</p>
  <h3 style="font-size:15px;margin:14px 0 8px">Eating with us</h3>
  <label class="switch" style="margin-bottom:8px"><input type="checkbox" name="stays_dining" value="1" @checked($set('stays_dining'))> Offer a table in the restaurant when guests book a room</label>
  @if (! $r->isLive())<p class="muted" style="font-size:13px;margin:-2px 0 8px">This needs online table booking switched on, with at least one table bookable online.</p>@endif
  @php $sisters = collect([$r])->merge($r->group_id ? \App\Models\Restaurant::where('group_id', $r->group_id)->where('id', '!=', $r->id)->orderBy('name')->get() : collect()); $picked = $set('stays_outlets'); @endphp
  @if ($sisters->count() > 1)
    <p style="margin:8px 0 4px;font-weight:700;font-size:13.5px">Restaurants guests can book from here</p>
    <p class="muted" style="font-size:12.5px;margin:0 0 6px">Your group’s restaurants each have their own tables and calendar. Ticked ones show under “Eat &amp; drink” on your room booking page.</p>
    <input type="hidden" name="stays_outlets_set" value="1">
    <div class="spa-picks" style="margin-bottom:10px">@foreach ($sisters as $x)<label class="switch"><input type="checkbox" name="stays_outlets[]" value="{{ $x->id }}" @checked(! is_array($picked) || in_array($x->id, array_map('intval', $picked), true))> {{ $x->name }}@unless ($x->isLive())<small class="muted"> (not taking bookings online)</small>@endunless</label>@endforeach</div>
  @endif
  <label class="switch" style="margin-bottom:8px"><input type="checkbox" name="stays_room_service" value="1" @checked($set('stays_room_service')) @disabled(! $r->allows('ordering'))> Room service: guests order food to their room from their booking page, and it goes on the room bill</label>
  @if (! $r->allows('ordering'))<p class="muted" style="font-size:13px;margin:-2px 0 8px">Room service uses online ordering, which isn’t on your plan.</p>@else<p class="muted" style="font-size:13px;margin:-2px 0 8px">Orders appear on your Orders screen like table orders, marked Room service.</p>@endif
  <label class="field"><span>Room service note for guests (optional)</span><input name="stays_room_service_note" maxlength="200" value="{{ $set('stays_room_service_note') }}" placeholder="e.g. Served 7am to 10pm. Breakfast trays from 7:30."></label>
  <label class="field"><span>Announcement <small>(optional; a line across the top of your room booking pages, e.g. news about the spa)</small></span><input name="stays_notice" maxlength="400" value="{{ $set('stays_notice') }}"></label>
  <p style="margin:6px 0;font-weight:700">Booking page photos</p>
  <p class="muted" style="font-size:13px;margin:0 0 8px">The main photo shows beside “What are you looking for?” on your room booking page. The dining photo goes on the Dining tile. Use photos you own or have permission to use.</p>
  <div class="grid-2">
    @foreach (['stays_hero' => 'Main photo of your place', 'stays_dining_photo' => 'Dining photo'] as $pk => $pl)
      <div class="field"><span>{{ $pl }}</span>
        @if ($set($pk))<label style="display:flex;gap:10px;align-items:center;font-size:13px;margin-bottom:6px"><img src="{{ asset('storage/' . $set($pk)) }}" alt="" style="width:120px;height:80px;object-fit:cover;border-radius:8px"><input type="checkbox" name="remove_{{ $pk }}" value="1"> Remove</label>@endif
        <input type="file" name="{{ $pk }}" accept="image/jpeg,image/png,image/webp,image/avif,image/heic,image/heif"></div>
    @endforeach
  </div>
  <label class="field"><span>Cancellation policy (shown when booking)</span><textarea name="stays_policy" rows="3" maxlength="2000">{{ $set('stays_policy') }}</textarea></label>
  <label class="field"><span>House rules and arrival information</span><textarea name="stays_rules" rows="3" maxlength="2000">{{ $set('stays_rules') }}</textarea></label>
  <p class="muted" style="font-size:13px">Taking payment online needs Stripe set up in Settings → Payments. Without it, every stay is pay on arrival.</p>
  <button class="btn btn-primary">Save</button>
</form>
@endsection
