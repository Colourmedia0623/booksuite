{{-- One of the couple's suppliers: add or edit. Needs $r, $f, $su. --}}
@php $num = fn ($p) => $p ? number_format($p / 100, 2, '.', '') : ''; @endphp
<form method="post" action="{{ route('public.proposal.planner', [$r, $f->token]) }}" class="pt-supform">@csrf<input type="hidden" name="do" value="supplier"><input type="hidden" name="id" value="{{ $su['id'] }}"><input type="hidden" name="back" value="{{ $back ?? 'suppliers' }}">
  <label class="field"><span>Category</span><select name="cat">@foreach (\App\Support\WeddingPlan::CATEGORIES as $k => $l)@if (isset($only) ? in_array($k, $only, true) : $k !== 'venue')<option value="{{ $k }}" @selected($su['cat'] === $k)>{{ $l }}</option>@endif @endforeach</select></label>
  <label class="field"><span>Supplier or description</span><input name="name" value="{{ $su['name'] }}" required maxlength="100"></label>
  <label class="field"><span>Status</span><select name="status">@foreach (\App\Support\WeddingPlan::STATUSES as $k => $l)<option value="{{ $k }}" @selected($su['status'] === $k)>{{ $l }}</option>@endforeach</select></label>
  <label class="field"><span>Contact</span><input name="contact" value="{{ $su['contact'] }}" maxlength="190" placeholder="Phone or email"></label>
  <label class="field"><span>Cost</span><input name="cost" inputmode="decimal" value="{{ $num($su['cost']) }}"></label>
  <label class="field"><span>Paid so far</span><input name="paid" inputmode="decimal" value="{{ $num($su['paid']) }}"></label>
  <label class="field pt-wide"><span>Notes</span><input name="notes" value="{{ $su['notes'] }}" maxlength="300"></label>
  <button class="btn pt-btn">{{ $su['id'] ? 'Save' : 'Add' }}</button>
</form>
