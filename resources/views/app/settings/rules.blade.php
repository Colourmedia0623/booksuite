@extends('layouts.app')
@section('title', 'Booking rules')
@section('heading', 'Booking rules')
@section('content')
@php $r = $restaurant; @endphp
<div class="settings">
  @include('app.settings.nav')
  <form method="post" action="{{ route('app.settings.rules', $r) }}">@csrf
    <div class="card">
      <h2>Times and table length</h2>
      <div class="grid-4">
        <label class="field"><span>Times every</span><select name="interval"><option value="15" @selected($s['interval'] == 15)>15 min</option><option value="30" @selected($s['interval'] == 30)>30 min</option></select></label>
        <label class="field"><span>1–2 people</span><input type="number" name="dur_small" min="30" max="360" step="15" value="{{ $s['dur_small'] }}"><small class="hint">minutes</small></label>
        <label class="field"><span>3–4 people</span><input type="number" name="dur_mid" min="30" max="360" step="15" value="{{ $s['dur_mid'] }}"><small class="hint">minutes</small></label>
        <label class="field"><span>5 or more</span><input type="number" name="dur_large" min="30" max="360" step="15" value="{{ $s['dur_large'] }}"><small class="hint">minutes</small></label>
      </div>
      <div class="grid-4">
        <label class="field"><span>Largest group online</span><input type="number" name="max_party" min="1" max="50" value="{{ $s['max_party'] }}"></label>
        <label class="field"><span>Notice needed</span><input type="number" name="lead" min="0" max="10080" step="15" value="{{ $s['lead'] }}"><small class="hint">minutes</small></label>
        <label class="field"><span>Book up to</span><input type="number" name="days_ahead" min="1" max="365" value="{{ $s['days_ahead'] }}"><small class="hint">days ahead</small></label>
        <label class="field"><span>Max arriving at once</span><input type="number" name="pacing" min="0" max="999" value="{{ $s['pacing'] }}"><small class="hint">people per time slot, 0 = no limit</small></label>
      </div>
      <label class="switch" style="margin-bottom:6px"><input type="checkbox" name="auto_confirm" value="1" @checked($s['auto_confirm'])> Confirm online bookings automatically</label>
      <p class="muted" style="font-size:13px">Turn off to approve each booking yourself; guests are told it’s a request until you confirm.</p>
    </div>
    <div class="card">
      <h2>Messages to guests</h2>
      <label class="switch" style="margin-bottom:10px"><input type="checkbox" name="email_reminders" value="1" @checked($s['email_reminders'])> Email reminders</label><br>
      <label class="switch" style="margin-bottom:10px"><input type="checkbox" name="sms_reminders" value="1" @checked($s['sms_reminders'])> Text message confirmations and reminders</label>
      <div class="grid-2">
        <label class="field"><span>Send reminders</span><select name="reminder_hours"><option value="0" @selected((int) $s['reminder_hours'] === 0)>The day before, from 10am</option>@foreach ([3, 6, 12, 24, 48] as $h)<option value="{{ $h }}" @selected($s['reminder_hours'] == $h)>{{ $h }} hours before</option>@endforeach</select><small class="muted">Reminders ask guests to confirm or cancel. Confirmed bookings show a ✓ in the diary.</small></label>
        <label class="field"><span>New bookings emailed to</span><input type="email" name="notify_email" value="{{ $s['notify_email'] }}" placeholder="{{ $r->email ?: 'you@restaurant.co.uk' }}"></label>
      </div>
      <label class="field"><span>Booking policy <small>(shown when booking and in confirmations)</small></span><textarea name="policy" rows="3" maxlength="600" placeholder="e.g. We hold tables for 15 minutes. Please tell us about allergies when you book." data-policy>{{ $s['policy'] }}</textarea></label>
      <p style="margin:-6px 0 14px"><button type="button" class="btn btn-ghost btn-sm" data-sample-policy="{{ $restaurant->samplePolicy() }}">Use our sample policy</button> <small class="muted">Built from your deposit and cancellation settings. Edit it to suit. Save to update it after changing those settings.</small></p>
      <script>document.querySelector('[data-sample-policy]').addEventListener('click', function () { var box = document.querySelector('[data-policy]'); if (box.value.trim() && !confirm('Replace your current policy with the sample?')) { return; } box.value = this.getAttribute('data-sample-policy'); box.focus(); });</script>
      <label class="check"><input type="checkbox" name="ask_marketing" value="1" @checked($s['ask_marketing'])> Ask guests if they’d like news and offers</label>
      <label class="switch" style="margin:10px 0"><input type="checkbox" name="after_visit" value="1" @checked($s['after_visit'])> Email guests a thank-you the morning after their visit</label>
      <label class="field"><span>Review link <small>(optional: added to the thank-you email, e.g. your Google review link)</small></span><input type="url" name="review_url" value="{{ $s['review_url'] }}" placeholder="https://g.page/r/…/review"></label>
    </div>
    <input type="hidden" name="deposit_pp" value="{{ $s['deposit_pp'] / 100 }}"><input type="hidden" name="deposit_from" value="{{ $s['deposit_from'] }}"><input type="hidden" name="refund_hours" value="{{ $s['refund_hours'] }}">
    @if ($s['deposit_on'])<input type="hidden" name="deposit_on" value="1">@endif
    <button class="btn btn-primary btn-lg" style="margin-top:16px">Save booking rules</button>
  </form>
</div>
@endsection
