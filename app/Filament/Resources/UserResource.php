<?php

namespace App\Filament\Resources;

use App\Enums\UserRole;
use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use App\Services\Security\TwoFactorService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Hash;

class UserResource extends Resource
{
    protected static ?string $model = User::class;
    protected static ?string $navigationIcon = 'heroicon-o-shield-check';
    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav_groups.administration');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.resources.users.nav');
    }

    public static function getModelLabel(): string
    {
        return __('admin.resources.users.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.resources.users.plural');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make(__('admin.sections.staff_account'))
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('name')->label(__('admin.fields.name'))->required()->maxLength(255),
                    Forms\Components\TextInput::make('email')->label(__('admin.fields.email'))->email()->required()->unique(ignoreRecord: true),
                    Forms\Components\Select::make('role')
                        ->label(__('admin.fields.role'))
                        ->options(collect(UserRole::cases())->mapWithKeys(fn ($r) => [$r->value => $r->label()]))
                        ->required(),
                    Forms\Components\TextInput::make('telegram_user_id')
                        ->label(__('admin.fields.telegram_user_id'))
                        ->numeric()
                        ->nullable(),
                    Forms\Components\TextInput::make('password')
                        ->label(__('admin.fields.password'))
                        ->password()
                        ->dehydrateStateUsing(fn ($state) => filled($state) ? Hash::make($state) : null)
                        ->dehydrated(fn ($state) => filled($state))
                        ->required(fn (string $operation) => $operation === 'create')
                        ->minLength(8),
                    Forms\Components\Toggle::make('is_active')->label(__('admin.fields.is_active'))->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->label(__('admin.fields.id'))->sortable(),
                Tables\Columns\TextColumn::make('name')->label(__('admin.fields.name'))->searchable(),
                Tables\Columns\TextColumn::make('email')->label(__('admin.fields.email'))->searchable(),
                Tables\Columns\TextColumn::make('role')
                    ->label(__('admin.fields.role'))
                    ->badge()
                    ->formatStateUsing(fn (UserRole $state) => $state->label())
                    ->color(fn (UserRole $state) => $state->color()),
                Tables\Columns\IconColumn::make('is_active')->label(__('admin.fields.is_active'))->boolean(),
                Tables\Columns\IconColumn::make('two_factor_confirmed_at')
                    ->label(__('admin.fields.two_factor'))
                    ->boolean()
                    ->getStateUsing(fn (User $record): bool => $record->hasTwoFactorEnabled()),
                Tables\Columns\TextColumn::make('last_login_at')->label(__('admin.fields.last_login_at'))->dateTime(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('reset_2fa')
                    ->label(__('admin.actions.reset_2fa'))
                    ->icon('heroicon-o-lock-open')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (User $record): bool => (auth()->user()?->hasRole(UserRole::SuperAdmin) ?? false) && $record->hasTwoFactorEnabled())
                    ->action(function (User $record) {
                        app(TwoFactorService::class)->resetForUser($record, auth()->user());
                        Notification::make()->title(__('admin.actions.two_factor_reset', ['email' => $record->email]))->warning()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
