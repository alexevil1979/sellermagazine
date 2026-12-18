<?php

namespace App\Filament\Resources;

use App\Enums\DeliveryMode;
use App\Filament\Resources\ProductResource\Pages;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;
    protected static ?string $navigationIcon = 'heroicon-o-cube';
    protected static ?string $navigationGroup = 'Catalog';
    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        $localeTabs = [];
        foreach (config('store.locales', []) as $code => $meta) {
            $localeTabs[] = Forms\Components\Tabs\Tab::make($meta['label'] . ' (' . $code . ')')
                ->schema([
                    Forms\Components\TextInput::make("name.{$code}")
                        ->label("Name ({$code})")
                        ->required($code === 'en')
                        ->maxLength(200),
                    Forms\Components\Textarea::make("description.{$code}")
                        ->label("Description ({$code})")
                        ->required($code === 'en')
                        ->rows(3),
                    Forms\Components\Textarea::make("region_restrictions.{$code}")
                        ->label("Region Restrictions ({$code})")
                        ->rows(2),
                    Forms\Components\Textarea::make("activation_instructions.{$code}")
                        ->label("Activation Instructions ({$code})")
                        ->rows(3),
                ]);
        }

        return $form->schema([
            Forms\Components\Section::make('Product Identity & Pricing')
                ->columns(3)
                ->schema([
                    Forms\Components\Select::make('category_id')
                        ->relationship('category', 'slug')
                        ->required()
                        ->searchable()
                        ->preload(),
                    Forms\Components\Select::make('supplier_id')
                        ->relationship('supplier', 'name')
                        ->searchable()
                        ->preload(),
                    Forms\Components\TextInput::make('sku')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(64),
                    Forms\Components\TextInput::make('slug')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(160)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn ($state, Forms\Set $set) => $set('slug', Str::slug((string) $state))),
                    Forms\Components\TextInput::make('region')
                        ->required()
                        ->maxLength(64)
                        ->placeholder('US / TR / EU / Global'),
                    Forms\Components\TextInput::make('denomination')
                        ->maxLength(64)
                        ->placeholder('$25 USD / 12 Months'),
                    Forms\Components\TextInput::make('price_usd')
                        ->numeric()
                        ->prefix('$')
                        ->required(),
                    Forms\Components\TextInput::make('cost_usd')
                        ->numeric()
                        ->prefix('$'),
                    Forms\Components\TextInput::make('markup_percent_override')
                        ->label('Markup Override (%)')
                        ->numeric()
                        ->suffix('%'),
                    Forms\Components\Select::make('delivery_mode')
                        ->options(collect(DeliveryMode::cases())->mapWithKeys(fn ($m) => [$m->value => $m->label()]))
                        ->default(DeliveryMode::Auto->value)
                        ->required(),
                    Forms\Components\FileUpload::make('image_path')
                        ->image()
                        ->directory('products')
                        ->disk('public'),
                    Forms\Components\TextInput::make('image_url')
                        ->label('External Image URL (CDN)')
                        ->url()
                        ->maxLength(500),
                    Forms\Components\Toggle::make('manual_in_stock')
                        ->label('Manual Stock Available (Mode B only)'),
                    Forms\Components\Toggle::make('is_featured')->default(false),
                    Forms\Components\Toggle::make('is_active')->default(true),
                    Forms\Components\Toggle::make('is_demo')->default(false),
                    Forms\Components\TextInput::make('sort_order')->numeric()->default(0),
                ]),
            Forms\Components\Tabs::make('Localized Content')
                ->columnSpanFull()
                ->tabs($localeTabs),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image_url')->label('Img')->height(36),
                Tables\Columns\TextColumn::make('sku')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('name.en')->label('Title')->searchable()->limit(40),
                Tables\Columns\TextColumn::make('category.slug')->label('Category')->badge(),
                Tables\Columns\TextColumn::make('region')->badge(),
                Tables\Columns\TextColumn::make('price_usd')->money('USD')->sortable(),
                Tables\Columns\TextColumn::make('delivery_mode')
                    ->badge()
                    ->formatStateUsing(fn (DeliveryMode $state) => $state->label())
                    ->color(fn (DeliveryMode $state) => $state->color()),
                Tables\Columns\TextColumn::make('available_inventory_count')
                    ->counts('availableInventory')
                    ->label('Real Codes')
                    ->badge(),
                Tables\Columns\IconColumn::make('is_active')->boolean(),
                Tables\Columns\IconColumn::make('is_demo')->boolean()->label('Demo'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category_id')->relationship('category', 'slug'),
                Tables\Filters\SelectFilter::make('external_provider')
                    ->label('Source')
                    ->options(['fkwallet' => 'FKWallet API']),
                Tables\Filters\TernaryFilter::make('is_demo'),
                Tables\Filters\TernaryFilter::make('is_active'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}
