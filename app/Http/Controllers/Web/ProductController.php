<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function show(string $locale, string $slug): View
    {
        $product = Product::query()
            ->active()
            ->where('slug', $slug)
            ->with('category')
            ->withCount('availableInventory')
            ->firstOrFail();

        $relatedProducts = Product::query()
            ->active()
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->with('category')
            ->withCount('availableInventory')
            ->limit(4)
            ->get();

        $schemaProduct = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->t('name', $locale),
            'description' => $product->t('description', $locale),
            'sku' => $product->sku,
            'category' => $product->category?->t('name', $locale),
            'offers' => [
                '@type' => 'Offer',
                'url' => route('store.product', ['locale' => $locale, 'slug' => $product->slug]),
                'priceCurrency' => 'USD',
                'price' => number_format((float) $product->price_usd, 2, '.', ''),
                'availability' => $product->isInStock()
                    ? 'https://schema.org/InStock'
                    : 'https://schema.org/OutOfStock',
            ],
        ];

        if ($product->displayImageUrl()) {
            $schemaProduct['image'] = $product->displayImageUrl();
        }

        return view('store.product', [
            'product' => $product,
            'relatedProducts' => $relatedProducts,
            'schemaProduct' => $schemaProduct,
        ]);
    }
}
