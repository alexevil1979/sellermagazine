<?php

namespace App\Filament\Resources\PaymentResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class PaymentEventsRelationManager extends RelationManager
{
    protected static string $relationship = 'events';

    public function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('event_type')->badge(),
            Tables\Columns\TextColumn::make('external_event_id'),
            Tables\Columns\IconColumn::make('signature_valid')->boolean(),
            Tables\Columns\TextColumn::make('source_ip'),
            Tables\Columns\TextColumn::make('http_status'),
            Tables\Columns\TextColumn::make('error_message')->wrap(),
            Tables\Columns\TextColumn::make('created_at')->dateTime(),
        ])->defaultSort('id', 'desc');
    }
}
