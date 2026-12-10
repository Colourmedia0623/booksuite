<div class="faq">
  @foreach ($faqs as [$q, $a])
    <details><summary>{{ $q }}</summary><div>{{ $a }}</div></details>
  @endforeach
</div>
