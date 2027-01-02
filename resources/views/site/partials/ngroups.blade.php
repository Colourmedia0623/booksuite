{{--
  Groups, private dining, conferences and weddings: the enquiry form on the website's own page. It goes to BookSuite
  (staff reply from Enquiries), through this page's address, exactly as on the groups page.
--}}
@php
  $gqKinds = \App\Http\Controllers\Public\EnquiryController::kindsFor($r);
  $gqNeeds = \App\Http\Controllers\Public\EnquiryController::NEEDS;
  $gqKind = old('kind', array_key_first($gqKinds));
  $gqFake = $demo || $preview;
  $gqToday = $r->wallNow()->format('Y-m-d');
  // A wedding venue is hired whole: the days already booked can't be chosen.
  $gqTaken = [];
  if ($r->allows('weddings')) {
      foreach (\App\Models\FunctionBooking::where('restaurant_id', $r->id)->whereIn('status', ['provisional', 'confirmed'])->where(fn ($q) => $q->where('date', '>=', $gqToday)->orWhere('date_to', '>=', $gqToday))->get(['date', 'date_to']) as $fb) {
          for ($d = $fb->date; $d <= ($fb->date_to ?? $fb->date); $d = $d->addDay()) { $gqTaken[] = $d->format('Y-m-d'); }
      }
  }
@endphp
<div class="nstep ngq" id="enquiry">
  @if (request('sent') === '1')
    <div class="nstep-done"><h3>{{ __('Thank you, your enquiry is with us') }}</h3><p>{{ __('We’ll reply by email soon.') }}</p></div>
  @else
  <form class="mform" method="post" action="{{ $gqFake ? '#' : \App\Support\SiteBuilder::pageUrl($r, $page['slug'], $onHost) }}" data-gqform @if ($gqFake) onsubmit="event.preventDefault();this.querySelector('.mform-demo').hidden=false" @endif>
    @unless ($gqFake)@csrf @endunless
    <input type="hidden" name="gq" value="1">
    @if ($errors->any())<p class="mform-err" role="alert">{{ $errors->first() }}</p>@endif
    @if (count($gqKinds) > 1)
      <div><span class="nb-lbl">{{ __('What are you planning?') }}</span><div class="co-seg">@foreach ($gqKinds as $k => [$l, $sub])<label title="{{ $sub }}"><input type="radio" name="kind" value="{{ $k }}" @checked($gqKind === $k)> <span>{{ __($l) }}</span></label>@endforeach</div></div>
    @else<input type="hidden" name="kind" value="{{ array_key_first($gqKinds) }}">@endif
    <div class="mform-row">
      <label><span>{{ __('Date') }}</span><input name="date" type="date" required min="{{ $gqToday }}" value="{{ old('date') }}" @if ($gqTaken) data-taken="{{ implode(',', array_unique($gqTaken)) }}" @endif></label>
      <label><span>{{ __('Time (optional)') }}</span><input name="time" type="time" value="{{ old('time') }}"></label>
      <label><span>{{ __('How many guests?') }}</span><input name="party" type="number" min="2" max="500" required value="{{ old('party', 10) }}"></label>
    </div>
    @if (isset($gqKinds['conference']))
      <div data-only="conference" hidden><span class="nb-lbl">{{ __('How long?') }}</span><div class="co-seg">@foreach (['day' => 'Full day', 'half' => 'Half day', 'evening' => 'Evening'] as $k => $l)<label><input type="radio" name="length" value="{{ $k }}" @checked(old('length') === $k)> <span>{{ __($l) }}</span></label>@endforeach</div></div>
      <label data-only="conference" hidden><span>{{ __('Company (optional)') }}</span><input name="company_name" maxlength="120" value="{{ old('company_name') }}"></label>
    @endif
    @foreach ($gqNeeds as $nk => $list)
      @continue(! isset($gqKinds[$nk]))
      <div data-only="{{ $nk }}" hidden><span class="nb-lbl">{{ __('What would you like?') }}</span><div class="gq-ticks">@foreach ($list as $w)<label class="mform-check"><input type="checkbox" name="wants[]" value="{{ $w }}" @checked(in_array($w, (array) old('wants', []), true))> <span>{{ __($w) }}</span></label>@endforeach</div></div>
    @endforeach
    <div class="mform-row">
      <label data-only="dining"><span>{{ __('Occasion (optional)') }}</span><input name="occasion" maxlength="80" value="{{ old('occasion') }}" placeholder="{{ __('Birthday, anniversary, work do…') }}"></label>
      <label><span>{{ __('Budget (optional)') }}</span><input name="budget" maxlength="80" value="{{ old('budget') }}"></label>
    </div>
    <div class="mform-row">
      <label><span>{{ __('Your name') }}</span><input name="name" required maxlength="120" autocomplete="name" value="{{ old('name') }}"></label>
      <label><span>{{ __('Email') }}</span><input name="email" type="email" required maxlength="190" autocomplete="email" value="{{ old('email') }}"></label>
      <label><span>{{ __('Phone (optional)') }}</span><input name="phone" type="tel" maxlength="40" autocomplete="tel" value="{{ old('phone') }}"></label>
    </div>
    <label><span>{{ __('Tell us more (optional)') }}</span><textarea name="message" rows="5" maxlength="3000">{{ old('message') }}</textarea></label>
    <label class="hp" aria-hidden="true">{{ __('Website') }}<input name="website" tabindex="-1" autocomplete="off"></label>
    <button class="btn" type="submit">{{ __('Send enquiry') }}</button>
    @if ($gqFake)<p class="mform-demo" hidden>{{ __('This is a demo, so the enquiry wasn’t sent.') }}</p>@endif
  </form>
  <style>.gq-ticks { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 8px 16px; }</style>
  <script>
  document.addEventListener('DOMContentLoaded', function () {
    var f = document.querySelector('[data-gqform]'); if (!f) { return; }
    function sync() { var k = (f.querySelector('input[name=kind]:checked') || f.querySelector('input[name=kind]') || {}).value || 'dining'; f.querySelectorAll('[data-only]').forEach(function (el) { el.hidden = el.getAttribute('data-only') !== k; }); }
    f.addEventListener('change', function (e) { if (e.target.name === 'kind') { sync(); } }); sync();
  });
  </script>
  @endif
</div>
@include('site.partials.nstep')
