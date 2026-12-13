<div class="grid-2">
  <label class="field"><span>Name</span><input name="name" required maxlength="80" value="{{ $x->name }}"></label>
  <label class="field"><span>Price (£)</span><input type="number" step="0.01" min="0" name="price" required value="{{ $x->exists ? number_format($x->price_pence / 100, 2, '.', '') : '' }}"></label>
  <label class="field"><span>Charged</span><select name="per">@foreach (\App\Models\StayExtra::PER as $k => $v)<option value="{{ $k }}" @selected($x->per === $k)>{{ ucfirst($v) }}</option>@endforeach</select></label>
  <label class="field"><span>Description (optional)</span><input name="description" maxlength="200" value="{{ $x->description }}"></label>
</div>
<label class="switch" style="margin-bottom:10px"><input type="checkbox" name="active" value="1" @checked($x->active ?? true)> Offer it</label>
