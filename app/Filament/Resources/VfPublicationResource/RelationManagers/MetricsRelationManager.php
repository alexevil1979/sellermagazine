<?php

namespace App\Filament\Resources\VfPublicationResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class MetricsRelationManager extends RelationManager
{
    protected static string $relationship = 'metrics';
    protected static ?string $title = 'YouTube Shorts Metrics';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\DatePicker::make('recorded_at')->default(now())->required(),
            Forms\Components\TextInput::make('views')->numeric()->default(0)->required(),
            Forms\Components\TextInput::make('avg_view_duration_sec')->numeric()->step('0.01')->default(0),
            Forms\Components\TextInput::make('completion_rate_pct')->numeric()->step('0.01')->suffix('%')->default(0),
            Forms\Components\TextInput::make('replays')->numeric(),
            Forms\Components\TextInput::make('likes')->numeric()->default(0),
            Forms\Components\TextInput::make('comments')->numeric()->default(0),
            Forms\Components\TextInput::make('subscribers_gained')->numeric()->default(0),
            Forms\Components\TextInput::make('clicks')->numeric()->default(0),
            Forms\Components\TextInput::make('conversions')->numeric()->default(0),
            Forms\Components\Textarea::make('notes')->columnSpanFull()->rows(2),
        ])->columns(3);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('recorded_at')->date()->sortable(),
                Tables\Columns\TextColumn::make('views')->numeric()->sortable(),
                Tables\Columns\TextColumn::make('avg_view_duration_sec')->label('Avg Sec'),
                Tables\Columns\TextColumn::make('completion_rate_pct')->label('Completion %')->suffix('%'),
                Tables\Columns\TextColumn::make('likes')->numeric(),
                Tables\Columns\TextColumn::make('comments')->numeric(),
                Tables\Columns\TextColumn::make('subscribers_gained')->label('Subs'),
                Tables\Columns\TextColumn::make('clicks')->numeric(),
                Tables\Columns\TextColumn::make('conversions')->label('Conv'),
            ])
            ->headerActions([Tables\Actions\CreateAction::make()])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()]);
    }
}
