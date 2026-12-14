<form class="sp-search" action="{{ config('booksuite.site_url') }}/support" method="get" role="search" data-spsearch data-rv onsubmit="return false">
  <input type="search" placeholder="Search help articles" aria-label="Search help articles" autocomplete="off" data-spq>
  <button type="submit">Search</button>
  <div class="sp-results" data-spres hidden></div>
  <script type="application/json" data-spindex>@json(\App\Support\SupportArticles::index())</script>
</form>
