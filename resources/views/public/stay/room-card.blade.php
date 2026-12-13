{{-- One room's details for guests: $u (StayUnit). --}}
@php $pics = $u->photoUrls(); @endphp
@if ($pics)<img src="{{ $pics[0] }}" alt="{{ $u->name }}" loading="lazy">@else<span class="noimg" aria-hidden="true"></span>@endif
<span>
  <b>{{ $u->name }}</b>
  <small class="muted">Sleeps {{ $u->sleepsUpTo() }}{{ $u->bedsText() ? ' · ' . $u->bedsText() : '' }}</small>
  @if ($u->description)<p>{{ $u->description }}</p>@endif
  @if ($u->features)<ul class="roomfeat">@foreach ($u->features as $f)<li>{{ $f }}</li>@endforeach</ul>@endif
  <span class="roombadges">@foreach ($u->badges() as $bd)<span class="{{ $bd === 'No dogs' ? 'no' : '' }}">{{ $bd }}</span>@endforeach</span>
  @if (count($pics) > 1)<span class="more">@foreach (array_slice($pics, 1) as $p)<img src="{{ $p }}" alt="{{ $u->name }}" loading="lazy">@endforeach</span>@endif
</span>
