<?php

namespace App\Filament\Resources;

use App\Filament\Resources\VfCampaignResource\Pages;
use App\Models\VfCampaign;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class VfCampaignResource extends Resource
{
    protected static ?string $model = VfCampaign::class;
    protected static ?string $navigationIcon = 'heroicon-o-megaphone';
    protected static ?int $navigationSort = 5;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav_groups.video_factory');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.vf_campaigns.nav');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.vf_campaigns.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.vf_campaigns.plural');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make(__('admin.sections.vf_campaign_details'))
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('slug')->required()->unique(ignoreRecord: true)->maxLength(100),
                    Forms\Components\TextInput::make('name')->required()->maxLength(160),
                    Forms\Components\Textarea::make('goal')->rows(2)->columnSpanFull(),
                    Forms\Components\TextInput::make('target_product_line')->maxLength(120),
                    Forms\Components\Select::make('status')->options([
                        'active' => 'Active', 'paused' => 'Paused', 'completed' => 'Completed',
                    ])->default('active')->required(),
                    Forms\Components\DatePicker::make('starts_at'),
                    Forms\Components\DatePicker::make('ends_at'),
                    Forms\Components\Textarea::make('notes')->rows(3)->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('target_product_line')->limit(30),
                Tables\Columns\TextColumn::make('status')->badge(),
                Tables\Columns\TextColumn::make('scenarios_count')->counts('scenarios')->label('Scenarios'),
                Tables\Columns\TextColumn::make('publications_count')->counts('publications')->label('Publications'),
            ])
            ->actions([Tables\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVfCampaigns::route('/'),
            'create' => Pages\CreateVfCampaign::route('/create'),
            'edit' => Pages\EditVfCampaign::route('/{record}/edit'),
        ];
    }
}
