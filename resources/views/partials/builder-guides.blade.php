{{-- Step-by-step guides for adding BookSuite to WordPress, Wix, Squarespace, GoDaddy and Shopify. Needs $slug (the venue's code, or null on the public site). --}}
@php
  $bsApp = rtrim(config('booksuite.app_url'), '/');
  $bsVenue = $slug ?: 'your-venue';
  $bsCode = '<div data-booksuite="' . $bsVenue . '"></div>' . "\n" . '<script src="' . $bsApp . '/widget.js" async></script>';
  $bsLink = $bsApp . '/r/' . $bsVenue;
  $bsZip = rtrim(config('booksuite.site_url'), '/') . '/downloads/booksuite-wordpress.zip';
@endphp
<div class="bg-guides">
  <details class="bg-g" open>
    <summary><span class="bg-ic" style="background:#21759b">W</span><span><b>WordPress</b><small>{{ __('Plugin with a block and a shortcode') }}</small></span></summary>
    <ol>
      <li><a href="{{ $bsZip }}" download>{{ __('Download the BookSuite plugin') }}</a> {{ __('(a .zip file).') }}</li>
      <li>{{ __('In WordPress, go to Plugins › Add New Plugin › Upload Plugin, choose the file, then Install Now and Activate.') }}</li>
      <li>{{ __('Go to Settings › BookSuite and enter your venue code:') }} <code>{{ $bsVenue }}</code></li>
      <li>{{ __('Edit a page and add the “BookSuite booking” block, or type') }} <code>[booksuite]</code> {{ __('where the form should go. For a pop-up button, use') }} <code>[booksuite show="button"]</code>.</li>
    </ol>
    <p class="bg-note">{{ __('The plugin also works on GoDaddy’s Managed WordPress and other WordPress hosts.') }}</p>
  </details>
  <details class="bg-g">
    <summary><span class="bg-ic" style="background:#0c6efc">Wix</span><span><b>Wix</b><small>{{ __('Embed code') }}</small></span></summary>
    <ol>
      <li>{{ __('In the Wix Editor, open the page and click Add Elements (+) › Embed Code › Embed HTML.') }}</li>
      <li>{{ __('Click Enter Code, choose Code, paste the code below and click Update.') }}</li>
      <li>{{ __('Wix shows embedded code in a box of a fixed size, so drag the box’s bottom edge until it’s about 700 pixels tall and the whole form shows.') }}</li>
      <li>{{ __('Publish your site.') }}</li>
    </ol>
    <div class="code">{{ $bsCode }}</div>
    <p class="bg-note">{{ __('For a “Book a table” button, add a Wix button and link it to your booking page:') }} <code>{{ $bsLink }}</code></p>
  </details>
  <details class="bg-g">
    <summary><span class="bg-ic" style="background:#111">S</span><span><b>Squarespace</b><small>{{ __('Code block') }}</small></span></summary>
    <ol>
      <li>{{ __('Edit the page, click where the form should go and choose Add Block › Code.') }}</li>
      <li>{{ __('Paste the code below, leave “Display source” off and save.') }}</li>
      <li>{{ __('Save the page. The form shows on your live site; the editor may show a placeholder instead.') }}</li>
    </ol>
    <div class="code">{{ $bsCode }}</div>
    <p class="bg-note">{{ __('Code blocks that run scripts need a Squarespace plan that includes custom code. On other plans, add a Button block that links to your booking page:') }} <code>{{ $bsLink }}</code></p>
  </details>
  <details class="bg-g">
    <summary><span class="bg-ic" style="background:#1bdbdb;color:#111">G</span><span><b>GoDaddy</b><small>{{ __('Website Builder HTML section') }}</small></span></summary>
    <ol>
      <li>{{ __('In GoDaddy Website Builder, click Edit Website, then Add Section where the form should go.') }}</li>
      <li>{{ __('Search for HTML, add the HTML section and paste the code below into Custom Code.') }}</li>
      <li>{{ __('Click Done, check the preview and publish.') }}</li>
    </ol>
    <div class="code">{{ $bsCode }}</div>
    <p class="bg-note">{{ __('If the form looks cut off, use a button instead and link it to your booking page:') }} <code>{{ $bsLink }}</code>. {{ __('On GoDaddy Managed WordPress, use the WordPress plugin.') }}</p>
  </details>
  <details class="bg-g">
    <summary><span class="bg-ic" style="background:#5e8e3e">Sh</span><span><b>Shopify</b><small>{{ __('Custom Liquid section') }}</small></span></summary>
    <ol>
      <li>{{ __('In Shopify, go to Online Store › Themes and click Customize on your live theme.') }}</li>
      <li>{{ __('Open the page the form should go on from the menu at the top (for a new page, first add it under Online Store › Pages, choosing a page template).') }}</li>
      <li>{{ __('Click Add section › Custom Liquid, paste the code below into the Liquid code box, then drag the section to where the form should go.') }}</li>
      <li>{{ __('Click Save. The form shows in the preview and on your live shop.') }}</li>
    </ol>
    <div class="code">{{ $bsCode }}</div>
    <p class="bg-note">{{ __('Custom Liquid sections come with Online Store 2.0 themes, including Dawn and the other free Shopify themes. On an older theme, add a button or a menu link to your booking page instead:') }} <code>{{ $bsLink }}</code></p>
  </details>
</div>
<div class="bg-tip">
  <p><b>{{ __('Across a section of your page') }}</b> {{ __('Want the booking form in one row, with no header or footer, so it fits a section of your page? Add data-booksuite-layout="inline":') }}</p>
  <pre><code>{{ '<div data-booksuite="' . $bsVenue . '" data-booksuite-layout="inline"></div>' }}</code></pre>
  <p>{{ __('Rooms in one row (arriving, nights and guests):') }}</p>
  <pre><code>{{ '<div data-booksuite-stay="' . $bsVenue . '" data-booksuite-layout="inline"></div>' }}</code></pre>
  <p>{{ __('Order online, on the page (dishes, basket and checkout):') }}</p>
  <pre><code>{{ '<div data-booksuite-order="' . $bsVenue . '" data-booksuite-layout="inline"></div>' }}</code></pre>
  <p>{{ __('Gift vouchers, on the page:') }}</p>
  <pre><code>{{ '<div data-booksuite-vouchers="' . $bsVenue . '"></div>' }}</code></pre>
  <p class="muted">{{ __('Each needs the same widget.js line as above, once per page.') }}</p>
</div>
@once
<style>
.bg-tip { margin-top: 14px; border: 1px dashed #d9d3c8; border-radius: 14px; padding: 14px 16px; font-size: 14.5px; }
.bg-tip pre { background: #f5f2ec; border-radius: 10px; padding: 10px 12px; overflow-x: auto; font-size: 13px; margin: 6px 0 10px; }
.bg-guides { display: grid; gap: 10px; }
.bg-g { border: 1px solid #e4e0d7; border-radius: 14px; background: #fff; }
.bg-g summary { list-style: none; display: flex; align-items: center; gap: 12px; padding: 12px 14px; cursor: pointer; }
.bg-g summary::-webkit-details-marker { display: none; }
.bg-g summary::after { content: '+'; margin-left: auto; font-size: 20px; color: #7a7f70; }
.bg-g[open] summary::after { content: '–'; }
.bg-g summary b, .bg-g summary small { display: block; }
.bg-g summary small { color: #6b6f62; font-size: 13px; }
.bg-ic { width: 38px; height: 38px; border-radius: 10px; color: #fff; font-weight: 800; font-size: 13px; display: grid; place-items: center; flex-shrink: 0; }
.bg-g ol { margin: 0 14px 10px 34px; padding: 0; line-height: 1.55; }
.bg-g ol li { margin-bottom: 4px; }
.bg-g .code { margin: 0 14px 10px; white-space: pre-wrap; word-break: break-all; }
.bg-note { margin: 0 14px 14px; font-size: 13.5px; color: #6b6f62; }
.bg-g code { font-size: 12.5px; background: #f3f1ec; padding: 1px 5px; border-radius: 5px; word-break: break-all; }
</style>
@endonce
