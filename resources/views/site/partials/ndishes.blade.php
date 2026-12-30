{{--
  Dishes from the order menu as cards (round photo, name, a few words, price) with an Add button that puts them
  straight in the basket. "tabs": a tab for each part of the menu. "sides": one row of sides, drinks and puddings.
--}}
@php
  $dMenus = app(\App\Services\Orders::class)->menus($r, true);
  $dSecs = $dMenus->flatMap(fn ($m) => $m->sections)->filter(fn ($x) => $x->items->isNotEmpty())->values();
  $dSideRe = '/side|extra|drink|dessert|pudding|sweet|dip|shake/i';
  $dStyle = $style ?? 'tabs';
  $dCount = (int) ($count ?? 6);
  $dPick = fn ($items) => $items->filter(fn ($i) => $i->available)->sortBy(fn ($i) => $i->photo ? 0 : 1)->take($dCount)->values();
  if ($dStyle === 'sides') {
      $dRow = $dPick($dSecs->filter(fn ($x) => preg_match($dSideRe, $x->name))->flatMap(fn ($x) => $x->items->take(2)));
  } else {
      $dTabs = $dSecs->reject(fn ($x) => preg_match($dSideRe, $x->name))->take(4)->values();
      if ($dTabs->isEmpty()) { $dTabs = $dSecs->take(4)->values(); }
  }
  $dOrder = $bookingUrl('order');
  $dSym = preg_replace('/[0-9.,\s]/u', '', \App\Models\Booking::money(100)) ?: '£';
  $dCard = function ($it) use ($r, $dOrder) {
      $json = json_encode(['id' => $it->id, 'name' => $it->name, 'price' => (int) $it->price_pence, 'options' => array_values((array) ($it->options ?? []))]);
      return view('site.partials.ndish', ['it' => $it, 'r' => $r, 'json' => $json, 'canAdd' => (bool) $dOrder])->render();
  };
@endphp
<div class="dsh" @if ($dOrder) data-norder data-key="bs-site-cart-{{ $r->id }}" data-go="{{ $dOrder }}?checkout=1" data-sym="{{ $dSym }}" @endif>
  @if ($dStyle === 'sides')
    @if ($dRow->isNotEmpty())<div class="dsh-grid">@foreach ($dRow as $it){!! $dCard($it) !!}@endforeach</div>@endif
  @elseif ($dTabs->isNotEmpty())
    <div class="tabs dsh-tabs" data-tabs>
      @if ($dTabs->count() > 1)<div class="tabs-list" role="tablist">@foreach ($dTabs as $ti => $x)<button type="button" role="tab" @class(['on' => ! $ti]) aria-selected="{{ $ti ? 'false' : 'true' }}">{{ $x->name }}</button>@endforeach</div>@endif
      <div>@foreach ($dTabs as $ti => $x)<div @class(['tab', 'on' => ! $ti]) role="tabpanel"><div class="dsh-grid">@foreach ($dPick($x->items) as $it){!! $dCard($it) !!}@endforeach</div></div>@endforeach</div>
    </div>
  @endif
</div>
@if ($dOrder)@include('site.partials.norderjs')@endif
