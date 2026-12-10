@extends('layouts.app')
@section('title', 'Settings')
@section('heading', 'Settings')
@section('content')
@php $r = $restaurant; @endphp
<div class="settings">
  @include('app.settings.nav')
  <form method="post" action="{{ route('app.settings', $r) }}">@csrf
    <div class="card" style="background:{{ $r->online_enabled ? 'var(--teal-soft)' : '#fff' }}">
      <label class="switch"><input type="hidden" name="online_enabled" value="0"><input type="checkbox" name="online_enabled" value="1" @checked($r->online_enabled)> Take bookings online</label>
      <p class="muted" style="margin:8px 0 0">Your booking page: <a href="{{ $r->publicUrl() }}" target="_blank" rel="noopener">{{ $r->publicUrl() }}</a></p>
    </div>
    <div class="card">
      <h2>Your restaurant</h2>
      <label class="field"><span>Name</span><input name="name" value="{{ old('name', $r->name) }}" required></label>
      <div class="grid-2">
        <label class="field"><span>Email for bookings</span><input type="email" name="email" value="{{ old('email', $r->email) }}"><small class="hint">Guests’ replies go here.</small></label>
        <label class="field"><span>Phone</span><input name="phone" value="{{ old('phone', $r->phone) }}"></label>
      </div>
      <label class="field"><span>Address</span><input name="address" value="{{ old('address', $r->address) }}"></label>
      <div class="grid-3">
        <label class="field"><span>Town</span><input name="town" value="{{ old('town', $r->town) }}"></label>
        <label class="field"><span>Postcode</span><input name="postcode" value="{{ old('postcode', $r->postcode) }}"></label>
        <label class="field"><span>Website</span><input type="url" name="website" value="{{ old('website', $r->website) }}" placeholder="https://"></label>
      </div>
      <div class="grid-2">
        <label class="field"><span>Brand colour</span><span class="row"><input type="color" name="brand_colour" value="{{ $r->brand_colour }}" style="width:56px;height:44px;border:0;background:none;padding:0"> <small class="muted">Used on your booking page and widget</small></span></label>
        <label class="field"><span>Time zone</span><select name="timezone">@foreach (['Europe/London', 'Europe/Dublin', 'Europe/Paris', 'Europe/Madrid', 'Europe/Berlin'] as $tz)<option @selected($r->timezone === $tz)>{{ $tz }}</option>@endforeach</select></label>
      </div>
      <button class="btn btn-primary">Save</button>
    </div>
  </form>
</div>
@endsection
