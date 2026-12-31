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
@php
  $D = \App\Support\DesignKit::resolve($r, 'booking');
  $ds = $D['style'];
  $fi = collect($D['blocks'])->search(fn ($b) => $b['type'] === 'form');
  $before = array_values(array_filter(array_slice($D['blocks'], 0, $fi), fn ($b) => $b['on']));
  $after = array_values(array_filter(array_slice($D['blocks'], $fi + 1), fn ($b) => $b['on']));
  $headTypes = ['logo', 'name', 'address', 'links'];
  $headBlocks = array_values(array_filter($before, fn ($b) => in_array($b['type'], $headTypes, true)));
  $bodyBefore = array_values(array_filter($before, fn ($b) => ! in_array($b['type'], array_merge($headTypes, ['photo']), true)));
  $photoOn = $D['photo'] && collect($before)->contains(fn ($b) => $b['type'] === 'photo');
  $inline = ! empty($inline) && $embed; // across a section of a website: guests, date and times side by side, nothing else
  $layout = $inline ? 'modern' : $ds['layout'];
  $vars = '--bp-bg:' . $ds['bg'] . ';--bp-panel:' . $ds['panel'] . ';--bp-radius:' . $ds['radius'] . 'px;--bp-head:' . $ds['headFont'] . ';--bp-body:' . $ds['bodyFont'] . ';--brand:' . $ds['accent'] . ';--brand-soft:' . $ds['accent'] . '1f;--brand-ink:' . $ds['accentInk'] . ';--w-text:' . $ds['ink'] . ';--bp-bg-ink:' . $ds['bgInk'] . ';';
@endphp
@if ($layout === 'modern')
  @include('public.book-modern')
