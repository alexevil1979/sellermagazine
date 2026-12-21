<div class="col-md-6 col-lg-3">
    <div class="card vk-card vk-card-hover vk-card-spatial vk-reveal h-100" data-tilt data-region="{{ $product->region }}">
        <div class="card-body d-flex flex-column">
            @php $thumb = $product->displayImageUrl(); @endphp
            <div class="vk-product-thumb mb-3">
                @if($thumb)
                    <img src="{{ $thumb }}"
                         alt="{{ $product->t('name') }}"
                         width="140"
                         height="112"
                         loading="lazy"
                         data-fallback-logo="{{ $product->category?->logo_url ?? '' }}"
                         data-fallback-icon="{{ $product->category?->icon ?: 'bi-controller' }}">
                @else
                    <i class="bi {{ $product->category?->icon ?: 'bi-controller' }} fs-1 text-info opacity-75"></i>
                @endif
            </div>

            <div class="d-flex justify-content-between align-items-start gap-2 mb-2 flex-wrap">
                <div class="d-flex align-items-center gap-1 flex-wrap">
                    <span class="badge vk-badge-region">{{ $product->region }}</span>
                    <span class="badge vk-ai-match-badge d-none" data-ai-match></span>
                </div>
                @if($product->isInStock())
                    <span class="badge vk-badge-stock">
                        @if($product->delivery_mode === \App\Enums\DeliveryMode::FkWalletApi)
                            {{ __('store.product.in_stock_api') }}
                        @elseif($product->delivery_mode === \App\Enums\DeliveryMode::Manual)
                            {{ __('store.product.in_stock_manual') }}
                        @else
                            {{ __('store.product.in_stock', ['count' => $product->availableStockCount()]) }}
                        @endif
                    </span>
                @else
                    <span class="badge vk-badge-out">{{ __('store.product.out_of_stock') }}</span>
                @endif
            </div>

            <div class="small vk-text-muted mb-1 text-truncate">{{ $product->category?->t('name') }}</div>
            <h5 class="card-title fs-6 fw-bold mb-2">
                <a class="link-light text-decoration-none stretched-link"
                   href="{{ route('store.product', ['locale' => $currentLocale, 'slug' => $product->slug]) }}">
                    {{ $product->t('name') }}
                </a>
            </h5>

            <div class="small vk-text-muted mb-2 d-flex flex-wrap gap-2">
                @if($product->denomination)
                    <span><i class="bi bi-tag me-1 text-info"></i>{{ $product->denomination }}</span>
                @endif
                <span class="vk-mono"><i class="bi bi-upc me-1"></i>{{ $product->sku }}</span>
            </div>

            <div class="vk-cipher-strip mb-3" dir="ltr" data-decrypt-text="{{ __('store.vault2027.decrypted_ready') }}">
                AES-256 // ••••-••••
            </div>

            <div class="mt-auto d-flex justify-content-between align-items-center pt-2 border-top border-secondary border-opacity-25">
                <span class="vk-price fs-5">${{ number_format((float) $product->price_usd, 2) }} <small class="fs-6 fw-normal vk-text-muted">USD</small></span>
                <a href="{{ route('store.product', ['locale' => $currentLocale, 'slug' => $product->slug]) }}"
                   class="btn btn-sm btn-outline-info position-relative z-2 rounded-3">{{ __('store.product.buy_now') }}</a>
            </div>
        </div>
    </div>
</div>
