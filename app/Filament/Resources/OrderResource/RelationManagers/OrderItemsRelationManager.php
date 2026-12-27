<?php

namespace App\Filament\Resources\OrderResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class OrderItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    public function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('sku_snapshot')->label(__('admin.fields.sku')),
            Tables\Columns\TextColumn::make('product_name_snapshot.en')->label(__('admin.widgets.product')),
            Tables\Columns\TextColumn::make('region_snapshot')->label(__('admin.fields.region'))->badge(),
            Tables\Columns\TextColumn::make('quantity')->label(__('admin.fields.quantity')),
            Tables\Columns\TextColumn::make('delivered_quantity')->label(__('admin.fields.delivered')),
            Tables\Columns\TextColumn::make('total_price_usd')->label(__('admin.fields.total_usd'))->money('USD'),
        ]);
    }
}
