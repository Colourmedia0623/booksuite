@extends('public.account.layout', ['title' => 'My details'])
@section('acc')
<div class="acc-two">
<form class="acc-card" method="post">@csrf
  <h1>My details</h1>
  <label class="acc-f"><span>Name</span><input name="name" value="{{ old('name', $g->name) }}" required></label>
  <label class="acc-f"><span>Email</span><input value="{{ $g->email }}" disabled><small class="acc-muted">To change your email, please contact us.</small></label>
  <label class="acc-f"><span>Mobile</span><input type="tel" name="phone" value="{{ old('phone', $g->phone) }}"></label>
  <label class="acc-f"><span>Address</span><textarea name="address" rows="2">{{ old('address', $g->address) }}</textarea></label>
  <div class="acc-grid"><label class="acc-f"><span>Town</span><input name="town" value="{{ old('town', $g->town) }}"></label><label class="acc-f"><span>Postcode</span><input name="postcode" value="{{ old('postcode', $g->postcode) }}"></label></div>
  <label class="acc-f"><span>Birthday <small>(optional)</small></span><input type="date" data-native name="birthday" value="{{ $g->birthday?->format('Y-m-d') }}"></label>
  <label class="acc-f"><span>Allergies or anything we should know</span><input name="allergies" value="{{ old('allergies', $g->allergies) }}" maxlength="500"></label>
  <label class="acc-check"><input type="checkbox" name="marketing" value="1" @checked($g->marketing_opt_in)> Send me news and offers</label>
  <button class="acc-btn">Save</button>
</form>
<form class="acc-card" method="post">@csrf<input type="hidden" name="form" value="password">
  <h2>Change password</h2>
  <label class="acc-f"><span>Current password</span><input type="password" name="current" required autocomplete="current-password"></label>
  <label class="acc-f"><span>New password</span><input type="password" name="password" required autocomplete="new-password"></label>
  <label class="acc-f"><span>Type it again</span><input type="password" name="password_confirmation" required autocomplete="new-password"></label>
  <button class="acc-btn">Change password</button>
</form>
</div>
@endsection