@else
<div class="bookpage bp bp-{{ $layout }} {{ $embed ? 'embed' : '' }} {{ $photoOn && $layout === 'split' && ! $embed ? 'bp-has-side' : '' }}" style="{{ $vars }}">
  @if ($photoOn && $layout === 'split' && ! $embed)<div class="bp-side" style="background-image:url('{{ $D['photo'] }}')"></div>@endif
  <div class="bookcard" data-party-start="{{ $startParty }}" data-time-start="{{ preg_match('/^\d{2}:\d{2}$/', (string) request('time')) ? request('time') : '' }}" data-book data-slots="{{ route('public.slots', $r) }}" data-post="{{ route('public.create', $r) }}" data-src="{{ $embed ? ($src ?? 'widget') : (request('src') === 'google' ? 'google' : 'online') }}">
    @if ($photoOn && ($layout !== 'photo') && ! ($layout === 'split' && ! $embed))<img class="bp-strip" src="{{ $D['photo'] }}" alt="">@endif
    @if ($headBlocks)
      <div class="bookcard-head" @if ($photoOn && $layout === 'photo') style="background-image:linear-gradient(rgba(0,0,0,.28),rgba(0,0,0,.6)),url('{{ $D['photo'] }}')" @endif>
        @foreach ($headBlocks as $b)@include('public.partials.book-block', ['b' => $b, 'where' => 'head'])@endforeach
      </div>
    @endif
    <div class="bookcard-body">
      @foreach ($bodyBefore as $b)@include('public.partials.book-block', ['b' => $b, 'where' => 'body'])@endforeach
      @unless ($live)
        <p style="font-size:16px">{{ __('Online booking isn’t available right now.') }}@if ($r->phone) {{ __('Please call us on') }} <a href="tel:{{ preg_replace('/[^\d+]/', '', $r->phone) }}">{{ $r->phone }}</a>.@endif</p>
      @else
        <div data-step="pick">
          <div class="step-title"><i>1</i> {{ __('How many people?') }}</div>
          <div class="party" data-party>
            @for ($i = 1; $i <= min(8, $maxParty); $i++)<button type="button" data-n="{{ $i }}" class="{{ $i === $startParty ? 'on' : '' }}">{{ $i }}</button>@endfor
            @if ($maxParty > 8)<select class="input" style="width:auto;height:46px" data-more aria-label="{{ __('More people') }}"><option value="">{{ __('More…') }}</option>@for ($i = 9; $i <= $maxParty; $i++)<option @selected($i === $startParty)>{{ $i }}</option>@endfor</select>@endif
          </div>
          <p class="muted" style="font-size:14px;margin:-4px 0 10px">{{ __('More than :maxparty, or planning a party?', ['maxparty' => $maxParty]) }} <a href="{{ route('public.groups', $r) }}" @if ($embed) target="_blank" rel="noopener" @endif>{{ __('Send a group enquiry') }}</a></p>
          <div class="step-title"><i>2</i> {{ __('Which day?') }}</div>
          <input class="input" type="date" data-date value="{{ $startDate }}" min="{{ $minDate }}" max="{{ $maxDate }}" style="max-width:240px">
          <div class="step-title"><i>3</i> {{ __('What time?') }}</div>
          <p class="muted" data-msg aria-live="polite"></p>
          <div class="slots" data-times></div>
        </div>
        <form data-step="details" hidden>
          <div class="notice notice-info" data-chosen style="margin-top:6px"></div>
          <div class="grid-2">
            <label class="field"><span>{{ __('Name') }}</span><input name="name" required autocomplete="name" maxlength="120"></label>
            <label class="field"><span>{{ __('Mobile') }}</span><input name="phone" type="tel" required autocomplete="tel" maxlength="40"></label>
          </div>
          <label class="field"><span>{{ __('Email') }}</span><input name="email" type="email" required autocomplete="email" maxlength="190"></label>
          <label class="field"><span>{{ __('Anything we should know?') }} <small>{{ __('(allergies, dietary needs, occasion, high chair)') }}</small></span><textarea name="notes" rows="2" maxlength="1000"></textarea></label>
          <div class="hp"><label>{{ __('Leave empty') }} <input name="website" tabindex="-1" autocomplete="off"></label></div>
          @if ($r->setting('ask_marketing'))<label class="check"><input type="checkbox" name="marketing" value="1"> <span>{{ $r->marketingWording() }}</span></label>@endif
          @if ($r->takesOrderPayments())<div data-addr hidden>@include('site.partials.naddress', ['baStyle' => 'public', 'baReq' => false])</div>@endif
          <div class="notice notice-warn" data-deposit hidden></div>
          @if ($r->setting('policy'))<p class="muted" style="font-size:13px">{{ $r->setting('policy') }}@if ($r->termsUrl()) <a href="{{ $r->termsUrl() }}" target="_blank" rel="noopener">{{ __('Full booking terms') }}</a>@endif</p>@endif
          @if (trim((string) $r->setting('policy')) && $r->setting('policy_agree') !== 'never')
            <label class="check" data-agree data-agree-mode="{{ $r->setting('policy_agree') }}" @if ($r->setting('policy_agree') === 'deposit') hidden @endif><input type="checkbox" name="agree" value="1"> <span>{{ __('I agree to the booking policy above') }}</span></label>
          @endif
          <p class="notice notice-err" data-err hidden></p>
          <div style="display:flex;gap:10px;flex-wrap:wrap">
            <button class="btn btn-primary btn-lg" data-submit>{{ __('Confirm booking') }}</button>
            <button class="btn btn-ghost btn-lg" type="button" data-back>{{ __('Back') }}</button>
          </div>
          <p class="muted" style="font-size:12px;margin-top:12px">{{ __('Your details go to :name to manage your booking.', ['name' => $r->name]) }}@if ($r->privacyUrl()) <a href="{{ $r->privacyUrl() }}" target="_blank" rel="noopener">{{ __(':name’s privacy notice', ['name' => $r->name]) }}</a>@endif · <a href="{{ route('privacy') }}" target="_blank" rel="noopener">{{ __('BookSuite privacy') }}</a></p>
        </form>
        <div data-step="done" hidden class="done-big">
          <div class="tick">@include('partials.icon', ['name' => 'check', 'class' => 'big'])</div>
          <h2 data-done-title></h2>
          <p data-done-msg></p>
          <a class="btn btn-ghost" data-done-link href="#">{{ __('View or cancel your booking') }}</a>
        </div>
      @endunless
      @if ($after)<div class="bp-after">@foreach ($after as $b)@include('public.partials.book-block', ['b' => $b, 'where' => 'body'])@endforeach</div>@endif
    </div>
  </div>
  @include('public.partials.legal-links')
  <p class="powered">{{ __('Bookings by') }} <a href="{{ config('booksuite.site_url') }}" target="_blank" rel="noopener">{{ __('BookSuite') }}</a></p>
</div>
@endif
@endsection
@push('scripts')
<script src="{{ asset('assets/book.js') }}?v={{ @filemtime(public_path('assets/book.js')) }}"></script>
@endpush
