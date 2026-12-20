@php $d = fn ($x) => $x?->format('Y-m-d'); @endphp
<div class="grid-2">
  <label class="field"><span>Name</span><input name="name" required maxlength="80" value="{{ old('name', $p->name) }}" placeholder="e.g. Dinner, bed & breakfast"></label>
  <label class="field"><span>Saving on the whole package (%)</span><input type="number" step="0.5" min="0" max="90" name="discount" value="{{ old('discount', $p->discount) }}"></label>
</div>
<label class="field"><span>Description</span><textarea name="description" rows="2" maxlength="500">{{ old('description', $p->description) }}</textarea></label>
<label class="field"><span>Terms for this rate <small>(optional; shown in “More details”. Leave empty to use your usual cancellation policy.)</small></span><textarea name="terms" rows="2" maxlength="2000">{{ old('terms', $p->terms) }}</textarea></label>
<label class="switch" style="margin-bottom:10px"><input type="checkbox" name="nonrefundable" value="1" @checked(old('nonrefundable', $p->nonrefundable))> <span>Non-refundable, paid in full when booking <small class="muted">(needs online payments set up; guests can’t cancel for a refund)</small></span></label>
<p style="margin:4px 0 6px;font-weight:700;font-size:13.5px">Included</p>
<div class="xstaff">
  <label class="switch" style="align-self:center"><input type="checkbox" name="breakfast" value="1" @checked($p->breakfast)> Breakfast <small class="muted">(for rooms where it’s extra)</small></label>
  @foreach ($extras as $x)<label class="field"><span>{{ $x->name }} <small class="muted">{{ $m($x->price_pence) }} {{ \App\Models\StayExtra::PER[$x->per] }}</small></span><select name="includes[{{ $x->id }}]">@for ($n = 0; $n <= 3; $n++)<option value="{{ $n }}" @selected((int) ($p->includes[$x->id] ?? 0) === $n)>{{ $n === 0 ? 'Not included' : ($n === 1 ? 'Included' : $n . ' included') }}</option>@endfor</select></label>@endforeach
</div>
<div class="grid-2">
  <label class="field"><span>Available for stays arriving from <small>(optional)</small></span><input type="date" name="stay_from" value="{{ $d($p->stay_from) }}"></label>
  <label class="field"><span>Until</span><input type="date" name="stay_to" value="{{ $d($p->stay_to) }}"></label>
  <label class="field"><span>Shortest stay (nights)</span><input type="number" min="1" max="60" name="min_nights" value="{{ $p->min_nights ?: 1 }}"></label>
  <label class="field"><span>Picture <small>(optional)</small></span><input type="file" name="photo" accept="image/jpeg,image/png,image/webp,image/avif,image/heic,image/heif"></label>
</div>
<p style="margin:4px 0 6px;font-weight:700;font-size:13.5px">Rooms <small class="muted">(none ticked: all rooms)</small></p>
<div class="row" style="gap:12px;flex-wrap:wrap;margin-bottom:10px">@foreach ($types as $t)<label><input type="checkbox" name="type_ids[]" value="{{ $t->id }}" @checked(in_array($t->id, (array) $p->type_ids))> {{ $t->name }}</label>@endforeach</div>
<label class="switch" style="margin-bottom:12px"><input type="checkbox" name="active" value="1" @checked($p->active ?? true)> On</label>
