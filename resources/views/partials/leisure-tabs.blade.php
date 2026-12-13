{{-- Switch between the diary's areas (spa, golf, tennis…) when there's more than one. --}}
@php $areasOn = \App\Support\Leisure::enabled($restaurant); @endphp
@if (count($areasOn) > 1)
<nav class="tabs desk-tabs" style="margin-bottom:10px">@foreach ($areasOn as $k)<a class="{{ $A['key'] === $k ? 'on' : '' }}" href="{{ route($route, [$restaurant, 'area' => $k]) }}">{{ \App\Support\Leisure::AREAS[$k][0] }}</a>@endforeach</nav>
@endif
