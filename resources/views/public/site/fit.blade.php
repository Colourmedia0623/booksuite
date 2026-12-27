{{-- "How it fits together": one guest's journey for this kind of venue, each step tagged with its module, and what they all share underneath. Needs $x (the sector) and $site. --}}
@php
  $j = \App\Support\SiteModules::journey($x['slug']);
  $mods = \App\Support\SiteModules::modules();
  $tag = fn ($k) => $k === 'marketing'
    ? ['name' => __('Guest marketing'), 'colour' => '#d4848a', 'url' => $site . '/marketing']
    : ['name' => $mods[$k]['name'], 'colour' => $mods[$k]['colour'], 'url' => $site . '/modules/' . $k];
  $icons = [
    '<path d="M4 7h16v13H4z"/><path d="M4 11h16M9 3v6M15 3v6"/>',
    '<path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
    '<path d="M3 7h18v11H3z"/><path d="M3 11h18M7 15h4"/>',
    '<path d="M20 12a8 8 0 1 1-2.3-5.6"/><path d="M20 4v5h-5"/>',
  ];
  $shared = ['<circle cx="9" cy="8" r="3.5"/><path d="M3 20c.6-3.4 3-5.5 6-5.5s5.4 2.1 6 5.5M16 4.5a3.5 3.5 0 0 1 0 7M18 14.8c1.6.8 2.7 2.6 3 5.2"/>', '<path d="M5 3h14v18l-3-2-2 2-2-2-2 2-2-2-3 2z"/><path d="M9 8h6M9 12h6"/>', '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>', '<circle cx="12" cy="12" r="9"/><path d="M12 7v10M9.5 9.5c0-1.4 1.1-2.2 2.5-2.2s2.5.8 2.5 2.1c0 3-5 1.8-5 5 0 1.3 1.1 2.1 2.5 2.1s2.5-.8 2.5-2.2"/>'];
  $used = collect($j['stages'] ?? [])->flatMap(fn ($s) => array_column($s[1], 0))->unique()->values();
@endphp
@if ($j)
<section class="s2-fit" id="how-it-fits">
  <div class="s2-wrap">
    <span class="s2-label" data-rv>{{ __('How it fits together') }}</span>
    <h2 class="s2-display" data-rv>{!! $j['title'] !!}</h2>
    <ol class="s2-fit-stages">
      @foreach ($j['stages'] as $i => [$stage, $items])
        <li class="s2-fit-stage" data-rv style="--d:{{ $i * 90 }}ms">
          <div class="s2-fit-head">
            <span class="s2-fit-ico"><svg viewBox="0 0 24 24" aria-hidden="true">{!! $icons[$i] ?? $icons[0] !!}</svg></span>
            <span class="s2-fit-step">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
          </div>
          <h3 class="s2-display">{{ $stage }}</h3>
          <ul>
            @foreach ($items as [$mk, $text])
              @php $t = $tag($mk); @endphp
              <li style="--c:{{ $t['colour'] }}"><a href="{{ $t['url'] }}">{{ $t['name'] }}</a><span>{{ $text }}</span></li>
            @endforeach
          </ul>
        </li>
      @endforeach
    </ol>
    <div class="s2-fit-core" data-rv>
      <b class="s2-fit-core-t">{{ __('All on one system') }}</b>
      @foreach (\App\Support\SiteModules::shared() as $k => [$h, $d])
        <div><svg viewBox="0 0 24 24" aria-hidden="true">{!! $shared[$k] !!}</svg><span><b>{{ $h }}</b>{{ $d }}</span></div>
      @endforeach
    </div>
    <p class="s2-fit-key" data-rv><span>{{ __('In this picture:') }}</span>
      @foreach ($used as $mk)@php $t = $tag($mk); @endphp<a href="{{ $t['url'] }}" style="--c:{{ $t['colour'] }}">{{ $t['name'] }}</a>@endforeach
    </p>
  </div>
</section>
@endif
