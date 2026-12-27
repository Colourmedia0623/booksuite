@switch($b['type'])
  @case('logo')
    @if ($D['logo'])<img class="bp-logo" src="{{ $D['logo'] }}" alt="{{ $r->name }}">@endif
    @break
  @case('name')
    @if ($where === 'head')<h1>{{ $r->name }}</h1>@else<h2 class="bp-name">{{ $r->name }}</h2>@endif
    @break
  @case('address')
    <p class="bp-address">{{ collect([$r->address, $r->town])->filter()->implode(', ') ?: __('Book a table') }}</p>
    @break
  @case('links')
    <div class="bp-links">
      @if ($r->menus()->where('visible', true)->whereHas('sections.items')->exists())<a class="bookcard-menu" href="{{ $r->menuUrl() }}" @if ($embed) target="_blank" rel="noopener" @endif>{{ __('See our menu →') }}</a>@endif
      @if ($r->showsVouchers())<a class="bookcard-menu" href="{{ route('public.vouchers', $r) }}" @if ($embed) target="_blank" rel="noopener" @endif>{{ __('Buy a gift voucher →') }}</a>@endif
    </div>
    @break
  @case('photo')
    @if ($D['photo'] && $where === 'body')<img class="bp-photo" src="{{ $D['photo'] }}" alt="">@endif
    @break
  @case('intro')
  @case('note')
    @if (trim((string) $b['text']) !== '')<p class="bp-intro">{!! nl2br(e($b['text'])) !!}</p>@endif
    @break
  @case('info')
    @if ($r->setting('allergy_statement') || $r->accessList() || $r->setting('access_notes'))
      <details class="infobox"><summary><b>{{ __('Allergies and access') }}</b></summary>
        @if ($r->setting('allergy_statement'))<p style="margin:6px 0">{{ $r->setting('allergy_statement') }}</p>@endif
        @if ($r->accessList())<ul>@foreach ($r->accessList() as $a)<li>{{ $a }}</li>@endforeach</ul>@endif
        @if ($r->setting('access_notes'))<p style="margin:6px 0 0">{{ $r->setting('access_notes') }}</p>@endif
      </details>
    @endif
    @break
@endswitch
