<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CategoryResource\Pages;
use App\Models\Category;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;
    protected static ?string $navigationIcon = 'heroicon-o-folder';
    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav_groups.catalog');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.categories.nav');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.categories.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.categories.plural');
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
                        ->maxLength(160),
                    Forms\Components\Textarea::make("description.{$code}")
                        ->label(__('admin.fields.description') . " ({$code})")
                        ->rows(2),
                    Forms\Components\TextInput::make("meta_title.{$code}")
                        ->label(__('admin.fields.seo_title') . " ({$code})")
                        ->maxLength(160),
                    Forms\Components\Textarea::make("meta_description.{$code}")
                        ->label(__('admin.fields.seo_description') . " ({$code})")
                        ->rows(2),
                ]);
        }

        return $form->schema([
            Forms\Components\Section::make(__('admin.sections.general'))
                ->columns(3)
                ->schema([
                    Forms\Components\TextInput::make('slug')
                        ->label(__('admin.fields.slug'))
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(120)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn ($state, Forms\Set $set) => $set('slug', Str::slug((string) $state))),
                    Forms\Components\TextInput::make('icon')
                        ->label(__('admin.fields.icon'))
                        ->placeholder('bi-controller')
                        ->maxLength(64),
                    Forms\Components\TextInput::make('sort_order')
                        ->label(__('admin.fields.sort_order'))
                        ->numeric()
                        ->default(0),
                    Forms\Components\Toggle::make('is_active')
                        ->label(__('admin.fields.is_active'))
                        ->default(true),
                ]),
            Forms\Components\Tabs::make(__('admin.sections.translations'))
                ->columnSpanFull()
                ->tabs($localeTabs),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('slug')->label(__('admin.fields.slug'))->searchable()->sortable(),
                Tables\Columns\TextColumn::make('name.en')->label(__('admin.fields.name_en'))->searchable(),
                Tables\Columns\TextColumn::make('sort_order')->label(__('admin.fields.sort_order'))->sortable(),
                Tables\Columns\IconColumn::make('is_active')->label(__('admin.fields.is_active'))->boolean(),
                Tables\Columns\TextColumn::make('products_count')->counts('products')->label(__('admin.fields.products')),
            ])
            ->defaultSort('sort_order')
            ->actions([
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCategories::route('/'),
            'create' => Pages\CreateCategory::route('/create'),
            'edit' => Pages\EditCategory::route('/{record}/edit'),
        ];
    }
}
