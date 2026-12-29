{{--
  One package on its own page (Packages module): the picture, what's included and the details, then a calendar of the
  days it can start with the price a person, and the rooms free from the day chosen, each with "Book".
  Used on BookSuite's package page and on the venue's website.
  Needs: $pk, $calUrl, $roomsUrl, $addUrl, $backUrl, $giftUrl (or null).
--}}
@php
  $pdMin = max(1, (int) $pk->min_nights);
  $pdIcon = [
    'night' => '<path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5z"/>',
    'meal' => '<path d="M7 3v8M5 3v5a2 2 0 0 0 4 0V3M7 11v10M17 3c-2 1.5-3 4-3 7h3v11"/>',
    'spa' => '<path d="M12 20c-4 0-8-3-8-7 3 0 6 1.5 8 4 2-2.5 5-4 8-4 0 4-4 7-8 7z"/><path d="M12 17c-2-2-3-5-2-9 1 1 2 1.5 2 1.5s1-.5 2-1.5c1 4 0 7-2 9z"/>',
    'drink' => '<path d="M8 3h8l-1 7a3 3 0 0 1-6 0zM12 13v7M8.5 21h7"/>',
    'leisure' => '<path d="M3 16c2 0 2-1.5 4.5-1.5S9.5 16 12 16s2.5-1.5 4.5-1.5S19 16 21 16M3 20c2 0 2-1.5 4.5-1.5S9.5 20 12 20s2.5-1.5 4.5-1.5S19 20 21 20"/><circle cx="12" cy="8" r="3"/>',
    'tick' => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
  ];
  $pdSvg = fn ($k) => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($pdIcon[$k] ?? $pdIcon['tick']) . '</svg>';
  $pdFrom = $pk->fromPence();
  $pdMoney = fn ($p) => preg_replace('/\.00$/', '', \App\Models\Booking::money((int) $p));
@endphp
<div class="pd">
  <p class="pd-back"><a href="{{ $backUrl }}">← {{ __('All packages') }}</a></p>
  <div class="pd-cols">
    <div class="pd-info">
      @if ($pk->badge && isset(\App\Models\StayPackage::BADGES[$pk->badge]))<span class="pd-badge pk-b-{{ $pk->badge }}">{{ __(\App\Models\StayPackage::BADGES[$pk->badge]) }}</span>@endif
      @if ($pk->photo)<img class="pd-img" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($pk->photo) }}" alt="">@endif
      <h2 class="pd-h">{{ $pk->name }}</h2>
      <div class="pk-chips">@foreach ($pk->chips() as [$ic, $txt])<span>{!! $pdSvg($ic) !!}{{ $txt }}</span>@endforeach</div>
      @if ($pk->description)<p class="pd-desc">{{ $pk->description }}</p>@endif
      <p class="pk-lbl">{{ __('What’s included') }}</p>
      <ul class="pk-list">@foreach ($pk->included() as [$ic, $txt])<li>{!! $pdSvg($ic) !!}<span>{{ $txt }}</span></li>@endforeach</ul>
      <div class="pd-small">
        @if ($pk->discount > 0)<p>{{ __('You save :v1% on the room and everything in the package.', ['v1' => rtrim(rtrim(number_format($pk->discount, 1), '0'), '.')]) }}</p>@endif
        @if ($pdMin > 1)<p>{{ __('Stays of :v1 nights or more.', ['v1' => $pdMin]) }}</p>@endif
        @if ($pk->stay_from || $pk->stay_to)<p>{{ __('For stays') }} {{ $pk->stay_from ? __('from :v1', ['v1' => $pk->stay_from->translatedFormat('j M Y')]) : '' }} {{ $pk->stay_to ? __('until :v1', ['v1' => $pk->stay_to->translatedFormat('j M Y')]) : '' }}</p>@endif
        @if ($pk->terms)<p>{{ $pk->terms }}</p>@endif
        @if ($pk->nonrefundable)<p>{{ __('Non-refundable: paid in full when you book.') }}</p>@endif
      </div>
      @if ($giftUrl)<p><a class="pk-gift" href="{{ $giftUrl }}">{{ __('Buy as a gift voucher') }}</a></p>@endif
    </div>

    @include('partials.package-booker', ['pk' => $pk, 'calUrl' => $calUrl, 'roomsUrl' => $roomsUrl, 'addUrl' => $addUrl])
    </div>
  </div>
</div>
<style>
.pd { --pk-accent: var(--accent, var(--brand, #1f5f5b)); --pk-on: var(--on-accent, var(--brand-ink, #fff)); --pk-ink: var(--ink, var(--w-text, #2b2f27)); --pk-muted: var(--muted, var(--w-muted, #6f7468)); --pk-line: var(--line, #e6e1d9); color: var(--pk-ink); }
.pd-back { margin: 0 0 14px; } .pd-back a { color: inherit; }
.pd-cols { display: grid; grid-template-columns: minmax(0, 1.15fr) minmax(320px, .85fr); gap: 32px; align-items: start; }
.pd-info { display: grid; gap: 12px; }
.pd-badge { justify-self: start; font-size: 12px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; padding: 6px 12px; border-radius: 6px; }
.pd-img { width: 100%; aspect-ratio: 16 / 9; object-fit: cover; border-radius: min(var(--r, 14px), 16px); display: block; }
.pd-h { margin: 4px 0 0; font-size: 32px; line-height: 1.15; font-weight: 500; }
.pd-desc { margin: 0; font-size: 16.5px; line-height: 1.55; }
.pd-small p { margin: 6px 0 0; color: var(--pk-muted); font-size: 14.5px; }
@media (max-width: 860px) { .pd-cols { grid-template-columns: 1fr; }  }
</style>

