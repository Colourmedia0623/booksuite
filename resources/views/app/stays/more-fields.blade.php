@php
  // $t (type, or null for staff choosing any), $petFee (pence), $opts (request options), $old (stay or null), $staff (bool)
  $old ??= null; $picked = (array) old('special', $old?->special ?? []);
@endphp
@if (! $t || $t->dogsSomewhere())
  <div class="morefields">
    <label class="field"><span>Bringing a dog?@if ($petFee) <small class="muted">{{ \App\Support\Region::money($petFee) }} per dog per stay</small>@endif</span>
      <select name="pets" @if ($petFee) data-x="{{ $petFee }}" @endif>@for ($n = 0; $n <= 3; $n++)<option value="{{ $n }}" @selected((int) old('pets', $old?->pets ?? 0) === $n)>{{ $n === 0 ? 'No' : ($n === 1 ? 'Yes, one dog' : 'Yes, ' . $n . ' dogs') }}</option>@endfor</select></label>
    <label class="field" data-petnames><span>Dog’s name <small>(optional)</small></span><input name="pet_names" maxlength="120" value="{{ old('pet_names', $old?->pet_names) }}"></label>
  </div>
@endif
@if ($opts)
  <p class="lbl" style="margin:10px 0 6px;font-weight:700">Special requests</p>
  <div class="reqgrid">@foreach ($opts as $o)<label class="reqopt"><input type="checkbox" name="special[]" value="{{ $o }}" @checked(in_array($o, $picked, true))><span>{{ $o }}</span></label>@endforeach</div>
@endif
<label class="field"><span>Allergies or dietary needs <small>(for breakfast and dinner)</small></span><input name="dietary" maxlength="300" value="{{ old('dietary', $old?->dietary) }}" placeholder="e.g. one vegan, one coeliac"></label>
