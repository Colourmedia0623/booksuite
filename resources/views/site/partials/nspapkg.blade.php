{{--
  Treatment packages as price cards: the name, the price, how long, then each line of the description as something
  included. "Book now" picks the package and opens the time chooser on the treatments page (or goes there first).
--}}
@php
  $pkList = \App\Support\SiteBuilder::spaPackages($r);
  if ($limit ?? null) { $pkList = $pkList->take((int) $limit); }
  $pkPage = $bookingUrl('spa');
  $pkMins = fn (int $m) => trim((intdiv($m, 60) ? trans_choice(':count hour|:count hours', intdiv($m, 60)) : '') . ($m % 60 ? ' ' . ($m % 60) . ' ' . __('min') : ''));
@endphp
@if ($pkList->isNotEmpty())
<div class="pcards">
  @foreach ($pkList as $pi => $pk)
    @php
      $pkLines = collect(preg_split('/\r?\n/', strip_tags((string) $pk->description)))->map(fn ($l) => trim(ltrim(trim($l), '-•*')))->filter()->values();
      $pkPrice = $pk->price_pence ? \App\Models\Booking::money((int) $pk->price_pence) : __('Free');
    @endphp
    <div @class(['pcard', 'mid' => $pi === 1 && $pkList->count() === 3, 'has-pic' => (bool) $pk->photo])>
      @if ($pk->photo)<img class="pcard-pic" src="{{ \App\Support\SiteBuilder::photoUrl($pk->photo) }}" alt="" loading="lazy">@endif
      <b>{{ $pk->name }}</b><em>{{ $pkPrice }}</em><small class="pcard-time">{{ $pkMins((int) $pk->duration_min) }}</small>
      @if ($pkLines->isNotEmpty())<ul>@foreach ($pkLines as $pl)<li>{{ $pl }}</li>@endforeach</ul>@endif
      @if ($pkPage)<a class="btn" href="{{ $pkPage }}?pick={{ $pk->id }}" data-spago data-spalabel="{{ __('Book now') }}" data-spa="{{ json_encode(['id' => $pk->id, 'name' => $pk->name, 'mins' => (int) $pk->duration_min, 'pence' => (int) $pk->price_pence, 'price' => $pkPrice]) }}">{{ __('Book now') }}</a>@endif
    </div>
  @endforeach
</div>
@endif
