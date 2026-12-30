{{--
  Destinations: a pill for each area; the chosen one shows its photo (with "All of <area>"), a few words, and its
  towns, each opening the places page for there. Used in a Destinations section and in the menu's drop-down.
--}}
@php $dStay = $bookingUrl('stay'); @endphp
<div class="dst" data-dst>
  <div class="dst-tabs" role="tablist">@foreach ($dest as $di => $d)<a href="{{ $dStay }}?{{ http_build_query(['area' => $d['area']]) }}" role="tab" aria-selected="{{ $di ? 'false' : 'true' }}" @class(['on' => ! $di]) data-dt="{{ $destId }}-{{ $di }}" title="{{ __('All places in :v1', ['v1' => $d['area']]) }}">{{ $d['area'] }}</a>@endforeach</div>
  @foreach ($dest as $di => $d)
    <div class="dst-panel" id="{{ $destId }}-{{ $di }}" role="tabpanel" @if ($di) hidden @endif>
      <a class="dst-pic" href="{{ $dStay }}?{{ http_build_query(['area' => $d['area']]) }}">@if ($d['photo'])<img src="{{ \App\Support\SiteBuilder::photoUrl($d['photo']) }}" alt="" loading="lazy">@endif<span><b>{{ __('All of :v1', ['v1' => $d['area']]) }}</b><em>{{ trans_choice(':n place to stay|:n places to stay', $d['count'], ['n' => $d['count']]) }}</em></span></a>
      <div class="dst-text"><h3>{{ $d['area'] }}</h3>@if ($d['text'] !== '')<p>{{ $d['text'] }}</p>@endif</div>
      <ul class="dst-towns">@foreach ($d['towns'] as $town => $n)<li><a href="{{ $dStay }}?{{ http_build_query(['area' => $d['area'], 'town' => $town]) }}"><span>{{ $town }} <i>({{ $n }})</i></span><b aria-hidden="true">→</b></a></li>@endforeach</ul>
    </div>
  @endforeach
</div>
@once
<style>
.dst-tabs { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 30px; }
.dst-tabs a { text-decoration: none; display: inline-block; } .dst-tabs a, .dst-tabs button { border: 0; background: var(--surface); color: var(--ink); font: inherit; font-size: 14.5px; padding: 8px 16px; border-radius: 99px; cursor: pointer; }
.dst-tabs a.on, .dst-tabs button.on { background: var(--accent); color: var(--on-accent); }
.dst-panel { display: grid; grid-template-columns: 280px minmax(0, 1fr) minmax(0, 1.4fr); gap: 34px; align-items: start; }
.dst-panel[hidden] { display: none; }
.dst-pic { position: relative; display: block; aspect-ratio: 1; overflow: hidden; background: var(--surface); text-decoration: none; }
.dst-pic img { width: 100%; height: 100%; object-fit: cover; }
.dst-pic span { position: absolute; left: 0; right: 0; bottom: 0; padding: 16px 18px; background: rgba(0,0,0,.45); color: #fff; display: grid; gap: 2px; }
.dst-pic em { font-style: normal; font-size: 13.5px; opacity: .9; }
.dst-text h3 { margin: 4px 0 10px; font-size: 22px; }
.dst-text p { color: var(--muted); line-height: 1.7; margin: 0; }
.dst-towns { list-style: none; margin: 0; padding: 0; display: grid; grid-template-columns: 1fr 1fr; gap: 4px 34px; }
.dst-towns a { display: flex; justify-content: space-between; align-items: center; padding: 9px 0; text-decoration: none; color: var(--ink); font-size: 15px; }
.dst-towns i { font-style: normal; color: var(--muted); font-size: 13px; }
.dst-towns b { color: var(--accent); font-weight: 400; transition: transform .2s; }
.dst-towns a:hover b { transform: translateX(4px); }
@media (max-width: 900px) { .dst-panel { grid-template-columns: 1fr; } .dst-pic { aspect-ratio: 16 / 9; } }
</style>
<script>
document.addEventListener('click', function (e) {
  var b = e.target.closest('[data-dst] [data-dt]'); if (!b) return;
  // A click on the area already showing opens all its places; on another area it first shows that area.
  if (b.classList.contains('on')) { return; }
  e.preventDefault();
  var box = b.closest('[data-dst]');
  box.querySelectorAll('[data-dt]').forEach(function (x) { var on = x === b; x.classList.toggle('on', on); x.setAttribute('aria-selected', on ? 'true' : 'false'); var p = document.getElementById(x.dataset.dt); if (p) p.hidden = !on; });
});
document.addEventListener('mouseover', function (e) {
  if (!matchMedia('(hover: hover)').matches) return;
  var b = e.target.closest('[data-dst] [data-dt]'); if (b && !b.classList.contains('on')) b.click();
});
</script>
@endonce
