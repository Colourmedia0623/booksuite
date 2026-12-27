<label class="field"><span>{{ __('Subject') }}</span><input name="subject" required maxlength="160" value="{{ old('subject', $c->subject) }}"></label>
<label class="field"><span>{{ __('Message') }} <small>{{ __('({name} for their first name, {restaurant} for your name; a blank line starts a new paragraph)') }}</small></span><textarea name="body" rows="7" maxlength="8000" required>{{ old('body', $c->body) }}</textarea></label>
<div class="grid-2">
  <label class="field"><span>{{ __('Button') }} <small>{{ __('(optional)') }}</small></span><input name="button" maxlength="40" value="{{ old('button', $c->button) }}" placeholder="{{ __('e.g. Book a table') }}"></label>
  <label class="field"><span>{{ __('Button goes to') }}</span><input type="url" name="button_url" maxlength="300" value="{{ old('button_url', $c->button_url) }}" placeholder="{{ $restaurant->publicUrl() }}"></label>
</div>
@if ($c->kind !== 'campaign')<input type="hidden" name="name" value="{{ $c->name }}">@endif
