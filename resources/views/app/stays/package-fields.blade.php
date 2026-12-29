@php $d = fn ($x) => $x?->format('Y-m-d'); @endphp
<div class="grid-2">
  <label class="field"><span>{{ __('Name') }}</span><input name="name" required maxlength="80" value="{{ old('name', $p->name) }}" placeholder="{{ __('e.g. Dinner, bed & breakfast') }}"></label>
  <label class="field"><span>{{ __('Saving on the whole package (%)') }}</span><input type="number" step="0.5" min="0" max="90" name="discount" value="{{ old('discount', $p->discount) }}"></label>
</div>
<label class="field"><span>{{ __('Description') }}</span><textarea name="description" rows="2" maxlength="500">{{ old('description', $p->description) }}</textarea></label>
<label class="field"><span>{{ __('Terms for this rate') }} <small>{{ __('(optional; shown in “More details”. Leave empty to use your usual cancellation policy.)') }}</small></span><textarea name="terms" rows="2" maxlength="2000">{{ old('terms', $p->terms) }}</textarea></label>
<label class="switch" style="margin-bottom:10px"><input type="checkbox" name="nonrefundable" value="1" @checked(old('nonrefundable', $p->nonrefundable))> <span>{{ __('Non-refundable, paid in full when booking') }} <small class="muted">{{ __('(needs online payments set up; guests can’t cancel for a refund)') }}</small></span></label>
<p style="margin:4px 0 6px;font-weight:700;font-size:13.5px">{{ __('Included') }}</p>
<div class="xstaff">
  <label class="switch" style="align-self:center"><input type="checkbox" name="breakfast" value="1" @checked($p->breakfast)> {{ __('Breakfast') }} <small class="muted">{{ __('(for rooms where it’s extra)') }}</small></label>
  @foreach ($extras as $x)<label class="field"><span>{{ $x->name }} <small class="muted">{{ $m($x->price_pence) }} {{ \App\Models\StayExtra::PER[$x->per] }}</small></span><select name="includes[{{ $x->id }}]">@for ($n = 0; $n <= 3; $n++)<option value="{{ $n }}" @selected((int) ($p->includes[$x->id] ?? 0) === $n)>{{ $n === 0 ? __('Not included') : ($n === 1 ? __('Included') : $n . ' included') }}</option>@endfor</select></label>@endforeach
</div>
<div class="grid-2">
  <label class="field"><span>{{ __('Available for stays arriving from') }} <small>{{ __('(optional)') }}</small></span><input type="date" name="stay_from" value="{{ $d($p->stay_from) }}"></label>
  <label class="field"><span>{{ __('Until') }}</span><input type="date" name="stay_to" value="{{ $d($p->stay_to) }}"></label>
  <label class="field"><span>{{ __('Shortest stay (nights)') }}</span><input type="number" min="1" max="60" name="min_nights" value="{{ $p->min_nights ?: 1 }}"></label>
  <label class="field"><span>{{ __('Picture') }} <small>{{ __('(optional)') }}</small></span><input type="file" name="photo" accept="image/jpeg,image/png,image/webp,image/avif,image/heic,image/heif"></label>
</div>
<p style="margin:4px 0 6px;font-weight:700;font-size:13.5px">{{ __('Rooms') }} <small class="muted">{{ __('(none ticked: all rooms)') }}</small></p>
<div class="row" style="gap:12px;flex-wrap:wrap;margin-bottom:10px">@foreach ($types as $t)<label><input type="checkbox" name="type_ids[]" value="{{ $t->id }}" @checked(in_array($t->id, (array) $p->type_ids))> {{ $t->name }}</label>@endforeach</div>
@if ($r->allows('packages'))
  <p style="margin:10px 0 6px;font-weight:700;font-size:13.5px">{{ __('Package card') }} <small class="muted">{{ __('(how it shows on your packages page and website)') }}</small></p>
  <div class="grid-2">
    <label class="field"><span>{{ __('Ribbon') }}</span><select name="badge"><option value="">{{ __('None') }}</option>@foreach (\App\Models\StayPackage::BADGES as $bk => $bl)<option value="{{ $bk }}" @selected(old('badge', $p->badge) === $bk)>{{ __($bl) }}</option>@endforeach</select></label>
    <label class="switch" style="align-self:end;margin-bottom:12px"><input type="hidden" name="gift" value="0"><input type="checkbox" name="gift" value="1" @checked(old('gift', $p->gift ?? true))> {{ __('Show “Buy as a gift voucher”') }}</label>
    <label class="field"><span>{{ __('From price a person') }} <small>{{ __('(optional; empty: worked out from your room prices, for two sharing)') }}</small></span><input type="number" step="0.01" min="0" name="price" value="{{ old('price', $p->price_pence ? number_format($p->price_pence / 100, 2, '.', '') : '') }}"></label>
    <label class="field"><span>{{ __('Usual price a person') }} <small>{{ __('(optional; shown crossed out, with the saving)') }}</small></span><input type="number" step="0.01" min="0" name="was" value="{{ old('was', $p->was_pence ? number_format($p->was_pence / 100, 2, '.', '') : '') }}"></label>
  </div>
  @php $pkSpa = $r->spaServices()->where('active', true)->orderBy('sort')->orderBy('name')->get(); @endphp
  @if ($pkSpa->isNotEmpty())
    <p style="margin:10px 0 6px;font-weight:700;font-size:13.5px">{{ __('Treatments guests choose') }} <small class="muted">{{ __('(each guest picks at checkout; their choices go on the booking)') }}</small></p>
    <label class="field" style="max-width:260px"><span>{{ __('Treatments each guest') }}</span><select name="treatments_each">@for ($n = 0; $n <= 3; $n++)<option value="{{ $n }}" @selected((int) old('treatments_each', $p->treatments_each) === $n)>{{ $n === 0 ? __('None') : $n }}</option>@endfor</select></label>
    <div class="row" style="gap:6px 14px;flex-wrap:wrap;margin-bottom:12px">@foreach ($pkSpa as $sv)<label><input type="checkbox" name="treatment_ids[]" value="{{ $sv->id }}" @checked(in_array($sv->id, (array) old('treatment_ids', $p->treatment_ids ?? [])))> {{ $sv->name }} <small class="muted">{{ $sv->duration_min }} min</small></label>@endforeach</div>
  @endif
  <p class="muted" style="font-size:13px;margin:0 0 6px">{{ __('What’s included lists the nights, breakfast and the extras above by itself. Add anything else here, such as use of the spa or late check-out.') }}</p>
  @php $pl = array_values((array) old('lines', $p->lines ?? [])); @endphp
  <div style="display:grid;gap:6px;margin-bottom:12px">
    @for ($i = 0; $i < max(4, count($pl) + 1) && $i < 8; $i++)
      <div class="row" style="gap:6px"><select name="lines[{{ $i }}][icon]" style="width:auto" aria-label="{{ __('Picture') }}"><option value="">{{ __('Picture: guess') }}</option>@foreach (\App\Models\StayPackage::ICONS as $ik => $il)<option value="{{ $ik }}" @selected(($pl[$i]['icon'] ?? '') === $ik)>{{ __($il) }}</option>@endforeach</select><input class="input" name="lines[{{ $i }}][text]" maxlength="160" value="{{ $pl[$i]['text'] ?? '' }}" placeholder="{{ $i === 0 ? __('e.g. Use of the spa from 2pm on the day you arrive') : '' }}" style="flex:1"></div>
    @endfor
  </div>
@endif
<label class="switch" style="margin-bottom:12px"><input type="checkbox" name="active" value="1" @checked($p->active ?? true)> {{ __('On') }}</label>
