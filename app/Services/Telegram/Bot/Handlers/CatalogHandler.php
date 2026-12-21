<?php

namespace App\Services\Telegram\Bot\Handlers;

use App\Models\Product;
use App\Models\TelegramUser;
use App\Services\Catalog\CatalogQueryService;
use App\Services\Telegram\Bot\BotResponder;
use App\Services\Telegram\TelegramAnalyticsService;

class CatalogHandler
{
    private const PER_PAGE = 6;

    public function __construct(
        private readonly BotResponder $responder,
        private readonly CatalogQueryService $catalog,
        private readonly TelegramAnalyticsService $analytics,
    ) {
    }

    public function showSections(TelegramUser $user): void
    {
        $user->clearState();
        $user->pushNav('cat:sections');
        $locale = $user->preferred_locale ?: 'en';

        $this->analytics->track('catalog_open', $user->telegram_id, 'bot', $locale);

        $sections = $this->catalog->thematicSections($locale);
        $rows = [];
        foreach ($sections as $sec) {
            $countTxt = trans('telegram.sections.items_count', ['count' => $sec['count']], $locale);
            $cb = match ($sec['key']) {
                'all' => 'cat:cats:all:1',
                'esim' => 'cat:esim',
                default => "cat:cats:{$sec['key']}:1",
            };
            $rows[] = [['text' => "{$sec['label']} ({$countTxt})", 'callback_data' => $cb]];
        }

        $rows[] = [['text' => '⚡ ' . trans('telegram.catalog.open_in_miniapp', [], $locale), 'web_app' => ['url' => $this->responder->miniAppUrl(['tab' => 'catalog'])]]];
        $rows[] = $this->responder->navRow($locale, 'menu:home');

        $text = '<b>' . e(trans('telegram.sections.title', [], $locale)) . "</b>\n\n"
            . e(trans('telegram.sections.subtitle', [], $locale));

        $this->responder->render($user, $text, ['inline_keyboard' => $rows]);
    }

    public function showCategories(TelegramUser $user, string $section = 'all', int $page = 1): void
    {
        $user->pushNav("cat:cats:{$section}:{$page}");
        $locale = $user->preferred_locale ?: 'en';

        $categories = $this->catalog->categories($section, $locale);
        $perPage = 10;
        $total = $categories->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($lastPage, $page));
        $slice = $categories->slice(($page - 1) * $perPage, $perPage)->values();

        $rows = [];
        $pair = [];
        foreach ($slice as $cat) {
            $pair[] = [
                'text' => mb_substr($cat['name'], 0, 22) . " ({$cat['count']})",
                'callback_data' => "cat:lst:{$cat['id']}:1",
            ];
            if (count($pair) === 2) {
                $rows[] = $pair;
                $pair = [];
            }
        }
        if ($pair !== []) {
            $rows[] = $pair;
        }

        if ($lastPage > 1) {
            $pager = [];
            if ($page > 1) {
                $pager[] = ['text' => '← ' . trans('telegram.menu.prev', [], $locale), 'callback_data' => "cat:cats:{$section}:" . ($page - 1)];
            }
            $pager[] = ['text' => "{$page}/{$lastPage}", 'callback_data' => 'noop'];
            if ($page < $lastPage) {
                $pager[] = ['text' => trans('telegram.menu.next', [], $locale) . ' →', 'callback_data' => "cat:cats:{$section}:" . ($page + 1)];
            }
            $rows[] = $pager;
        }

        $rows[] = $this->responder->navRow($locale, 'cat:sections');

        $title = $section === 'all'
            ? trans('telegram.catalog.categories_title', [], $locale)
            : trans("telegram.sections.{$section}", [], $locale);

        $text = "<b>{$title}</b>\n" . trans('telegram.catalog.results_meta', ['total' => $total, 'page' => $page, 'last' => $lastPage], $locale);

