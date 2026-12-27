<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SupplierPurchaseResource\Pages;
use App\Models\SupplierPurchase;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class SupplierPurchaseResource extends Resource
{
    protected static ?string $model = SupplierPurchase::class;
    protected static ?string $navigationIcon = 'heroicon-o-truck';
    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav_groups.operations');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.supplier_purchases.nav');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.supplier_purchases.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.supplier_purchases.plural');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make(__('admin.sections.purchase_batch'))
                ->columns(2)
                ->schema([
                    Forms\Components\Select::make('supplier_id')
                        ->label(__('admin.fields.supplier'))
                        ->relationship('supplier', 'name')
                        ->required()
                        ->searchable()
                        ->preload(),
                    Forms\Components\Select::make('product_id')
                        ->label(__('admin.widgets.product'))
                        ->relationship('product', 'sku')
                        ->required()
                        ->searchable()
                        ->preload(),
                    Forms\Components\TextInput::make('reference_number')->label(__('admin.fields.reference_number'))->maxLength(100),
                    Forms\Components\DateTimePicker::make('purchased_at')
                        ->label(__('admin.fields.purchased_at'))
                        ->default(now())
                        ->required(),
                    Forms\Components\TextInput::make('quantity')
                        ->label(__('admin.fields.quantity'))
                        ->numeric()
                        ->minValue(1)
                        ->required(),
                    Forms\Components\TextInput::make('unit_cost_usd')
                        ->label(__('admin.fields.unit_cost_usd'))
                        ->numeric()
                        ->prefix('$')
                        ->required(),
                    Forms\Components\TextInput::make('total_cost_usd')
                        ->label(__('admin.fields.total_cost_usd'))
                        ->numeric()
                        ->prefix('$')
                        ->required(),
                    Forms\Components\FileUpload::make('document_path')
                        ->label(__('admin.fields.document_path'))
                        ->directory('purchase-documents')
                        ->disk('local'),
                    Forms\Components\Textarea::make('notes')->label(__('admin.fields.notes'))->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('reference_number')->label(__('admin.fields.reference_number'))->searchable(),
                Tables\Columns\TextColumn::make('supplier.name')->label(__('admin.fields.supplier'))->searchable(),
                Tables\Columns\TextColumn::make('product.sku')->label(__('admin.fields.product_sku'))->searchable(),
                Tables\Columns\TextColumn::make('quantity')->label(__('admin.fields.quantity'))->sortable(),
                Tables\Columns\TextColumn::make('total_cost_usd')->label(__('admin.fields.total_cost_usd'))->money('USD')->sortable(),
                Tables\Columns\TextColumn::make('purchased_at')->label(__('admin.fields.purchased_at'))->dateTime()->sortable(),
            ])
            ->defaultSort('purchased_at', 'desc')
            ->actions([
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSupplierPurchases::route('/'),
            'create' => Pages\CreateSupplierPurchase::route('/create'),
            'edit' => Pages\EditSupplierPurchase::route('/{record}/edit'),
        ];
    }
}
