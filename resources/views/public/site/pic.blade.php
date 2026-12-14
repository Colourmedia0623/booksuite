@php
  // A coloured panel with the product picture, or, once a photo is added in Admin → Website images, the photo with the product picture over it.
  $picUrl = isset($photo) ? \App\Support\SiteImages::url($photo) : null;
@endphp
<div class="s2-pic {{ $class ?? '' }}{{ $picUrl ? ' has-photo' : '' }}" style="--c:{{ $colour }}" @if (! empty($attrs)) {!! $attrs !!} @endif>
  @if ($picUrl)<img src="{{ $picUrl }}" alt="{{ $alt ?? '' }}" loading="{{ ($eager ?? false) ? 'eager' : 'lazy' }}">@endif
  @if ($mock ?? null)<div class="s2-pic-ui">@include('public.site.ui.' . $mock)</div>@endif
</div>
