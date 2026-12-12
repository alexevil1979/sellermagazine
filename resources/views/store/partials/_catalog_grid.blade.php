@if($products->isEmpty())
    <div class="vk-card p-5 text-center">
        <i class="bi bi-search fs-1 vk-text-muted d-block mb-2"></i>
        <p class="mb-0 vk-text-muted">{{ __('store.catalog.empty') }}</p>
    </div>
@else
    <div class="row g-3">
        @foreach($products as $product)
            @include('store.partials._product_card', ['product' => $product])
        @endforeach
    </div>
    <div class="mt-4">
        {{ $products->links('pagination::bootstrap-5') }}
    </div>
@endif
