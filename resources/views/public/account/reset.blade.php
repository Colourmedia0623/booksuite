@extends('public.account.layout', ['title' => 'Choose a new password'])
@section('acc')
<section class="acc-card acc-narrow">
  <h1>{{ __('Choose a new password') }}</h1>
  <p class="acc-muted">{{ __('For :v1.', ['v1' => ($g->email)]) }}</p>
  <form method="post">@csrf
    <label class="acc-f"><span>{{ __('New password') }} <small>{{ __('(8 or more characters, with letters and numbers)') }}</small></span><input type="password" name="password" required autocomplete="new-password"></label>
    <label class="acc-f"><span>{{ __('Type it again') }}</span><input type="password" name="password_confirmation" required autocomplete="new-password"></label>
    <button class="acc-btn">{{ __('Save and sign in') }}</button>
  </form>
</section>
@endsection
