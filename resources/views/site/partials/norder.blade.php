{{--
  Ordering drawn in the website template itself (no frame): the order menu in columns with Add buttons, and a basket
  floating at the bottom of the screen. Dishes with choices (sizes, sides) are chosen in a pop-up here. "View order" opens
  the site's own checkout page (the same template), which sends the order to BookSuite.
--}}
@php
  $noMenus = app(\App\Services\Orders::class)->menus($r, true);
  $noSym = preg_replace('/[0-9.,\s]/u', '', \App\Models\Booking::money(100)) ?: '£';
@endphp
<div data-fm data-norder data-key="bs-site-cart-{{ $r->id }}" data-go="{{ ($bookingUrl('order') ?? '#') . '?checkout=1' }}" data-sym="{{ $noSym }}" @if ($preview) data-preview @endif>
  @if ($noMenus->count() > 1)<div class="fm-tabs" role="tablist">@foreach ($noMenus as $mi => $m)<button type="button" role="tab" @class(['on' => ! $mi]) aria-selected="{{ $mi ? 'false' : 'true' }}">{{ $m->name }}</button>@endforeach</div>@endif
  @forelse ($noMenus as $mi => $m)
    <div class="fm-menu" @if ($mi) hidden @endif>
      @foreach ($m->sections as $sx)
        @continue($sx->items->isEmpty())
        <div class="fm-sec" id="osec-{{ $sx->id }}">
          <h3>{{ $sx->name }}</h3>
          @if ($sx->note)<p class="fm-note">{{ $sx->note }}</p>@endif
          <div class="fm-grid">
            @foreach ($sx->items as $it)
              <article @class(['fm-item', 'no-item', 'soldout' => ! $it->available])>
                <div>
                  <div class="fm-top"><b>{{ $it->name }}</b><em>{{ $it->hasVariants() ? __('from') . ' ' : '' }}{{ $it->shownPrice($r) }}</em></div>
                  @if ($it->dietary)<div class="fm-tags">@foreach ($it->dietary as $dk)<span title="{{ \App\Models\MenuItem::DIETARY[$dk][1] ?? $dk }}">{{ \App\Models\MenuItem::DIETARY[$dk][0] ?? $dk }}</span>@endforeach</div>@endif
                  @if ($it->description)<p>{{ $it->description }}</p>@endif
                  <details class="fm-all"><summary>{{ __('Allergens') }}</summary><span>{{ $it->allergens ? __('Contains') . ' ' . collect($it->allergens)->map(fn ($a) => strtolower(\App\Models\MenuItem::ALLERGENS[$a] ?? $a))->implode(', ') . '.' : __('None of the 14 major allergens listed.') }}</span></details>
                  <div class="no-add">
                    @if ($it->available)
                      @php $hasOpts = ! empty($it->options); @endphp
                      <button type="button" class="btn" data-oadd="{{ json_encode(['id' => $it->id, 'name' => $it->name, 'price' => (int) $it->price_pence, 'options' => array_values((array) ($it->options ?? []))]) }}">{{ $hasOpts ? __('Choose') : __('Add') }}</button><span class="no-q" data-q="{{ $it->id }}" hidden></span>
                    @else<small class="fm-out">{{ __('Sold out today') }}</small>@endif
                  </div>
                </div>
                @if ($it->photoUrl())<img src="{{ $it->photoUrl() }}" alt="" loading="lazy">@endif
              </article>
            @endforeach
          </div>
        </div>
      @endforeach
    </div>
  @empty
    <p class="lead">{{ __('Online ordering is closed just now.') }}</p>
  @endforelse
</div>
@include('site.partials.norderjs')
