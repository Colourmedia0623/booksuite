@extends('layouts.bare')
@section('content')
<div class="auth">
  <div class="auth-art">
    <a class="brand" href="{{ config('booksuite.site_url') }}" style="color:#fff">@include('partials.logo') {{ __('BookSuite') }}</a>
    <div>
      <h2>@yield('art', 'Every booking, order and guest, in one place.')</h2>
      <p style="font-size:17px;opacity:.9;max-width:440px">{{ __('Tables, rooms, takeaway, shop, spa, golf, events and memberships, in one simple system built for independent hospitality.') }}</p>
    </div>
    <div style="display:flex;flex-wrap:wrap;gap:10px 26px;font-weight:700;position:relative;z-index:1"><span>{{ __('✓ No booking fees') }}</span><span>{{ __('✓ Set up in minutes') }}</span><span>{{ __('✓ Works on any tablet, Mac or PC') }}</span><span>{{ __('✓ UK support') }}</span></div>
  </div>
  <div class="auth-form"><div class="box">@yield('form')
    @php $authLangs = \App\Http\Middleware\GuestLanguage::allowed(request()); @endphp
    @if (count($authLangs) > 1)<nav class="auth-langs" aria-label="{{ __('Language') }}">@foreach ($authLangs as $c)<a href="{{ request()->fullUrlWithQuery(['lang' => $c]) }}" lang="{{ \App\Support\Langs::ALL[$c][2] }}" class="{{ app()->getLocale() === $c ? 'on' : '' }}">{{ \App\Support\Langs::ALL[$c][1] }}</a>@endforeach</nav>
    <style>.auth-langs{display:flex;flex-wrap:wrap;gap:6px 12px;margin-top:22px;font-size:13.5px}.auth-langs a{color:var(--muted,#6f7468)}.auth-langs a.on{color:var(--ink,#222);font-weight:700}</style>@endif
  </div></div>
</div>
@endsection
