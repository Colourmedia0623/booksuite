{{-- The guest's language, when the venue offers more than one. --}}
@php $lpR = isset($r) && $r instanceof \App\Models\Restaurant && \App\Support\Langs::$venue === $r->id ? $r : null; $lpL = $lpR ? \App\Support\Langs::forVenue($lpR) : []; @endphp
@if (count($lpL) > 1)
  <nav class="lang-pick" aria-label="{{ __('Language') }}">
    <details>
      <summary>@include('partials.icon', ['name' => 'globe']) {{ \App\Support\Langs::ALL[app()->getLocale()][1] ?? 'English' }}</summary>
      <div>@foreach ($lpL as $c)<a href="{{ request()->fullUrlWithQuery(['lang' => $c]) }}" lang="{{ \App\Support\Langs::ALL[$c][2] }}" class="{{ app()->getLocale() === $c ? 'on' : '' }}">{{ \App\Support\Langs::ALL[$c][1] }}</a>@endforeach</div>
    </details>
  </nav>
@endif
