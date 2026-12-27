{{-- Booking links on a business's social pages. A logo shows once its file is in public/site/socials/ under the key's name. --}}
<section class="s2-chan s2-social" style="--c:{{ $colour ?? '#5f6d52' }}">
  <div class="s2-wrap">
    <span class="s2-label" data-rv>{{ __('Your social pages') }}</span>
    <h2 class="s2-display" data-rv>{{ __('Bookings from') }} <em>{{ __('your socials.') }}</em></h2>
    <p class="s2-chan-lead" data-rv>{{ $lead ?? __('Every booking, order and shop page has its own link. Put it in your Instagram and TikTok bio, on your Facebook page’s Book now button, on your Google profile, in your YouTube channel’s links and in WhatsApp replies, and guests book in a couple of taps, with no booking fees.') }}</p>
    <ul class="s2-chan-row" data-rv>@foreach (\App\Support\SiteModules::SOCIALS as [$name, $key, $symbol])@php $logo = \App\Support\SiteModules::channelLogo($key, 'socials'); @endphp<li title="{{ $name }}">@if ($logo)<img src="{{ asset($logo) }}" alt="{{ $symbol ? '' : $name }}" loading="lazy" @class(['s2-sym' => $symbol])>@if ($symbol)<span>{{ $name }}</span>@endif @else<span>{{ $name }}</span>@endif</li>@endforeach</ul>
    <ul class="s2-chan-ticks" data-rv><li>{{ __('A link for every page') }}</li><li>{{ __('Book now buttons and link in bio') }}</li><li>{{ __('Works on any phone') }}</li></ul>
  </div>
</section>
