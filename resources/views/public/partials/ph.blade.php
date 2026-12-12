@php $phUrl = \App\Support\SiteImages::url($key); $phDef = \App\Support\SiteImages::SLOTS[$key] ?? ['', '', '']; @endphp
<figure class="ph {{ $class ?? '' }}" style="aspect-ratio: {{ $ratio ?? '4 / 3' }}">
  @if ($phUrl)<img src="{{ $phUrl }}" alt="{{ $alt ?? '' }}" loading="{{ ($eager ?? false) ? 'eager' : 'lazy' }}">
  @else<figcaption><b>Photo: {{ $phDef[1] }}</b><span>{{ $phDef[2] }}px · add in Admin → Website images ({{ $key }})</span></figcaption>@endif
</figure>
