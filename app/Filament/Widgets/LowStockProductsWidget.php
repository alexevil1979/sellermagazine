<?php

namespace App\Filament\Widgets;

use App\Enums\DeliveryMode;
use App\Enums\InventoryStatus;
use App\Models\Product;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LowStockProductsWidget extends BaseWidget
{
    protected static ?int $sort = 4;
    protected int|string|array $columnSpan = 'full';

    protected function getTableHeading(): ?string
    {
        return __('admin.widgets.low_stock_heading');
    }

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->hasPermission('products.view') || $user->hasPermission('digital_inventory.view'));
    }

    public function table(Table $table): Table
    {
        $availableStatus = InventoryStatus::Available->value;

        return $table
            ->query(
                Product::query()
                    ->where('is_active', true)
                    ->where('is_demo', false)
                    ->where('delivery_mode', DeliveryMode::Auto->value)
                    ->withCount('availableInventory')
                    ->whereRaw(
                        '(SELECT COUNT(*) FROM digital_inventory WHERE digital_inventory.product_id = products.id AND digital_inventory.status = ?) < 5',
                        [$availableStatus]
                    )
            )
            ->columns([
                Tables\Columns\TextColumn::make('sku')->searchable(),
                Tables\Columns\TextColumn::make('name.en')->label(__('admin.widgets.product')),
                Tables\Columns\TextColumn::make('region')->label(__('admin.fields.region'))->badge(),
                Tables\Columns\TextColumn::make('available_inventory_count')
                    ->label(__('admin.widgets.available_codes'))
                    ->badge()
                    ->color('danger'),
            ]);
    }
}
