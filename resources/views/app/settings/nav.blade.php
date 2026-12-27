<nav class="snav">
  @php $r = $restaurant; $is = fn ($p) => request()->routeIs($p) ? 'on' : ''; @endphp
  <a class="{{ $is('app.settings') }}" href="{{ route('app.settings', $r) }}">{{ $r->takesTables() ? 'Restaurant' : 'Business' }}</a>
  <a class="{{ $is('app.settings.rules') }}" href="{{ route('app.settings.rules', $r) }}">Booking rules</a>
  <a class="{{ $is('app.settings.hours') }}" href="{{ route('app.settings.hours', $r) }}">Hours &amp; closures</a>
  <a class="{{ $is('app.settings.deposits') }}" href="{{ route('app.settings.deposits', $r) }}">Deposits</a>
  <a class="{{ $is('app.settings.tax') }}" href="{{ route('app.settings.tax', $r) }}">Tax &amp; VAT</a>
  <a class="{{ $is('app.settings.widget') }}" href="{{ route('app.settings.widget', $r) }}">Website widget</a>
  @if ($r->allows('ordering'))<a class="{{ $is('app.settings.takeaway') }}" href="{{ route('app.settings.takeaway', $r) }}">Takeaway</a>@endif
  <a class="{{ $is('app.settings.legal') }}" href="{{ route('app.settings.legal', $r) }}">Policies &amp; info</a>
  <a class="{{ $is('app.settings.google') }}" href="{{ route('app.settings.google', $r) }}">Google</a>
  <a class="{{ $is('app.team') }}" href="{{ route('app.team', $r) }}">Team</a>
  <a class="{{ $is('app.settings.migrate*') }}" href="{{ route('app.settings.migrate', $r) }}">Move to BookSuite</a>
</nav>
