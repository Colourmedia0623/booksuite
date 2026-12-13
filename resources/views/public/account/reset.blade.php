@extends('public.account.layout', ['title' => 'Choose a new password'])
@section('acc')
<section class="acc-card acc-narrow">
  <h1>Choose a new password</h1>
  <p class="acc-muted">For {{ $g->email }}.</p>
  <form method="post">@csrf
    <label class="acc-f"><span>New password <small>(8 or more characters, with letters and numbers)</small></span><input type="password" name="password" required autocomplete="new-password"></label>
    <label class="acc-f"><span>Type it again</span><input type="password" name="password_confirmation" required autocomplete="new-password"></label>
    <button class="acc-btn">Save and sign in</button>
  </form>
</section>
@endsection
