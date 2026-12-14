<div class="sp-still" data-rv>
  <div><b class="s2-display">Still stuck?</b><span>Raise a request and we’ll get back to you by email. {{ \App\Support\SupportArticles::HOURS['standard'] }}.</span></div>
  <a class="s2-pill s2-pill-light" href="{{ config('booksuite.site_url') }}/support/request{{ isset($t['slug']) ? '?topic=' . $t['slug'] : '' }}">Raise a request</a>
</div>
