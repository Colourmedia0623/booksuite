@extends('layouts.app')
@section('title', __('Policies & info'))
@section('heading', __('Policies & info'))
@php $r = $restaurant; @endphp
@section('content')
<div class="settings">
  @include('app.settings.nav')
  <form method="post" action="{{ route('app.settings.legal.save', $r) }}" data-legal>@csrf
    @if ($errors->any())<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
    <div class="card">
      <h2>{{ __('Your privacy notice') }}</h2>
      <p class="muted" style="margin-top:0">{{ __('You’re responsible for your guests’ details; BookSuite looks after them for you. Your privacy notice is linked on your booking page, widget, emails, voucher shop and order pages. Use a link to your own website, or write it here and we’ll show it on a page for you.') }}</p>
      <label class="field"><span>{{ __('Link to your privacy notice') }}</span><input type="url" name="privacy_url" value="{{ old('privacy_url', $s['privacy_url']) }}" maxlength="300" placeholder="{{ __('https://yourrestaurant.co.uk/privacy') }}"></label>
      <label class="field"><span>{{ __('Or write it here') }} <small>{{ __('(used if there’s no link)') }}</small></span><textarea name="privacy_text" rows="8" maxlength="20000" data-privacy>{{ old('privacy_text', $s['privacy_text']) }}</textarea></label>
      <button type="button" class="btn btn-ghost btn-sm" data-template="privacy">{{ __('Start from our template') }}</button>
      @if ($r->privacyUrl())<a class="btn btn-ghost btn-sm" href="{{ $r->privacyUrl() }}" target="_blank" rel="noopener">{{ __('View') }}</a>@endif
    </div>
    <div class="card">
      <h2>{{ __('Your booking terms') }}</h2>
      <label class="field"><span>{{ __('Link to your terms') }}</span><input type="url" name="terms_url" value="{{ old('terms_url', $s['terms_url']) }}" maxlength="300" placeholder="{{ __('https://yourrestaurant.co.uk/terms') }}"></label>
      <label class="field"><span>{{ __('Or write them here') }}</span><textarea name="terms_text" rows="6" maxlength="20000" data-terms>{{ old('terms_text', $s['terms_text']) }}</textarea></label>
      <p class="muted" style="margin:0 0 8px">{{ __('Leave both empty and guests see standard terms built from your booking settings (deposits, cancelling, check-in times and so on).') }}</p>
      <button type="button" class="btn btn-ghost btn-sm" data-template="terms">{{ __('Start from our template') }}</button>
      @if ($r->termsUrl())<a class="btn btn-ghost btn-sm" href="{{ $r->termsUrl() }}" target="_blank" rel="noopener">{{ __('View') }}</a>@endif
      <h3 style="margin-top:18px">{{ __('Booking policy') }}</h3>
      <p class="muted" style="margin-top:0">{{ __('Your short booking and cancellation policy is set in') }} <a href="{{ route('app.settings.rules', $r) }}">{{ __('Booking rules') }}</a>@if ($s['policy']): “{{ \Illuminate\Support\Str::limit($s['policy'], 120) }}”@else (not set yet)@endif.</p>
      <label class="field"><span>{{ __('Guests must tick to agree to it') }}</span><select name="policy_agree">
        <option value="never" @selected($s['policy_agree'] === 'never')>{{ __('Never (just show it)') }}</option>
        <option value="deposit" @selected($s['policy_agree'] === 'deposit')>{{ __('When a deposit is needed') }}</option>
        <option value="always" @selected($s['policy_agree'] === 'always')>{{ __('Always') }}</option></select></label>
    </div>
    <div class="card">
      <h2>{{ __('Marketing consent') }}</h2>
      <p class="muted" style="margin-top:0">{{ __('If “Ask guests to join your mailing list” is on in Booking rules, guests see an unticked box with these words. We keep a record of who agreed, when and to what wording, and every email has an unsubscribe link.') }}</p>
      <label class="field"><span>{{ __('Wording') }}</span><input name="marketing_wording" value="{{ old('marketing_wording', $s['marketing_wording']) }}" maxlength="250" placeholder="{{ $r->marketingWording() }}"></label>
    </div>
    <div class="card">
      <h2>{{ __('Business details') }}</h2>
      <p class="muted" style="margin-top:0">{{ __('Shown at the bottom of guest emails and on receipts. VAT receipts need your VAT number.') }}</p>
      <div class="grid-2">
        <label class="field"><span>{{ __('Legal name') }}</span><input name="legal_name" value="{{ old('legal_name', $s['legal_name']) }}" maxlength="150" placeholder="{{ __('e.g. The Olive Tree Ltd') }}"></label>
        <label class="field"><span>{{ __('Company number') }} <small>{{ __('(if a company)') }}</small></span><input name="company_no" value="{{ old('company_no', $s['company_no']) }}" maxlength="20"></label>
        <div class="field"><span>{{ __('VAT number') }}</span><p class="muted" style="margin:6px 0 0">{{ $s['vat_number'] ?: __('Not set') }} · <a href="{{ route('app.settings.tax', $r) }}">{{ __('Tax & VAT settings') }}</a></p></div>
        <label class="field"><span>{{ __('Registered address') }} <small>{{ __('(if different)') }}</small></span><input name="registered_address" value="{{ old('registered_address', $s['registered_address']) }}" maxlength="250"></label>
      </div>
      <p class="muted" style="font-size:13px;margin:0">{{ __('Shows as: :v1', ['v1' => ($r->legalLine())]) }}</p>
    </div>
    <div class="card">
      <h2>{{ __('Allergies and accessibility') }}</h2>
      <label class="field"><span>{{ __('Allergy statement') }} <small>{{ __('(on your booking page and menu)') }}</small></span><textarea name="allergy_statement" rows="2" maxlength="600" placeholder="{{ __('Our kitchen handles all 14 major allergens. Please tell us about any allergies when you book and again when you order.') }}">{{ old('allergy_statement', $s['allergy_statement']) }}</textarea></label>
      <div class="field"><span>{{ __('Access and facilities') }}</span>
        <div class="chips">@foreach (\App\Models\Restaurant::ACCESS as $k => $l)<label class="chip"><input type="checkbox" name="access[]" value="{{ $k }}" @checked(in_array($k, (array) $s['access'], true))> {{ $l }}</label>@endforeach</div></div>
      <label class="field"><span>{{ __('Anything else about access') }} <small>{{ __('(optional)') }}</small></span><input name="access_notes" value="{{ old('access_notes', $s['access_notes']) }}" maxlength="300" placeholder="{{ __('e.g. One small step at the door; we have a portable ramp.') }}"></label>
    </div>
    <button class="btn btn-primary">{{ __('Save') }}</button>
  </form>
