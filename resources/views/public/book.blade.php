@extends('layouts.bare')
@section('title', 'Book a table at ' . $r->name)
@section('bodyclass', $embed ? 'embed-body' : '')
@push('head')
@unless ($embed)
<script type="application/ld+json">{!! json_encode(array_filter([
  '@context' => 'https://schema.org',
  '@type' => 'Restaurant',
  'name' => $r->name,
  'url' => $r->website ?: $r->publicUrl(),
  'telephone' => $r->phone,
  'address' => $r->address || $r->postcode ? array_filter(['@type' => 'PostalAddress', 'streetAddress' => $r->address, 'addressLocality' => $r->town, 'postalCode' => $r->postcode, 'addressCountry' => 'GB']) : null,
  'acceptsReservations' => true,
  'potentialAction' => ['@type' => 'ReserveAction', 'target' => ['@type' => 'EntryPoint', 'urlTemplate' => $r->publicUrl(), 'inLanguage' => 'en-GB', 'actionPlatform' => ['http://schema.org/DesktopWebPlatform', 'http://schema.org/MobileWebPlatform']], 'result' => ['@type' => 'FoodEstablishmentReservation', 'name' => 'Table booking']],
]), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endunless
<style>
  :root { {!! $r->widgetVars() !!} }
  @if ($embed) body { background: transparent; } @endif
</style>
@endpush
@section('content')
@php
  $qDate = (string) request('date');
  $startDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $qDate) && $qDate >= $minDate && $qDate <= $maxDate ? $qDate : $minDate;
  $startParty = (int) request('party');
  $startParty = $startParty >= 1 && $startParty <= $maxParty ? $startParty : 2;
@endphp
<div class="bookpage {{ $embed ? 'embed' : '' }}">
  <div class="bookcard" data-party-start="{{ $startParty }}" data-book data-slots="{{ route('public.slots', $r) }}" data-post="{{ route('public.create', $r) }}" data-src="{{ $embed ? ($src ?? 'widget') : (request('src') === 'google' ? 'google' : 'online') }}">
    <div class="bookcard-head">
      <h1>{{ $r->name }}</h1>
      <p>{{ collect([$r->address, $r->town])->filter()->implode(', ') ?: 'Book a table' }}</p>
      @if ($r->menus()->where('visible', true)->whereHas('sections.items')->exists())<a class="bookcard-menu" href="{{ $r->menuUrl() }}" @if ($embed) target="_blank" rel="noopener" @endif>See our menu →</a>@endif
      @if ($r->sellsVouchers())<a class="bookcard-menu" href="{{ route('public.vouchers', $r) }}" @if ($embed) target="_blank" rel="noopener" @endif>Buy a gift voucher →</a>@endif
    </div>
    <div class="bookcard-body">
      @if ($r->setting('allergy_statement') || $r->accessList() || $r->setting('access_notes'))
        <details class="infobox"><summary><b>Allergies and access</b></summary>
          @if ($r->setting('allergy_statement'))<p style="margin:6px 0">{{ $r->setting('allergy_statement') }}</p>@endif
          @if ($r->accessList())<ul>@foreach ($r->accessList() as $a)<li>{{ $a }}</li>@endforeach</ul>@endif
          @if ($r->setting('access_notes'))<p style="margin:6px 0 0">{{ $r->setting('access_notes') }}</p>@endif
        </details>
      @endif
      @unless ($live)
        <p style="font-size:16px">Online booking isn’t available right now.@if ($r->phone) Please call us on <a href="tel:{{ preg_replace('/[^\d+]/', '', $r->phone) }}">{{ $r->phone }}</a>.@endif</p>
      @else
        <div data-step="pick">
          <div class="step-title"><i>1</i> How many people?</div>
          <div class="party" data-party>
            @for ($i = 1; $i <= min(8, $maxParty); $i++)<button type="button" data-n="{{ $i }}" class="{{ $i === $startParty ? 'on' : '' }}">{{ $i }}</button>@endfor
            @if ($maxParty > 8)<select class="input" style="width:auto;height:46px" data-more aria-label="More people"><option value="">More…</option>@for ($i = 9; $i <= $maxParty; $i++)<option @selected($i === $startParty)>{{ $i }}</option>@endfor</select>@endif
          </div>
          <p class="muted" style="font-size:14px;margin:-4px 0 10px">More than {{ $maxParty }}, or planning a party? <a href="{{ route('public.groups', $r) }}" @if ($embed) target="_blank" rel="noopener" @endif>Send a group enquiry</a></p>
          <div class="step-title"><i>2</i> Which day?</div>
          <input class="input" type="date" data-date value="{{ $startDate }}" min="{{ $minDate }}" max="{{ $maxDate }}" style="max-width:240px">
          <div class="step-title"><i>3</i> What time?</div>
          <p class="muted" data-msg aria-live="polite"></p>
          <div class="slots" data-times></div>
        </div>
        <form data-step="details" hidden>
          <div class="notice notice-info" data-chosen style="margin-top:6px"></div>
          <div class="grid-2">
            <label class="field"><span>Name</span><input name="name" required autocomplete="name" maxlength="120"></label>
            <label class="field"><span>Mobile</span><input name="phone" type="tel" required autocomplete="tel" maxlength="40"></label>
          </div>
          <label class="field"><span>Email</span><input name="email" type="email" required autocomplete="email" maxlength="190"></label>
          <label class="field"><span>Anything we should know? <small>(allergies, dietary needs, occasion, high chair)</small></span><textarea name="notes" rows="2" maxlength="1000"></textarea></label>
          <div class="hp"><label>Leave empty <input name="website" tabindex="-1" autocomplete="off"></label></div>
          @if ($r->setting('ask_marketing'))<label class="check"><input type="checkbox" name="marketing" value="1"> <span>{{ $r->marketingWording() }}</span></label>@endif
          <div class="notice notice-warn" data-deposit hidden></div>
          @if ($r->setting('policy'))<p class="muted" style="font-size:13px">{{ $r->setting('policy') }}@if ($r->termsUrl()) <a href="{{ $r->termsUrl() }}" target="_blank" rel="noopener">Full booking terms</a>@endif</p>@endif
          @if (trim((string) $r->setting('policy')) && $r->setting('policy_agree') !== 'never')
            <label class="check" data-agree data-agree-mode="{{ $r->setting('policy_agree') }}" @if ($r->setting('policy_agree') === 'deposit') hidden @endif><input type="checkbox" name="agree" value="1"> <span>I agree to the booking policy above</span></label>
          @endif
          <p class="notice notice-err" data-err hidden></p>
          <div style="display:flex;gap:10px;flex-wrap:wrap">
            <button class="btn btn-primary btn-lg" data-submit>Confirm booking</button>
            <button class="btn btn-ghost btn-lg" type="button" data-back>Back</button>
          </div>
          <p class="muted" style="font-size:12px;margin-top:12px">Your details go to {{ $r->name }} to manage your booking.@if ($r->privacyUrl()) <a href="{{ $r->privacyUrl() }}" target="_blank" rel="noopener">{{ $r->name }}’s privacy notice</a>@endif · <a href="{{ route('privacy') }}" target="_blank" rel="noopener">BookSuite privacy</a></p>
        </form>
        <div data-step="done" hidden class="done-big">
          <div class="tick">@include('partials.icon', ['name' => 'check', 'class' => 'big'])</div>
          <h2 data-done-title></h2>
          <p data-done-msg></p>
          <a class="btn btn-ghost" data-done-link href="#">View or cancel your booking</a>
        </div>
      @endunless
    </div>
  </div>
  @include('public.partials.legal-links')
  <p class="powered">Bookings by <a href="{{ config('booksuite.site_url') }}" target="_blank" rel="noopener">BookSuite</a></p>
</div>
@endsection
@push('scripts')
<script src="{{ asset('assets/book.js') }}?v={{ @filemtime(public_path('assets/book.js')) }}"></script>
@endpush
