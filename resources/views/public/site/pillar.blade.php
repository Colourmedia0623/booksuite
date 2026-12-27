{{-- Shared layout for the Guests, Operations and Growth pages. --}}
@php
  $app = config('booksuite.app_url'); $site = config('booksuite.site_url');
  $learn = ['Online bookings' => 'online-bookings', 'Reminders that get replies' => 'reminders', 'Deposits for bigger groups' => 'deposits', 'Waitlist and guest profiles' => 'waitlist',
    'The diary' => 'diary', 'The floor plan' => 'floor-plan', 'The till' => 'till', 'Ordering and stock' => 'self-serve-ordering',
    'Reports' => 'reports', 'Reviews and return visits' => 'reviews-marketing', 'Gift vouchers and events' => 'gift-vouchers'];
@endphp
<section class="x-hero x-hero-sm">
  <div class="x-wrap x-hero-grid">
    <div>
      <p class="x-eyebrow"><span class="x-tag">{{ $P['num'] }}</span> {{ $P['name'] }}</p>
      <h1>{{ $P['title'] }}</h1>
      <p class="x-lead">{{ $P['lead'] }}</p>
      <div class="x-ctas"><a class="btn btn-grad btn-lg" href="{{ $app }}/signup">{{ __('Start free trial') }}</a><a class="btn btn-ghost btn-lg" href="{{ $site }}/contact">{{ __('Book a demo') }}</a><a class="btn btn-ghost btn-lg" href="{{ $site }}/demos">{{ __('Live demos') }}</a></div>
    </div>
    <div class="x-hero-art">
      @include('public.partials.ph', ['key' => $P['hero'], 'ratio' => '7 / 5', 'eager' => true])
      <div class="x-float x-float-a">@include('public.site.mock.' . $P['heroMock'])</div>
    </div>
  </div>
</section>
@include('public.site.demo', ['slug' => ['guests' => 'reminders', 'operations' => 'floor-plan', 'growth' => 'events'][$P['page']] ?? ''])
<nav class="x-jump"><div class="x-wrap">@foreach ($P['rows'] as $row)<a href="#{{ \Illuminate\Support\Str::slug($row[0]) }}">{{ $row[0] }}</a>@endforeach</div></nav>
@foreach ($P['rows'] as $i => $row)
  @php [$title, $text, $points, $mock] = $row; $rowImg = $row[4] ?? null; @endphp
  <section class="x-sec x-row {{ $i % 2 ? 'flip x-tint' : '' }}" id="{{ \Illuminate\Support\Str::slug($title) }}">
    <div class="x-wrap x-pillar-grid">
      <div>
        <h2>{{ $title }}</h2>
        <p class="x-sub">{{ $text }}</p>
        <ul class="x-ticks">@foreach ($points as $pt)<li>{{ $pt }}</li>@endforeach</ul>
        @isset($learn[$title])<a class="btn btn-ghost" href="{{ $site }}/features/{{ $learn[$title] }}">{{ __('Learn more about :v1 →', ['v1' => (\Illuminate\Support\Str::lower(\App\Support\Features::ALL[$learn[$title]]['name']))]) }}</a>@endisset
      </div>
      @if ($rowImg)
        <div class="x-pillar-art">@include('public.partials.ph', ['key' => $rowImg, 'ratio' => '4 / 3'])<div class="x-float x-float-b">@include('public.site.mock.' . $mock)</div></div>
      @else
        <div class="x-row-art">@include('public.site.mock.' . $mock)</div>
      @endif
    </div>
  </section>
@endforeach
<section class="x-sec">
  <div class="x-wrap">
    <h2 class="center">{{ __('Every :v1 feature', ['v1' => (\Illuminate\Support\Str::lower($P['name']))]) }}</h2>
    <div class="x-fcards">
      @foreach (\App\Support\Features::forPillar($P['page']) as $slug => $ff)
        <a class="x-fcard" href="{{ $site }}/features/{{ $slug }}">@include('partials.icon', ['name' => $ff['icon']])<b>{{ $ff['name'] }}</b><span>{{ $ff['card'] }}</span><em>{{ __('Learn more →') }}</em></a>
      @endforeach
    </div>
  </div>
</section>
<section class="x-sec x-tint">
  <div class="x-wrap">
    <h2 class="center">{{ __('Keep exploring') }}</h2>
    <div class="x-next">
      @foreach ([['guests', '01', 'Guests', 'More bookings, fewer no-shows'], ['operations', '02', 'Operations', 'A calmer service, front and back'], ['growth', '03', 'Growth', 'Bring guests back and see what works']] as [$pg, $n, $t, $d])
        @continue($pg === $P['page'])
        <a class="x-next-card" href="{{ $site }}/{{ $pg }}"><span class="x-tag">{{ $n }}</span><b>{{ $t }}</b><span>{{ $d }} →</span></a>
      @endforeach
      <a class="x-next-card" href="{{ $site }}/pricing"><span class="x-tag">£</span><b>{{ __('Pricing') }}</b><span>{{ __('No fee per booking or cover →') }}</span></a>
    </div>
  </div>
</section>
@include('public.site.cta')
