@php $d = fn ($x) => $x?->format('Y-m-d'); @endphp
<div class="grid-2">
  <label class="field"><span>{{ __('Name guests see') }}</span><input name="name" required maxlength="80" value="{{ old('name', $p->name) }}" placeholder="{{ __('e.g. January sale') }}"></label>
  <label class="field"><span>{{ __('Promo code') }} <small>{{ __('(leave blank for an automatic offer)') }}</small></span><input name="code" maxlength="30" value="{{ old('code', $p->code) }}" placeholder="{{ __('e.g. WELCOME10') }}" style="text-transform:uppercase"></label>
  <label class="field"><span>{{ __('Discount') }}</span><select name="kind">@foreach (\App\Models\StayPromo::KINDS as $k => $l)<option value="{{ $k }}" @selected(old('kind', $p->kind) === $k)>{{ $l }}</option>@endforeach</select></label>
  <label class="field"><span>{{ __('Amount') }} <small>{{ __('(15 for 15%, 20 for @cur20 off, 3 for “stay 3, pay 2”)') }}</small></span><input type="number" step="0.01" min="0.01" name="value" required value="{{ old('value', $p->value) }}"></label>
  <label class="field"><span>{{ __('For stays arriving from') }}</span><input type="date" name="stay_from" value="{{ old('stay_from', $d($p->stay_from)) }}"></label>
  <label class="field"><span>{{ __('Until') }}</span><input type="date" name="stay_to" value="{{ old('stay_to', $d($p->stay_to)) }}"></label>
  <label class="field"><span>{{ __('Book by') }} <small>{{ __('(optional)') }}</small></span><input type="date" name="book_until" value="{{ old('book_until', $d($p->book_until)) }}"></label>
  <label class="field"><span>{{ __('Late deal: stays starting within') }} <small>{{ __('(days, optional)') }}</small></span><input type="number" min="1" max="120" name="within_days" value="{{ old('within_days', $p->within_days) }}" placeholder="{{ __('e.g. 42') }}"></label>
  <label class="field"><span>{{ __('Shortest stay (nights)') }}</span><input type="number" min="1" max="60" name="min_nights" value="{{ old('min_nights', $p->min_nights ?: 1) }}"></label>
  <label class="field"><span>{{ __('Can be used') }} <small>{{ __('(times, blank for no limit)') }}</small></span><input type="number" min="1" name="max_uses" value="{{ old('max_uses', $p->max_uses) }}"></label>
</div>
<p style="margin:4px 0 6px;font-weight:700;font-size:13.5px">{{ __('Rooms') }} <small class="muted">{{ __('(none ticked: all rooms)') }}</small></p>
<div class="row" style="gap:12px;flex-wrap:wrap;margin-bottom:10px">@foreach ($types as $t)<label><input type="checkbox" name="type_ids[]" value="{{ $t->id }}" @checked(in_array($t->id, (array) $p->type_ids))> {{ $t->name }}</label>@endforeach</div>
<label class="switch" style="margin-bottom:12px"><input type="checkbox" name="active" value="1" @checked($p->active ?? true)> {{ __('On') }}</label>
