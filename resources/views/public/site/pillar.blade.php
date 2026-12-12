{{-- Shared layout for the Guests, Operations and Growth pages. --}}
@php $app = config('booksuite.app_url'); $site = config('booksuite.site_url'); @endphp
<section class="x-hero x-hero-sm">
  <div class="x-wrap x-hero-grid">
    <div>
      <p class="x-eyebrow"><span class="x-tag">{{ $P['num'] }}</span> {{ $P['name'] }}</p>
      <h1>{{ $P['title'] }}</h1>
      <p class="x-lead">{{ $P['lead'] }}</p>
      <div class="x-ctas"><a class="btn btn-grad btn-lg" href="{{ $app }}/signup">Start free trial</a><a class="btn btn-ghost btn-lg" href="{{ $site }}/contact">Book a demo</a></div>
    </div>
    <div class="x-hero-art">
      @include('public.partials.ph', ['key' => $P['hero'], 'ratio' => '7 / 5', 'eager' => true])
      <div class="x-float x-float-a">@include('public.site.mock.' . $P['heroMock'])</div>
    </div>
  </div>
</section>
<nav class="x-jump"><div class="x-wrap">@foreach ($P['rows'] as $row)<a href="#{{ \Illuminate\Support\Str::slug($row[0]) }}">{{ $row[0] }}</a>@endforeach</div></nav>
@foreach ($P['rows'] as $i => $row)
  @php [$title, $text, $points, $mock] = $row; $rowImg = $row[4] ?? null; @endphp
  <section class="x-sec x-row {{ $i % 2 ? 'flip x-tint' : '' }}" id="{{ \Illuminate\Support\Str::slug($title) }}">
    <div class="x-wrap x-pillar-grid">
      <div>
        <h2>{{ $title }}</h2>
        <p class="x-sub">{{ $text }}</p>
        <ul class="x-ticks">@foreach ($points as $pt)<li>{{ $pt }}</li>@endforeach</ul>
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
    <h2 class="center">Also in {{ $P['name'] }}</h2>
    <div class="x-tools">@foreach ($P['more'] as [$ic, $t, $d])<div class="x-tool">@include('partials.icon', ['name' => $ic])<b>{{ $t }}</b><span>{{ $d }}</span></div>@endforeach</div>
  </div>
</section>
<section class="x-sec x-tint">
  <div class="x-wrap">
    <h2 class="center">Keep exploring</h2>
    <div class="x-next">
      @foreach ([['guests', '01', 'Guests', 'More bookings, fewer no-shows'], ['operations', '02', 'Operations', 'A calmer service, front and back'], ['growth', '03', 'Growth', 'Bring guests back and see what works']] as [$pg, $n, $t, $d])
        @continue($pg === $P['page'])
        <a class="x-next-card" href="{{ $site }}/{{ $pg }}"><span class="x-tag">{{ $n }}</span><b>{{ $t }}</b><span>{{ $d }} →</span></a>
      @endforeach
      <a class="x-next-card" href="{{ $site }}/pricing"><span class="x-tag">£</span><b>Pricing</b><span>No fee per booking or cover →</span></a>
    </div>
  </div>
</section>
@include('public.site.cta')
