{{-- "What type of business are you?": each type starts with its own modules. Needs nothing; posts "type". --}}
@php $picked = old('type', $type ?? ''); @endphp
<fieldset class="bt-pick">
  <legend>{{ __('What type of business are you?') }}</legend>
  <div class="bt-grid">
    @foreach (\App\Support\BusinessTypes::TYPES as $k => [$name, $hint])
      <label class="bt-opt"><input type="radio" name="type" value="{{ $k }}" required @checked($picked === $k)><span><b>{{ $name }}</b><small>{{ $hint }}</small></span></label>
    @endforeach
  </div>
  <small class="hint">{{ __('You start with what you need. Add anything else later, from tables to the spa.') }}</small>
</fieldset>
@once
<style>
.bt-pick { border: 0; padding: 0; margin: 0 0 16px; min-width: 0; }
.bt-pick legend { font-weight: 650; font-size: 13px; color: var(--ink-2, #333); margin-bottom: 8px; padding: 0; }
.bt-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; margin-bottom: 6px; }
.bt-opt { position: relative; display: block; cursor: pointer; }
.bt-opt input { position: absolute; opacity: 0; inset: 0; }
.bt-opt span { display: block; height: 100%; padding: 10px 12px; border: 1px solid var(--line, #e4e0d6); border-radius: 12px; background: #fff; line-height: 1.3; }
.bt-opt b { display: block; font-size: 14px; }
.bt-opt small { display: block; font-size: 12px; color: var(--muted, #6f7468); margin-top: 2px; }
.bt-opt input:checked + span { border-color: #5f6b50; box-shadow: 0 0 0 2px #5f6b50 inset; background: #f3f5ee; }
.bt-opt input:focus-visible + span { outline: 2px solid #5f6b50; outline-offset: 2px; }
@media (max-width: 420px) { .bt-grid { grid-template-columns: 1fr; } }
</style>
@endonce
