{{--
  Choosing a room on the website's own page: the room and dates chosen on the rooms page, then its extras and requests.
  "Book this room" puts it in the booking and goes to checkout (every room, a name for each, then the guest's details);
  "Add another room" puts it in the booking and goes back to the rooms.
  BookSuite makes the booking (and takes any payment on the secure payment page), through this page's address.
--}}
@php
  // Changing a room already in the booking (Edit on the checkout): its choices fill the form, and saving replaces it.
  $rbList = (array) session('stay_basket.' . $r->id, []);
  $rbEdit = request()->filled('edit') && isset($rbList[(int) request('edit')]) ? (int) request('edit') : null;
  $rbPrev = $rbEdit !== null ? $rbList[$rbEdit] : [];
  $rbType = \App\Support\SiteBuilder::stayTypes($r)->find((int) request('type'));
  $rbW = \App\Support\SiteBuilder::kindWord($rbType?->kind ?? 'room'); $rbWs = \App\Support\SiteBuilder::kindWord($rbType?->kind ?? 'room', true); $rbU = \App\Support\SiteBuilder::unitWord($r); $rbUs = \App\Support\SiteBuilder::unitWord($r, true);
  $rbArr = null;
  try { $rbArr = \Carbon\CarbonImmutable::createFromFormat('!Y-m-d', (string) request('arrival'), 'UTC'); } catch (\Throwable) { $rbArr = null; }
  $rbNights = max(1, min(30, (int) request('nights', 2)));
  $rbAdults = max(1, min(10, (int) request('adults', 2)));
  $rbKids = max(0, min(8, (int) request('children', 0)));
  // A package (Packages module) chosen on the packages page, or kept from the room being changed.
  $rbPkgId = request('package', $rbPrev['package'] ?? null);
  $rbPkg = $r->allows('packages') && ctype_digit((string) $rbPkgId) ? $r->stayPackages()->where('active', true)->find((int) $rbPkgId) : null;
  $rbQuote = $rbType && $rbArr ? app(\App\Services\StayEngine::class)->quote($rbType, $rbArr, $rbArr->addDays($rbNights), $rbAdults, $rbKids, [], false, 0, $rbPkg ? ['package' => $rbPkg] : []) : null;
  if ($rbPkg && $rbQuote && ! empty($rbQuote['offer']['error'])) { $rbQuote['problem'] = $rbQuote['offer']['error']; }
  $rbBack = ($bookingUrl('stay') ?? '#') . ($rbArr ? '?' . http_build_query(['arrival' => $rbArr->format('Y-m-d'), 'nights' => $rbNights, 'adults' => $rbAdults, 'children' => $rbKids]) : '');
  $rbPic = $rbType ? collect((array) $rbType->photos)->first() : null;
  // The extras, as on BookSuite's own room page: breakfast, add-ons (marked sold out when their stock has gone),
  // a table in the restaurant, a cot, dogs, requests and dietary needs.
  $rbGuests = $rbAdults + $rbKids;
  $rbExtras = collect();
  $rbCot = false; $rbDine = false; $rbDays = [];
  if ($rbType && $rbArr) {
      $stock = app(\App\Services\StayStock::class); $held = $stock->reserved($r);
      $rbExtras = $r->stayExtras()->where('active', true)->with('stockItem')->get()->filter(fn ($x) => $x->fits($rbType))->values()->each(fn ($x) => $x->setAttribute('sold_out', ! $stock->available($x, $held)));
      $rbCot = app(\App\Services\StayEngine::class)->freeUnits($rbType, $rbArr, $rbArr->addDays($rbNights))->filter(fn ($u) => $u->fits($rbGuests))->contains('cot', true);
      $rbDine = app(\App\Services\StayDining::class)->offersTables($r);
      for ($i = 0; $i < $rbNights; $i++) { $d = $rbArr->addDays($i); $rbDays[$d->format('Y-m-d')] = $d->translatedFormat('D j M'); }
  }
  $rbOpts = $r->stayRequestOptions();
  $rbPetFee = (int) $r->setting('stays_pet_fee');
  $rbSym = preg_replace('/[0-9.,\s]/u', '', \App\Models\Booking::money(100)) ?: '£';
  // Rooms already added to this booking (BookSuite's basket): shown above this room, so the guest can see them.
  $rbBasket = collect($rbList)->except($rbEdit === null ? [] : [$rbEdit])->map(function ($b) use ($r) {
      $t = $r->stayTypes()->find((int) ($b['type_id'] ?? 0));
      try { $a = \Carbon\CarbonImmutable::createFromFormat('!Y-m-d', (string) ($b['arrival'] ?? '')); } catch (\Throwable) { $a = null; }
      return $t && $a ? $t->name . ' · ' . $a->translatedFormat('D j M') . ' · ' . ((int) $b['nights'] === 1 ? __('1 night') : __(':v1 nights', ['v1' => (int) $b['nights']])) . ' · ' . ((int) $b['adults'] + (int) ($b['children'] ?? 0)) . ' ' . __('guests') : null;
  })->filter()->values();
  $rbMoney = fn (int $p) => preg_replace('/\.00$/', '', \App\Models\Booking::money($p));
@endphp
@if (! $rbType || ! $rbArr)
  <p class="mform-ok">{{ __('Choose your dates and a :v1 first.', ['v1' => $rbU]) }} <a href="{{ $rbBack }}">{{ __('See the :v1', ['v1' => $rbUs]) }}</a></p>
@else
<div class="nstep rb-page">
  @if ($rbBasket->isNotEmpty())
    <div class="nr-basket rb-already">
      <span class="nb-lbl">{{ __('Already in this booking') }}</span>
      @foreach ($rbBasket as $line)<p style="margin:0"><b>{{ $line }}</b></p>@endforeach
      <p class="nstep-small" style="margin:0">{{ __('This :v1 will be added to them.', ['v1' => $rbW]) }}</p>
    </div>
  @endif
  <div class="nstep-sum rb-sum">
    @if ($rbPic)<img src="{{ \App\Support\SiteBuilder::photoUrl($rbPic) }}" alt="">@endif
    <div><span class="nb-lbl">{{ __('Your stay') }}</span>
      <b>{{ $rbType->name }}</b>@if ($rbPkg) <span class="nstep-small">· {{ __('Package: :v1', ['v1' => $rbPkg->name]) }}</span>@endif
      <p class="nstep-small">{{ $rbArr->translatedFormat('D j M') }} – {{ $rbArr->addDays($rbNights)->translatedFormat('D j M Y') }} · {{ $rbNights === 1 ? __('1 night') : __(':v1 nights', ['v1' => $rbNights]) }} · {{ $rbAdults + $rbKids }} {{ ($rbAdults + $rbKids) === 1 ? __('guest') : __('guests') }}@if ($rbQuote && empty($rbQuote['problem'])) · <b>{{ \App\Models\Booking::money((int) $rbQuote['total']) }}</b>@endif</p>
      @if ($rbQuote && ! empty($rbQuote['problem']))<p class="mform-err" style="margin-top:8px">{{ $rbQuote['problem'] }}</p>@endif
    </div>
    @if ($rbEdit !== null)
      @php $rbAll = \App\Support\SiteBuilder::stayTypes($r)->get(); @endphp
      <label class="rb-switch"><span class="nb-lbl">{{ ucfirst($rbU) }}</span><select data-rbswitch>@foreach ($rbAll as $t)<option value="{{ $t->id }}" @selected($t->id === $rbType->id)>{{ $t->name }}</option>@endforeach</select></label>
    @else
      <a class="btn line" href="{{ $rbBack }}">{{ __('Change') }}</a>
    @endif
  </div>
  <form class="mform" method="post" action="{{ $demo ? route('site.template', [$demo, $page['slug']]) : ($preview ? '#' : \App\Support\SiteBuilder::pageUrl($r, $page['slug'], $onHost)) }}" @if ($preview && ! $demo) onsubmit="event.preventDefault()" @endif>
    @csrf
    <input type="hidden" name="type" value="{{ $rbType->id }}"><input type="hidden" name="arrival" value="{{ $rbArr->format('Y-m-d') }}"><input type="hidden" name="nights" value="{{ $rbNights }}"><input type="hidden" name="adults" value="{{ $rbAdults }}"><input type="hidden" name="children" value="{{ $rbKids }}"><input type="hidden" name="add_room" value="1">@if ($rbPkg)<input type="hidden" name="package" value="{{ $rbPkg->id }}">@endif @if ($rbEdit !== null)<input type="hidden" name="edit" value="{{ $rbEdit }}">@endif
    @if ($errors->any())<p class="mform-err" role="alert">{{ $errors->first() }}</p>@endif
    @if (($rbType->breakfast === 'extra' && $rbType->breakfast_pence) || $rbExtras->isNotEmpty() || $rbDine)
      <div class="rb-extras">
        <h3>{{ __('Enhance your stay') }}</h3>
        @if ($rbType->breakfast === 'extra' && $rbType->breakfast_pence)
          <label class="mform-check rb-x"><input type="checkbox" name="breakfast" value="1" data-x="{{ $rbType->breakfast_pence * $rbGuests * $rbNights }}" @checked(old('breakfast', data_get($rbPrev, 'breakfast')))> <span>{{ __('Breakfast: :v1 a person a morning', ['v1' => $rbMoney((int) $rbType->breakfast_pence)]) }} <b>{{ $rbMoney($rbType->breakfast_pence * $rbGuests * $rbNights) }}</b></span></label>
        @endif
        @if ($rbExtras->isNotEmpty())
          <div class="rb-xgrid">
            @foreach ($rbExtras as $x)
              @php $multi = in_array($x->per, ['stay', 'night'], true); $max = $multi ? 5 : 1; $perNight = in_array($x->per, ['night', 'guest_night'], true); @endphp
              <div class="rb-xtile {{ $x->sold_out ? 'rb-sold' : '' }}">
                @if ($x->photo)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($x->photo) }}" alt="" loading="lazy">@endif
                <div class="rb-xin">
                  <b>{{ $x->name }}</b>
                  <span class="nstep-small">{{ $x->price_pence ? __('From') . ' ' . $rbMoney((int) $x->price_pence) . ' ' . __(\App\Models\StayExtra::PER[$x->per] ?? '') : __('Free') }}</span>
                  @if ($x->description)<span class="nstep-small">{{ $x->description }}</span>@endif
                  @if ($x->sold_out)<span class="nstep-small">{{ __('Sold out for now') }}</span>
                  @else
                    <div class="co-qty rb-step" data-max="{{ $max }}" data-each="{{ $x->priceFor($rbNights, $rbGuests) }}"><button type="button" data-d="-1" aria-label="{{ __('Fewer') }}">−</button><input type="number" name="extras[{{ $x->id }}][qty]" value="{{ (int) old('extras.' . $x->id . '.qty', data_get($rbPrev, 'extras.' . $x->id . '.qty', min($max, max(0, (int) request('x.' . $x->id, 0))))) }}" min="0" max="{{ $max }}" readonly><button type="button" data-d="1" aria-label="{{ __('More') }}">+</button></div>
                    @if ($perNight)@foreach (array_keys($rbDays) as $dv)<input type="hidden" name="extras[{{ $x->id }}][days][]" value="{{ $dv }}">@endforeach @endif
                    @if ($x->ask)<label class="rb-ask" hidden><span>{{ $x->ask }}</span><input name="extra_notes[{{ $x->id }}]" maxlength="300" value="{{ old('extra_notes.' . $x->id, data_get($rbPrev, 'extra_notes.' . $x->id)) }}"></label>@endif
                  @endif
                </div>
              </div>
            @endforeach
          </div>
        @endif
        @if ($rbDine)
          <label class="mform-check"><input type="checkbox" name="dine" value="1" data-dine @checked(old('dine', data_get($rbPrev, 'dine')))> <span><b>{{ __('Book a table in our restaurant too') }}</b> · {{ __('dinner on your first night, or any day of your stay') }}</span></label>
          <div class="mform-row" data-dinebox @if (! old('dine', data_get($rbPrev, 'dine'))) hidden @endif data-slots="{{ $bsUrl(route('public.slots', $r)) }}">
            <label><span>{{ __('Day') }}</span><select name="dine_date" data-dinedate>@foreach ($rbDays as $dv => $dl)<option value="{{ $dv }}" @selected(old('dine_date', data_get($rbPrev, 'dine_date')) === $dv)>{{ $dl }}</option>@endforeach</select></label>
            <label><span>{{ __('People') }}</span><select name="dine_party" data-dineparty>@for ($n = 1; $n <= max(2, min(12, $rbGuests + 4)); $n++)<option value="{{ $n }}" @selected((int) old('dine_party', data_get($rbPrev, 'dine_party', $rbGuests)) === $n)>{{ $n }}</option>@endfor</select></label>
            <label><span>{{ __('Time') }}</span><select name="dine_time" data-dinetime><option value="">{{ __('Choose…') }}</option></select></label>
          </div>
        @endif
        <p class="rb-total" data-xtotal hidden></p>
      </div>
    @endif
    @if ($rbCot)<label class="mform-check"><input type="checkbox" name="cot" value="1" @checked(old('cot', data_get($rbPrev, 'cot')))> <span>{{ __('We need a cot') }}</span></label>@endif
    @if ($rbType->dogsSomewhere())
      <div class="mform-row">
        <label><span>{{ __('Bringing a dog?') }}@if ($rbPetFee) ({{ __(':v1 per dog per stay', ['v1' => $rbMoney($rbPetFee)]) }})@endif</span><select name="pets" @if ($rbPetFee) data-pet="{{ $rbPetFee }}" @endif>@for ($n = 0; $n <= 3; $n++)<option value="{{ $n }}" @selected((int) old('pets', data_get($rbPrev, 'pets', 0)) === $n)>{{ $n === 0 ? __('No') : ($n === 1 ? __('Yes, one dog') : __('Yes, :v1 dogs', ['v1' => $n])) }}</option>@endfor</select></label>
        <label><span>{{ __('Dog’s name (optional)') }}</span><input name="pet_names" maxlength="120" value="{{ old('pet_names', data_get($rbPrev, 'pet_names')) }}"></label>
      </div>
    @endif
    @if ($rbOpts)
      <div><span class="nb-lbl">{{ __('Special requests') }}</span><div class="gq-ticks rb-reqs">@foreach ($rbOpts as $o)<label class="mform-check"><input type="checkbox" name="special[]" value="{{ $o }}" @checked(in_array($o, (array) old('special', data_get($rbPrev, 'special', [])), true))> <span>{{ $o }}</span></label>@endforeach</div></div>
    @endif
    @if (! $r->selfCatering() || $r->takesTables())<label><span>{{ __('Allergies or dietary needs (optional)') }}</span><input name="dietary" maxlength="300" value="{{ old('dietary', data_get($rbPrev, 'dietary')) }}" placeholder="{{ __('e.g. one vegan, one coeliac') }}"></label>@endif
    <label><span>{{ __('Arriving around (optional)') }}</span><input name="eta" maxlength="20" placeholder="{{ __('e.g. 4pm') }}" value="{{ old('eta', data_get($rbPrev, 'eta')) }}"></label>
    <label><span>{{ __('Anything we should know? (optional)') }}</span><textarea name="requests" rows="3" maxlength="1000">{{ old('requests', data_get($rbPrev, 'requests')) }}</textarea></label>
    @if ($errors->any())<p class="mform-err" role="alert" data-rberr>{{ $errors->first() }}</p>@endif
    <div class="btns rb-btns">
      @if ($rbEdit !== null)
        <button class="btn" type="submit" name="go" value="checkout" @disabled($rbQuote && ! empty($rbQuote['problem']))>{{ __('Save changes') }}</button>
        <a class="btn line" href="{{ ($bookingUrl('stay') ?? '#') }}?basket=1">{{ __('Cancel') }}</a>
      @else
        @if ($r->selfCatering())
        {{-- Holiday lets: one property at a time. --}}
        <button class="btn" type="submit" name="go" value="checkout" @disabled($rbQuote && ! empty($rbQuote['problem']))>{{ __('Book this property') }}</button>
        @else
        <button class="btn" type="submit" name="go" value="checkout" @disabled($rbQuote && ! empty($rbQuote['problem']))>{{ $rbBasket->isNotEmpty() ? __('Book these :v1', ['v1' => $rbUs]) : __('Book this :v1', ['v1' => $rbW]) }}</button>
        <button class="btn line" type="submit" name="go" value="more" @disabled($rbQuote && ! empty($rbQuote['problem']))>{{ __('+ Add another :v1', ['v1' => $rbU]) }}</button>
        @endif
      @endif
    </div>
    @if ($r->selfCatering())
    <p class="nstep-small">{{ __('Next you’ll check your stay, add your details and pay.') }}</p>
    @else
    <p class="nstep-small">{{ __('Next you’ll see every :v1 in your booking, add a name for each, then your details.', ['v1' => $rbU]) }}</p>
    @endif
  </form>