        $this->responder->render($user, $text, ['inline_keyboard' => $rows]);
    }

    public function showEsimFilters(TelegramUser $user): void
    {
        $user->pushNav('cat:esim');
        $locale = $user->preferred_locale ?: 'en';
        $facets = $this->catalog->esimFacets($locale);

        $rows = [];
        $rows[] = [
            ['text' => trans('telegram.catalog.esim_data_only', [], $locale), 'callback_data' => 'cat:esf:data_only:1'],
            ['text' => trans('telegram.catalog.esim_data_voice_sms', [], $locale), 'callback_data' => 'cat:esf:data_voice_sms:1'],
        ];

        $tierRow = [];
        foreach (array_slice($facets['data_tiers'], 0, 6) as $tier) {
            $tierRow[] = ['text' => strtoupper($tier), 'callback_data' => "cat:esd:{$tier}:1"];
            if (count($tierRow) === 3) {
                $rows[] = $tierRow;
                $tierRow = [];
            }
        }
        if ($tierRow !== []) {
            $rows[] = $tierRow;
        }

        $dayRow = [];
        foreach (array_slice($facets['validity_days'], 0, 4) as $days) {
            $dayRow[] = ['text' => "{$days}d", 'callback_data' => "cat:esy:{$days}:1"];
        }
        if ($dayRow !== []) {
            $rows[] = $dayRow;
        }

        $rows[] = [['text' => trans('telegram.sections.all', [], $locale) . ' eSIM', 'callback_data' => 'cat:cats:esim:1']];
        $rows[] = [['text' => '⚡ ' . trans('telegram.catalog.open_in_miniapp', [], $locale), 'web_app' => ['url' => $this->responder->miniAppUrl(['section' => 'esim'])]]];
        $rows[] = $this->responder->navRow($locale, 'cat:sections');

        $text = '<b>' . e(trans('telegram.catalog.esim_title', [], $locale)) . "</b>\n\n"
            . e(trans('telegram.catalog.esim_subtitle', [], $locale));

        $this->responder->render($user, $text, ['inline_keyboard' => $rows]);
    }

    public function promptSearch(TelegramUser $user): void
    {
        $user->setState('catalog_search', []);
        $locale = $user->preferred_locale ?: 'en';

        $this->responder->render(
            $user,
            '<b>' . e(trans('telegram.menu.search', [], $locale)) . "</b>\n\n" . e(trans('telegram.catalog.search_prompt', [], $locale)),
            ['inline_keyboard' => [$this->responder->navRow($locale, 'cat:sections')]]
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function showProductList(TelegramUser $user, array $filters, int $page = 1, string $contextKey = 'lst'): void
    {
        $locale = $user->preferred_locale ?: 'en';
        $mergedFilters = array_merge([
            'in_stock' => false,
            'instant_only' => false,
            'sort' => 'popular',
        ], $filters);

        $user->state_payload = ['catalog_filters' => $mergedFilters, 'context_key' => $contextKey];
        $user->save();

        if (! empty($mergedFilters['category'])) {
            $this->analytics->track('category_view', $user->telegram_id, 'bot', $locale, [
                'category_id' => is_numeric($mergedFilters['category']) ? (int) $mergedFilters['category'] : null,
            ]);
        }
        if (! empty($mergedFilters['q'])) {
            $this->analytics->track('search', $user->telegram_id, 'bot', $locale, [], ['query' => (string) $mergedFilters['q']]);
        }

        $paginator = $this->catalog->search($mergedFilters, $locale, self::PER_PAGE, $page);
        $lastPage = max(1, $paginator->lastPage());
        $currentPage = $paginator->currentPage();

        $rows = [];
        foreach ($paginator->items() as $product) {
            /** @var Product $product */
            $dto = $this->catalog->formatProduct($product, $locale);
            $dot = $dto['is_instant'] ? '🟢' : '🟡';
            $label = "{$dot} " . mb_substr($dto['name'], 0, 32) . " — \${$dto['price_usd']}";
            $rows[] = [['text' => $label, 'callback_data' => "prd:v:{$dto['id']}"]];
        }

        // Quick filter & sort toggles
        $stockMark = ! empty($mergedFilters['in_stock']) ? '✓ ' : '';
        $instantMark = ! empty($mergedFilters['instant_only']) ? '✓ ' : '';
        $rows[] = [
            ['text' => $stockMark . trans('telegram.catalog.filter_in_stock', [], $locale), 'callback_data' => 'cat:flt:stock'],
            ['text' => $instantMark . trans('telegram.catalog.filter_instant', [], $locale), 'callback_data' => 'cat:flt:instant'],
            ['text' => '⇅ ' . $this->sortShortLabel((string) $mergedFilters['sort'], $locale), 'callback_data' => 'cat:flt:sort'],
        ];

        if ($lastPage > 1) {
            $pager = [];
            if ($currentPage > 1) {
                $pager[] = ['text' => '← ' . trans('telegram.menu.prev', [], $locale), 'callback_data' => 'cat:pg:' . ($currentPage - 1)];
            }
            $pager[] = ['text' => "{$currentPage}/{$lastPage}", 'callback_data' => 'noop'];
            if ($currentPage < $lastPage) {
                $pager[] = ['text' => trans('telegram.menu.next', [], $locale) . ' →', 'callback_data' => 'cat:pg:' . ($currentPage + 1)];
            }
            $rows[] = $pager;
        }

        $miniAppParams = array_filter([
            'tab' => 'catalog',
            'q' => $mergedFilters['q'] ?? null,
            'section' => $mergedFilters['section'] ?? null,
        ]);
        $rows[] = [['text' => '⚡ ' . trans('telegram.catalog.open_in_miniapp', [], $locale), 'web_app' => ['url' => $this->responder->miniAppUrl($miniAppParams)]]];
        $rows[] = $this->responder->navRow($locale, 'cat:sections');

        $meta = trans('telegram.catalog.results_meta', [
            'total' => $paginator->total(),
            'page' => $currentPage,
            'last' => $lastPage,
        ], $locale);

        $header = ! empty($mergedFilters['q'])
            ? trans('telegram.catalog.results_title', [], $locale) . ': ' . e((string) $mergedFilters['q'])
            : ($contextKey === 'pop'
                ? trans('telegram.catalog.popular_title', [], $locale)
                : trans('telegram.catalog.results_title', [], $locale));

        $body = $paginator->total() === 0
            ? trans('telegram.catalog.empty', [], $locale)
            : $meta;

        $this->responder->render($user, "<b>{$header}</b>\n\n{$body}", ['inline_keyboard' => $rows]);
    }

    public function showProduct(TelegramUser $user, int $productId, bool $showDetails = false): void
    {
        $locale = $user->preferred_locale ?: 'en';
        $product = Product::query()->active()->with('category')->withCount('availableInventory')->find($productId);

        if (! $product) {
            $this->responder->render(
                $user,
                trans('telegram.catalog.empty', [], $locale),
                ['inline_keyboard' => [$this->responder->navRow($locale, 'cat:sections')]]
            );

            return;
        }

        $user->pushNav("prd:v:{$product->id}");
        $this->analytics->track('product_view', $user->telegram_id, 'bot', $locale, [
            'product_id' => $product->id,
            'category_id' => $product->category_id,
        ]);

        $dto = $this->catalog->formatProduct($product, $locale, detailed: true);
        $stockText = $dto['in_stock']
            ? ($dto['delivery_mode'] === 'fkwallet_api'
                ? trans('telegram.product.in_stock_online', [], $locale)
                : ($dto['delivery_mode'] === 'manual'
                    ? trans('telegram.product.in_stock_manual', [], $locale)
                    : trans('telegram.product.in_stock', ['count' => $dto['available_count']], $locale)))
            : trans('telegram.product.out_of_stock', [], $locale);

        $lines = [
            '<b>' . e($dto['name']) . '</b>',
            '',
            trans('telegram.product.category', [], $locale) . ': ' . e($dto['category_name']),
            trans('telegram.product.price', [], $locale) . ": <b>\${$dto['price_usd']} USD</b>",
            trans('telegram.product.region', [], $locale) . ': <b>' . e($dto['region']) . '</b>',
            trans('telegram.product.sku', [], $locale) . ': <code>' . e($dto['sku']) . '</code>',
            trans('telegram.product.stock', [], $locale) . ': ' . e($stockText),
            $dto['delivery_label'] . ' — ' . e($dto['delivery_note']),
            '',
            '⚠ ' . e(trans('telegram.product.region_warning', ['region' => $dto['region']], $locale)),
        ];

        if ($showDetails && ! empty($dto['description'])) {
            $lines[] = '';
            $lines[] = e(mb_substr(strip_tags((string) $dto['description']), 0, 700));
        }

        if ($showDetails && ! empty($dto['region_restrictions'])) {
            $lines[] = '';
            $lines[] = '<i>' . e(mb_substr(strip_tags((string) $dto['region_restrictions']), 0, 350)) . '</i>';
        }

        $rows = [];
        if ($dto['in_stock']) {
            $rows[] = [
                ['text' => '⚡ ' . trans('telegram.product.buy_now', [], $locale), 'callback_data' => "chk:buy:{$dto['id']}"],
                ['text' => '🛒 ' . trans('telegram.product.add_to_cart', [], $locale), 'callback_data' => "cart:add:{$dto['id']}"],
            ];
        }

        $rows[] = [
            ['text' => trans('telegram.product.details', [], $locale), 'callback_data' => "prd:d:{$dto['id']}"],
            ['text' => trans('telegram.product.how_to_activate', [], $locale), 'callback_data' => "prd:h:{$dto['id']}"],
        ];
        $rows[] = [
            ['text' => trans('telegram.product.similar', [], $locale), 'callback_data' => "prd:sim:{$dto['id']}"],
            ['text' => '⚡ Mini App', 'web_app' => ['url' => $this->responder->miniAppUrl(['product' => $dto['id']])]],
        ];
        $rows[] = $this->responder->navRow($locale, 'cat:sections');

        $this->responder->render($user, implode("\n", $lines), ['inline_keyboard' => $rows]);
    }

    public function showProductInstructions(TelegramUser $user, int $productId): void
    {
        $locale = $user->preferred_locale ?: 'en';
        $product = Product::query()->active()->find($productId);
        $instructions = $product?->t('activation_instructions', $locale);
        $body = is_string($instructions) && trim($instructions) !== ''
            ? e(mb_substr(strip_tags($instructions), 0, 2800))
            : e(trans('telegram.product.no_instructions', [], $locale));

        $title = $product ? e((string) $product->t('name', $locale)) : '';
        $this->responder->render(
            $user,
            "<b>{$title}</b>\n\n{$body}",
            ['inline_keyboard' => [$this->responder->navRow($locale, "prd:v:{$productId}")]]
        );
    }

    public function showSimilar(TelegramUser $user, int $productId): void
    {
        $locale = $user->preferred_locale ?: 'en';
        $product = Product::query()->active()->find($productId);
        if (! $product) {
            $this->showSections($user);

            return;
        }

        $similar = $this->catalog->related($product, 6);
        $rows = [];
        foreach ($similar as $rel) {
            $dto = $this->catalog->formatProduct($rel, $locale);
            $dot = $dto['is_instant'] ? '🟢' : '🟡';
            $rows[] = [['text' => "{$dot} " . mb_substr($dto['name'], 0, 32) . " — \${$dto['price_usd']}", 'callback_data' => "prd:v:{$dto['id']}"]];
        }
        $rows[] = $this->responder->navRow($locale, "prd:v:{$productId}");

        $this->responder->render(
            $user,
            '<b>' . e(trans('telegram.product.similar', [], $locale)) . '</b>',
            ['inline_keyboard' => $rows]
        );
    }

    private function sortShortLabel(string $sort, string $locale): string
    {
        return match ($sort) {
            'price_asc' => trans('telegram.catalog.sort_price_asc', [], $locale),
            'price_desc' => trans('telegram.catalog.sort_price_desc', [], $locale),
            'relevance' => trans('telegram.catalog.sort_relevance', [], $locale),
            default => trans('telegram.catalog.sort_popular', [], $locale),
        };
    }
}
