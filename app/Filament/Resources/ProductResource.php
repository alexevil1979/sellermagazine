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
    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav_groups.catalog');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.products.nav');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.products.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.products.plural');
    }

    public static function form(Form $form): Form
    {
        $localeTabs = [];
        foreach (config('store.locales', []) as $code => $meta) {
            $localeTabs[] = Forms\Components\Tabs\Tab::make($meta['label'] . ' (' . $code . ')')
                ->schema([
                    Forms\Components\TextInput::make("name.{$code}")
                        ->label(__('admin.fields.name') . " ({$code})")
                        ->required($code === 'en')
                        ->maxLength(200),
                    Forms\Components\Textarea::make("description.{$code}")
                        ->label(__('admin.fields.description') . " ({$code})")
                        ->required($code === 'en')
                        ->rows(3),
                    Forms\Components\Textarea::make("region_restrictions.{$code}")
                        ->label(__('admin.fields.region_restrictions') . " ({$code})")
                        ->rows(2),
                    Forms\Components\Textarea::make("activation_instructions.{$code}")
                        ->label(__('admin.fields.activation_instructions') . " ({$code})")
                        ->rows(3),
                ]);
        }

        return $form->schema([
            Forms\Components\Section::make(__('admin.sections.product_identity'))
                ->columns(3)
                ->schema([
                    Forms\Components\Select::make('category_id')
                        ->label(__('admin.fields.category'))
                        ->relationship('category', 'slug')
                        ->required()
                        ->searchable()
                        ->preload(),
                    Forms\Components\Select::make('supplier_id')
                        ->label(__('admin.fields.supplier'))
                        ->relationship('supplier', 'name')
                        ->searchable()
                        ->preload(),
                    Forms\Components\TextInput::make('sku')
                        ->label(__('admin.fields.sku'))
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(64),
                    Forms\Components\TextInput::make('slug')
                        ->label(__('admin.fields.slug'))
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(160)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn ($state, Forms\Set $set) => $set('slug', Str::slug((string) $state))),
                    Forms\Components\TextInput::make('region')
                        ->label(__('admin.fields.region'))
                        ->required()
                        ->maxLength(64)
                        ->placeholder('US / TR / EU / Global'),
                    Forms\Components\TextInput::make('denomination')
                        ->label(__('admin.fields.denomination'))
                        ->maxLength(64)
                        ->placeholder('$25 USD / 12 Months'),
                    Forms\Components\TextInput::make('price_usd')
                        ->label(__('admin.fields.price_usd'))
                        ->numeric()
                        ->prefix('$')
                        ->required(),
                    Forms\Components\TextInput::make('cost_usd')
                        ->label(__('admin.fields.cost_usd'))
                        ->numeric()
                        ->prefix('$'),
                    Forms\Components\TextInput::make('markup_percent_override')
                        ->label(__('admin.fields.markup_override'))
                        ->numeric()
                        ->suffix('%'),
                    Forms\Components\Select::make('delivery_mode')
                        ->label(__('admin.fields.delivery_mode'))
                        ->options(collect(DeliveryMode::cases())->mapWithKeys(fn ($m) => [$m->value => $m->label()]))
                        ->default(DeliveryMode::Auto->value)
                        ->required(),
                    Forms\Components\FileUpload::make('image_path')
                        ->label(__('admin.fields.image'))
                        ->image()
                        ->directory('products')
                        ->disk('public'),
                    Forms\Components\TextInput::make('image_url')
                        ->label(__('admin.fields.image_url'))
                        ->url()
                        ->maxLength(500),
                    Forms\Components\Toggle::make('manual_in_stock')
                        ->label(__('admin.fields.manual_in_stock')),
                    Forms\Components\Toggle::make('is_featured')->label(__('admin.fields.is_featured'))->default(false),
                    Forms\Components\Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true),
                    Forms\Components\Toggle::make('is_demo')->label(__('admin.fields.is_demo'))->default(false),
                    Forms\Components\TextInput::make('sort_order')->label(__('admin.fields.sort_order'))->numeric()->default(0),
                ]),
            Forms\Components\Tabs::make(__('admin.sections.localized_content'))
                ->columnSpanFull()
                ->tabs($localeTabs),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image_url')->label(__('admin.fields.img'))->height(36),
                Tables\Columns\TextColumn::make('sku')->label(__('admin.fields.sku'))->searchable()->sortable(),
                Tables\Columns\TextColumn::make('name.en')->label(__('admin.fields.title'))->searchable()->limit(40),
                Tables\Columns\TextColumn::make('category.slug')->label(__('admin.fields.category'))->badge(),
                Tables\Columns\TextColumn::make('region')->label(__('admin.fields.region'))->badge(),
                Tables\Columns\TextColumn::make('price_usd')->label(__('admin.fields.price_usd'))->money('USD')->sortable(),
                Tables\Columns\TextColumn::make('delivery_mode')
                    ->label(__('admin.fields.delivery_mode'))
                    ->badge()
                    ->formatStateUsing(fn (DeliveryMode $state) => $state->label())
                    ->color(fn (DeliveryMode $state) => $state->color()),
                Tables\Columns\TextColumn::make('available_inventory_count')
                    ->counts('availableInventory')
                    ->label(__('admin.fields.real_codes'))
                    ->badge(),
                Tables\Columns\IconColumn::make('is_active')->label(__('admin.fields.is_active'))->boolean(),
                Tables\Columns\IconColumn::make('is_demo')->boolean()->label(__('admin.fields.is_demo')),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category_id')->label(__('admin.fields.category'))->relationship('category', 'slug'),
                Tables\Filters\SelectFilter::make('external_provider')
                    ->label(__('admin.fields.source'))
                    ->options(['fkwallet' => 'FKWallet API']),
                Tables\Filters\TernaryFilter::make('is_demo')->label(__('admin.fields.is_demo')),
                Tables\Filters\TernaryFilter::make('is_active')->label(__('admin.fields.is_active')),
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
