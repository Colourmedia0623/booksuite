@php $tg = array_merge($s->pets ? [($s->pets === 1 ? __('Dog') : $s->pets . __(' dogs')) . ($s->pet_names ? ': ' . $s->pet_names : '')] : [], (array) $s->special, $s->dietary ? ['Diet: ' . $s->dietary] : []); @endphp
@if ($tg)<div class="staytags">@foreach ($tg as $x)<span>{{ $x }}</span>@endforeach</div>@endif
