@php $r = $restaurant; $isNew = ! $dc->exists; @endphp
<form method="post" action="{{ $isNew ? route('app.products.discounts.store', $r) : route('app.products.discounts.update', [$r, $dc]) }}" style="margin-top:10px">@csrf
  @if ($errors->any() && ($isNew ? ! old('id') : false))<div class="notice notice-warn">{{ $errors->first() }}</div>@endif
  <div class="grid-3">
    <label class="field"><span>{{ __('Code') }}</span><input name="code" value="{{ $isNew ? old('code') : $dc->code }}" required maxlength="30" placeholder="{{ __('e.g. XMAS10') }}" style="text-transform:uppercase;font-family:monospace"></label>
    <label class="field"><span>{{ __('What it gives') }}</span><select name="kind" data-dkind>@foreach (\App\Models\DiscountCode::KINDS as $k => $l)<option value="{{ $k }}" @selected($dc->kind === $k)>{{ $l }}</option>@endforeach</select></label>
    <label class="field" data-dvalue><span>{{ $dc->kind === 'amount' ? __('Amount off (£)') : __('Percent off') }}</span><input type="number" name="value" min="0" max="10000" step="{{ $dc->kind === 'amount' ? '0.01' : '1' }}" value="{{ $dc->kind === 'amount' ? number_format($dc->value / 100, 2, '.', '') : ($dc->value ?: '') }}" placeholder="10"></label>
  </div>
  <div class="grid-3">
    <label class="field"><span>{{ __('Minimum spend (£)') }}</span><input type="number" name="min_spend" min="0" step="0.01" value="{{ $dc->min_spend_pence ? number_format($dc->min_spend_pence / 100, 2, '.', '') : '' }}" placeholder="{{ __('None') }}"></label>
    <label class="field"><span>{{ __('Starts') }}</span><input type="date" name="starts_on" value="{{ $dc->starts_on?->format('Y-m-d') }}"></label>
    <label class="field"><span>{{ __('Ends') }}</span><input type="date" name="ends_on" value="{{ $dc->ends_on?->format('Y-m-d') }}"></label>
  </div>
  <div class="grid-3">
    <label class="field"><span>{{ __('Total uses allowed') }}</span><input type="number" name="max_uses" min="1" value="{{ $dc->max_uses }}" placeholder="{{ __('No limit') }}"></label>
    <label class="field"><span>{{ __('Where it works') }}</span><select name="applies">@foreach (['all' => 'Shops and takeaway', 'shops' => 'Online shops only', 'takeaway' => 'Takeaway only'] as $k => $l)<option value="{{ $k }}" @selected($dc->applies === $k)>{{ $l }}</option>@endforeach</select></label>
    <div class="field"><span>{{ __('Which shops') }} <small>{{ __('(none ticked: all)') }}</small></span>@forelse ($shops as $sh)<label class="check"><input type="checkbox" name="shop_ids[]" value="{{ $sh->id }}" @checked(in_array($sh->id, (array) $dc->shop_ids))> {{ $sh->name }}</label>@empty<small class="muted">{{ __('One shop: every product.') }}</small>@endforelse</div>
  </div>
  <label class="check"><input type="checkbox" name="once_per_customer" value="1" @checked($dc->once_per_customer)> {{ __('Once per customer (by email)') }}</label>
  <label class="field" style="margin-top:8px"><span>{{ __('Note for your team') }} <small>{{ __('(optional)') }}</small></span><input name="note" maxlength="200" value="{{ $dc->note }}" placeholder="{{ __('e.g. Christmas newsletter') }}"></label>
  <label class="switch" style="margin:4px 0 12px"><input type="checkbox" name="active" value="1" @checked($dc->active)> {{ __('Code is on') }}</label>
  <button class="btn btn-primary btn-sm">{{ $isNew ? __('Add code') : __('Save') }}</button>
</form>
