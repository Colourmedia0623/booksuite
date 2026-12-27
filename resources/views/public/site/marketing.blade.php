@extends('layouts.site')
@section('title', __('Guest marketing: email campaigns, automations and reviews · BookSuite'))
@section('description', 'Email campaigns to the right guests, birthday and win-back emails that send themselves, review requests and booking buttons for social and search.')

@php $site = config('booksuite.site_url'); @endphp
@section('content')
@php $heroBg = \App\Support\SiteImages::url('marketing'); @endphp
<section class="s2-phero{{ $heroBg ? ' has-bg' : '' }}" style="--c:#d4848a">
  @if ($heroBg)<img class="s2-phero-bg" src="{{ $heroBg }}" alt="" data-parallax-img>@endif
  <div class="s2-wrap s2-phero-in">
    <div>
      <span class="s2-label" data-rv>{{ __('Guest marketing') }}</span>
      <h1 class="s2-display" data-rv>{{ __('Bring them back.') }} <em>{{ __('Automatically.') }}</em></h1>
      <p class="s2-hero-p" data-rv>{{ __('Every booking, stay, treatment and round adds to one guest list. Use it to send the right email to the right guests, and let the routine ones send themselves.') }}</p>
      <div class="s2-hero-btns" data-rv><a class="s2-pill s2-pill-light" href="{{ $site }}/contact">{{ __('Book a demo') }}</a><a class="s2-pill s2-pill-line" href="{{ $site }}/demos">{{ __('Live demos') }}</a></div>
    </div>
    @include('public.site.pic', ['class' => 's2-phero-pic', 'colour' => '#d4848a', 'mock' => 'marketing', 'photo' => $heroBg ? null : 'marketing', 'alt' => 'Guest marketing', 'eager' => true, 'attrs' => 'data-rv data-float'])
  </div>
</section>
<section class="s2-bens s2-light">
  <div class="s2-wrap">
    <div class="s2-bens-grid s2-bens-3">
      @foreach (\App\Support\SiteModules::marketing() as $i => [$b, $t])<div data-rv><span class="s2-num">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span><h3 class="s2-display">{{ $b }}</h3><p>{{ $t }}</p></div>@endforeach
    </div>
  </div>
</section>
<section class="s2-journey">
  <div class="s2-wrap">
    <span class="s2-label" data-rv>{{ __('Emails that send themselves') }}</span>
    <h2 class="s2-display" data-rv>{{ __('Set it up once,') }} <em>{{ __('keep in touch for good.') }}</em></h2>
    <ol class="s2-steps" data-steps>
      @foreach ([['The morning after', 'Thank you', 'With your review link and a button to book again'], ['A few days after a stay', 'Thanks for staying', 'And an invitation back'], ['A week before', 'Happy birthday', 'With an offer, if you like'], ['After six months away', 'We miss you', 'To guests who haven’t been back']] as [$when, $what, $detail])
        <li style="--c:#d4848a"><i></i><small>{{ $when }}</small><b>{{ $what }}</b><span>{{ $detail }}</span></li>
      @endforeach
    </ol>
  </div>
</section>
@endsection
