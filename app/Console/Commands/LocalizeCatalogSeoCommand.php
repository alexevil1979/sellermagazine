<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Product;
use App\Services\Seo\CatalogLocalizationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class LocalizeCatalogSeoCommand extends Command
{
    protected $signature = 'seo:localize-catalog';

    protected $description = 'Backfill clean 6-locale names, descriptions, and region restrictions for all categories and products';

    public function handle(CatalogLocalizationService $localizer): int
    {
        $catCount = 0;
        Category::query()->orderBy('id')->chunkById(100, function ($categories) use ($localizer, &$catCount): void {
            foreach ($categories as $category) {
                $rawNames = is_array($category->name) ? $category->name : [];
                $enName = (string) ($rawNames['en'] ?? $category->t('name', 'en'));
                $ruName = (string) ($rawNames['ru'] ?? $enName);

                $localizedNames = $localizer->localizeCategoryNames($enName, $ruName);
                $rawDescs = is_array($category->description) ? $category->description : [];
                $localizedDescs = $localizer->buildCategoryDescriptions(
                    $localizedNames,
                    (string) ($rawDescs['en'] ?? ''),
                    (string) ($rawDescs['ru'] ?? '')
                );

                $category->name = $localizedNames;
                $category->description = $localizedDescs;
                $category->save();
                $catCount++;
            }
        });

        $categoryMap = Category::query()->get()->keyBy('id');
        $prodCount = 0;

        Product::withTrashed()->orderBy('id')->chunkById(250, function ($products) use ($localizer, $categoryMap, &$prodCount): void {
            foreach ($products as $product) {
                $rawNames = is_array($product->name) ? $product->name : [];
                $enName = (string) ($rawNames['en'] ?? $product->t('name', 'en'));
                $ruName = (string) ($rawNames['ru'] ?? $enName);

                $localizedNames = $localizer->localizeProductNames($enName, $ruName);
                $category = $categoryMap->get($product->category_id);
                $catNames = $category && is_array($category->name)
                    ? $category->name
                    : ['en' => 'Digital Goods', 'ru' => 'Цифровые товары', 'zh' => '数字商品', 'tr' => 'Dijital Ürünler', 'fa' => 'محصولات دیجیتال', 'ar' => 'المنتجات الرقمية'];

                $rawDescs = is_array($product->description) ? $product->description : [];
                $enDesc = (string) ($rawDescs['en'] ?? '');
                $ruDesc = (string) ($rawDescs['ru'] ?? '');

                $product->name = $localizedNames;
                $product->description = $localizer->buildProductDescriptions(
                    $localizedNames,
                    $catNames,
                    (string) $product->region,
                    $enDesc,
                    $ruDesc
                );
                $product->region_restrictions = $localizer->buildRegionRestrictions((string) $product->region);

                if (is_array($product->activation_instructions) && $product->activation_instructions !== []) {
                    $enHelp = $localizer->cleanDisplayText((string) ($product->activation_instructions['en'] ?? ''));
                    $ruHelp = $localizer->cleanDisplayText((string) ($product->activation_instructions['ru'] ?? $enHelp));
                    if ($enHelp !== '' || $ruHelp !== '') {
                        $product->activation_instructions = [
                            'en' => $enHelp ?: $ruHelp,
                            'ru' => $ruHelp ?: $enHelp,
                            'zh' => $enHelp ?: $ruHelp,
                            'tr' => $enHelp ?: $ruHelp,
                            'fa' => $enHelp ?: $ruHelp,
                            'ar' => $enHelp ?: $ruHelp,
                        ];
                    }
                }

                $product->save();
                $prodCount++;
            }
        });

        foreach (['seo:sitemap:full', 'seo:sitemap:index', 'seo:sitemap:static', 'seo:sitemap:categories', 'seo:sitemap:guides', 'store:home:data', 'store:footer:popular_categories:v1'] as $key) {
            Cache::forget($key);
        }

        foreach (array_keys(config('store.locales', ['en' => []])) as $locale) {
            Cache::forget("store:footer:popular_categories:{$locale}");
            for ($p = 1; $p <= 20; $p++) {
                Cache::forget("seo:sitemap:products:{$locale}:{$p}");
            }
        }

        $this->info("Localized {$catCount} categories and {$prodCount} products across all 6 locales.");

        return self::SUCCESS;
    }
}
