<?php

namespace App\Filament\Resources;

use App\Enums\CustomerStatus;
use App\Filament\Resources\CustomerResource\Pages;
use App\Models\Customer;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class CustomerResource extends Resource
{
    protected static ?string $model = Customer::class;
    protected static ?string $navigationIcon = 'heroicon-o-users';
    protected static ?string $navigationGroup = 'Sales & CRM';
    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Customer CRM Profile')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('name')->required()->maxLength(255),
                    Forms\Components\TextInput::make('email')->email()->required()->unique(ignoreRecord: true),
                    Forms\Components\TextInput::make('telegram')->maxLength(100),
                    Forms\Components\Select::make('preferred_locale')
                        ->options(collect(config('store.locales', []))->mapWithKeys(fn ($m, $k) => [$k => $m['native']]))
                        ->default('en'),
                    Forms\Components\Select::make('status')
                        ->options(collect(CustomerStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()]))
                        ->default(CustomerStatus::Active->value)
                        ->required(),
                    Forms\Components\TextInput::make('orders_count')->numeric()->disabled(),
                    Forms\Components\TextInput::make('total_spent_usd')->prefix('$')->disabled(),
                    Forms\Components\Textarea::make('notes')->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->sortable(),
                Tables\Columns\TextColumn::make('name')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('email')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('telegram')->searchable(),
                Tables\Columns\TextColumn::make('orders_count')->label('Orders')->sortable(),
                Tables\Columns\TextColumn::make('total_spent_usd')->money('USD')->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (CustomerStatus $state) => $state->label())
                    ->color(fn (CustomerStatus $state) => $state->color()),
                Tables\Columns\TextColumn::make('created_at')->label('Registered')->dateTime()->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(collect(CustomerStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCustomers::route('/'),
            'create' => Pages\CreateCustomer::route('/create'),
            'edit' => Pages\EditCustomer::route('/{record}/edit'),
        ];
    }
}
