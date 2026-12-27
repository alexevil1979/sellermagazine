<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SupplierResource\Pages;
use App\Models\Supplier;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class SupplierResource extends Resource
{
    protected static ?string $model = Supplier::class;
    protected static ?string $navigationIcon = 'heroicon-o-building-storefront';
    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav_groups.operations');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.suppliers.nav');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.suppliers.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.suppliers.plural');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make(__('admin.sections.supplier_info'))
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(255),
                    Forms\Components\TextInput::make('contact_name')->label(__('admin.fields.contact_name'))->maxLength(255),
                    Forms\Components\TextInput::make('email')->label(__('admin.fields.email'))->email()->maxLength(255),
                    Forms\Components\TextInput::make('phone')->label(__('admin.fields.phone'))->maxLength(64),
                    Forms\Components\TextInput::make('telegram')->label(__('admin.fields.telegram'))->maxLength(100),
                    Forms\Components\TextInput::make('currency')->label(__('admin.fields.currency'))->default('USD')->maxLength(8),
                    Forms\Components\Textarea::make('contract_details')
                        ->label(__('admin.fields.contract_details'))
                        ->columnSpanFull()
                        ->rows(3),
                    Forms\Components\Textarea::make('purchase_terms')
                        ->label(__('admin.fields.purchase_terms'))
                        ->columnSpanFull()
                        ->rows(3),
                    Forms\Components\Textarea::make('notes')
                        ->label(__('admin.fields.notes'))
                        ->columnSpanFull()
                        ->rows(2),
                    Forms\Components\Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label(__('admin.fields.name'))->searchable()->sortable(),
                Tables\Columns\TextColumn::make('contact_name')->label(__('admin.fields.contact_name'))->searchable(),
                Tables\Columns\TextColumn::make('email')->label(__('admin.fields.email'))->searchable(),
                Tables\Columns\TextColumn::make('telegram')->label(__('admin.fields.telegram')),
                Tables\Columns\TextColumn::make('purchases_count')->counts('purchases')->label(__('admin.fields.purchases')),
                Tables\Columns\IconColumn::make('is_active')->label(__('admin.fields.is_active'))->boolean(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSuppliers::route('/'),
            'create' => Pages\CreateSupplier::route('/create'),
            'edit' => Pages\EditSupplier::route('/{record}/edit'),
        ];
    }
}
