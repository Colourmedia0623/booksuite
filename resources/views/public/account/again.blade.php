@extends('layouts.bare')
@section('title', 'Order again · ' . $r->name)
@section('content')
<div class="bookpage"><div class="bookcard"><div class="bookcard-body">
  <p>{{ __('Putting your order back in the basket…') }}</p>
  @if ($missing)<p class="muted">{{ __('No longer available: :v1.', ['v1' => (implode(', ', $missing))]) }}</p>@endif
  <p><a class="btn btn-primary" href="{{ $to }}{{ str_contains($to, '?') ? '&' : '?' }}basket=1" data-go>{{ __('Go to the basket') }}</a></p>
</div></div></div>
<script>
(function () {
  try { sessionStorage.setItem(@json($key), @json(json_encode($cart))); } catch (e) {}
  @if (! empty($checkout))try { sessionStorage.setItem(@json($key . '-checkout'), @json(json_encode($checkout))); } catch (e) {}@endif
  @if (! $missing) location.replace(@json($to . (str_contains($to, '?') ? '&' : '?') . 'basket=1')); @endif
})();
</script>
@endsection
