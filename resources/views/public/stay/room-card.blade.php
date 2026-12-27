{{-- One room's details for guests: $u (StayUnit). --}}
@php $pics = $u->photoUrls(); $cover = $pics[0] ?? (($u->type?->photos[0] ?? null) ? \Illuminate\Support\Facades\Storage::disk('public')->url($u->type->photos[0]) : null); @endphp
@if ($cover)<img src="{{ $cover }}" alt="{{ $u->name }}" loading="lazy">@else<span class="noimg" aria-hidden="true"></span>@endif
<span>
  <b>{{ $u->name }}</b>
  <small class="muted">{{ __('Sleeps :v1:v2', ['v1' => ($u->sleepsUpTo()), 'v2' => ($u->bedsText() ? ' · ' . $u->bedsText() : '')]) }}</small>
  @if ($u->description)<p>{{ $u->description }}</p>@endif
  @if ($u->features)<ul class="roomfeat">@foreach ($u->features as $f)<li>{{ $f }}</li>@endforeach</ul>@endif
  <span class="roombadges">@foreach ($u->badges() as $bd)<span class="{{ $bd === 'No dogs' ? 'no' : '' }}">{{ $bd }}</span>@endforeach</span>
  @if (count($pics) > 1)<span class="more">@foreach (array_slice($pics, 1) as $p)<img src="{{ $p }}" alt="{{ $u->name }}" loading="lazy">@endforeach</span>@endif
</span>
