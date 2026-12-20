<div class="grid-2">
  <label class="field"><span>Name</span><input name="name" required maxlength="80" value="{{ $x->name }}"></label>
  <label class="field"><span>Price (@cur)</span><input type="number" step="0.01" min="0" name="price" required value="{{ $x->exists ? number_format($x->price_pence / 100, 2, '.', '') : '' }}"></label>
  <label class="field"><span>Charged</span><select name="per">@foreach (\App\Models\StayExtra::PER as $k => $v)<option value="{{ $k }}" @selected($x->per === $k)>{{ ucfirst($v) }}</option>@endforeach</select></label>
  <label class="field"><span>Description (optional)</span><input name="description" maxlength="200" value="{{ $x->description }}"></label>
  <label class="field"><span>Ask the guest (optional)</span><input name="ask" maxlength="80" value="{{ $x->ask }}" placeholder="e.g. Message for the card"></label>
  <label class="field"><span>Picture (optional)</span><input type="file" name="photo" accept="image/jpeg,image/png,image/webp,image/avif,image/heic,image/heif"></label>
  @if (isset($stockItems))
  <label class="field"><span>Comes out of stock <small>(optional)</small></span><select name="stock_item_id"><option value="">Not linked</option>@foreach ($stockItems as $si)<option value="{{ $si->id }}" @selected($x->stock_item_id === $si->id)>{{ $si->name }}</option>@endforeach</select></label>
  <label class="field"><span>Stock used by one <small>(blank: one as sold on the till)</small></span><input type="number" step="0.001" min="0.001" name="stock_qty" value="{{ $x->stock_qty }}"></label>
  @endif
</div>
@if ($x->photo)<label style="display:flex;gap:10px;align-items:center;margin-bottom:10px;font-size:13px"><img src="{{ asset('storage/' . $x->photo) }}" alt="" style="width:90px;height:60px;object-fit:cover;border-radius:8px"><input type="checkbox" name="remove_photo" value="1"> Remove picture</label>@endif
<label class="switch" style="margin-bottom:10px"><input type="checkbox" name="active" value="1" @checked($x->active ?? true)> Offer it</label>