</div>
<style>
.rb-extras { display: grid; gap: 14px; padding: 22px; border: 1px solid var(--line); border-radius: min(var(--r), 14px); background: var(--surface); }
.rb-extras h3 { margin: 0; font-size: 22px; font-weight: 500; }
.rb-page, .rb-page > .mform { max-width: none; }
.rb-switch { display: grid; gap: 6px; min-width: 200px; } .rb-switch select { padding: 10px 12px; border: 1px solid var(--line); border-radius: min(var(--r), 10px); background: var(--bg, #fff); font: inherit; }
.rb-already { display: grid; gap: 8px; padding: 18px 20px; border: 1px solid var(--line); border-radius: min(var(--r), 14px); background: var(--surface); margin-bottom: 18px; }
.rb-xgrid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; }
@media (max-width: 900px) { .rb-xgrid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 560px) { .rb-xgrid { grid-template-columns: 1fr; } }
.rb-xtile { background: var(--bg); border: 1px solid var(--line); border-radius: min(var(--r), 12px); overflow: hidden; display: flex; flex-direction: column; }
.rb-xtile img { width: 100%; aspect-ratio: 16 / 10; object-fit: cover; }
.rb-xin { padding: 14px; display: grid; gap: 6px; }
.rb-xin .co-qty input { width: 34px !important; text-align: center; padding: 4px !important; border: 0 !important; background: transparent !important; }
.rb-sold { opacity: .55; }
.rb-ask:not([hidden]) { display: grid !important; gap: 4px; }
.rb-total { margin: 0; font-weight: 600; }
.gq-ticks { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 8px 16px; }
.rb-sum { justify-content: flex-start; } .rb-sum img { width: 120px; height: 90px; object-fit: cover; border-radius: min(var(--r), 10px); } .rb-sum > div { flex: 1; } .rb-sum p { margin: 4px 0 0; }</style>
<script>
document.addEventListener('DOMContentLoaded', function () {
  // A problem with the last try (a room that's just gone, say): show it where the guest is looking.
  var sw = document.querySelector('[data-rbswitch]');
  if (sw) { sw.addEventListener('change', function () { var u = new URL(location.href); u.searchParams.set('type', sw.value); location.href = u.toString(); }); }
  var er = document.querySelector('[data-rberr]'); if (er) { er.scrollIntoView({ block: 'center' }); }
  var ex = document.querySelector('.rb-extras'); if (!ex) { return; }
  var sym = @json($rbSym), base = {{ (int) ($rbQuote['total'] ?? 0) }};
  function money(p) { return sym + (p % 100 ? (p / 100).toFixed(2) : String(p / 100)); }
  function total() {
    var add = 0;
    ex.querySelectorAll('input[data-x]:checked').forEach(function (i) { add += +i.dataset.x; });
    ex.querySelectorAll('.rb-step').forEach(function (st) { add += (+st.querySelector('input').value) * (+st.dataset.each); });
    var pet = document.querySelector('select[data-pet]'); if (pet) { add += (+pet.value) * (+pet.dataset.pet); }
    var t = ex.querySelector('[data-xtotal]'); t.hidden = !add; t.textContent = 'Extras ' + money(add) + ' · total ' + money(base + add);
  }
  ex.addEventListener('click', function (e) {
    var b = e.target.closest('.rb-step button'); if (!b) { return; }
    var st = b.closest('.rb-step'), i = st.querySelector('input'); i.value = Math.max(0, Math.min(+st.dataset.max, (+i.value) + (+b.dataset.d)));
    var ask = st.parentNode.querySelector('.rb-ask'); if (ask) { ask.hidden = +i.value === 0; }
    total();
  });
  document.addEventListener('change', function (e) { if (e.target.matches('input[data-x], select[data-pet]')) { total(); } });
  // A table too: the free times for that day and party, from BookSuite.
  var dine = ex.querySelector('[data-dine]'), box = ex.querySelector('[data-dinebox]');
  function times() {
    var sel = box.querySelector('[data-dinetime]'); sel.innerHTML = '<option value="">Finding times…</option>';
    fetch(box.dataset.slots + '?date=' + box.querySelector('[data-dinedate]').value + '&party=' + box.querySelector('[data-dineparty]').value, { headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (d) {
      var ok = (d.slots || []).filter(function (s) { return s.ok; });
      sel.innerHTML = '<option value="">' + (ok.length ? 'Choose…' : 'No tables free that day') + '</option>' + ok.map(function (s) { return '<option value="' + s.time.slice(0, 5) + '">' + s.time.slice(0, 5) + '</option>'; }).join('');
    }).catch(function () { sel.innerHTML = '<option value="">Couldn’t load times</option>'; });
  }
  if (dine && box) {
    dine.addEventListener('change', function () { box.hidden = !dine.checked; box.querySelectorAll('select').forEach(function (s) { s.required = dine.checked; }); if (dine.checked) { times(); } });
    box.querySelector('[data-dinedate]').addEventListener('change', times); box.querySelector('[data-dineparty]').addEventListener('change', times);
    if (dine.checked) { times(); }
  }
  total();
});
</script>
@endif
@include('site.partials.nstep')
