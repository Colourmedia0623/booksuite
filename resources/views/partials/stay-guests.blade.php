{{--
  At checkout, for a room booked with a package whose guests choose treatments: each guest's name (the main guest's
  is the room's name box) and their treatment choice. Needs: $i (the room), $rcPk (package), $rcCh (choices), $g (guests).
--}}
@if ($rcCh->isNotEmpty())
  @for ($gi = 0; $gi < $g; $gi++)
    <div class="rc-guest">
      @if ($gi > 0)<label class="rc-name"><span>{{ __('Guest :v1', ['v1' => $gi + 1]) }}</span><input name="guests[{{ $i }}][{{ $gi }}][name]" maxlength="80" value="{{ old('guests.' . $i . '.' . $gi . '.name') }}" placeholder="{{ __('Their name') }}"></label>@endif
      <span class="rc-tlbl">{{ $rcPk->treatments_each === 1 ? __('Choose a treatment') : __('Choose :v1 treatments', ['v1' => $rcPk->treatments_each]) }}@if ($gi === 0) <small>{{ __('(main guest)') }}</small>@endif</span>
      @if ($rcPk->treatments_each === 1)
        <div class="rc-treats">@foreach ($rcCh as $sv)<label><input type="radio" name="guests[{{ $i }}][{{ $gi }}][treat][]" value="{{ $sv->id }}" required @checked(in_array($sv->id, (array) old('guests.' . $i . '.' . $gi . '.treat', [])))> <em>{{ $sv->duration_min }} min</em> {{ $sv->name }}</label>@endforeach</div>
      @else
        <div class="rc-treats">@for ($ti = 0; $ti < $rcPk->treatments_each; $ti++)<select name="guests[{{ $i }}][{{ $gi }}][treat][]" required><option value="">{{ __('Treatment :v1', ['v1' => $ti + 1]) }}</option>@foreach ($rcCh as $sv)<option value="{{ $sv->id }}" @selected((int) old('guests.' . $i . '.' . $gi . '.treat.' . $ti) === $sv->id)>{{ $sv->name }} ({{ $sv->duration_min }} min)</option>@endforeach</select>@endfor</div>
      @endif
    </div>
  @endfor
  <p class="nstep-small" style="margin:0">{{ __('Treatments are booked for a time during your stay; we’ll confirm it with you.') }}</p>
@endif
@once
<style>
.rc-guest { display: grid; gap: 6px; margin-top: 10px; padding-top: 10px; border-top: 1px dashed var(--line, #e6e1d9); }
.rc-guest .rc-name { display: grid; gap: 4px; } .rc-guest .rc-name input { padding: 10px 12px; border: 1px solid var(--line, #e6e1d9); border-radius: 10px; font: inherit; }
.rc-tlbl { font-size: 14px; font-weight: 600; } .rc-tlbl small { font-weight: 400; opacity: .7; }
.rc-treats { display: grid; gap: 6px; }
.rc-treats label { display: flex !important; flex-direction: row; justify-content: flex-start; gap: 10px; align-items: center; font-size: 14.5px; margin: 0; }
.rc-treats input[type=radio] { width: 18px; height: 18px; min-height: 0; padding: 0; margin: 0; flex: none; }
.rc-treats em { white-space: nowrap; font-style: normal; font-size: 12px; padding: 2px 8px; border-radius: 999px; background: #fff; border: 1px solid var(--line, #e6e1d9); }
.rc-treats select { padding: 9px 10px; border: 1px solid var(--line, #e6e1d9); border-radius: 10px; font: inherit; background: #fff; }
</style>
@endonce
