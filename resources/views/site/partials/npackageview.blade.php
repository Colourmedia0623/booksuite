{{-- One package on the website's own page (Packages module): what's included, then its calendar and rooms. --}}
@php $pvPkg = $r->allows('packages') ? $r->stayPackages()->where('active', true)->find((int) request('pkg')) : null; @endphp
@if (! $pvPkg)
  <p class="mform-ok">{{ __('That package isn’t available now.') }} <a href="{{ $bookingUrl('packages') ?? '#' }}">{{ __('See the packages') }}</a></p>
@else
  @error('rooms')<p class="mform-err" role="alert">{{ $message }}</p>@enderror
  @include('partials.package-detail', ['pk' => $pvPkg, 'backUrl' => $bookingUrl('packages') ?? '#',
    'calUrl' => $bsUrl(route('public.packages.calendar', [$r, $pvPkg])), 'roomsUrl' => $bsUrl(route('public.packages.rooms', [$r, $pvPkg])), 'addUrl' => $bookingUrl('stay') ?? '#',
    'giftUrl' => $pvPkg->gift && $r->showsVouchers() ? $bookingUrl('vouchers') : null])
@endif
