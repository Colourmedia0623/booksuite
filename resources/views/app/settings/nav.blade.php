<nav class="snav">
  @php $r = $restaurant; $is = fn ($p) => request()->routeIs($p) ? 'on' : ''; @endphp
  <a class="{{ $is('app.settings') }}" href="{{ route('app.settings', $r) }}">{{ $r->takesTables() ? __('Restaurant') : __('Business') }}</a>
  <a class="{{ $is('app.settings.rules') }}" href="{{ route('app.settings.rules', $r) }}">{{ __('Booking rules') }}</a>
  <a class="{{ $is('app.settings.hours') }}" href="{{ route('app.settings.hours', $r) }}">{{ __('Hours & closures') }}</a>
  <a class="{{ $is('app.settings.deposits') }}" href="{{ route('app.settings.deposits', $r) }}">{{ __('Deposits') }}</a>
  <a class="{{ $is('app.settings.tax') }}" href="{{ route('app.settings.tax', $r) }}">{{ __('Tax & VAT') }}</a>
  <a class="{{ $is('app.settings.widget') }}" href="{{ route('app.settings.widget', $r) }}">{{ __('Website widget') }}</a>
  @if ($r->allows('ordering'))<a class="{{ $is('app.settings.takeaway') }}" href="{{ route('app.settings.takeaway', $r) }}">{{ __('Takeaway') }}</a>@endif
  <a class="{{ $is('app.settings.legal') }}" href="{{ route('app.settings.legal', $r) }}">{{ __('Policies & info') }}</a>
  <a class="{{ $is('app.settings.google') }}" href="{{ route('app.settings.google', $r) }}">{{ __('Google') }}</a>
  <a class="{{ $is('app.team') }}" href="{{ route('app.team', $r) }}">{{ __('Team') }}</a>
  <a class="{{ $is('app.settings.migrate*') }}" href="{{ route('app.settings.migrate', $r) }}">{{ __('Move to BookSuite') }}</a>
</nav>