</div>
@php
  $who = $s['legal_name'] ?: $r->name;
  $contact = $r->email ?: __('our email address');
  $privacyTpl = "Privacy notice\n\n" . $who . " (\"we\") takes bookings, gift vouchers and orders through BookSuite. This notice explains what we do with your details.\n\nWhat we collect\nYour name, email address and mobile number, the details of your booking or order, anything you tell us (such as allergies or an occasion), and payments for deposits, vouchers or orders (card payments are handled by Stripe; we never see your full card number).\n\nWhy we use it\nTo take and manage your booking or order, to contact you about it (confirmations, reminders, changes), to meet our legal duties (for example tax records), and to look after you when you come in. Our lawful basis is to carry out your booking (contract) and our legitimate interests in running the restaurant. We only send you news and offers if you have agreed, and you can unsubscribe at any time.\n\nWho we share it with\nBookSuite (our booking system, which processes your details for us under a data processing agreement), Stripe for payments, and email and text-message providers for messages about your booking. We don’t sell your details.\n\nHow long we keep it\nBooking details for up to 3 years after your last visit, and financial records for 6 years as the law requires.\n\nYour rights\nYou can ask for a copy of your details, ask us to correct or delete them, or object to how we use them. Contact us at " . $contact . ". You can also complain to the Information Commissioner’s Office (ico.org.uk).";
  $termsTpl = "Booking terms\n\n1. Your booking is for the date, time and number of people shown in your confirmation. Please tell us as soon as you can if any of these change.\n2. We hold tables for 15 minutes after the booking time. After that, we may give the table to other guests.\n3. If you can’t come, please cancel using the link in your confirmation email as early as possible.\n4. Where a deposit is taken, it is deducted from your bill. Deposits are refunded if you cancel at least 48 hours before your booking; after that, they may be kept.\n5. Please tell us about any allergies or dietary needs when you book and again when you order.\n6. Gift vouchers are valid until the date shown, can be used over more than one visit and cannot be exchanged for cash.\n7. These terms do not affect your statutory rights.";
@endphp
<script>
(function () {
  var T = { privacy: @json($privacyTpl), terms: @json($termsTpl) };
  document.querySelectorAll('[data-template]').forEach(function (b) { b.addEventListener('click', function () {
    var k = b.getAttribute('data-template'), box = document.querySelector('[data-' + k + ']');
    if (box.value.trim() && !confirm('Replace what’s there with the template?')) { return; }
    box.value = T[k]; box.focus();
  }); });
})();
</script>
@endsection
