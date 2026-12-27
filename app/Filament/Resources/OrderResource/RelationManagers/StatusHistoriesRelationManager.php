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
            Tables\Columns\TextColumn::make('from_status')->label(__('admin.fields.from_status'))->badge(),
            Tables\Columns\TextColumn::make('to_status')->label(__('admin.fields.to_status'))->badge(),
            Tables\Columns\TextColumn::make('actor_type')->label(__('admin.fields.actor_type')),
            Tables\Columns\TextColumn::make('comment')->label(__('admin.fields.comment'))->wrap(),
            Tables\Columns\TextColumn::make('created_at')->label(__('admin.fields.created_at'))->dateTime(),
        ]);
    }
}
