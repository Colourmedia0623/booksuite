{{-- One product in the shop list. --}}
                  <article class="pm-item {{ $it->available ? '' : 'soldout' }}" @unless (! empty($noId)) id="p{{ $it->id }}" @endunless data-pid="{{ $it->id }}" @if ($shop) data-product="{{ json_encode(['id' => $it->id, 'name' => $it->name, 'desc' => $it->description, 'photos' => $it->gallery(), 'inside' => $it->inside(), 'layout' => $it->photo_layout ?: ($sec->photo_layout ?? null) ?: ($shopModel?->photo_layout ?: 'main'), 'price' => ($it->hasVariants() ? 'From ' : '') . $it->shownPrice($r), 'allergens' => ($it->kind === 'hamper' || $it->isFillHamper()) ? 'Depends on what you put in it: each thing lists its own allergens.' : ($it->allergens ? 'Contains ' . collect($it->allergens)->map(fn ($a) => strtolower(\App\Models\MenuItem::ALLERGENS[$a] ?? $a))->implode(', ') . '.' : ''), 'url' => $shopModel ? route('public.shop.product', [$r, $shopModel->slug, $it->id]) : null, 'stars' => $stars[$it->id] ?? null, 'reviews' => $reviews[$it->id] ?? []]) }}" @endif>
                    @if ($it->photoUrl())<img src="{{ $it->photoUrl() }}" alt="" loading="lazy" @if ($shop) data-open-product role="button" tabindex="0" @endif>@endif
                    <div class="pm-body">
                      @if ($shop && isset($stars[$it->id]))<div class="pm-stars" aria-label="{{ $stars[$it->id][0] }} out of 5">{{ str_repeat('★', (int) round($stars[$it->id][0])) }}{{ str_repeat('☆', 5 - (int) round($stars[$it->id][0])) }} <small>({{ $stars[$it->id][1] }})</small></div>@endif
                      <div class="pm-top"><h3>@if ($shop)<a href="{{ $shopModel ? route('public.shop.product', [$r, $shopModel->slug, $it->id]) : '#p' . $it->id }}" data-open-product>{{ $it->name }}</a>@else{{ $it->name }}@endif</h3><span class="pm-price">{{ $it->hasVariants() ? 'from ' : '' }}{{ $it->shownPrice($r) }}</span></div>
                      <div class="pm-tags">@foreach ($it->dietary ?? [] as $dk)<span class="diet" title="{{ \App\Models\MenuItem::DIETARY[$dk][1] ?? $dk }}">{{ \App\Models\MenuItem::DIETARY[$dk][0] ?? $dk }}</span>@endforeach</div>
                      @if ($it->description)<p>{{ $it->description }}</p>@endif
                      @if ($it->kind === 'hamper' || $it->isFillHamper())<p class="pm-note">Allergens depend on what you put in it. Each thing lists its own.</p>@else
                      <details class="pm-allergens"><summary>Allergens</summary><p>{{ $it->allergens ? 'Contains ' . collect($it->allergens)->map(fn ($a) => strtolower(\App\Models\MenuItem::ALLERGENS[$a] ?? $a))->implode(', ') . '.' : 'None of the 14 main allergens listed.' }}</p></details>@endif
                    </div>
                    <div class="pm-add">
                      @if ($it->available)
                        <button type="button" class="btn btn-primary btn-sm" data-add="{{ json_encode(['id' => $it->id, 'name' => $it->name, 'price' => (int) $it->price_pence, 'options' => $it->options ?? [], 'gift' => $shop ? ($it->sell_as ? $it->sell_as === 'gift' : ($it->isFillHamper() && ($shopModel ? $shopModel->myo()['gifts'] : true))) : false, 'inside' => $it->inside(), 'ways' => $shop ? $it->waysAllowed() : null]) }}">Add</button>
                      @elseif ($shop && $r->setting('shop_alerts') !== false)<span class="pm-out">Sold out</span><button type="button" class="btn btn-ghost btn-sm pm-alert" data-alert="{{ $it->id }}">Email me when it’s back</button>
                      @else<span class="pm-out">Sold out</span>@endif
                    </div>
                  </article>
