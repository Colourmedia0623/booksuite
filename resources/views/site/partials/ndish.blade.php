<article class="dsh-card">
  @if ($it->photoUrl())<img src="{{ $it->photoUrl() }}" alt="" loading="lazy">@else<span class="dsh-nopic">{!! \App\Support\SiteBuilder::icon(\App\Support\SiteBuilder::menuIcon($it->name . ' ' . ($it->section->name ?? '')), 56) !!}</span>@endif
  <b>{{ $it->name }}</b>
  @if ($it->dietary)<span class="fm-tags">@foreach ($it->dietary as $dk)<span title="{{ \App\Models\MenuItem::DIETARY[$dk][1] ?? $dk }}">{{ \App\Models\MenuItem::DIETARY[$dk][0] ?? $dk }}</span>@endforeach</span>@endif
  @if ($it->description)<p>{{ \Illuminate\Support\Str::limit($it->description, 90) }}</p>@endif
  <div class="dsh-buy"><em>{{ $it->hasVariants() || ! empty($it->options) ? __('from') . ' ' : '' }}{{ $it->shownPrice($r) }}</em>
    @if ($canAdd)<button type="button" class="btn" data-oadd="{{ $json }}">{{ empty($it->options) ? __('Add') : __('Choose') }}</button>@endif</div>
  @if ($canAdd)<span class="no-q" data-q="{{ $it->id }}" hidden></span>@endif
</article>
