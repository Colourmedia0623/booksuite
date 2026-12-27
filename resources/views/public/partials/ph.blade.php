@php $phUrl = \App\Support\SiteImages::url($key); $phDef = \App\Support\SiteImages::SLOTS[$key] ?? ['', '', '']; @endphp
<figure class="ph {{ $class ?? '' }}" style="aspect-ratio: {{ $ratio ?? '4 / 3' }}">
  @if ($phUrl)<img src="{{ $phUrl }}" alt="{{ $alt ?? '' }}" loading="{{ ($eager ?? false) ? 'eager' : 'lazy' }}">
  @else<figcaption><b>{{ __('Photo: :v1', ['v1' => ($phDef[1])]) }}</b><span>{{ __(':v1px · add in Admin → Website images (:v2)', ['v1' => ($phDef[2]), 'v2' => ($key)]) }}</span></figcaption>@endif
</figure>
