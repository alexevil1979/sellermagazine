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
            Tables\Columns\TextColumn::make('sku_snapshot')->label('SKU'),
            Tables\Columns\TextColumn::make('product_name_snapshot.en')->label('Product'),
            Tables\Columns\TextColumn::make('region_snapshot')->label('Region')->badge(),
            Tables\Columns\TextColumn::make('quantity'),
            Tables\Columns\TextColumn::make('delivered_quantity')->label('Delivered'),
            Tables\Columns\TextColumn::make('total_price_usd')->money('USD'),
        ]);
    }
}
