<?php

namespace App\Filament\Resources\OrderResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class StatusHistoriesRelationManager extends RelationManager
{
    protected static string $relationship = 'statusHistories';

    public function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('from_status')->badge(),
            Tables\Columns\TextColumn::make('to_status')->badge(),
            Tables\Columns\TextColumn::make('actor_type'),
            Tables\Columns\TextColumn::make('comment')->wrap(),
            Tables\Columns\TextColumn::make('created_at')->dateTime(),
        ]);
    }
}
